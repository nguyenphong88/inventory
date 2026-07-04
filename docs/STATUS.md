# Trạng thái phiên bản 1.0.0

## Đã hoàn thiện

- Đăng nhập, một phiên hoạt động cho mỗi tài khoản, vai trò quản trị/nhân viên và nhật ký IP.
- Sản phẩm, loại sản phẩm, đơn vị quy đổi serial, bảo hành, đối tác và bảng giá.
- Import CSV/XLS/XLSX có ánh xạ cột và tự nhập giá mua/bán vào bảng giá.
- Phiếu mua/bán nhiều sản phẩm, công nợ, trạng thái thanh toán, VAT theo loại hàng và giá đã gồm VAT.
- Serial duy nhất, bắt buộc theo hệ số đơn vị, hàng cũ/mới, bảo hành hãng/NPP và tra cứu bảo hành.
- Tồn kho theo sổ phát sinh, lọc loại/tình trạng/tuổi tồn, cảnh báo hết/sắp hết/tồn lâu.
- Tool tạo serial, QR hoặc barcode theo phần sức chứa tồn chưa có serial.
- Hai mẫu phiếu A4, logo/header/footer, in và PDF; footer cố định và vùng in an toàn.
- Dashboard doanh thu, cảnh báo công nợ/tồn kho; thông báo cho cả quản trị và nhân viên.
- Nhật ký thao tác, xóa nhật ký, bảng quyền và xóa phiếu có hoàn tác tồn/serial an toàn.

## Kiểm tra bàn giao

- `php tools/verify-business.php`: kiểm tra mua, bán, VAT, hệ số serial và hoàn tác phiếu trong transaction.
- `php artisan route:list --except-vendor`: kiểm tra các route ứng dụng.
- `php artisan inventory:migrate-legacy --fresh`: chuyển đổi lại dữ liệu nguồn và kiểm tra serial/tồn kho.
- `composer validate`: kiểm tra `composer.json` và `composer.lock`.
