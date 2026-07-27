# Inventory Management 1.12.29

Ngày phát hành / Release date: **2026-07-27**

## Tiếng Việt

Release này hợp nhất các thay đổi đã triển khai trên hosting từ `1.12.25` đến `1.12.29`:

- Chỉ hiển thị trạng thái và nút xem phiếu trả hàng khi chứng từ thực sự có nghiệp vụ trả.
- Rút gọn thống kê đơn bán và hỗ trợ lọc theo người bán.
- Ghi nhận hoàn tiền nhà cung cấp bằng phiếu thu, hoàn tiền khách hàng bằng phiếu chi và theo dõi khoản chưa thanh toán trong Kế toán.
- Hiển thị sáu phiên bản changelog gần nhất trong Thông tin hệ thống.
- Siết an toàn phiên đăng nhập nhiều thiết bị, HTTPS, proxy/host và remember cookie.
- Ngăn Safari iPhone tự phóng to khi focus khung nhập.
- Giới hạn mỗi dòng mua/bán/báo giá tối đa 200 đơn vị và đơn giá tối đa 999.999.999đ.
- Đổi nhãn tiếng Anh khi tạo phiếu thành **Create New**.
- Thu gọn vùng chọn serial trong phiếu trả hàng.
- Cho phép nhấn thẻ tổng tồn theo loại sản phẩm để lọc nhanh.
- Chỉ hiển thị công cụ quét camera serial trên mobile.

## English

This release consolidates the production changes deployed from `1.12.25` through `1.12.29`:

- Return status and return-document actions appear only when a real return exists.
- Sales statistics can be filtered by salesperson.
- Supplier refunds are posted as receipts, customer refunds as payments, and pending amounts remain visible in Accounting.
- System Information displays the six most recent changelog versions.
- Cross-device sessions, HTTPS, proxy/host handling and remember cookies are hardened.
- Mobile Safari input focus no longer triggers unwanted zoom.
- Purchase, sale and quotation lines are limited to 200 units and a unit price of 999,999,999.
- The English create action is labeled **Create New**.
- Return serial selectors use a compact, readable layout.
- Inventory category summary cards work as filters.
- Serial camera controls are shown only on mobile.

## Kiểm thử / Verification

- PHPUnit: `287 tests, 1904 assertions`.
- PHP lint: 36 changed PHP files.
- Blade cache compilation: passed.
- Route listing: passed.
- `git diff --check`: passed.
- DOCX accessibility audit: no high, medium or low findings.

Visual DOCX rendering was not available because LibreOffice is not installed on the build machine. Browser QA reached the expected cross-device session warning and stopped without taking over the active user session.

## Phạm vi loại trừ / Excluded scope

Data Matrix DPM decoding remains experimental and is not included in release `1.12.29`.
