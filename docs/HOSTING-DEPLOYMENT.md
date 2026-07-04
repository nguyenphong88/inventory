# Cập nhật trên hosting và bảo vệ mã nguồn

## Cập nhật phiên bản không làm mất dữ liệu

Không ghi đè `.env`, `storage/`, `public/uploads/` hoặc cơ sở dữ liệu của khách hàng.

1. Sao lưu cơ sở dữ liệu và thư mục upload.
2. Bật chế độ bảo trì: `php artisan down`.
3. Upload gói cập nhật chỉ gồm mã nguồn thay đổi. Giữ nguyên `.env`, `storage` và `public/uploads`.
4. Nếu `composer.lock` thay đổi, chạy `composer install --no-dev --optimize-autoloader`. Nếu hosting không có Composer, đóng gói riêng thư mục `vendor` từ môi trường có cùng phiên bản PHP.
5. Chạy `php artisan migrate --force` để chỉ bổ sung/thay đổi cấu trúc; không dùng `migrate:fresh`.
6. Chạy `php artisan optimize:clear` và `php artisan optimize`.
7. Tắt bảo trì: `php artisan up`, sau đó kiểm tra đăng nhập, mua/bán, PDF và upload.

Nên phát hành mỗi phiên bản dưới dạng ZIP delta có `release-manifest.txt` liệt kê file thêm, sửa và xóa. Khi thay đổi lớn hoặc thay dependency, phát hành gói đầy đủ nhưng vẫn loại trừ `.env`, `storage` và upload.

## Bảo vệ mã nguồn khi bàn giao

PHP thuần đặt trên hosting của khách hàng không thể được bảo mật tuyệt đối vì máy chủ cần đọc mã để thực thi.

- Tốt nhất: vận hành dạng SaaS trên máy chủ của nhà cung cấp, khách hàng chỉ sử dụng qua trình duyệt.
- Bàn giao hosting khách: mã hóa phần nghiệp vụ bằng ionCube Encoder hoặc SourceGuardian và yêu cầu hosting cài Loader tương ứng.
- Có thể thêm license theo domain, ngày hết hạn và chữ ký số. Không đặt khóa bí mật kiểm tra license hoàn toàn trong mã phía khách.
- Obfuscation PHP chỉ làm khó đọc, không phải biện pháp bảo vệ chắc chắn.
- Luôn giữ bản mã nguồn gốc riêng; chỉ phát hành bản build/mã hóa và migration đã kiểm thử.

Trước khi chọn ionCube hoặc SourceGuardian cần xác nhận phiên bản PHP, hệ điều hành hosting và quyền cài Loader của từng khách hàng.

## Phát hành patch tự động

Sau khi hoàn tất và kiểm thử một phiên bản nền, tạo snapshot:

```bash
php tools/update-patch.php snapshot 1.9.7
```

Ở phiên bản tiếp theo, cập nhật `config/inventory.php`, kiểm thử rồi tạo patch:

```bash
php tools/update-patch.php build 1.9.7 releases/inventory-1.9.7-to-1.9.8.zip release-notes.txt
```

Trang **Hệ thống → Cập nhật hệ thống** cho phép upload, kiểm tra và cài ZIP mà không cần Terminal trên hosting. Patch không được phép ghi vào `.env`, `storage`, `vendor`, `public/uploads` hoặc `bootstrap/cache`.
