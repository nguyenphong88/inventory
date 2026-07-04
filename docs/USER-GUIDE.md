# Quy trình vận hành

| Tình huống | Các bước | Kết quả kiểm soát |
|---|---|---|
| Tạo sản phẩm | Tạo loại, đơn vị, sản phẩm; nhập tồn đầu và đủ serial | Tồn đầu tạo một dòng sổ kho; serial phải khớp số lượng x hệ số đơn vị |
| Import phần mềm cũ | Upload CSV/XLSX, map cột, xem trước, import | File tạm được xóa; giá mua/bán vào bảng giá; lỗi nêu rõ số dòng |
| Mua hàng mới | Chọn nhà cung cấp, sản phẩm, số lượng, serial, bảo hành và giá | Tăng tồn, serial `available`, ghi bảng giá và nhật ký |
| Mua hàng cũ | Bật hàng cũ/mới, chọn hàng cũ, nhập bảo hành hãng/NPP | VAT bằng 0; bảo hành hãng gắn theo từng serial |
| Bán hàng | Chọn khách hàng, sản phẩm, serial còn tồn và giá | Serial quyết định hàng cũ/mới; giảm tồn; không thể bán serial sai sản phẩm |
| VAT bật | Đặt VAT tại loại sản phẩm | Giá nhập là giá gồm VAT; phiếu tách giá trước VAT và tiền thuế theo từng mức |
| VAT tắt | Tắt tại Cài đặt | Form và phiếu không tính thuế |
| Tạo serial/tem | Chọn sản phẩm đang thiếu serial, số lượng và QR/barcode | Không vượt sức chứa tồn; serial duy nhất; lưu batch để in lại |
| Công nợ | Chọn Công nợ và ngày đến hạn | Dashboard/thông báo theo dõi; dùng nút xác nhận để chuyển đã thanh toán |
| Xóa phiếu | Quản trị xác nhận xóa | Phiếu bán hoàn serial; phiếu mua bị chặn nếu hàng đã bán |

## Phân quyền

- Quản trị: toàn quyền, gồm xóa, cài đặt, mẫu phiếu, tài khoản và nhật ký.
- Nhân viên: nghiệp vụ thêm/xem/sửa, import, mua/bán và tool serial; không xóa hay truy cập vùng hệ thống.
