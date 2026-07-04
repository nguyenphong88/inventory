# Inventory Project Instructions

## Project Context

- Project path: `C:\xampp\htdocs\inventory`.
- Local URL: `http://localhost/inventory/public`.
- Local stack: XAMPP Apache, MySQL, PHP.
- PHP executable may be available at `C:\xampp\php\php.exe`.
- Production hosting uses cPanel/Vinahost and may not allow running Artisan from terminal.
- Primary database is MySQL. Do not switch the app to SQLite.

## Workflow Rules

- Before making code changes, inspect the existing implementation and follow current project patterns.
- Use the real local XAMPP environment and browser-based visual checks for UI, PDF, form, and workflow changes whenever practical.
- Do not rely only on static code review for UI-sensitive changes.
- Keep changes scoped to the user request and related affected areas.
- Do not revert user changes unless explicitly requested.
- Use Vietnamese with full accents in all UI text, changelogs, patch notes, and user-facing messages.
- Do not use vague changelog phrases such as "lỗi như ảnh", "lỗi như miêu tả", or similar unprofessional wording.

## Git Workflow

- `stable` is the stable baseline branch.
- `develop` is the integration branch.
- Create focused branches for new work, for example `feature/...`, `fix/...`, or `hotfix/...`.
- Do not develop directly on `stable` unless explicitly requested.
- Before building a patch or release, inspect `git status` and `git diff`.
- Keep generated runtime files, uploads, cache, logs, `.env`, `vendor`, and package artifacts out of Git.

## Versioning And Patches

- Every functional change or bug fix should bump the application version.
- Every patch must include clear Vietnamese changelog entries with full accents.
- Patch packages must avoid overwriting user data and production `.env`.
- When database structure changes, include migration files and make sure hosting update flow can apply them.
- Hosting may not support terminal Artisan, so in-app maintenance actions must remain usable.
- Asset cache busting must be updated when CSS or JS changes, so local and hosting render the same UI.

## UI And Mobile Standards

- Desktop pages must not require horizontal scrolling.
- Mobile pages must not split Vietnamese words or table headers into unreadable vertical letters.
- Shared listing pages should use a consistent pattern: search/filter, per-page selector, pagination, mobile-friendly cards or compact rows, and aligned action buttons.
- Long product names must be displayed safely without breaking table alignment.
- Action buttons must stay aligned across rows.
- Settings checkboxes and option controls must have consistent size and spacing.
- Chat button must not cover important actions such as logout on mobile.

## PDF And Print Standards

- PDF and print templates must not overflow to the right.
- Borders, total rows, footer, and signature columns must align reliably.
- Invoice, quotation, purchase/sale, warranty, and service templates must be maintained separately when their logic differs.
- Font choices must support Vietnamese.
- Before finalizing PDF-related changes, test generated output where practical.

## Business Logic Rules

- Serial numbers must remain unique across the system.
- Serial workflows must handle duplicate detection clearly and preserve user-entered form data after validation errors.
- Sale documents must only export stock that exists and is available.
- Purchase documents may create or assign serials, but generated serials must not create false stock if the document is canceled.
- Old/new item state and manufacturer/NPP warranty data must be derived from serial-level data when applicable.
- VAT applies only when enabled and only to eligible new products.
- Employee accounts must not see or execute destructive actions.
- Super admin has all admin permissions and exclusive high-risk permissions such as deleting all data.

## Hosting And Security

- Do not include secrets in Git, patches, or release archives.
- Do not include `.env`, uploaded user files, cache, logs, generated staging packages, or local database dumps unless explicitly requested.
- Uploaded files must be validated by type, extension, MIME, size, and storage location.
- Avoid executable uploads and server-side script upload risks.
- PDF generation must work on shared hosting paths where `public_path()` may differ from local.

## Verification Checklist

For meaningful changes, verify the relevant subset:

- Login/logout and session conflict behavior.
- Dashboard loads without errors.
- Product list, category list, unit list, warranty list, price list.
- Product create/edit/import/opening stock.
- Purchase, sale, quotation create/edit/view/print/PDF.
- Inventory search, serial search, stock by category, pagination.
- Shipping, accounting, warranty/service workflows if touched.
- Mobile layout for affected pages.
- Browser console for real errors, not only third-party extension warnings.
- Patch creation and in-app maintenance actions if release flow is touched.
