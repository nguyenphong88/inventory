# Lộ trình chuyển từ Botble

1. Đóng băng thay đổi schema ở hệ thống cũ và sao lưu database.
2. Xuất loại sản phẩm, đơn vị, bảo hành, đối tác, sản phẩm và bảng giá.
3. Nhập master data vào Inventory OSS, giữ bảng ánh xạ ID cũ sang ID mới.
4. Nhập phiếu mua trước, sau đó phiếu bán; đối chiếu tồn theo từng sản phẩm.
5. Nhập serial và kiểm tra ba bất biến: serial duy nhất, số serial còn tồn bằng tồn kho nhân hệ số đơn vị, serial đã bán không xuất hiện trong dropdown.
6. Đối chiếu công nợ, VAT và tổng doanh thu.
7. Chạy song song chỉ đọc trong 7-14 ngày trước khi chuyển hẳn.

## Quyết định giấy phép

Laravel dùng giấy phép MIT, phù hợp phát triển và thương mại hóa. Các package PDF/QR/barcode trong `composer.json` đều là package mã nguồn mở; vẫn cần giữ thông báo giấy phép của từng package khi phân phối. Không đưa mã Botble vào repository này, vì mua license sử dụng một sản phẩm không đồng nghĩa có quyền tái phân phối hoặc tạo sản phẩm thương mại phái sinh từ toàn bộ CMS.
