# Remove Company Name and VAT ID from Address Forms — Design

Date: 2026-12-23 · Branch: `feature/remove-checkout-fields` (off `dev`)

## Intent

AquaVault sells to Australian home customers. Company name and VAT ID only lengthen the address forms; Australia has no VAT and retail buyers never need a tax number.

## Goals

- Company name and VAT ID no longer appear in the checkout address form (billing and shipping).
- They no longer appear in My Account → Addresses, add and edit forms.

## Non-goals

- No change to stored data: existing orders and addresses keep their values, and invoices, emails and admin views still show them where present.
- No change to core Webkul views, validation or the database.
- Admin order creation forms are untouched.

## Approaches

1. **Remove the fields from the AquaVault theme's own copies of the three views (chosen).** The theme already overrides all three forms, so the change is local to this store and core stays untouched. Both fields are `nullable` server-side, so orders and addresses save without them.
2. Hide the fields with CSS. Rejected: the inputs would still post, and saved values would still travel through.
3. Override the request validation to strip the fields. Rejected: more code for no visible gain, because the fields are already optional.

## Design

- `packages/AquaVault/Theme/src/Resources/views/checkout/onepage/address/form.blade.php`: delete the Company name control group, its `company_name.after` render event, the VAT ID block and its `vat_id.after` render event.
- `packages/AquaVault/Theme/src/Resources/views/customers/account/addresses/create.blade.php` and `edit.blade.php`: delete the Company name and VAT ID control groups and their render events.
- Tests in `packages/AquaVault/Theme/tests/Feature/AccountAndCheckoutPagesTest.php`: the add and edit address pages and the checkout address form render without a `company_name` or `vat_id` input. Saving an address without those fields still works.
