# Database Compatibility

Every query, migration and raw fragment has to work on **MySQL 8.0, MariaDB 10.11 and
PostgreSQL 16**. All three are first-class and CI runs the suite against nine versions of them,
so a MySQL-only construct fails the pipeline rather than a reviewer. Use the existing
abstractions:

- **Case-insensitive LIKE**: use `db_grammar()->caseInsensitiveLike()` instead of a hardcoded `'like'`. It returns `LIKE` on MySQL (already case-insensitive) and `ILIKE` on PostgreSQL. Use `db_grammar()->caseSensitiveLike()` when exact case matching is needed.

  ```php
  $query->where('name', db_grammar()->caseInsensitiveLike(), '%'.$search.'%');
  ```

- **Empty strings → NULL/default**: MySQL coerces `""` to `0`/`NULL`; PostgreSQL rejects it. Use model set mutators (`setXxxAttribute`), paired with `$casts` for the read side, and never sanitize in controllers.

  ```php
  public function setPriorityAttribute($value): void
  {
      $this->attributes['priority'] = $value !== '' && $value !== null ? (int) $value : 0;
  }
  ```

- **A value longer than its column**: MySQL outside strict mode truncates it in silence, while PostgreSQL and strict MySQL throw and abort the transaction, so the same input saves on one store and fails on another. Validate against the column instead — see [laravel.md](laravel.md#every-rule-matches-the-column-it-writes).
- **Boolean columns**: add `$casts` with `'boolean'`. For the write side, use repository validation or model mutators.
- **DB-specific SQL**: use `db_grammar()` methods (`concat`, `groupConcat`, `findInSet`, `dateFormat`, `jsonExtractText`, `jsonExtractNumeric`, `caseInsensitiveLike`, `caseSensitiveLike`, and the rest of `Webkul\Core\Contracts\DatabaseGrammar`).
- **CASE expression types**: both branches must return the same type. Use `CAST(id AS VARCHAR(255))` — `CAST(... AS CHAR)` truncates to 1 character on PostgreSQL.
- **GROUP BY**: PostgreSQL requires every non-aggregated SELECT column in GROUP BY.
- **`DB::raw()` in `updateOrCreate()`**: fails on INSERT; split into find + update/create.
- **A failed statement aborts the whole PostgreSQL transaction.** MySQL lets a transaction continue
  after a duplicate-key error, so `try { insert } catch (UniqueConstraintViolationException) { … }`
  looks like it works. On PostgreSQL every later statement in that transaction fails with
  `25P02 current transaction is aborted`, and the catch block can do nothing — including inside a
  caller's transaction, which it also poisons. Resolve the conflict in one statement the database
  settles itself (`upsert()`, which compiles to `ON CONFLICT … DO UPDATE` and
  `ON DUPLICATE KEY UPDATE`) rather than catching the violation.

  ```php
  $query->upsert([$row], ['term', 'channel_id', 'locale'], ['uses' => $increment, 'results']);
  ```

  Qualify any column an upsert's update clause reads — PostgreSQL rejects a bare `uses` there as
  ambiguous between the stored row and the one being inserted.

## Concurrent requests

Two requests can run the same code at the same moment: a double-click, two shoppers, a payment webhook racing the shopper's returning browser. Code that reads a value and then writes because of it can be interleaved, and the bug only shows under load. Hand the race to the database, with the primitive that fits its shape:

| Shape | Use | Never |
|---|---|---|
| The next number in a series: order, invoice, any human-readable number | `SequenceCounterRepository::reserve($code, $floor)` in the Sales package, which raises a counter row in one statement | `MAX(id) + 1` or the newest row's id, read without a lock |
| Add a row only when it is not there yet: a wishlist item, a usage row, a subscription | A unique index on the row's natural key, then `insertOrIgnore()` or `upsert()` | `findOneWhere()` then `create()`, or `firstOrCreate()` on a table without that unique index |
| Check a limit, then act: coupon uses, stock | `lockForUpdate()` on a row that already exists, inside the transaction, or one conditional `UPDATE … WHERE used < limit` | Reading the count, comparing it in PHP, then calling `increment()` |
| A multi-step workflow on one resource: placing the order for a cart, a payment callback | `Cache::lock('…'.$id)->block()` keyed by that resource, as the payment gateways do | One global lock for everything, or none |
| Requests from one browser changing what its session points at: the cart, which a guest's first add creates | `->block()` on the route, Laravel's session blocking, as every Shop route that changes the cart has | A lock keyed by a cart id the first request has not created yet |

What decides whether the fix holds:

- **`lockForUpdate()` locks rows, not their absence.** When the row may not exist yet, create it first with `insertOrIgnore()` and lock it after, or two requests both find nothing and both insert.
- **When the natural key cannot take a unique index, lock the parent row instead.** A wishlist item is unique by its product and its options, and options stored as JSON cannot be indexed on every engine, so `WishlistRepository::withCustomerLock()` holds the customer's row from the lookup to the write. Before adding a unique index, read every writer of the table: one may rely on rows the index would forbid.
- **A lock on the parent already covers its children.** The coupon row locked first serialises every customer's usage rows under it, so check what is locked before adding another lock.
- **The unique index is the guarantee; the code only cooperates with it.** Adding one to a table that already holds duplicates fails, so the migration merges or removes them first.
- **Reserve outside a transaction that can roll back when a retry needs a fresh value.** A rollback hands the reservation back and the retry collides again. Reserve inside it when a failure should hand the value back, as invoice numbers do so they stay gapless.
- **Locking the newest row does not serialise numbering on PostgreSQL.** A `SELECT … FOR UPDATE` that waited returns the row it first saw, not the one committed while it waited, so both requests still compute the same number.
- **Prove it with real processes.** A Pest test runs in one process inside one transaction, so it can show the logic but not the race. Start several `php artisan tinker` processes against a worker database at once and count the duplicates, on MySQL and PostgreSQL.

## Where the abstraction lives

`db_grammar()` resolves to `Webkul\Core\Contracts\DatabaseGrammar`, implemented by
`MySqlGrammar` and `PgSqlGrammar` under `packages/Webkul/Core/src/Helpers/Database/Grammar/`.
Read the contract before hand-rolling SQL — a helper for what you need usually exists, and adding
one there is better than a `whereRaw` that only one engine understands.
