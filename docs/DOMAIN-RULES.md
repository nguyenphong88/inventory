# Bất biến nghiệp vụ

- Tên sản phẩm, SKU và serial là duy nhất.
- Tồn kho bằng tổng `stock_movements.quantity_delta`; không lưu một cột tồn có thể lệch sổ.
- Số serial của một dòng bằng số lượng nhân `units.serial_factor`.
- Chỉ serial `available` của đúng sản phẩm mới được bán.
- Không cho tạo serial vượt quá sức chứa tồn thực tế chưa có serial.
- Hàng cũ và hàng mới phải nằm ở các dòng phiếu riêng; serial quyết định tình trạng khi bán.
- VAT chỉ áp dụng hàng mới. Giá nhập là giá đã gồm VAT; hệ thống tự tách giá trước thuế và tiền thuế.
- Bảo hành hãng/NPP thuộc serial nguồn và chỉ in khi còn hạn, được chọn hiển thị.
- Xóa phiếu bán phải trả serial về kho. Chỉ được xóa phiếu mua khi chưa có serial nào được bán/giữ chỗ.
- Nhân viên được thêm/xem/sửa nghiệp vụ nhưng không xóa, không sửa cài đặt, VAT và mẫu phiếu.
