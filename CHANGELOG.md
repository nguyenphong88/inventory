# Changelog

## 1.4.9 - 2026-06-13

- Normalized session-conflict countdown values to whole seconds.
- Aligned debt fields and document actions across desktop and mobile layouts.
- Removed the seeded default product category and reset operational data.

## 1.4.8 - 2026-06-13

- Fixed conditional fields being displayed because generic label CSS overrode the hidden attribute.
- Company-only fields now remain hidden for individual partners and quick-create dialogs.
- Simplified payment forms so debt details only appear when debt is selected.

## 1.4.7 - 2026-06-13

- Normalized immediate-payment and debt states to prevent contradictory documents.
- Added debt-day input and automatic due-date calculation from the document date.
- Payment status is now assigned automatically when creating or editing documents.

## 1.4.6 - 2026-06-12

- Added a live product-row counter to purchase and sale document forms.
- The counter updates immediately when document rows are added or removed.

## 1.4.5 - 2026-06-12

- Redesigned the mobile partner list with compact rows and expandable details.
- Added compact edit/delete actions and improved long-text wrapping.
- Organized company, contact, and revenue information in the detail section.

## 1.4.4 - 2026-06-12

- Redesigned the mobile product list with compact rows and expandable details.
- Replaced oversized mobile actions with edit/delete icon buttons.
- Improved product search and primary actions on narrow screens.

## 1.4.3 - 2026-06-12

- Added independent VAT management and default assignment by product category.
- Added multiple VAT rates per document, applied only to new goods while VAT is enabled.
- Updated print/PDF output with pre-tax prices, VAT breakdowns, and after-tax totals.

## 1.4.2 - 2026-06-12

- Grouped navigation into Product, Purchase/Sale, Warehouse, Tools, and System sections.
- Fixed warehouse transfer persistence and company-only partner requirements.
- Restored editable VAT selection while preserving category defaults and used-goods rules.

## 1.4.1 - 2026-06-12

- Added warehouse-aware product autocomplete and available-serial selectors for transfers and equipment usage.
- Prevented selecting the source warehouse as the transfer destination and validated complete serial sets.
- Added an explicit opening-stock destination warehouse when creating products.

## 1.4.0 - 2026-06-12

- Added optional multi-warehouse management, default warehouse behavior, and serial-based stock transfers.
- Added optional equipment usage tracking with employee assignment, checkout, expected return, and warehouse return.
- Improved document item alignment, Vietnamese money formatting, and price history document references.

## 1.3.1 - 2026-06-12

- Sale documents now derive item condition, VAT, and manufacturer warranty from available serial numbers.
- Invalid or unavailable serials are rejected immediately while preserving entered form data.
- Reorganized product rows to remain clear and responsive without horizontal overflow.

## 1.3.0 - 2026-06-12

- Expanded document template controls for titles, metadata, visible columns, and column widths.
- Normalized print/PDF columns to keep A4 output inside its frame.
- Added interactive same-account login transfer with a 20-second automatic approval timeout.

## 1.2.1 - 2026-06-12

- Added autocomplete search to inventory.
- Fixed the A4 page frame and footer independently from document content.
- Aligned summary totals with the item amount column.
- Improved mobile navigation accordion behavior and store-name branding.

## 1.2.0 - 2026-06-12

- Added autocomplete search for products, partners, purchase documents, and sale documents.
- Added per-user notifications with links, read state, and dismissal actions.
- Made dashboard metrics link to their related filtered areas.
- Updated system information and MIT license display.

## 1.1.0 - 2026-06-12

- Added responsive mobile layout, light/dark themes, and grouped mobile navigation.
- Added safe document editing and shared serial entry dialogs with duplicate alerts.
- Improved A4 print/PDF layout, footer behavior, and store logo settings.

## 1.0.0 - 2026-06-12

- Initial Laravel inventory management release under the MIT License.
