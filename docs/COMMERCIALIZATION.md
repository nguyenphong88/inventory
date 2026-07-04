# Ghi chú thương mại hóa

Ứng dụng được viết trên Laravel và phát hành theo MIT. Không phân phối mã nguồn hoặc tài nguyên độc quyền của CMS cũ. Dữ liệu chuyển đổi vẫn thuộc chủ sở hữu hệ thống.

Trước khi phát hành cho khách hàng:

1. Đổi `APP_KEY`, mật khẩu quản trị và thông tin kết nối database.
2. Đặt `APP_DEBUG=false`, dùng HTTPS và cấu hình sao lưu database.
3. Giữ `LICENSE`, `THIRD_PARTY_NOTICES.md`, `THIRD_PARTY-LICENSES.json` và giấy phép trong `vendor`.
4. Kiểm tra điều khoản LGPL của Dompdf khi thay đổi hoặc phân phối lại chính thư viện đó.
5. Không đưa file `.env` chứa mật khẩu thật vào gói phát hành công khai.
