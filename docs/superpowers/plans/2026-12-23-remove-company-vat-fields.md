# Remove Company Name and VAT ID Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Remove Company name and VAT ID from the AquaVault checkout and My Account address forms.

**Architecture:** Template-only change in the theme's existing view overrides. Tests render the pages and assert the inputs are gone.

**Tech Stack:** Blade, Pest.

**Spec:** `docs/superpowers/specs/2026-12-23-remove-company-vat-fields-design.md`

## Global Constraints

- Edit only `packages/AquaVault/Theme`. Never edit Webkul views.
- Follow the AGENTS.md style rules: Pest `// ====` banners, and no comments inside test bodies.

## Review Focus

1. **A saved address that has a company.** It still loads into checkout and the order places. Covered by the core checkout suite, which must still pass.
2. **Account address save without the fields.** It succeeds (Task 1 test).

---

### Task 1: Remove the fields and prove they are gone

**Files:** the three views named in the spec; Test: `packages/AquaVault/Theme/tests/Feature/AccountAndCheckoutPagesTest.php`

- [ ] **Step 1: Write the failing tests** under a `// ====` "Address Fields" banner:
  - `it('should not ask for a company name or VAT ID when adding an address')`: GET `shop.customers.account.addresses.create` as a customer, then `assertDontSee('name="company_name"', false)` and `assertDontSee('name="vat_id"', false)`.
  - `it('should not ask for a company name or VAT ID when editing an address')`: the same for `shop.customers.account.addresses.edit` with a factory address.
  - `it('should not ask for a company name or VAT ID at checkout')`: render the checkout address form template and assert there's no `.company_name'` or `.vat_id'` control name.
  - `it('should save an address without a company name or VAT ID')`: POST `shop.customers.account.addresses.store` with the required fields only, then assert the redirect and the database row.
- [ ] **Step 2: Run them.** Expected: the three render tests FAIL and the save test passes.
- [ ] **Step 3: Delete the control groups and render events** from the three views.
- [ ] **Step 4: Run** `vendor/bin/pest packages/AquaVault --compact` and `vendor/bin/pest packages/Webkul/Shop/tests/Feature/Checkout packages/Webkul/Shop/tests/Feature/Customers --compact`. Expected: all pass.
- [ ] **Step 5: Commit** `feat: remove company name and vat id from address forms`.
