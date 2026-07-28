# Inventory Management – Hướng dẫn sử dụng / User Guide

Phiên bản áp dụng / Applicable version: **1.12.37**

Tài liệu đầy đủ có minh họa cho PC và mobile:
[Inventory-Management-User-Guide-VI-EN-v1.12.37.docx](Inventory-Management-User-Guide-VI-EN-v1.12.37.docx)

The illustrated PC/mobile guide is available in the DOCX file linked above.

## Quy trình quan trọng

### Mua vào

1. Chọn nhà cung cấp, ngày phiếu, kho nhận và mã tham chiếu.
2. Thêm sản phẩm; mỗi dòng tối đa 200 đơn vị, đơn giá tối đa 999.999.999đ.
3. Nhập serial theo từng dòng hoặc dấu phẩy; kết thúc mã trước khi nhập mã tiếp theo.
4. Khai báo bảo hành từ nhà cung cấp cho cửa hàng; hàng cũ có thể khai báo bảo hành Hãng/NPP theo từng serial.
5. Kiểm tra VAT, vận chuyển, thanh toán, tổng tiền rồi lưu.
6. Nếu cần trả hàng, tạo chứng từ **Trả nhà cung cấp** từ phiếu mua gốc; không xóa phiếu hoặc tạo phiếu bán giả.

### Bán ra

1. Chọn khách hàng, ngày phiếu, nhân viên bán hàng và kho xuất.
2. Chọn đúng serial còn tồn trong kho; làm mới danh sách nếu nhiều tab/người dùng cùng thao tác.
3. Kiểm tra bảo hành cửa hàng, giá, VAT, vận chuyển và thanh toán.
4. Đối chiếu serial vật lý trước khi lưu.
5. Khi khách trả hoặc đổi hàng, tạo **Khách trả hàng** từ phiếu bán gốc; không sửa serial đã bán hay xóa phiếu.

### Nhập tồn kho

Chỉ dùng cho tồn đầu kỳ, kiểm kê thừa hoặc hàng bổ sung không qua phiếu mua. Hệ thống kiểm tra serial duy nhất, tự đồng bộ số lượng theo serial và giới hạn tối đa 200 đơn vị mỗi dòng. Không dùng Nhập tồn kho để xử lý khách trả hàng hoặc trả nhà cung cấp.

### Trả hàng và hoàn tiền

- Nhà cung cấp hoàn tiền cho cửa hàng: ghi nhận **phiếu thu** vào đúng quỹ.
- Cửa hàng hoàn tiền cho khách: ghi nhận **phiếu chi** từ đúng quỹ.
- Chưa thanh toán: giữ trạng thái cần thu/cần hoàn và theo dõi trong Kế toán.
- Hủy chứng từ đã ghi sổ phải tạo nghiệp vụ đảo và lưu lý do; không xóa lịch sử.

### Bảo mật phiên đăng nhập

Khi có cảnh báo tài khoản đang hoạt động trên thiết bị khác, chỉ tiếp tục sau khi xác nhận đúng thiết bị/phiên. Chỉ dùng Ghi nhớ đăng nhập trên thiết bị cá nhân được bảo vệ và luôn dùng nút Đăng xuất khi kết thúc.

### UI V2 và báo cáo

- Chức năng mới phải dùng cùng cấu trúc UI V2: tiêu đề, nhóm thao tác, bộ lọc, panel, danh sách responsive và phân trang.
- Báo cáo thu chi chỉ hiển thị khi Kế toán nội bộ được bật và tài khoản có quyền.
- Trong Báo cáo tồn kho, nhấn thẻ loại sản phẩm để lọc loại đó cùng các loại con; dùng lựa chọn số dòng và phân trang cho chi tiết tồn kho.
- Nút quét camera chỉ hiển thị trên mobile. Trường nhập và trường ngày dùng kích thước an toàn để Safari không tự phóng to.

## Critical workflows in English

### Purchase

Select the supplier, date, receiving warehouse and reference. Add products with a maximum quantity of 200 per line and a maximum unit price of 999,999,999. Enter completed serial values, verify supplier/store warranty, VAT, shipping, payment and totals, then save. Use a linked **Supplier Return** instead of deleting the original purchase.

### Sale

Select the customer, date, salesperson and source warehouse. Choose only available serials and refresh availability when multiple users or tabs are active. Verify warranty, price, VAT, shipping and payment before saving. Use a linked **Customer Return** instead of deleting the sale or editing a sold serial.

### Opening stock

Use Opening Stock only for initial balances, positive stocktake adjustments or stock added without a purchase. Duplicate serials are rejected and quantity follows the completed serial count. Do not use this workflow for returns.

### Returns and refunds

A supplier refund is a receipt into the selected account; a customer refund is a payment. Pending money remains visible in Accounting until settled. A void operation creates a reversal and retains the audit history.

### Mobile scanning, UI V2 and sessions

Camera scanning controls appear only on mobile. Desktop users type serials or use a hardware scanner. Confirm every scanned result and serial count. Do not bypass a cross-device login warning unless the active device/session has been verified.

Income/Expense Report is available only when Internal Accounting is enabled and the account has permission. In Inventory Report, select a category summary card to filter the category and its descendants, then use the per-page selector and pagination.

## Quy tắc dữ liệu / Data rules

- Serial là duy nhất trên toàn hệ thống / Serials are globally unique.
- Không xuất tồn không khả dụng / Never sell unavailable stock.
- Không xóa chứng từ đã phát sinh nghiệp vụ sau / Do not delete posted documents with downstream records.
- Giữ nguyên phiếu nguồn và dùng chứng từ liên kết để trả, hủy hoặc đảo / Preserve source documents and use linked return, void or reversal records.
- DPM vẫn là chức năng thử nghiệm, không thuộc release `1.12.37` / DPM remains experimental and is excluded from release `1.12.37`.
