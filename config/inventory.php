<?php

$text = static fn (string $value): string => html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');

return [
    'version' => '1.12.81',
    'default_per_page' => (int) env('DEFAULT_PER_PAGE', 20),
    'per_page_options' => [10, 20, 30, 50],
    'local_quick_login_enabled' => (bool) env('LOCAL_QUICK_LOGIN_ENABLED', false),
    'local_quick_login_password' => (string) env('LOCAL_QUICK_LOGIN_PASSWORD', ''),
    'changelog' => [
        '1.12.81' => [
            $text('Hoàn thiện nút nổi Chat nội bộ và Trợ lý thao tác theo breakpoint CSS: ở desktop và mobile, hai nút tròn chỉ hiển thị biểu tượng, giữ tên trợ năng đầy đủ và không lưu hoặc mang tọa độ của viewport này sang viewport khác.'),
            $text('Cải thiện vòng đời Trợ lý thiết lập: khi mở lại hoặc bắt đầu phiên mới, hệ thống đánh giá lại điều kiện hiện có, dẫn tới bước thiếu đầu tiên và cuộn, tô sáng, đặt trọng tâm chính xác vào trường cần bổ sung.'),
            $text('Ổn định thao tác đóng Chat bằng nút hoặc Escape: trọng tâm chỉ trả về nút mở sau khi panel đã ẩn; badge bằng 0 được ẩn hoàn toàn, còn số tin chưa đọc được neo đúng biểu tượng Chat.'),
        ],
        '1.12.80' => [
            $text('Cải thiện thẻ phiếu Mua vào, Bán ra và Báo giá trên mobile: mã phiếu, ngày tháng, trạng thái và nút Thao tác được phân vùng rõ ràng, dễ đọc và giữ căn chỉnh ổn định.'),
            $text('Ổn định nút nổi Chat nội bộ và Trợ lý thao tác thành hai nút tròn 52px tách biệt; không còn cơ chế kéo hoặc lưu vị trí, không che điều hướng đáy và giữ panel hiển thị độc lập.'),
            $text('Hoàn thiện trợ năng Chat: khi đóng bằng nút hoặc Escape, trọng tâm được trả về nút mở sau khi panel ẩn; badge chưa đọc bằng 0 được ẩn hoàn toàn, còn badge có tin mới được neo đúng nút Chat.'),
        ],
        '1.12.79' => [
            $text('Chuẩn hóa menu Thao tác trên danh sách phiếu Mua vào, Bán ra và Báo giá: dùng cùng cấu trúc ARIA, hỗ trợ chuột, chạm và bàn phím mà không thay đổi quyền hay nghiệp vụ chứng từ.'),
            $text('Menu Thao tác được đặt theo viewport, tự lật vị trí và giới hạn kích thước với khoảng an toàn 8px, tránh bị che bởi phân trang, điều hướng đáy hoặc nút nổi trên desktop và mobile.'),
            $text('Bổ sung đóng menu bằng Escape, click ngoài hoặc cuộn trang; các hành động Xem, Sửa, In, PDF và Xóa vẫn giữ nguyên điều kiện quyền hiện có.'),
        ],
        '1.12.78' => [
            $text('Hoàn thiện Trợ lý thiết lập hệ thống: tự đánh giá lại điều kiện sau khi lưu Cài đặt, tiếp tục đúng mục tiêu chưa hoàn tất và tự bỏ qua bước đã đạt; trường số điện thoại hoặc địa chỉ cửa hàng được focus chính xác.'),
            $text('Tách rõ kho vật lý và khu tồn kho hệ thống: khi kho đã có nhưng thiếu khu bán được, cách ly hoặc hàng lỗi, Trợ lý dẫn tới thao tác bổ sung khu thay vì yêu cầu tạo kho mới; kho tạo mới được khởi tạo đủ khu hệ thống.'),
            $text('Giữ an toàn workflow Trợ lý: kiểm tra trạng thái bằng GET không tự gửi biểu mẫu hay thay đổi dữ liệu nghiệp vụ; nhãn sẵn sàng và hướng dẫn Việt/Anh nhất quán theo quyền thực tế.'),
        ],
        '1.12.77' => [
            $text('Sửa tương thích dữ liệu thanh toán cũ: các giá trị enum như 1, 0 và true/false được chuẩn hóa trước khi hiển thị, nên danh sách và chi tiết phiếu Mua vào/Bán ra luôn dùng nhãn, badge Việt/Anh thân thiện thay vì số enum thô.'),
            $text('Giữ nhất quán trạng thái thanh toán tại bảng desktop, thẻ mobile và menu thao tác chứng từ; không thay đổi dữ liệu, luồng lưu phiếu hoặc quyền nghiệp vụ.'),
        ],
        '1.12.76' => [
            $text('Hoàn thiện Trợ lý thao tác: đăng nhập nhanh cục bộ xử lý an toàn tại máy chủ; hướng dẫn thiết lập chuyển đúng tới trường thông tin cửa hàng còn thiếu, phân biệt sẵn sàng kho với khu tồn hệ thống và tạo đủ khu mặc định khi thêm kho mới.'),
            $text('Cải thiện luồng Bán hàng và Báo giá từ Trợ lý: khi thiếu thông tin cửa hàng sẽ điều hướng và đặt trọng tâm đúng nơi cần bổ sung; chuẩn hóa nhãn trạng thái thanh toán Việt/Anh và giữ nguyên dữ liệu chứng từ khi chỉnh sửa.'),
            $text('Tăng cường Chat nội bộ: chỉ đánh dấu đã đọc bằng yêu cầu POST có kiểm tra quyền và CSRF, chặn người nhận không hoạt động, giới hạn tần suất, giữ tối đa 80 tin mới nhất theo thứ tự thời gian và cải thiện thao tác bàn phím, trợ năng.'),
            $text('Sửa menu Thao tác của phiếu bán ở desktop và mobile: định vị theo khung nhìn, không bị cắt ở dòng cuối, đóng đúng khi cuộn, nhấn Escape hoặc bấm ra ngoài; chuẩn hóa CSS qua stylesheet UI V2 dùng chung.'),
            $text('Chuẩn hóa nhãn, tab không gian làm việc, quyền truy cập và trạng thái kho/bảo hành Việt/Anh để thông báo từ chối quyền, dữ liệu trả hàng và thông tin kiểm tra hiển thị rõ ràng, nhất quán.'),
        ],
        '1.12.75' => [
            $text('Hoàn thiện thao tác thực tế của bảo hành: tự điền số điện thoại đối tác nhưng không ghi đè nội dung người dùng đã chỉnh sửa, giữ dữ liệu qua lỗi kiểm tra và hiển thị ngày dự kiến trả ở dạng chỉ đọc, rõ ràng.'),
            $text('Tra cứu bảo hành hiển thị tách bạch vòng đời thương mại, trạng thái tồn cùng kho/khu hiện tại và lịch sử trả hàng gần nhất theo đúng quyền; chuẩn hóa nhãn Việt/Anh cho khu và nhật ký liên quan.'),
            $text('Cải thiện giao diện Nghiệp vụ kế toán và không gian làm việc: nhãn truy cập của bộ lọc rõ ràng, tab báo cáo cũ được lọc đúng ngữ cảnh, thông tin khu và nhật ký hiển thị nhất quán.'),
            $text('Sửa menu Thao tác của danh sách phiếu bán: định vị lại theo khung nhìn, giới hạn chiều cao và đóng đúng khi cuộn hoặc nhấn Escape để các lựa chọn ở dòng cuối không bị cắt.'),
        ],
        '1.12.74' => [
            $text('Cách ly dữ liệu tài chính cho Thủ kho: Dashboard và danh sách phiếu bán không tải hoặc hiển thị doanh thu, công nợ, tổng tiền và hiệu suất người bán; vẫn giữ thao tác kho, xem, in và PDF theo quyền.'),
            $text('Siết quyền Kinh doanh: không thể tạo hoặc sửa nhà cung cấp, không xác nhận thanh toán; vẫn xử lý khách hàng và nghiệp vụ bán hàng được cấp quyền.'),
            $text('Chuẩn hóa quyền danh mục báo cáo, người phụ trách bảo hành và Cập nhật hệ thống: báo cáo dòng tiền chỉ cho quyền kế toán, báo cáo bảo hành theo quyền bảo hành, chỉ Super Admin mở Cập nhật hệ thống.'),
            $text('Chuẩn hóa ngày dự kiến trả bảo hành từ ngày tiếp nhận cộng số ngày, hiển thị nhãn rõ ràng Việt/Anh; chỉ cho chọn người phụ trách đang hoạt động, hợp lệ.'),
            $text('Cải thiện trợ năng và trải nghiệm: tab không gian làm việc dùng nhãn chuẩn theo ngữ cảnh, ô ngày báo cáo có nhãn truy cập, bản in hiển thị “Toàn bộ thời gian” khi không lọc ngày và giữ nút nổi mobile không che nội dung.'),
        ],
        '1.12.73' => [
            $text('Sửa phiếu báo giá: khi mở hoặc chỉnh sửa, dữ liệu lựa chọn được lấy đúng ngữ cảnh báo giá ở dạng JSON; giữ nguyên dòng hàng, thông tin và tổng tiền khi lưu rồi mở lại.'),
            $text('Cải thiện tiếp nhận và xử lý bảo hành: giữ thông tin liên hệ người dùng đã chỉnh sửa qua bước hoặc lỗi kiểm tra; chuyển đúng đến trường lỗi, cập nhật kết quả xử lý có thông báo và lịch sử rõ ràng.'),
            $text('Phiếu trả hàng hiển thị đồng thời hướng xử lý lúc tiếp nhận với trạng thái, kho và khu hiện tại của serial sau hậu kiểm; hàng lỗi vẫn được nhận diện đúng.'),
            $text('Tra cứu bảo hành tách rõ vòng đời thương mại, trạng thái tồn/kho/khu hiện tại và lịch sử khách trả gần nhất theo quyền; hoàn thiện nhãn tiếng Anh cho các thông tin mới.'),
        ],
        '1.12.72' => [
            $text('Chuẩn hóa thanh Lọc tại danh sách và chi tiết tồn kho: nút Lọc dùng kiểu chính, nút Xóa lọc trung tính; trường nhập, chọn và nút có chiều cao đồng nhất, khoảng cách rõ ràng trên desktop.'),
            $text('Tối ưu mobile cho bộ lọc tồn kho và khu hậu kiểm/hàng lỗi: xếp theo luồng dọc, nút chạm tối thiểu 44px, không chồng Chat hoặc Trợ lý; giữ nguyên date/select native và lớp autocomplete.'),
            $text('Tăng tương phản thẻ Khu hậu kiểm và Kho hàng lỗi ở giao diện sáng/tối, giúp phân biệt trạng thái rõ ràng mà không thay đổi luồng xử lý serial.'),
        ],
        '1.12.71' => [
            $text('Hoàn thiện vòng đời tab Cập nhật hệ thống sau khi cài patch thành công hoặc thất bại: redirect chỉ về trang GET, tự mở lại đúng một tab và xóa dấu tab đã đóng cũ trước khi điều hướng dự phòng.'),
            $text('Giữ nguyên các tab khác, không phát lại yêu cầu cài đặt patch và không thay đổi dữ liệu cập nhật khi người dùng chỉ xem thông báo kết quả.'),
        ],
        '1.12.70' => [
            $text('Chuẩn hóa tab Cập nhật hệ thống thành một tab duy nhất: bỏ qua tham số tạm khi kiểm tra patch, stage và hash; tự gộp tab đã lưu bị trùng nhưng vẫn giữ riêng chứng từ, bản ghi và bộ lọc có ý nghĩa.'),
            $text('Sửa lớp gợi ý nhà cung cấp trên phiếu mua, bán và báo giá: khi mở combobox chỉ phần đầu phiếu được nâng lên lớp 499, cao hơn thanh công cụ sản phẩm nhưng thấp hơn Chat; ngày lập phiếu, kho và dialog không bị ảnh hưởng.'),
        ],
        '1.12.69' => [
            $text('Sửa lớp gợi ý nhà cung cấp trên phiếu mua: chỉ khi combobox nhà cung cấp mở thì phần đầu phiếu mới nằm trên thanh công cụ sản phẩm cố định.'),
            $text('Giữ nguyên thứ tự lớp của ngày lập phiếu, kho nhận, popup, chat và Trợ lý; không thay đổi thao tác lưu chứng từ.'),
        ],
        '1.12.68' => [
            $text('Chuẩn hóa định danh tab workspace: cùng một trang có tham số đổi thứ tự, hash hoặc tham số theo dõi/cache sẽ không tạo tab trùng.'),
            $text('Giữ riêng tab có ngữ nghĩa khác như chứng từ, bản ghi và bộ lọc; nâng dữ liệu tab đã lưu lên phiên bản mới, giữ trạng thái đóng/mở chính xác.'),
        ],
        '1.12.67' => [
            $text('Sửa lỗi lưu phiếu mua khi có nhiều serial: chỉ kiểm tra combobox thuộc biểu mẫu chứng từ đang thao tác, không để trường bắt buộc của popup Tạo nhanh Sản phẩm đang đóng chặn gửi phiếu.'),
            $text('Giữ đầy đủ kiểm tra bắt buộc cho nhà cung cấp, sản phẩm, kho, số lượng, đơn giá và serial; popup Tạo nhanh Sản phẩm tiếp tục tự kiểm tra riêng.'),
        ],
        '1.12.66' => [
            $text('Hoàn thiện thanh đầu trang trên điện thoại: tìm kiếm, thông báo và menu tiện ích rõ ràng; desktop giữ trực tiếp nút giao diện, ngôn ngữ và âm thanh.'),
            $text('Cải thiện tiêu đề dài trên mobile chỉ chạy khi thực sự tràn, tôn trọng giảm chuyển động và vẫn giữ tên đầy đủ cho trợ năng.'),
            $text('Nâng popup tạo Sản phẩm: Type và Unit gõ-lọc/chọn bằng bàn phím, tạo nhanh Category/Unit trong dialog top-layer, giữ bản nháp và focus an toàn khi lỗi hoặc đóng dialog.'),
        ],
        '1.12.65' => [
            $text('Tối ưu tiêu đề trang trên điện thoại: thanh đầu trang giữ một hàng, tiêu đề dài chạy chậm chỉ khi thực sự bị tràn và vẫn giữ nguyên tên đầy đủ cho trợ năng.'),
            $text('Tôn trọng giảm chuyển động, dừng tiêu đề khi rê chuột hoặc lấy focus; giữ tìm kiếm, thông báo và menu tiện ích thao tác rõ ràng trên màn hình hẹp, không thay đổi desktop.'),
        ],
        '1.12.64' => [
            $text('Sửa vị trí nút mở Chat nội bộ trên điện thoại: bỏ các khoảng cách cứng cũ để dùng vùng chừa đáy được đo theo thanh điều hướng, tránh che thao tác khi màn hình thay đổi.'),
            $text('Giữ riêng lớp hiển thị của Trợ lý vận hành và không thay đổi bố cục Chat nội bộ trên desktop.'),
        ],
        '1.12.63' => [
            $text('Bổ sung quản lý khu tồn và định đoạt serial sau hậu kiểm; serial đã tiêu hủy, thanh lý hoặc trả nhà cung cấp không còn được bán, đồng thời lưu lịch sử xử lý an toàn.'),
            $text('Bổ sung tài sản khách hàng cho bảo hành/dịch vụ, tra cứu theo mã chuẩn và nhãn QR/barcode; giữ quyền riêng tư và phạm vi truy cập theo vai trò.'),
            $text('Mở rộng tìm kiếm toàn cục theo mã phiếu, chuẩn hóa hiển thị Việt/Anh và cho phép Trợ lý vận hành bắt đầu phiên mới mà chỉ xóa ngữ cảnh Trợ lý.'),
            $text('Sửa migration idempotent cho hosting để nhận đủ trạng thái serial và sự kiện kho hậu kiểm; cải thiện thông báo quét mã trên thiết bị di động.'),
        ],
        '1.12.62' => [
            $text('Sửa lỗi 500 khi Xóa toàn bộ dữ liệu trên MySQL bằng thứ tự xóa con trước cha theo khóa ngoại; xóa bảng giữ số lượng trả hàng trước document_items và không tắt ràng buộc khóa ngoại toàn cục.'),
            $text('Mở rộng phạm vi dọn sạch tới xác nhận trả hàng, kế toán, hậu kiểm/kết thúc serial, giữ chỗ và xử lý kho, Trợ lý vận hành, chat nội bộ, quyền người dùng, cache, hàng đợi và cấu hình VAT; các bảng không tồn tại trên hosting cũ được bỏ qua an toàn.'),
            $text('Chỉ giữ lại tài khoản Super Admin đang thao tác, phiên đăng nhập hiện tại và lịch sử migration; tái tạo chính xác kho mặc định, ba khu tồn kho, thiết lập hệ thống, mẫu phiếu, phương thức giao hàng và tài khoản kế toán nền.'),
            $text('Ghi đúng một bản audit tổng hợp cho mỗi trạng thái sau reset, hỗ trợ chạy lại reset nhiều lần mà không trùng dữ liệu bootstrap và vẫn đăng nhập, mở Dashboard cùng trang Thông tin hệ thống bình thường.'),
        ],
        '1.12.61' => [
            $text('Khôi phục Dashboard sau khi nâng cấp không đầy đủ lên 1.12.60: đồng bộ controller, dịch vụ doanh thu và giao diện; tự bỏ qua phần bù trừ hàng trả khi lược đồ thương mại chưa sẵn sàng để người dùng vẫn đăng nhập và truy cập hệ thống.'),
            $text('Bổ sung đầy đủ dependency runtime còn thiếu cho chứng từ, đối tác và kế toán: thống kê chỉ tính phiếu bán đã hoàn tất xuất kho, doanh thu trừ đúng hàng khách trả đã được kho xác nhận và các thao tác chứng từ tuân thủ quyền cùng trạng thái xử lý kho.'),
            $text('Thêm migration sửa chữa idempotent cho hosting đã áp dụng dở patch 1.12.60: phục hồi bảng Trợ lý vận hành, cột xác nhận thương mại, bảng xử lý kết thúc serial, khóa ngoại, chỉ mục và các giá trị trạng thái cần thiết mà không xóa dữ liệu nghiệp vụ.'),
            $text('Giữ quy trình cứu hộ thủ công tối thiểu chỉ để mở lại Dashboard, sau đó cho phép áp dụng patch chuẩn 1.12.60 → 1.12.61 qua trình cập nhật trong ứng dụng để hoàn tất migration và đồng bộ toàn bộ mã nguồn liên quan.'),
        ],
        '1.12.60' => [
            $text('Bổ sung Trợ lý vận hành theo ngữ cảnh và quyền hiệu lực: hướng dẫn từng bước cho thiết lập, tồn kho, bán hàng và bảo hành; phiên đang làm được lưu an toàn, khôi phục đúng tab và không tự thực hiện thao tác ghi dữ liệu.'),
            $text('Cho phép đổi nhanh ngôn ngữ English/Tiếng Việt tại thanh tiêu đề theo từng phiên đăng nhập, giữ nguyên đường dẫn, tham số lọc và tab đang mở; đồng thời đồng bộ nhãn báo cáo, workspace và giao diện liên quan.'),
            $text('Hoàn thiện hậu kiểm hàng khách trả theo serial: hàng trả vào khu cách ly, chỉ ghi nhận tác động thương mại sau khi kho xác nhận, hàng lỗi có trạng thái kết thúc và lịch sử xử lý truy vết được.'),
            $text('Cải thiện biểu mẫu sản phẩm và chứng từ: Danh mục và Đơn vị dùng ô tìm kiếm gợi ý có hỗ trợ bàn phím, thêm nhanh bằng popup gọn, giữ dữ liệu đang nhập khi đóng popup và kiểm tra quyền thao tác.'),
            $text('Tăng khả năng phục hồi bảo trì hệ thống: dọn dữ liệu phiên Trợ lý cùng các bảng phụ thuộc theo thứ tự an toàn, phát hiện lược đồ thiếu trước khi chạy và trả lỗi rõ ràng thay vì làm dở thao tác.'),
        ],
        '1.12.59' => [
            $text('Bổ sung khu vực và trạng thái xử lý theo từng serial: hàng hoàn được cách ly để hậu kiểm, hàng đạt mới trở lại khu có thể bán, hàng lỗi được quản lý riêng và mọi chuyển trạng thái đều có lịch sử kiểm toán.'),
            $text('Siết điều kiện xuất bán và trả hàng theo serial, bảo đảm chỉ hàng thuộc kho cửa hàng, đúng khu có thể bán, còn hiệu lực và không bị giữ chỗ mới được xuất; tài sản khách gửi bảo hành không phát sinh tồn kho hoặc luân chuyển hàng hóa.'),
            $text('Chuẩn hóa tài sản khách hàng cho bảo hành và sửa chữa bằng mã quản lý INT-*, hỗ trợ serial hãng làm bí danh không trùng, tra cứu, in nhãn mã vạch/QR và giới hạn dữ liệu theo quyền truy cập.'),
            $text('Bổ sung backfill tài sản bảo hành và migration chữa chế độ quyền cũ: tài khoản khớp chính xác preset lịch sử được nhận quyền mặc định hiện hành, trong khi quyền tùy chỉnh thực sự, vai trò và trạng thái tài khoản vẫn được giữ nguyên.'),
        ],
        '1.12.58' => [
            $text('Sửa bộ lọc ngày trên Bảng điều khiển: giá trị hiển thị theo định dạng dd/mm/yyyy và luôn đồng bộ với giá trị ngày gốc của trình duyệt.'),
            $text('Mở rộng vùng chạm native của ô lịch phủ toàn bộ khung điều khiển, giữ biểu tượng SVG không chặn thao tác và cân đối bố cục ở màn hình dọc, ngang trên thiết bị di động.'),
        ],
        '1.12.57' => [
            $text('Chuẩn hóa bộ chọn ngày dùng chung trên Kế toán, Bảng điều khiển, Thiết bị, Báo cáo, metadata serial, báo cáo thuế, chứng từ, tồn kho, trả hàng và bảo hành; vùng nhấn native 44 × 44 px mở lịch trực tiếp, biểu tượng SVG không chặn thao tác và hiển thị rõ ở giao diện sáng hoặc tối.'),
            $text('Bổ sung kiểm tra ngày từ/đến bằng tiếng Việt cho bộ lọc tồn kho và trả hàng, giữ hợp đồng ngày động cho bảo hành theo serial trên chứng từ, đồng thời điều chỉnh thao tác bảo hành trên mobile để không bị nút chat che khuất.'),
        ],
        '1.12.56' => [
            $text('Chuẩn hóa bộ chọn ngày trên bộ lọc phiếu Mua, Bán và biểu mẫu phiếu Mua, Bán, Báo giá: vùng nhấn 44 × 44 px thuộc trực tiếp về điều khiển ngày gốc của trình duyệt nên popup được neo đúng vào ô nhập và nằm trong vùng nhìn thấy.'),
            $text('Loại bỏ nút trung gian và cách gọi showPicker; biểu tượng lịch SVG chỉ dùng để hiển thị, không chặn thao tác chạm, đồng thời giữ tương phản rõ trên giao diện sáng và tối.'),
        ],
        '1.12.55' => [
            $text('Sửa danh sách chọn khách hàng hoặc nhà cung cấp trên biểu mẫu chứng từ: ở thiết bị di động danh sách nằm trong luồng nội dung nên không bị cắt hoặc che biểu mẫu, trong khi giao diện desktop vẫn giữ kiểu nổi để thao tác nhanh.'),
            $text('Thay nút lịch bằng biểu tượng SVG tương phản rõ trên giao diện sáng và tối, có nhãn hỗ trợ truy cập và mở bộ chọn ngày gốc của trình duyệt khi người dùng nhấn.'),
        ],
        '1.12.54' => [
            $text('Sửa bố cục biểu mẫu chứng từ trên thiết bị di động: các trường được xếp thành một cột đúng thứ tự, kích thước điều khiển tối thiểu 16px để iOS không tự phóng to khi nhập liệu.'),
            $text('Ổn định ô chọn khách hàng trên mobile theo vùng nhìn thấy của visualViewport: danh sách gợi ý không che toàn bộ biểu mẫu, vẫn cuộn tới các trường phía dưới, hỗ trợ Escape, trạng thái ARIA và giữ đúng tiêu điểm khi bàn phím ảo thay đổi kích thước màn hình.'),
        ],
        '1.12.53' => [
            $text('Sửa phân trang PDF phiếu mua, phiếu bán và báo giá khi một mặt hàng có danh sách serial dài: chia serial thành các dòng tiếp nối có thể sang trang, không tạo trang trắng hoặc dồn toàn bộ mặt hàng sang trang sau; số lượng, đơn giá và thành tiền chỉ hiển thị một lần và tổng tiền giữ nguyên chính xác.'),
        ],
        '1.12.52' => [
            $text('Chuẩn hóa toàn bộ cơ chế tài khoản và phân quyền theo sáu nhóm nghiệp vụ; tài khoản mới nhận đúng quyền mặc định, tài khoản cũ và bộ quyền tùy chỉnh rỗng được giữ nguyên an toàn qua migration nâng cấp.'),
            $text('Bảo vệ workspace sau khi quyền thay đổi: URL cũ không làm người dùng mắc kẹt tại trang 403, menu và thao tác trái quyền được ẩn, đăng xuất và điều hướng dự phòng vẫn luôn khả dụng.'),
            $text('Lọc nội dung Hướng dẫn sử dụng theo quyền hiệu lực của từng tài khoản; Super Admin xem đầy đủ, các nhóm Kinh doanh, Thủ kho, Kế toán, Bảo hành và bộ quyền tùy chỉnh chỉ thấy đúng chương và bước được phép.'),
            $text('Chuẩn hóa thao tác trên phiếu mua, bán và báo giá: phiếu thường hoặc đang chờ/trả lại vẫn cho phép sửa, xóa đúng quyền; phiếu đã xuất kho chỉ còn thao tác xem, in và PDF để không làm sai lệch tồn kho hoặc serial.'),
            $text('Ổn định footer chung của PDF mua vào, bán ra và báo giá với nội dung ngắn hoặc nhiều dòng; giữ khoảng cách, chữ ký và chân trang A4 không chồng lấn hoặc bị cắt.'),
            $text('Hiển thị rõ nhãn Hàng cũ/Hàng mới trong Tồn kho và các luồng liên quan, đồng thời bổ sung kiểm thử hồi quy cho phân quyền, chứng từ, PDF và giao diện tồn kho.'),
        ],
        '1.12.51' => [
            $text('Hoàn thiện quy trình bán và chờ kho xuất ngay trên phiếu bán: thủ kho nhận xử lý, chọn đúng serial còn tồn theo tình trạng hàng, thay thế lựa chọn nguyên tử, hủy phiếu riêng biệt và xác nhận xuất kho an toàn.'),
            $text('Chuẩn hóa Dashboard theo quyền và bổ sung bộ lọc nhanh tuần này, tháng này; các nhóm chức năng rỗng hoặc không được cấp quyền được ẩn đồng nhất trên desktop và mobile.'),
            $text('Khắc phục tình trạng tài khoản bị mắc kẹt tại trang 403 sau khi quyền thay đổi: URL cũ trên trình duyệt được chuyển về trang hợp lệ kèm cảnh báo, trong khi API và thao tác ghi trái quyền vẫn bị chặn.'),
        ],
        '1.12.50' => [
            $text('Khôi phục đầy đủ quyền mặc định cho tài khoản Thủ kho chưa được tùy chỉnh, khắc phục lỗi 403 ngay sau đăng nhập và giữ nguyên các bộ quyền đã được Super Admin điều chỉnh riêng.'),
            $text('Giới hạn kết quả tìm kiếm serial, nút quản lý kho và chuyển kho theo đúng quyền truy cập; nhân viên kinh doanh chỉ xem doanh thu bán hàng của chính mình theo từng đối tác.'),
        ],
        '1.12.49' => [
            $text('Cố định footer tại chân trang A4 trên phiếu mua vào, bán ra và báo giá; không còn bị kéo lên sát khu vực chữ ký khi nội dung phiếu ngắn.'),
        ],
        '1.12.48' => [
            $text('B&#7893; sung cho nh&#243;m Th&#7911; kho quy&#7873;n xem, t&#7841;o v&#224; s&#7917;a Lo&#7841;i s&#7843;n ph&#7849;m, &#272;&#417;n v&#7883; t&#237;nh/h&#7879; s&#7889; serial v&#224; Th&#7901;i gian b&#7843;o h&#224;nh; kh&#244;ng c&#7845;p quy&#7873;n x&#243;a.'),
            $text('B&#7893; sung cho Th&#7911; kho quy&#7873;n Import s&#7843;n ph&#7849;m, Nh&#7853;p t&#7891;n kho v&#224; C&#244;ng c&#7909; t&#7841;o Serial / QR / Barcode.'),
            $text('T&#225;ch quy&#7873;n Nh&#7853;p t&#7891;n kho v&#224; T&#7841;o Serial kh&#7887;i quy&#7873;n T&#7841;o s&#7843;n ph&#7849;m, gi&#250;p Th&#7911; kho d&#249;ng &#273;&#250;ng c&#244;ng c&#7909; nghi&#7879;p v&#7909; m&#224; kh&#244;ng th&#7875; t&#7921; t&#7841;o s&#7843;n ph&#7849;m m&#7899;i.'),
            $text('L&#224;m n&#7893;i b&#7853;t t&#224;i kho&#7843;n c&#243; b&#7897; quy&#7873;n t&#249;y ch&#7881;nh b&#7857;ng ch&#7919; m&#224;u, in nghi&#234;ng trong danh s&#225;ch t&#224;i kho&#7843;n.'),
        ],
        '1.12.47' => [
            $text('Gi&#7899;i h&#7841;n t&#224;i kho&#7843;n Kinh doanh trong m&#7909;c T&#7891;n kho: ch&#7881; hi&#7875;n th&#7883; s&#7843;n ph&#7849;m v&#224; serial c&#242;n kh&#7843; d&#7909;ng, kh&#244;ng hi&#7875;n th&#7883; h&#224;ng &#273;&#227; b&#225;n, gi&#225; tr&#7883; t&#7891;n, gi&#225; v&#7889;n ho&#7863;c l&#7883;ch s&#7917; nh&#7853;p xu&#7845;t.'),
            $text('Ch&#7863;n truy c&#7853;p tr&#7921;c ti&#7871;p c&#7911;a t&#224;i kho&#7843;n Kinh doanh t&#7899;i chi ti&#7871;t s&#7843;n ph&#7849;m, chi ti&#7871;t serial v&#224; B&#225;o c&#225;o t&#7891;n kho &#273;&#7875; kh&#244;ng l&#7897; m&#227; phi&#7871;u, &#273;&#7889;i t&#225;c, gi&#225; v&#7889;n ho&#7863;c ng&#432;&#7901;i thao t&#225;c.'),
            $text('L&#7885;c t&#236;m ki&#7871;m to&#224;n h&#7879; th&#7889;ng theo quy&#7873;n Kinh doanh, kh&#244;ng tr&#7843; v&#7873; serial &#273;&#227; xu&#7845;t ho&#7863;c s&#7843;n ph&#7849;m kh&#244;ng c&#242;n t&#7891;n.'),
        ],
        '1.12.46' => [
            $text('B&#7893; sung quy&#7873;n xem v&#224; in phi&#7871;u Mua v&#224;o cho nh&#243;m Th&#7911; kho, kh&#244;ng c&#7845;p quy&#7873;n t&#7841;o, s&#7917;a ho&#7863;c x&#243;a d&#7919; li&#7879;u mua h&#224;ng.'),
            $text('Kh&#243;a c&#7913;ng to&#224;n b&#7897; tr&#432;&#7901;ng th&#432;&#417;ng m&#7841;i tr&#234;n phi&#7871;u B&#225;n v&#224; ch&#7901; kho xu&#7845;t; Th&#7911; kho ch&#7881; &#273;&#432;&#7907;c thao t&#225;c serial v&#224; quy tr&#236;nh xu&#7845;t kho, k&#7875; c&#7843; khi t&#224;i kho&#7843;n b&#7883; c&#7845;p nh&#7847;m quy&#7873;n s&#7917;a phi&#7871;u.'),
            $text('S&#7917;a l&#7895;i t&#7843;i d&#7919; li&#7879;u s&#7843;n ph&#7849;m l&#224;m gi&#225;n &#273;o&#7841;n kh&#243;a giao di&#7879;n v&#224; lo&#7841;i b&#7887; chu&#7895;i popup kh&#244;ng c&#243; quy&#7873;n khi Th&#7911; kho m&#7903; phi&#7871;u.'),
        ],
        '1.12.45' => [
            $text('Siết phân quyền theo chủ sở hữu: tài khoản Kinh doanh chỉ được xem, sửa, in và thao tác trên phiếu bán hoặc báo giá do chính mình phụ trách.'),
            $text('Chặn các đường truy cập gián tiếp qua URL, API lựa chọn serial, giữ serial theo tab và phiếu khách trả hàng; Admin và Super Admin vẫn quản lý toàn bộ phiếu.'),
            $text('Giới hạn thống kê bán hàng trên Bảng điều khiển theo đúng nhân viên đang đăng nhập, không làm lộ doanh số hoặc giao dịch của nhân viên khác.'),
        ],
        '1.12.44' => [
            $text('Đổi nhãn “Bảo hành cửa hàng” thành “Thời gian bảo hành” tại menu Sản phẩm, biểu mẫu chứng từ và cấu hình phân quyền để thể hiện đúng ý nghĩa nghiệp vụ.'),
            $text('Đồng bộ nhãn tiếng Anh tương ứng thành “Warranty period” và “Warranty periods”.'),
        ],
        '1.12.43' => [
            $text('Chuẩn hóa sáu nhóm tài khoản gồm Super Admin, Admin, Thủ kho, Kế toán, Kinh doanh và Bảo hành; loại bỏ lựa chọn nhóm Nhân viên và Kỹ thuật viên khỏi biểu mẫu tài khoản.'),
            $text('Bổ sung bộ quyền mặc định riêng cho Thủ kho và Kinh doanh, trong đó Thủ kho được xử lý xuất kho nhưng không được sửa dữ liệu thương mại, còn Kinh doanh được lập và sửa phiếu bán, báo giá nhưng không có quyền phá hủy dữ liệu.'),
            $text('Đồng bộ nhãn nhóm tài khoản song ngữ và giữ khả năng tùy chỉnh thêm hoặc bớt từng quyền bởi Super Admin.'),
        ],
        '1.12.42' => [
            $text('Tích hợp toàn bộ thao tác nhận phiếu, quét serial, xác nhận xuất và trả lại kinh doanh vào chính form Sửa phiếu bán; loại bỏ menu và màn hình Đơn chờ kho xuất riêng biệt.'),
            $text('Khóa cứng dữ liệu thương mại đối với tài khoản chỉ có quyền kho, chỉ mở quét serial sau khi người dùng nhận xử lý phiếu; yêu cầu quyền kho không cho phép gửi yêu cầu sửa phiếu thương mại.'),
            $text('Bảo đảm Super Admin luôn có đầy đủ quyền kể cả khi tài khoản đã tùy chỉnh quyền, sửa vòng đời serial kho đã giải phóng và chuẩn hóa mỗi tùy chọn bật/tắt trên một hàng riêng.'),
        ],
        '1.12.41' => [
            $text('Chuy&#7875;n quy tr&#236;nh b&#225;n v&#224; ch&#7901; kho xu&#7845;t th&#224;nh t&#249;y ch&#7885;n b&#7853;t/t&#7855;t c&#7845;p h&#7879; th&#7889;ng; khi t&#7855;t, phi&#7871;u b&#225;n tr&#7921;c ti&#7871;p &#7849;n to&#224;n b&#7897; tr&#432;&#7901;ng n&#7897;i b&#7897; kh&#244;ng c&#7847;n thi&#7871;t.'),
            $text('H&#7907;p nh&#7845;t ti&#7871;n &#273;&#7897; v&#224; thao t&#225;c kho v&#224;o trang xem phi&#7871;u b&#225;n, lo&#7841;i b&#7887; trang chi ti&#7871;t r&#7901;i; nh&#226;n vi&#234;n c&#243; quy&#7873;n kho c&#243; th&#7875; &#273;i&#7873;n serial ngay tr&#234;n phi&#7871;u.'),
            $text('Kh&#243;a d&#7919; li&#7879;u th&#432;&#417;ng m&#7841;i &#273;&#7889;i v&#7899;i t&#224;i kho&#7843;n ch&#7881; c&#243; quy&#7873;n kho, ch&#7863;n t&#7855;t quy tr&#236;nh khi c&#242;n phi&#7871;u &#273;ang x&#7917; l&#253; v&#224; chu&#7849;n h&#243;a UI V2 responsive cho ti&#7871;n &#273;&#7897;, serial v&#224; n&#250;t thao t&#225;c.'),
        ],
        '1.12.40' => [
            $text('&#272;&#7893;i t&#234;n hai quy tr&#236;nh b&#225;n h&#224;ng th&#224;nh B&#225;n v&#224; tr&#7921;c ti&#7871;p xu&#7845;t kho, B&#225;n v&#224; ch&#7901; kho xu&#7845;t &#273;&#7875; ph&#249; h&#7907;p ng&#7919; c&#7843;nh nghi&#7879;p v&#7909;.'),
            $text('Hi&#7875;n th&#7883; t&#7891;n c&#243; th&#7875; ph&#226;n b&#7893; theo s&#7843;n ph&#7849;m, kho v&#224; t&#236;nh tr&#7841;ng h&#224;ng ngay tr&#234;n phi&#7871;u b&#225;n; t&#7921; c&#7843;nh b&#225;o tr&#432;&#7899;c khi l&#432;u sau khi tr&#7915; c&#225;c phi&#7871;u kho &#273;ang ch&#7901;, &#273;&#7891;ng th&#7901;i v&#7851;n gi&#7919; kh&#243;a giao d&#7883;ch ph&#237;a m&#225;y ch&#7911;.'),
            $text('Chu&#7849;n h&#243;a danh s&#225;ch v&#224; trang so&#7841;n h&#224;ng theo UI V2 tr&#234;n m&#225;y t&#237;nh, mobile; l&#224;m r&#245; s&#7843;n ph&#7849;m, t&#236;nh tr&#7841;ng, s&#7889; l&#432;&#7907;ng, ti&#7871;n &#273;&#7897; serial v&#224; lo&#7841;i b&#7887; kh&#243;a d&#7883;ch th&#244; tr&#234;n n&#250;t thao t&#225;c.'),
        ],
        '1.12.39' => [
            $text('Chuyển lựa chọn quy trình xuất hàng khi bán thành cấu hình chung của hệ thống: cửa hàng nhỏ có thể xuất ngay tại điểm bán, còn doanh nghiệp có thể chuyển phiếu sang kho để soạn hàng và quét serial thực tế.'),
            $text('Không cho phép thay đổi quy trình xuất hàng trên từng phiếu; phiếu bán mới luôn tuân theo cấu hình hệ thống, còn phiếu cũ giữ nguyên quy trình đã lưu để bảo toàn lịch sử.'),
            $text('Hiển thị rõ tình trạng hàng mới hoặc hàng cũ mà kinh doanh yêu cầu và chỉ cho kho xác nhận serial có đúng tình trạng tương ứng.'),
        ],
        '1.12.38' => [
            $text('Bổ sung hai quy trình bán hàng: xuất serial trực tiếp tại điểm bán hoặc chuyển phiếu sang kho để nhận, soạn hàng, quét serial thực tế và xác nhận xuất kho.'),
            $text('Giữ tồn kho và serial an toàn khi nhiều nhân viên cùng thao tác; hiển thị trạng thái xử lý nội bộ riêng với trạng thái thanh toán, đồng thời bổ sung chữ ký Thủ kho trên phiếu khách hàng sau khi kho hoàn tất xuất hàng.'),
            $text('Chuẩn hóa trang Đơn chờ kho xuất theo UI V2 trên máy tính và mobile, hỗ trợ quét liên tiếp bằng camera và lưu lịch sử serial mà không khóa nhầm serial sau nghiệp vụ hoàn trả.'),
        ],
        '1.12.37' => [
            $text('Bổ sung nhãn Báo cáo song ngữ cho thanh danh mục của Trung tâm báo cáo, không còn hiển thị khóa dịch thô trên giao diện.'),
            $text('Chuẩn hóa cỡ chữ trường nhập, trường ngày và danh sách chọn trên màn hình mobile để Safari không tự phóng to, áp dụng nhất quán cho toàn hệ thống UI V2.'),
        ],
        '1.12.36' => [
            $text('Chuẩn hóa Trung tâm báo cáo theo component UI V2 dùng chung: tiêu đề, nhóm thao tác, bộ lọc, trường nhập, panel và danh sách responsive.'),
            $text('Giữ nguyên toàn bộ nghiệp vụ Báo cáo tồn kho, Thu chi và Bảo hành; bổ sung kiểm thử contract để các thay đổi sau không quay lại bố cục giao diện cũ.'),
        ],
        '1.12.35' => [
            $text('Ẩn hoàn toàn nút quét QR/barcode bằng camera trên giao diện máy tính tại Nhập tồn kho và Tra cứu bảo hành; chỉ hiển thị lại trên thiết bị mobile.'),
            $text('Khóa selector camera theo từng module để không bị quy tắc nút của UI V2 ghi đè và làm xuất hiện ô trống gây lệch bố cục.'),
        ],
        '1.12.34' => [
            $text('Hoàn thiện chuyển đổi UI V2 cho biểu mẫu Sản phẩm, Nhập sản phẩm, Nhập tồn kho và dữ liệu danh mục; chuẩn hóa bố cục, nút thao tác và cỡ chữ trên mobile.'),
            $text('Đưa CSS responsive của danh sách Sản phẩm, dữ liệu danh mục và Tồn kho về stylesheet dùng chung; bổ sung kiểm thử contract để ngăn giao diện mới quay lại CSS nhúng riêng lẻ.'),
            $text('Cho phép mọi phiếu mua, bán và báo giá tự mở rộng khi nội dung dài, tránh cắt bảng hoặc chữ ký; footer của phiếu ngắn vẫn được giữ ở cuối trang.'),
            $text('Bổ sung stylesheet UI V2 cho trang chi tiết serial trong Tồn kho và tăng khả năng chống zoom tự động của trường nhập trên Safari iPhone.'),
        ],
        '1.12.33' => [
            $text('S&#7917;a menu Thao t&#225;c tr&#234;n danh s&#225;ch phi&#7871;u mua, b&#225;n v&#224; b&#225;o gi&#225;: ch&#7881; m&#7903; m&#7897;t menu t&#7841;i m&#7897;t th&#7901;i &#273;i&#7875;m, kh&#244;ng c&#242;n ch&#7891;ng n&#250;t ho&#7863;c c&#7855;t menu &#7903; d&#242;ng cu&#7889;i.'),
            $text('Kh&#244;i ph&#7909;c footer phi&#7871;u in/PDF v&#7873; cu&#7889;i trang khi c&#243; &#273;i&#7873;u kho&#7843;n ho&#7863;c th&#244;ng tin ph&#7909;, &#273;&#7891;ng th&#7901;i v&#7851;n cho ph&#233;p n&#7897;i dung d&#224;i ch&#7843;y sang trang ti&#7871;p theo.'),
        ],
        '1.12.32' => [
            $text('Chuẩn hóa 17 màn hình còn dùng giao diện cũ sang UI V2, bao gồm sản phẩm, đối tác, kho, chứng từ, tài khoản, nhật ký và nội dung hệ thống.'),
            $text('Bổ sung bộ component V2 dùng chung cho tiêu đề trang, panel, bộ lọc, trường nhập, nhóm thao tác, danh sách responsive, trạng thái rỗng và phân trang.'),
            $text('Đưa CSS mobile riêng của Nhập tồn kho, danh sách phiếu và nhật ký đăng nhập về stylesheet dùng chung; khóa contract bằng kiểm thử để chức năng mới tiếp tục tuân theo UI V2.'),
        ],
        '1.12.31' => [
            $text('Sửa lỗi phiên đăng nhập lần đầu bị nhận nhầm là thiết bị khác do Laravel đổi session ID sau khi xác thực; giữ nguyên cơ chế khóa một phiên và luồng phê duyệt đăng nhập an toàn.'),
            $text('Đưa Kế toán, Báo cáo thu chi, Báo cáo VAT nội bộ và Danh sách VAT về cùng contract UI V2; chuẩn hóa bộ lọc, nút thao tác và bảng dạng thẻ trên mobile.'),
            $text('Khống chế kích thước trường ngày, giờ dùng chung trong UI V2 để không tràn khung trên Safari iPhone và giữ nút lọc đúng tỷ lệ.'),
        ],
        '1.12.30' => [
            $text('&#7848;n B&#225;o c&#225;o thu chi kh&#7887;i Trung t&#226;m b&#225;o c&#225;o v&#224; ch&#7863;n truy c&#7853;p tr&#7921;c ti&#7871;p khi ch&#7913;c n&#259;ng K&#7871; to&#225;n n&#7897;i b&#7897; ch&#432;a &#273;&#432;&#7907;c b&#7853;t.'),
            $text('Cho ph&#233;p nh&#7845;n v&#224;o t&#7915;ng lo&#7841;i s&#7843;n ph&#7849;m trong t&#7893;ng t&#7891;n kho &#273;&#7875; l&#7885;c chi ti&#7871;t theo &#273;&#250;ng lo&#7841;i v&#224; to&#224;n b&#7897; danh m&#7909;c con.'),
            $text('B&#7893; sung t&#249;y ch&#7885;n hi&#7875;n th&#7883; 10, 20, 50 ho&#7863;c 100 s&#7843;n ph&#7849;m v&#224; ph&#226;n trang cho ph&#7847;n Chi ti&#7871;t t&#7891;n kho; b&#7843;n in/PDF v&#7851;n gi&#7919; &#273;&#7847;y &#273;&#7911; d&#7919; li&#7879;u.'),
        ],
        '1.12.29' => [
            $text('Ẩn nút quét QR/barcode bằng camera và các tùy chọn quét liên quan trên giao diện máy tính; chỉ hiển thị công cụ quét trong khung nhập serial trên thiết bị di động.'),
        ],
        '1.12.28' => [
            $text('Giới hạn số lượng mỗi dòng tối đa 200 và đơn giá tối đa 999.999.999đ trên phiếu mua, bán và báo giá; cảnh báo ngay khi nhập và không để tổng tiền sai làm tràn giao diện.'),
            $text('Đổi nhãn tiếng Anh khi tạo phiếu mới thành Create New, thu gọn vùng chọn serial trên phiếu trả hàng và giữ serial dài hiển thị rõ ràng.'),
            $text('Cho phép nhấn vào thẻ tổng tồn kho theo loại sản phẩm để lọc danh sách theo đúng loại đã chọn, đồng thời giữ các bộ lọc liên quan.'),
        ],
        '1.12.27' => [
            $text('Si&#7871;t an to&#224;n phi&#234;n &#273;&#259;ng nh&#7853;p nhi&#7873;u thi&#7871;t b&#7883;: m&#7885;i session kh&#225;c nhau &#273;&#7873;u ph&#7843;i qua c&#7843;nh b&#225;o, kh&#243;a giao d&#7883;ch khi nh&#7853;n phi&#234;n v&#224; v&#244; hi&#7879;u remember cookie c&#361; sau khi chuy&#7875;n quy&#7873;n &#273;&#259;ng nh&#7853;p.'),
            $text('B&#7855;t bu&#7897;c URL HTTPS chu&#7849;n tr&#234;n hosting, th&#234;m HSTS, ng&#259;n gi&#7843; m&#7841;o proxy/host v&#224; s&#7917;a Safari iPhone t&#7921; ph&#243;ng to khi focus khung nh&#7853;p li&#7879;u.'),
        ],
        '1.12.26' => [
            $text('B&#7893; sung nghi&#7879;p v&#7909; ghi nh&#7853;n ho&#224;n ti&#7873;n sau tr&#7843; h&#224;ng: nh&#224; cung c&#7845;p ho&#224;n ti&#7873;n &#273;&#432;&#7907;c ghi l&#224; phi&#7871;u thu, ho&#224;n ti&#7873;n cho kh&#225;ch &#273;&#432;&#7907;c ghi l&#224; phi&#7871;u chi, k&#232;m qu&#7929;, ng&#224;y, tham chi&#7871;u, ghi ch&#250; v&#224; nh&#7853;t k&#253; thao t&#225;c.'),
            $text('Hi&#7875;n th&#7883; r&#245; tr&#7841;ng th&#225;i ch&#432;a ho&#224;n/&#273;&#227; ho&#224;n ti&#7873;n tr&#234;n phi&#7871;u tr&#7843; h&#224;ng v&#224; m&#7909;c K&#7871; to&#225;n; trang Th&#244;ng tin h&#7879; th&#7889;ng nay hi&#7875;n th&#7883; changelog c&#7911;a 6 phi&#234;n b&#7843;n g&#7847;n nh&#7845;t.'),
        ],
        '1.12.25' => [
            $text('Chỉ hiển thị nút Xem phiếu trả hàng trên phiếu mua hoặc bán đã có chứng từ trả hàng được ghi nhận.'),
            $text('Rút gọn tiêu đề Thống kê đơn bán và bổ sung bộ lọc danh sách phiếu theo từng người bán.'),
        ],
        '1.12.24' => [
            $text('Liên kết an toàn phiếu khách trả với hồ sơ bảo hành, chặn nhập kho hai lần và tự hòa giải dữ liệu cũ khi toàn bộ serial khớp duy nhất.'),
            $text('Bổ sung trạng thái trả hàng, lịch sử và số lượng đã trả trên phiếu mua/bán, trang quản lý phiếu trả riêng và thông báo rõ nguyên nhân không đủ điều kiện.'),
            $text('Tích hợp trả hàng với kế toán: giảm công nợ trước, theo dõi khoản cần hoàn hoặc thu lại, ghi bút toán đúng chiều và tạo bút toán đối ứng khi hủy.'),
            $text('Hoàn thiện giao diện UI v2 và thông tin nguồn mua; chặn trả nhà cung cấp hoặc sửa metadata khi serial đang trong hồ sơ bảo hành/sửa dịch vụ.'),
        ],
        '1.12.23' => [
            $text('B&#7893; sung quy tr&#236;nh tr&#7843; h&#224;ng nh&#224; cung c&#7845;p v&#224; kh&#225;ch tr&#7843; h&#224;ng theo ch&#7913;ng t&#7915; g&#7889;c, gi&#7919; nguy&#234;n l&#7883;ch s&#7917; serial v&#224; kh&#244;ng c&#7847;n x&#243;a phi&#7871;u mua/b&#225;n.'),
            $text('Kh&#243;a d&#7919; li&#7879;u kho khi ghi nh&#7853;n, h&#7911;y ho&#7863;c &#273;&#7843;o phi&#7871;u tr&#7843; h&#224;ng; ch&#7863;n tr&#7843; tr&#249;ng serial, tr&#7843; v&#432;&#7907;t s&#7889; l&#432;&#7907;ng v&#224; x&#243;a ch&#7913;ng t&#7915; &#273;&#227; li&#234;n k&#7871;t.'),
            $text('Ho&#224;n thi&#7879;n nh&#7853;p t&#7891;n kho theo nhi&#7873;u d&#242;ng ho&#7863;c d&#7845;u ph&#7849;y, t&#7921; &#273;&#7891;ng b&#7897; s&#7889; l&#432;&#7907;ng theo serial v&#224; ki&#7875;m tra tr&#249;ng trong to&#224;n b&#7897; phi&#7871;u.'),
            $text('T&#259;ng &#273;&#7897; tin c&#7853;y c&#7911;a tem barcode khi xem tr&#432;&#7899;c/in v&#224; gi&#7919; nguy&#234;n gi&#225; tr&#7883; serial c&#361; khi &#273;&#7893;i ki&#7875;u tem.'),
            $text('Si&#7871;t qu&#7843;n l&#253; phi&#234;n &#273;&#259;ng nh&#7853;p nhi&#7873;u thi&#7871;t b&#7883; trong khi v&#7851;n duy tr&#236; &#273;&#250;ng t&#249;y ch&#7885;n Ghi nh&#7899; &#273;&#259;ng nh&#7853;p.'),
        ],
        '1.12.22' => [
            $text('Kh&#244;ng cho ph&#233;p phi&#234;n &#273;&#259;ng nh&#7853;p c&#361; ho&#7841;t &#273;&#7897;ng tr&#7903; l&#7841;i sau khi thi&#7871;t b&#7883; &#273;ang gi&#7919; phi&#234;n ch&#237;nh &#273;&#227; &#273;&#259;ng xu&#7845;t.'),
            $text('Kh&#244;i ph&#7909;c &#273;&#250;ng ch&#7913;c n&#259;ng Ghi nh&#7899; &#273;&#259;ng nh&#7853;p: remember cookie h&#7907;p l&#7879; c&#243; th&#7875; nh&#7853;n phi&#234;n m&#7899;i sau khi phi&#234;n c&#361; h&#7871;t h&#7841;n, nh&#432;ng kh&#244;ng ghi &#273;&#232; m&#7897;t phi&#234;n kh&#225;c c&#242;n ho&#7841;t &#273;&#7897;ng.'),
        ],
        '1.12.20' => [
            $text('T&#259;ng k&#237;ch th&#432;&#7899;c tem Barcode L&#7899;n l&#234;n 100 &#215; 40 mm v&#224; in m&#7897;t c&#7897;t tr&#234;n kh&#7893; A4 &#273;&#7875; t&#259;ng &#273;&#7897; r&#7897;ng v&#7841;ch, v&#249;ng tr&#7855;ng v&#224; kh&#7843; n&#259;ng qu&#233;t serial d&#224;i.'),
            $text('Cho barcode s&#7917; d&#7909;ng to&#224;n b&#7897; chi&#7873;u r&#7897;ng h&#7919;u d&#7909;ng c&#7911;a tem v&#224; gi&#7919; t&#7927; l&#7879; vector khi xem tr&#432;&#7899;c ho&#7863;c in, kh&#244;ng co v&#7841;ch theo chi&#7873;u cao c&#7889; &#273;&#7883;nh.'),
            $text('Chu&#7849;n h&#243;a ki&#7875;m th&#7917; theo serial th&#7921;c t&#7871; c&#7911;a batch v&#224; x&#225;c nh&#7853;n &#7843;nh barcode raster &#7903; k&#237;ch th&#432;&#7899;c hi&#7875;n th&#7883; c&#243; th&#7875; gi&#7843;i m&#227; &#273;&#250;ng gi&#225; tr&#7883; g&#7889;c.'),
        ],
        '1.12.19' => [
            $text('T&#7921; &#273;&#7897;ng &#273;&#7891;ng b&#7897; s&#7889; l&#432;&#7907;ng nh&#7853;p t&#7891;n theo s&#7889; serial v&#224; h&#7879; s&#7889; serial c&#7911;a &#273;&#417;n v&#7883;; khi kh&#244;ng nh&#7853;p serial v&#7851;n cho ph&#233;p nh&#7853;p s&#7889; l&#432;&#7907;ng th&#7911; c&#244;ng.'),
            $text('Ph&#225;t hi&#7879;n serial tr&#249;ng trong c&#249;ng d&#242;ng v&#224; to&#224;n b&#7897; phi&#7871;u kh&#244;ng ph&#226;n bi&#7879;t ch&#7919; hoa, ch&#7919; th&#432;&#7901;ng; ch&#7881; chu&#7849;n h&#243;a sau khi k&#7871;t th&#250;c nh&#7853;p &#273;&#7875; kh&#244;ng x&#243;a nh&#7847;m serial &#273;ang g&#245;.'),
            $text('T&#7921; g&#7897;p d&#242;ng nh&#7853;p t&#7891;n tr&#249;ng s&#7843;n ph&#7849;m, kho v&#224; t&#236;nh tr&#7841;ng khi d&#7919; li&#7879;u t&#432;&#417;ng th&#237;ch; ch&#7863;n r&#245; r&#224;ng khi &#273;&#417;n gi&#225;, ghi ch&#250; ho&#7863;c ki&#7875;u nh&#7853;p serial xung &#273;&#7897;t.'),
            $text('Ki&#7875;m tra to&#224;n b&#7897; phi&#7871;u tr&#432;&#7899;c khi ghi kho, y&#234;u c&#7847;u s&#7889; serial kh&#7899;p ch&#237;nh x&#225;c v&#7899;i s&#7889; l&#432;&#7907;ng khi &#273;&#227; nh&#7853;p serial v&#224; rollback an to&#224;n khi c&#243; l&#7895;i.'),
        ],
        '1.12.18' => [
            $text('T&#7889;i &#432;u Code 128 b&#7857;ng c&#225;ch t&#7921; chuy&#7875;n gi&#7919;a b&#7897; m&#227; B/C cho c&#225;c c&#7909;m s&#7889;, gi&#7843;m m&#7853;t &#273;&#7897; v&#7841;ch m&#224; kh&#244;ng thay &#273;&#7893;i gi&#225; tr&#7883; serial &#273;&#227; l&#432;u.' ),
            $text('T&#259;ng v&#249;ng tr&#7855;ng b&#7843;o v&#7879; hai &#273;&#7847;u barcode v&#224; ki&#7875;m tra gi&#7843;i m&#227; v&#242;ng k&#237;n &#273;&#250;ng serial g&#7889;c.' ),
            $text('Cho ph&#233;p in l&#7841;i batch serial c&#361; d&#432;&#7899;i d&#7841;ng QR ho&#7863;c barcode ngay tr&#234;n trang in; thao t&#225;c ch&#7881; thay ki&#7875;u hi&#7875;n th&#7883; v&#224; kh&#244;ng c&#7853;p nh&#7853;t d&#7919; li&#7879;u serial.' ),
        ],
        '1.12.16' => [
            $text('S&#7917;a barcode Code 128 b&#7883; k&#233;o gi&#227;n theo kh&#7893; tem: gi&#7919; nguy&#234;n t&#7927; l&#7879; module, v&#249;ng tr&#7855;ng v&#224; n&#7873;n tr&#7855;ng t&#432;&#417;ng ph&#7843;n khi xem tr&#432;&#7899;c ho&#7863;c in A4.'),
            $text('B&#7893; sung zoom v&#224; l&#7845;y n&#233;t l&#7841;i khi camera &#273;i&#7879;n tho&#7841;i h&#7895; tr&#7907;, k&#232;m h&#432;&#7899;ng d&#7851;n kho&#7843;ng c&#225;ch khi thi&#7871;t b&#7883; kh&#244;ng c&#243; zoom quang h&#7885;c.'),
            $text('Gi&#7919; camera m&#7903; khi qu&#233;t li&#234;n ti&#7871;p nhi&#7873;u serial; m&#227; h&#7907;p l&#7879; hi&#7875;n th&#7883; m&#224;u xanh v&#224; ph&#225;t &#226;m b&#225;o, m&#227; tr&#249;ng ho&#7863;c kh&#244;ng h&#7907;p l&#7879; hi&#7875;n th&#7883; m&#224;u &#273;&#7887; v&#224; kh&#244;ng th&#234;m v&#224;o danh s&#225;ch.'),
        ],
        '1.12.15' => [
            $text('B&#7893; sung b&#7897; quy&#7873;n m&#7863;c &#273;&#7883;nh theo vai tr&#242; Admin, Nh&#226;n vi&#234;n, K&#7871; to&#225;n, K&#7929; thu&#7853;t vi&#234;n v&#224; B&#7843;o h&#224;nh; Super Admin c&#243; th&#7875; t&#249;y ch&#7881;nh ch&#237;nh x&#225;c t&#7915;ng quy&#7873;n cho m&#7895;i t&#224;i kho&#7843;n.'),
            $text('B&#7893; sung popup th&#234;m nhanh s&#7843;n ph&#7849;m ngo&#224;i h&#7879; th&#7889;ng khi ti&#7871;p nh&#7853;n s&#7917;a d&#7883;ch v&#7909;, gi&#7919; &#273;&#250;ng d&#242;ng s&#7843;n ph&#7849;m v&#224; kh&#244;ng t&#7841;o t&#7891;n kho ho&#7863;c serial gi&#7843;.'),
            $text('C&#7843;i thi&#7879;n qu&#233;t QR tr&#234;n CPU v&#224; m&#227; m&#7853;t &#273;&#7897; cao: t&#259;ng &#273;&#7897; ph&#226;n gi&#7843;i camera, lu&#226;n phi&#234;n v&#249;ng qu&#233;t, x&#225;c nh&#7853;n m&#227; hai l&#7847;n v&#224; t&#7921; chuy&#7875;n sang ZXing khi BarcodeDetector kh&#244;ng nh&#7853;n &#273;&#432;&#7907;c m&#227;.'),
        ],
        '1.12.14' => [
            $text('Chuẩn hóa ngày lập phiếu và bộ lọc ngày Mua vào/Bán ra theo định dạng dd/mm/yyyy, tách nút lịch native thành vùng bấm 44 px để không còn tràn ngang trên iPhone.'),
            $text('Thu hẹp vùng nhận diện QR/barcode vào giữa camera, yêu cầu nhận ổn định cùng một mã trước khi áp dụng và phát âm báo ngắn sau mỗi serial được quét thành công.'),
            $text('Sửa chống trùng serial tại Nhập tồn kho: không xóa nội dung đang gõ khi serial mới chỉ tạm thời trùng tiền tố; chỉ chuẩn hóa khi xuống dòng, nhập dấu phẩy, rời ô hoặc lưu phiếu.'),
            $text('Bổ sung nút camera trên mobile tại Nhập tồn kho, tìm kiếm toàn hệ thống và Tra cứu bảo hành; ưu tiên BarcodeDetector và tự dùng bộ giải mã ZXing cục bộ khi trình duyệt không hỗ trợ.'),
        ],
        '1.12.13' => [
            $text('S&#7917;a nh&#7853;p serial th&#7911; c&#244;ng tr&#234;n phi&#7871;u Mua v&#224;o/B&#225;n ra: kh&#244;ng c&#242;n x&#243;a d&#242;ng &#273;ang g&#245; khi n&#7897;i dung t&#7841;m th&#7901;i tr&#249;ng v&#7899;i serial &#7903; d&#242;ng tr&#432;&#7899;c.'),
            $text('Ch&#7881; chu&#7849;n h&#243;a v&#224; lo&#7841;i serial tr&#249;ng sau khi ng&#432;&#7901;i d&#249;ng xu&#7889;ng d&#242;ng, nh&#7853;p d&#7845;u ph&#7849;y, r&#7901;i kh&#7887;i &#244;, b&#7845;m &#193;p d&#7909;ng ho&#7863;c l&#432;u phi&#7871;u; tr&#432;&#7901;ng h&#7907;p 123 r&#7891;i 1234 nay nh&#7853;p &#273;&#432;&#7907;c b&#236;nh th&#432;&#7901;ng.'),
        ],
        '1.12.12' => [
            $text('N&#226;ng ch&#7845;t l&#432;&#7907;ng m&#227; in t&#7915; c&#244;ng c&#7909; Serial/QR/Barcode: QR d&#249;ng v&#249;ng tr&#7855;ng chu&#7849;n 4 module; Barcode chuy&#7875;n sang Code 128B m&#7853;t &#273;&#7897; cao, quiet zone 10X v&#224; SVG vector s&#7855;c n&#233;t.'),
            $text('B&#7893; sung ba k&#237;ch th&#432;&#7899;c tem theo k&#237;ch th&#432;&#7899;c v&#7853;t l&#253;: Nh&#7887; 45 &#215; 20 mm cho RAM/NVMe, V&#7915;a 60 &#215; 30 mm cho SSD/VGA v&#224; L&#7899;n 80 &#215; 40 mm cho ngu&#7891;n/h&#7897;p s&#7843;n ph&#7849;m.'),
            $text('Gi&#7919; k&#237;ch th&#432;&#7899;c tem theo t&#7915;ng l&#244;, cho ph&#233;p &#273;&#7893;i c&#7905; ngay tr&#234;n trang xem tr&#432;&#7899;c v&#224; in &#273;&#250;ng l&#432;&#7899;i 4/3/2 c&#7897;t; serial d&#224;i kh&#244;ng c&#242;n l&#224;m gi&#7843;m chi&#7873;u cao v&#7841;ch.'),
        ],
        '1.12.11' => [
            $text('S&#7917;a b&#7897; l&#7885;c tab lo&#7841;i s&#7843;n ph&#7849;m theo &#273;&#250;ng danh m&#7909;c &#273;&#227; ch&#7885;n v&#224; to&#224;n b&#7897; danh m&#7909;c con; c&#7889; &#273;&#7883;nh thanh &#273;i&#7873;u h&#432;&#7899;ng tr&#234;n c&#225;c ch&#7913;c n&#259;ng v&#224; b&#7843;o v&#7879; k&#7871;t qu&#7843; t&#236;m ki&#7871;m serial d&#224;i tr&#234;n mobile.'),
            $text('Chu&#7849;n h&#243;a b&#7889; c&#7909;c mobile cho Mua v&#224;o, B&#225;n ra, nh&#7853;p ng&#224;y, ch&#7885;n s&#7843;n ph&#7849;m/SKU, n&#250;t t&#7841;o nhanh v&#224; c&#225;c n&#250;t S&#7917;a/X&#243;a; m&#7851;u xem tr&#432;&#7899;c phi&#7871;u gi&#7919; &#273;&#250;ng t&#7927; l&#7879; v&#224; cho ph&#233;p cu&#7897;n ngang khi m&#224;n h&#236;nh h&#7865;p.'),
            $text('C&#259;n l&#7841;i th&#244;ng tin v&#7853;n chuy&#7875;n trong phi&#7871;u b&#7843;o h&#224;nh/s&#7917;a d&#7883;ch v&#7909; v&#224; &#273;&#7893;i nh&#227;n T&#7915; ch&#7889;i x&#7917; l&#253; d&#7883;ch v&#7909; theo &#273;&#250;ng ng&#7919; c&#7843;nh s&#7917;a ch&#7919;a.'),
            $text('Ch&#7889;ng tr&#249;ng serial sau khi ng&#432;&#7901;i d&#249;ng k&#7871;t th&#250;c d&#242;ng ho&#7863;c nh&#7853;p d&#7845;u ph&#7849;y, kh&#244;ng c&#242;n x&#243;a nh&#7847;m serial d&#224;i c&#243; ti&#7873;n t&#7889; tr&#249;ng v&#7899;i serial kh&#225;c.'),
            $text('B&#7893; sung qu&#233;t QR/barcode b&#7857;ng camera tr&#234;n thi&#7871;t b&#7883; di &#273;&#7897;ng, &#432;u ti&#234;n API tr&#236;nh duy&#7879;t v&#224; t&#7921; chuy&#7875;n sang b&#7897; gi&#7843;i m&#227; c&#7909;c b&#7897; khi thi&#7871;t b&#7883; kh&#244;ng h&#7895; tr&#7907;; t&#7921; d&#7915;ng camera khi &#273;&#243;ng h&#7897;p tho&#7841;i ho&#7863;c r&#7901;i trang.'),
            $text('B&#7893; sung n&#7897;i dung ph&#7909; c&#243; &#273;&#7883;nh d&#7841;ng v&#224; n&#250;t b&#7853;t/t&#7855;t cho m&#7851;u phi&#7871;u Mua/B&#225;n/B&#225;o gi&#225; v&#224; B&#7843;o h&#224;nh/S&#7917;a d&#7883;ch v&#7909;; l&#7885;c HTML an to&#224;n v&#224; gi&#7919; n&#7897;i dung d&#224;i kh&#244;ng b&#7883; c&#7855;t tr&#234;n b&#7843;n in/PDF.'),
        ],
        '1.12.10' => [
            $text('Chu&#7849;n h&#243;a n&#250;t Th&#234;m s&#7843;n ph&#7849;m tr&#234;n bi&#7875;u m&#7851;u Mua v&#224;o, B&#225;n ra v&#224; B&#225;o gi&#225; mobile: ch&#7881; hi&#7875;n th&#7883; m&#7897;t n&#250;t theo v&#7883; tr&#237; cu&#7897;n, lo&#7841;i b&#7887; n&#250;t tr&#249;ng &#7903; cu&#7889;i phi&#7871;u.'),
            $text('B&#7887; b&#225;m d&#237;nh kh&#7889;i ti&#234;u &#273;&#7873; danh s&#225;ch s&#7843;n ph&#7849;m tr&#234;n mobile &#273;&#7875; kh&#244;ng che thanh &#273;i&#7873;u h&#432;&#7899;ng; n&#250;t n&#7893;i t&#7921; xu&#7845;t hi&#7879;n sau khi cu&#7897;n qua n&#250;t &#273;&#7847;u trang v&#224; t&#7921; n&#226;ng l&#234;n khi g&#7863;p thanh l&#432;u phi&#7871;u.'),
        ],
        '1.12.09' => [
            $text('Chu&#7849;n h&#243;a hai n&#250;t S&#7917;a v&#224; X&#243;a tr&#234;n th&#7867; s&#7843;n ph&#7849;m mobile c&#249;ng chi&#7873;u cao, chi&#7873;u r&#7897;ng, padding v&#224; v&#249;ng b&#7845;m; form X&#243;a kh&#244;ng c&#242;n l&#224;m n&#250;t t&#7921; gi&#227;n l&#7899;n h&#417;n n&#250;t S&#7917;a.'),
        ],
        '1.12.08' => [
            $text('Lo&#7841;i b&#7887; nh&#227;n tr&#7841;ng th&#225;i &#272;ang s&#7917; d&#7909;ng/Ng&#7915;ng s&#7917; d&#7909;ng kh&#7887;i th&#7867; s&#7843;n ph&#7849;m desktop v&#224; chi ti&#7871;t mobile v&#236; danh s&#225;ch kh&#244;ng c&#243; thao t&#225;c b&#7853;t/t&#7855;t t&#432;&#417;ng &#7913;ng.'),
            $text('C&#259;n l&#7841;i footer th&#7867; s&#7843;n ph&#7849;m v&#224; cho n&#250;t Chi ti&#7871;t gi&#227;n &#273;&#7911; chi&#7873;u r&#7897;ng, kh&#244;ng &#273;&#7875; l&#7841;i kho&#7843;ng tr&#7889;ng sau khi b&#7887; nh&#227;n.'),
        ],
        '1.12.07' => [
            $text('Thay tr&#432;&#7901;ng Ng&#224;y l&#7853;p phi&#7871;u tr&#234;n Mua v&#224;o, B&#225;n ra v&#224; B&#225;o gi&#225; b&#7857;ng b&#7897; ch&#7885;n ng&#224;y native c&#243; bi&#7875;u t&#432;&#7907;ng l&#7883;ch, m&#7863;c &#273;&#7883;nh ng&#224;y hi&#7879;n t&#7841;i v&#224; cho ph&#233;p ch&#7885;n ng&#224;y tr&#432;&#7899;c ho&#7863;c sau.'),
            $text('Gi&#7919; t&#432;&#417;ng th&#237;ch v&#7899;i phi&#7871;u, d&#7919; li&#7879;u nh&#7853;p l&#7841;i v&#224; b&#7843;n nh&#225;p c&#361; theo &#273;&#7883;nh d&#7841;ng ng&#224;y/th&#225;ng/n&#259;m; chu&#7849;n h&#243;a gi&#225; tr&#7883; ISO t&#7915; tr&#236;nh duy&#7879;t tr&#432;&#7899;c khi ki&#7875;m tra v&#224; l&#432;u.'),
        ],
        '1.12.06' => [
            $text('Tri&#7875;n khai &#273;&#7847;y &#273;&#7911; c&#7845;u tr&#250;c Mockup V2 cho B&#7843;ng &#273;i&#7873;u khi&#7875;n, S&#7843;n ph&#7849;m, &#272;&#7889;i t&#225;c, K&#7871; to&#225;n v&#224; V&#7853;n chuy&#7875;n: b&#7893; sung KPI, gallery, pipeline, workspace v&#224; danh s&#225;ch th&#7867; chuy&#234;n bi&#7879;t tr&#234;n mobile.'),
            $text('Ho&#224;n thi&#7879;n Mockup V2 cho Kho, B&#7843;o h&#224;nh, B&#225;o c&#225;o, C&#244;ng c&#7909; v&#224; H&#7879; th&#7889;ng: master-detail, thanh ti&#7871;n &#273;&#7897;, danh m&#7909;c b&#225;o c&#225;o, bi&#7875;u &#273;&#7891;, workflow ba b&#432;&#7899;c v&#224; c&#225;c tile qu&#7843;n tr&#7883;.'),
            $text('S&#7917;a kh&#7889;i Tab g&#7847;n &#273;&#226;y b&#7883; co ngang trong drawer mobile; panel, danh s&#225;ch v&#224; t&#7915;ng tab nay gi&#227;n &#273;&#7911; chi&#7873;u r&#7897;ng khung menu.'),
        ],
        '1.12.05' => [
            $text('Ho&#224;n thi&#7879;n giao di&#7879;n V2 theo mockup &#273;&#227; duy&#7879;t cho B&#7843;ng &#273;i&#7873;u khi&#7875;n, S&#7843;n ph&#7849;m, &#272;&#7889;i t&#225;c, B&#7843;ng gi&#225;, V&#7853;n chuy&#7875;n, K&#7871; to&#225;n, B&#7843;o h&#224;nh, B&#225;o c&#225;o, C&#244;ng c&#7909; v&#224; H&#7879; th&#7889;ng; chu&#7849;n h&#243;a th&#7867;, b&#243;ng &#273;&#7893;, kho&#7843;ng c&#225;ch v&#224; ph&#226;n c&#7845;p th&#244;ng tin.'),
            $text('T&#225;i thi&#7871;t k&#7871; mobile th&#224;nh giao di&#7879;n ri&#234;ng v&#7899;i danh s&#225;ch d&#7841;ng th&#7867;, KPI v&#224; b&#7897; l&#7885;c co gi&#227;n an to&#224;n; b&#7893; sung thanh &#273;i&#7873;u h&#432;&#7899;ng d&#432;&#7899;i theo quy&#7873;n v&#224; gi&#7919; n&#250;t thao t&#225;c kh&#244;ng b&#7883; Chat n&#7897;i b&#7897; che.'),
            $text('T&#225;ch stylesheet V2 theo t&#7915;ng nh&#243;m ch&#7913;c n&#259;ng v&#224; ho&#224;n thi&#7879;n T&#7891;n kho/Mua v&#224;o/B&#225;n ra tr&#234;n m&#224;n h&#236;nh nh&#7887;; gi&#7919; nguy&#234;n quy t&#7855;c nghi&#7879;p v&#7909; v&#224; ch&#7871; &#273;&#7897; desktop pane h&#7865;p.'),
        ],
        '1.12.04' => [
            $text('Sửa nhận diện sai giao diện mobile khi trình duyệt desktop chia đôi cửa sổ hoặc mở tab trong pane hẹp; hệ thống kết hợp chiều rộng với khả năng chuột và hover thay vì chỉ dựa vào viewport.'),
            $text('Trên desktop pane hẹp, thanh điều hướng tự chuyển thành dải icon 72px và giữ bố cục desktop gọn; điện thoại và máy tính bảng cảm ứng thật vẫn sử dụng drawer/card V2.'),
        ],
        '1.12.03' => [
            $text('Đồng bộ giao diện V2 theo mockup đã duyệt cho Bảng điều khiển, Sản phẩm, dữ liệu nền, Đối tác, Bảng giá, Tra cứu bảo hành, Vận chuyển, Kế toán, Cài đặt và khu vực Hệ thống.'),
            $text('Tái thiết kế mobile thành header gọn, menu drawer, bộ lọc một cột, KPI và danh sách dạng thẻ; loại bỏ cách hiển thị bảng desktop bị co nhỏ hoặc tràn ngang trên màn hình hẹp.'),
            $text('Hoàn thiện thao tác Mua vào/Bán ra trên mobile: giữ nút Thêm sản phẩm luôn dễ truy cập, tự ẩn khi footer xuất hiện và không che nút lưu hoặc nút Chat nội bộ.'),
        ],
        '1.12.02' => [
            $text('Chuẩn hóa Ngày lập phiếu trên Mua vào, Bán ra và Báo giá theo định dạng ngày/tháng/năm; bổ sung nút lịch và đồng bộ hai chiều với giá trị nhập tay.'),
            $text('Căn thẳng hàng ô Tình trạng theo serial trên phiếu bán; giữ chiều cao điều khiển đồng nhất và rút gọn nội dung dài an toàn thay vì làm vỡ hàng sản phẩm.'),
        ],
        '1.12.01' => [
            $text('Ho&#224;n thi&#7879;n thanh &#273;i&#7873;u h&#432;&#7899;ng V2: gi&#7843;m kho&#7843;ng th&#7909;t submenu, cho ph&#233;p nh&#227;n d&#224;i xu&#7889;ng d&#242;ng an to&#224;n v&#224; b&#7893; sung ch&#7871; &#273;&#7897; thu g&#7885;n sidebar ch&#7881; c&#242;n icon tr&#234;n desktop.'),
            $text('N&#226;ng c&#7845;p &#244; t&#236;m ki&#7871;m ph&#237;a tr&#234;n th&#224;nh t&#236;m ki&#7871;m to&#224;n h&#7879; th&#7889;ng theo ch&#7913;c n&#259;ng, s&#7843;n ph&#7849;m, SKU v&#224; serial; hi&#7875;n th&#7883; k&#7871;t qu&#7843; t&#7841;i ch&#7895; v&#224; kh&#244;ng t&#7921; &#273;&#243;ng tab hi&#7879;n t&#7841;i.'),
            $text('C&#259;n th&#7859;ng h&#224;ng c&#225;c tr&#432;&#7901;ng th&#244;ng tin phi&#7871;u, b&#7843;o v&#7879; n&#7897;i dung T&#236;nh tr&#7841;ng s&#7843;n ph&#7849;m d&#224;i v&#224; t&#259;ng v&#249;ng b&#7845;m ch&#7885;n hi&#7875;n th&#7883; b&#7843;o h&#224;nh H&#227;ng/NPP tr&#234;n b&#7843;n in/PDF.'),
            $text('Chu&#7849;n h&#243;a n&#250;t Th&#234;m nhanh kh&#225;ch h&#224;ng trong ti&#7871;p nh&#7853;n b&#7843;o h&#224;nh v&#224; c&#259;n &#273;&#7891;ng b&#7897; nh&#227;n, &#244; S&#7889; l&#432;&#7907;ng, T&#236;nh tr&#7841;ng, Lo&#7841;i tem trong c&#244;ng c&#7909; t&#7841;o QR/Serial/Barcode.'),
        ],
        '1.12.00' => [
            $text('X&#226;y d&#7921;ng l&#7841;i giao di&#7879;n V2 th&#224;nh m&#7897;t nh&#225;nh ph&#225;t h&#224;nh &#273;&#7897;c l&#7853;p: chu&#7849;n h&#243;a thanh &#273;i&#7873;u h&#432;&#7899;ng, icon n&#7897;i b&#7897;, ph&#226;n c&#7845;p kh&#7889;i n&#7897;i dung, kho&#7843;ng c&#225;ch v&#224; tr&#7841;ng th&#225;i s&#225;ng/t&#7889;i tr&#234;n desktop l&#7851;n mobile.'),
            $text('T&#225;i c&#7845;u tr&#250;c bi&#7875;u m&#7851;u Mua v&#224;o, B&#225;n ra v&#224; B&#225;o gi&#225; theo b&#7889; c&#7909;c g&#7885;n: gi&#7919; n&#250;t Th&#234;m s&#7843;n ph&#7849;m d&#7877; truy c&#7853;p khi danh s&#225;ch d&#224;i nh&#432;ng kh&#244;ng che thanh thao t&#225;c; c&#259;n th&#7859;ng h&#224;ng serial, b&#7843;o h&#224;nh ngu&#7891;n mua, H&#227;ng/NPP v&#224; VAT.'),
            $text('&#193;p d&#7909;ng &#273;&#250;ng quy t&#7855;c phi&#7871;u mua: th&#244;ng tin b&#7843;o h&#224;nh H&#227;ng/NPP ch&#7881; hi&#7875;n th&#7883; cho h&#224;ng c&#361;; khi chuy&#7875;n v&#7873; h&#224;ng m&#7899;i, c&#225;c tr&#432;&#7901;ng v&#224; d&#7919; li&#7879;u li&#234;n quan &#273;&#432;&#7907;c &#7849;n, v&#244; hi&#7879;u h&#243;a v&#224; x&#243;a an to&#224;n.'),
            $text('T&#225;i thi&#7871;t k&#7871; trang T&#7891;n kho theo m&#244; h&#236;nh master-detail: b&#7897; l&#7885;c v&#224; KPI g&#7885;n, danh s&#225;ch s&#7843;n ph&#7849;m k&#232;m panel T&#7893;ng quan, Serial, Nh&#7853;p/Xu&#7845;t; mobile chuy&#7875;n sang th&#7867; g&#7885;n d&#7851;n th&#7859;ng t&#7899;i trang chi ti&#7871;t.'),
        ],
        '1.11.03' => [
            $text('Loại bỏ nút thêm sản phẩm dạng nổi trên mobile để không chồng lấp nội dung; căn chỉnh đồng bộ nút “+ Mới”, các ô điều khiển và khu vực tổng tiền trong biểu mẫu Mua vào/Bán ra.'),
            $text('Đồng bộ phần xem trước VAT phía trình duyệt với quy tắc tính phía máy chủ, bảo đảm tiền hàng, VAT và tổng thanh toán hiển thị nhất quán trước và sau khi lưu phiếu.'),
            $text('Hoàn thiện giao diện Tồn kho V2 cho danh sách, chi tiết sản phẩm và chi tiết serial: tăng khả năng quét thông tin, hỗ trợ sáng/tối và bố cục responsive không làm vỡ nội dung trên mobile.'),
        ],
        '1.11.02' => [
            $text('Tái cấu trúc shell ứng dụng và biểu mẫu Mua vào/Bán ra theo Documents V2: tiêu đề gọn, dòng sản phẩm rõ ràng, cột tổng hợp riêng và thanh thao tác cố định theo đúng bố cục mockup đã duyệt.'),
            $text('Hoàn thiện ma trận responsive cho Documents V2 trên desktop, tablet và mobile; bảo đảm thông tin quan trọng dễ đọc, khối tùy chọn mở theo nhu cầu và thao tác lưu không bị che khuất.'),
            $text('Sửa phép tính tổng tiền phía trình duyệt khi thêm, xóa hoặc thay đổi dòng hàng; đồng bộ thành tiền, VAT và tổng thanh toán mà không làm thay đổi quy tắc kiểm tra phía máy chủ.'),
            $text('Ổn định quy trình tiếp nhận Bảo hành/Sửa dịch vụ theo cấu hình 5 bước hoặc 4 bước; kiểm tra tuần tự và tự mở đúng khối đang ẩn khi có dữ liệu chưa hợp lệ để người dùng sửa trực tiếp.'),
        ],
        '1.11.01' => [
            $text('Áp dụng hệ thống giao diện graphite/charcoal mới cho các màn hình cốt lõi, Mua vào, Bán ra, Tồn kho, Bảo hành và Báo cáo; tăng phân cấp thị giác, đổ bóng nhẹ, khoảng cách và cỡ chữ để thao tác rõ ràng trên desktop lẫn mobile.'),
            $text('Sắp xếp lại các biểu mẫu nhiều dữ liệu theo cơ chế hiển thị lũy tiến: thông tin chính luôn sẵn có, còn serial, bảo hành, Hãng/NPP, VAT và ghi chú chỉ mở khi cần để giảm rối và hạn chế nhập nhầm.'),
            $text('Bổ sung ảnh sản phẩm tùy chọn định dạng PNG, JPG/JPEG hoặc WebP, kiểm tra MIME, kích thước và độ phân giải trước khi lưu; khi chưa có ảnh sẽ dùng logo cửa hàng với độ trong suốt 50%.'),
            $text('Hiển thị ảnh thu nhỏ đồng bộ tại danh sách sản phẩm, phiếu mua/bán, tồn kho, bảo hành và báo cáo; sử dụng dấu vân tay nội dung cho CSS để local và hosting luôn tải đúng giao diện mới.'),
            $text('Tích hợp migration thêm trường ảnh sản phẩm vào luồng cập nhật trong ứng dụng, phù hợp hosting dùng cPanel không có quyền chạy Artisan từ terminal.'),
        ],
        '1.10.63' => [
            $text('Lo&#7841;i b&#7887; ch&#7913;c n&#259;ng &#273;i&#7873;u ch&#7881;nh metadata c&#7911;a serial &#273;&#227; b&#225;n &#273;&#7875; gi&#7919; nguy&#234;n d&#7919; li&#7879;u l&#7883;ch s&#7917; v&#224; quan h&#7879; v&#7899;i phi&#7871;u b&#225;n.'),
            $text('Thay th&#7871; b&#7857;ng m&#224;n h&#236;nh B&#7893; sung th&#244;ng tin ngu&#7891;n mua: ch&#7881; cho ph&#233;p ch&#7885;n serial c&#242;n t&#7891;n, c&#243; ngu&#7891;n t&#7915; &#273;&#250;ng phi&#7871;u mua; kh&#243;a d&#242;ng trong giao d&#7883;ch, gi&#7899;i h&#7841;n 200 serial m&#7895;i l&#7847;n v&#224; t&#7915; ch&#7889;i to&#224;n b&#7897; khi c&#243; serial kh&#244;ng c&#242;n h&#7907;p l&#7879;.'),
            $text('L&#432;u nh&#7853;t k&#253; gi&#225; tr&#7883; tr&#432;&#7899;c/sau, l&#253; do, ng&#432;&#7901;i th&#7921;c hi&#7879;n v&#224; th&#7901;i &#273;i&#7875;m cho t&#7915;ng serial &#273;&#432;&#7907;c b&#7893; sung th&#244;ng tin b&#7843;o h&#224;nh ho&#7863;c ghi ch&#250;.'),
        ],
        '1.10.62' => [
            $text('Chuẩn hóa nhãn bảo hành theo ngữ cảnh chứng từ: phiếu mua dùng “Bảo hành từ nhà cung cấp cho cửa hàng”, phiếu bán dùng “Bảo hành cửa hàng dành cho khách mua”, còn báo giá giữ nguyên cách hiển thị hiện có.'),
            $text('Tách trang Điều chỉnh serial đã bán dành riêng cho người có quyền sửa Tồn kho, hỗ trợ lọc theo sản phẩm, tên, SKU hoặc serial, phân trang và mở sẵn đúng sản phẩm/serial từ màn hình Tồn kho.'),
            $text('Rút gọn trang chi tiết Tồn kho thành liên kết tới màn hình metadata; các trường cập nhật hàng loạt chỉ hiện và được gửi khi người dùng chủ động chọn, giúp giao diện desktop/mobile gọn hơn và tránh áp dụng nhầm dữ liệu.'),
        ],
        '1.10.61' => [
            $text('Làm rõ thông tin serial đã bán và chưa bán trong tra cứu Bảo hành: tách riêng bảo hành cửa hàng dành cho khách mua, bảo hành từ nhà cung cấp cho cửa hàng và bảo hành Hãng/NPP; chỉ hiển thị thông tin người mua khi serial thực sự có phiếu bán.'),
            $text('Bổ sung cập nhật metadata cho tối đa 200 serial đã bán theo từng serial hoặc theo sản phẩm, giới hạn ở bảo hành mua vào, bảo hành Hãng/NPP và ghi chú; kiểm tra quyền sửa Tồn kho, khóa dữ liệu trong giao dịch và từ chối mọi trường định danh hoặc liên kết kho không được phép.'),
            $text('Lưu lịch sử thay đổi metadata gồm giá trị trước/sau, lý do, người thực hiện và thời điểm; ưu tiên snapshot bảo hành đã xác nhận trên serial, đồng thời duy trì dữ liệu cũ từ phiếu mua khi chưa có snapshot.'),
        ],
        '1.10.60' => [
            $text('Bổ sung thông tin bảo hành mua vào trên trang chi tiết serial Tồn kho: lấy ngày bắt đầu từ phiếu mua hoặc ngày nhập dự phòng, số tháng từ dòng hàng mua vào và hiển thị rõ còn hạn, hết hạn, ngày kết thúc cùng số ngày còn lại.'),
            $text('Mở rộng tra cứu Bảo hành nội bộ cho mọi serial đã nhập kho, bao gồm hàng còn tồn, đã bán, đang sử dụng hoặc đã chuyển kho; tách riêng bảo hành mua vào, bảo hành bán ra và bảo hành Hãng/NPP, đồng thời giữ yêu cầu đăng nhập và phân quyền xem bảo hành.'),
        ],
        '1.10.59' => [
            $text('Đồng bộ tra cứu tiếp nhận bảo hành theo cây danh mục: khi chọn danh mục gốc hoặc cấp trung gian, hệ thống tìm serial và sản phẩm trong chính danh mục đó cùng toàn bộ danh mục con, không lấy nhầm nhánh cùng cấp hoặc danh mục cha.'),
            $text('Sửa snapshot sản phẩm ngoài hệ thống để lưu đúng danh mục lá của sản phẩm được chọn thay vì danh mục dùng để lọc; giữ nguyên sản phẩm và danh mục chính xác lấy từ serial nội bộ.'),
        ],
        '1.10.58' => [
            $text('Mở rộng bộ lọc danh mục tại trang Tồn kho theo toàn bộ cây con: khi chọn danh mục gốc hoặc danh mục cấp trung gian, danh sách sản phẩm và tổng hợp theo danh mục cùng hiển thị dữ liệu của danh mục được chọn và mọi danh mục con.'),
            $text('Đồng bộ kết quả lọc giữa danh sách phân trang và tổng hợp tồn kho, đồng thời loại trừ các danh mục cùng cấp nằm ngoài nhánh được chọn mà không phát sinh truy vấn lặp theo từng sản phẩm.'),
        ],
        '1.10.57' => [
            $text('Tối ưu giao diện Báo cáo tồn kho, Thu chi và Bảo hành trên thiết bị di động: chuyển bảng dữ liệu sang thẻ dễ đọc, giữ nhãn cột rõ ràng và loại bỏ hiện tượng tràn ngang.'),
            $text('Bổ sung bộ lọc cây danh mục cho Báo cáo tồn kho, cho phép xem đồng thời danh mục được chọn và toàn bộ danh mục con; giữ nguyên điều kiện lọc khi xem, in và xuất PDF.'),
        ],
        '1.10.56' => [
            $text('Giới hạn dữ liệu nhập theo quy mô vận hành an toàn: tối đa 200 sản phẩm mỗi dòng hoặc mỗi lần chuyển kho và tối đa 999.999.999 cho đơn giá tại chứng từ, nhập tồn, import sản phẩm và chuyển kho; đồng bộ kiểm tra phía trình duyệt, máy chủ, thông báo tiếng Việt và giữ lại dữ liệu khi có lỗi.'),
            $text('Cải thiện hiển thị số lượng đến 999.999 và tổng tiền đến 999.999.999.999 trên desktop, thiết bị di động; giữ nguyên kiểm soát serial duy nhất, tồn kho thực tế và hệ số quy đổi đơn vị khi chuyển kho.'),
        ],
        '1.10.55' => [
            $text('Kh&#7855;c ph&#7909;c c&#225;c PDF b&#225;o c&#225;o T&#7891;n kho, Thu chi v&#224; B&#7843;o h&#224;nh b&#7883; tr&#224;n sang ph&#7843;i: chu&#7849;n h&#243;a kh&#7893; A4, l&#7873; in, khung trang v&#224; quy t&#7855;c xu&#7889;ng d&#242;ng t&#432;&#417;ng th&#237;ch Dompdf tr&#234;n hosting.'),
            $text('Vi&#7879;t h&#243;a &#273;&#7847;y &#273;&#7911; th&#244;ng b&#225;o ki&#7875;m tra d&#7919; li&#7879;u trong B&#7843;ng gi&#225; cho c&#7843; tr&#236;nh duy&#7879;t v&#224; m&#225;y ch&#7911;, &#273;&#7891;ng th&#7901;i gi&#7919; l&#7841;i d&#7919; li&#7879;u &#273;&#227; nh&#7853;p khi c&#243; l&#7895;i.'),
        ],
        '1.10.54' => [
            $text('Sửa lỗi 500 tại trang Chuyển kho do mảng thông báo JavaScript lồng trực tiếp trong chỉ thị Blade @json gây lỗi phân tích cú pháp; tách dữ liệu thông báo sang biến PHP để biên dịch ổn định.'),
        ],
        '1.10.53' => [
            $text('Căn chỉnh lại biểu mẫu Nhập tồn kho: đưa nút Xóa dòng vào tiêu đề của đúng dòng nhập, đánh số từng dòng và tách rõ khu vực ghi chú với nhóm hành động Thêm dòng, Lưu nhập tồn.'),
            $text('Tối ưu bố cục bảo hành Hãng/NPP theo từng serial trên desktop, tablet và thiết bị di động; đồng bộ app.css, features.css và cache-busting theo nội dung tệp để hosting hiển thị giao diện mới ngay sau cập nhật.'),
        ],
        '1.10.52' => [
            $text('Khắc phục lỗi mở thông báo Tồn kho nhưng workspace nhận nhầm trang đích là tab đã đóng và tự động quay về tab đang thao tác trước đó.'),
            $text('Đồng bộ URL đích của thông báo qua cả thao tác click và phiên redirect phía máy chủ, bảo đảm các trang Tồn kho, công nợ và cảnh báo nghiệp vụ được mở lại đúng dù tab tương ứng từng bị đóng.'),
        ],
        '1.10.51' => [
            $text('Bảo toàn lịch sử dữ liệu: không cho xóa sản phẩm đã có serial hoặc phát sinh nghiệp vụ, không cho xóa loại sản phẩm còn sản phẩm, loại con hoặc lịch sử bảo hành; khi đổi tên hoặc chuyển loại, các màn hình liên quan tự hiển thị thông tin mới.'),
            $text('Bổ sung cơ chế giữ serial tạm thời theo người dùng, phiên đăng nhập và tab trình duyệt để cảnh báo ngay khi cùng một serial đang được chọn ở nơi khác; giao dịch vẫn khóa và kiểm tra lại tồn kho trước khi ghi nhận.'),
            $text('Áp dụng kiểm soát thao tác đồng thời cho phiếu bán và phiếu nhận bảo hành hoặc sửa dịch vụ, bao gồm trường hợp nhiều tab, nhiều người dùng và sản phẩm chỉ còn một serial.'),
            $text('Bổ sung âm báo có thể bật hoặc tắt, nhấp nháy tiêu đề tab khi có chat nội bộ hoặc yêu cầu đăng nhập mới, đồng thời tránh phát lặp trên nhiều tab của cùng trình duyệt.'),
            $text('Cải thiện trạng thái menu đang sử dụng, sửa lỗi biên dịch giao diện thông báo và chừa vùng thao tác để Chat nội bộ không che nút Tiếp tục của phiếu bảo hành trên desktop và thiết bị di động.'),
        ],
        '1.10.50' => [
            $text('Khắc phục lỗi 500 ngẫu nhiên do APP_KEY tạm thời không được đọc khi Apache xử lý đồng thời nhiều yêu cầu từ nhiều tab, chat nội bộ và kiểm tra phiên đăng nhập.'),
            $text('Chuyển việc nạp biến môi trường sang vùng dữ liệu riêng của từng yêu cầu, tương thích Apache, PHP-FPM và hosting dùng webroot tách riêng mà không thay đổi hoặc ghi đè tệp .env.'),
        ],
        '1.10.49' => [
            $text('Cho phép một phiếu nhận bảo hành hoặc sửa dịch vụ tiếp nhận nhiều sản phẩm, theo dõi riêng serial, hiện trạng, phụ kiện, chẩn đoán, kết quả xử lý và serial thay thế của từng sản phẩm.'),
            $text('Bảo toàn lịch sử bán hàng khi serial đã phát sinh bảo hành: chặn thay đổi dòng hàng hoặc xóa phiếu, đồng thời vẫn cho phép cập nhật thông tin chung không ảnh hưởng tồn kho.'),
            $text('Khóa và kiểm tra đồng bộ toàn bộ serial trong phiếu bảo hành nhiều sản phẩm, bao gồm sản phẩm thứ hai trở đi, để tránh xung đột với thao tác sửa phiếu bán.'),
            $text('Điều chỉnh vị trí chat nội bộ để không che nút Tiếp tục, nút kiểm tra serial hoặc nút Đăng xuất trên desktop và thiết bị di động.'),
            $text('Bổ sung migration MySQL chuyển an toàn dữ liệu phiếu bảo hành cũ sang danh sách sản phẩm mà không xóa các trường tương thích hiện có.'),
        ],
        '1.10.48' => [
            $text('Gi&#7919; nguy&#234;n to&#224;n b&#7897; c&#225;c d&#242;ng Nh&#7853;p t&#7891;n kho, s&#7843;n ph&#7849;m, kho, t&#236;nh tr&#7841;ng, gi&#225; v&#7889;n, serial v&#224; th&#244;ng tin b&#7843;o h&#224;nh khi bi&#7875;u m&#7851;u tr&#7843; v&#7873; l&#7895;i validation.'),
        ],
        '1.10.47' => [
            $text('Kh&#244;i ph&#7909;c r&#224;ng bu&#7897;c serial duy nh&#7845;t tr&#234;n to&#224;n h&#7879; th&#7889;ng, ch&#7863;n tr&#249;ng kh&#244;ng ph&#226;n bi&#7879;t hoa th&#432;&#7901;ng v&#224; gi&#7919; d&#7919; li&#7879;u nh&#7853;p khi x&#7843;y ra xung &#273;&#7897;t.'),
            $text('Gi&#7899;i h&#7841;n thao t&#225;c n&#7841;p v&#224; &#225;p d&#7909;ng g&#243;i c&#7853;p nh&#7853;t h&#7879; th&#7889;ng cho super admin.'),
            $text('Ho&#224;n thi&#7879;n rollback asset tr&#234;n hosting c&#243; webroot t&#225;ch ri&#234;ng v&#224; ch&#7863;n &#273;&#432;&#7901;ng d&#7851;n traversal ngay trong c&#244;ng c&#7909; ki&#7875;m tra patch.'),
        ],
        '1.10.46' => [
            $text('Kh&#7855;c ph&#7909;c l&#7895;i 500 khi m&#7903; chi ti&#7871;t phi&#7871;u b&#7843;o h&#224;nh sau khi t&#7841;o m&#7899;i do c&#225;c bi&#7871;n quy&#7873;n In/PDF ch&#432;a &#273;&#432;&#7907;c Blade kh&#7903;i t&#7841;o &#273;&#250;ng ph&#7841;m vi.'),
        ],
        '1.10.45' => [
            $text('B&#7893; sung &#244; t&#236;m ki&#7871;m s&#7843;n ph&#7849;m theo t&#234;n ho&#7863;c SKU trong m&#7909;c Nh&#7853;p t&#7891;n kho, thay cho danh s&#225;ch th&#7843; xu&#7889;ng kh&#243; tra c&#7913;u khi c&#243; nhi&#7873;u s&#7843;n ph&#7849;m.'),
            $text('M&#7903; r&#7897;ng tra c&#7913;u serial khi ti&#7871;p nh&#7853;n b&#7843;o h&#224;nh theo to&#224;n b&#7897; c&#226;y lo&#7841;i s&#7843;n ph&#7849;m, &#273;&#7891;ng th&#7901;i b&#7893; sung autocomplete t&#234;n s&#7843;n ph&#7849;m cho d&#7883;ch v&#7909; s&#7917;a ch&#7919;a ngo&#224;i h&#7879; th&#7889;ng.'),
            $text('Gi&#7919; danh s&#225;ch phi&#7871;u mua/b&#225;n theo ng&#224;y phi&#7871;u m&#7899;i nh&#7845;t, hi&#7875;n th&#7883; th&#7901;i gian c&#7853;p nh&#7853;t g&#7847;n nh&#7845;t v&#224; b&#7893; sung n&#250;t S&#7917;a ngay tr&#234;n trang xem phi&#7871;u.'),
            $text('N&#226;ng c&#7845;p t&#236;m ki&#7871;m t&#7891;n kho theo serial: hi&#7875;n th&#7883; danh s&#225;ch kh&#7899;p m&#7897;t ph&#7847;n c&#243; b&#244;i m&#224;u, t&#7921; m&#7903; chi ti&#7871;t khi kh&#7899;p ch&#237;nh x&#225;c v&#224; li&#234;n k&#7871;t &#273;&#7871;n l&#7883;ch s&#7917; nh&#7853;p/xu&#7845;t, phi&#7871;u ngu&#7891;n, phi&#7871;u b&#225;n v&#224; h&#7891; s&#417; b&#7843;o h&#224;nh.'),
        ],
        '1.10.44' => [
            $text('Nâng cấp hướng dẫn sử dụng song ngữ thành 17 nhóm nghiệp vụ, trình bày theo điều kiện chuẩn bị, từng bước thao tác, cảnh báo và mẹo kiểm tra.'),
            $text('Bổ sung hướng dẫn kết nối Dropbox và Box bằng OAuth theo domain đang chạy, gồm callback, quyền tối thiểu, thư mục lưu, kiểm tra kết nối và ngắt kết nối an toàn.'),
            $text('Tối ưu mục lục và bố cục hướng dẫn trên desktop/mobile để người dùng mới tra cứu nhanh từng chức năng của hệ thống.'),
        ],
        '1.10.43' => [
            $text('T&#259;ng c&#432;&#7901;ng kh&#243;a v&#224; ki&#7875;m tra nguy&#234;n t&#7917; khi xu&#7845;t serial, ng&#259;n serial &#273;&#227; b&#225;n b&#7883; ghi &#273;&#232; sang d&#242;ng phi&#7871;u kh&#225;c.'),
            $text('B&#7893; sung b&#7897; test PHPUnit ch&#7841;y tr&#234;n MySQL ri&#234;ng bi&#7879;t, c&#243; ch&#7889;t an to&#224;n ng&#259;n test nh&#7847;m v&#224;o c&#417; s&#7903; d&#7919; li&#7879;u th&#7853;t.'),
        ],
        '1.10.42' => [
            $text('Hi&#7875;n th&#7883; &#273;&#250;ng nh&#227;n H&#7871;t h&#224;ng b&#7857;ng ti&#7871;ng Vi&#7879;t trong danh s&#225;ch ch&#7885;n s&#7843;n ph&#7849;m c&#7911;a phi&#7871;u b&#225;n.'),
            $text('Chu&#7849;n h&#243;a giao di&#7879;n n&#250;t n&#7893;i Th&#234;m s&#7843;n ph&#7849;m tr&#234;n desktop v&#224; mobile, bao g&#7891;m m&#224;u n&#7873;n, bo g&#243;c v&#224; tr&#7841;ng th&#225;i t&#432;&#417;ng t&#225;c.'),
        ],
        '1.10.41' => [
            $text('Hi&#7875;n th&#7883; l&#7895;i l&#432;u phi&#7871;u theo &#273;&#250;ng d&#242;ng v&#224; t&#234;n s&#7843;n ph&#7849;m, t&#7921; cu&#7897;n t&#7899;i d&#242;ng c&#7847;n s&#7917;a v&#224; gi&#7919; nguy&#234;n d&#7919; li&#7879;u &#273;&#227; nh&#7853;p.'),
            $text('B&#7893; sung m&#227; tra c&#7913;u cho l&#7895;i h&#7879; th&#7889;ng ch&#432;a d&#7921; ki&#7871;n khi l&#432;u phi&#7871;u; qu&#7843;n tr&#7883; vi&#234;n c&#243; th&#7875; t&#236;m &#273;&#250;ng s&#7921; c&#7889; trong log m&#224; kh&#244;ng c&#7847;n nh&#226;n vi&#234;n r&#224; t&#7915;ng serial.'),
            $text('Ph&#225;t h&#224;nh g&#243;i rollup tr&#7921;c ti&#7871;p t&#7915; 1.10.35 l&#234;n 1.10.41, bao g&#7891;m c&#225;c b&#7843;n s&#7917;a giao di&#7879;n, V&#7853;n chuy&#7875;n, V&#7853;t t&#432; s&#7917; d&#7909;ng, in/PDF v&#224; ch&#7849;n &#273;o&#225;n l&#432;u phi&#7871;u.'),
        ],
        '1.10.40' => [
            $text('Kh&#7855;c ph&#7909;c l&#7895;i m&#7903; trang V&#7853;n chuy&#7875;n v&#224; V&#7853;t t&#432; s&#7917; d&#7909;ng do bi&#7871;n giao di&#7879;n ho&#7863;c script JSON kh&#244;ng &#7893;n &#273;&#7883;nh.'),
            $text('Tinh ch&#7881;nh khung PDF phi&#7871;u mua/b&#225;n theo kh&#7893; A4 &#273;&#7875; h&#7841;n ch&#7871; ph&#225;t sinh trang tr&#7855;ng th&#7913; hai khi n&#7897;i dung v&#7851;n n&#7857;m trong m&#7897;t trang.'),
            $text('Chu&#7849;n h&#243;a k&#253; hi&#7879;u ti&#7873;n t&#7879; m&#7863;c &#273;&#7883;nh VND &#273;&#7875; tr&#225;nh l&#7895;i font hi&#7875;n th&#7883; tr&#234;n b&#7843;ng &#273;i&#7873;u khi&#7875;n v&#224; b&#225;o c&#225;o.'),
        ],
        '1.10.39' => [
            $text('Tinh chỉnh chiều cao vùng in PDF theo khổ A4 để tránh phát sinh trang trắng thứ hai khi nội dung chưa vượt trang.'),
        ],
        '1.10.37' => [
            $text('Kh&#7855;c ph&#7909;c l&#7895;i truy c&#7853;p V&#7853;t t&#432; s&#7917; d&#7909;ng v&#224; V&#7853;n chuy&#7875;n do thi&#7871;u bi&#7871;n giao di&#7879;n ho&#7863;c sai c&#250; ph&#225;p JavaScript.'),
            $text('L&#224;m m&#7901; v&#224; ch&#7863;n ch&#7885;n s&#7843;n ph&#7849;m &#273;&#227; h&#7871;t t&#7891;n trong phi&#7871;u b&#225;n, &#273;&#7891;ng th&#7901;i gi&#7919; g&#7907;i &#253; t&#236;m ki&#7871;m r&#245; r&#224;ng h&#417;n.'),
            $text('Tinh ch&#7881;nh n&#250;t th&#234;m nhanh s&#7843;n ph&#7849;m v&#224; khung in/PDF &#273;&#7875; h&#7841;n ch&#7871; ph&#225;t sinh trang tr&#7855;ng ph&#7909;.'),
        ],
        '1.10.36' => [
            $text('Sửa phòng thủ trang Vận chuyển để luôn tự xác định quyền tạo, sửa và xóa khi hosting còn cache giao diện cũ, tránh lỗi 500 khi mở trang Vận chuyển.'),
            $text('Chuẩn hóa kiểm tra trường đối tác bắt buộc trong phiếu mua và phiếu bán: không để trình duyệt focus vào select ẩn, tự cuộn đến ô chọn đối tác và giữ dữ liệu đã nhập.'),
        ],
        '1.10.35' => [
            $text('B&#7893; sung bi&#7871;n quy&#7873;n t&#7841;o/s&#7917;a/x&#243;a v&#7853;n chuy&#7875;n tr&#7921;c ti&#7871;p t&#7915; controller v&#224; fallback trong giao di&#7879;n, tr&#225;nh l&#7895;i 500 khi trang V&#7853;n chuy&#7875;n render trong m&#244;i tr&#432;&#7901;ng hosting c&#243; cache giao di&#7879;n c&#361;.'),
            $text('Chu&#7849;n h&#243;a t&#234;n package Composer th&#224;nh inventory/inventory-management &#273;&#7875; kh&#244;ng g&#7855;n s&#7843;n ph&#7849;m g&#7889;c v&#7899;i t&#234;n d&#7921; &#225;n kh&#225;ch h&#224;ng.'),
        ],
        '1.10.34' => [
            $text('T&#259;ng c&#432;&#7901;ng c&#417; ch&#7871; d&#7921; ph&#242;ng cho trang V&#7853;n chuy&#7875;n &#273;&#7875; kh&#244;ng tr&#7843; l&#7895;i 500 khi hosting thi&#7871;u b&#7843;ng/c&#7897;t ho&#7863;c cache schema ch&#432;a &#273;&#7891;ng b&#7897; sau c&#7853;p nh&#7853;t.'),
            $text('Chu&#7849;n h&#243;a ki&#7875;m tra b&#7855;t bu&#7897;c cho &#244; ch&#7885;n d&#7841;ng autocomplete trong phi&#7871;u mua/b&#225;n, t&#7921; cu&#7897;n v&#224; focus v&#224;o tr&#432;&#7901;ng c&#242;n thi&#7871;u thay v&#236; &#273;&#7875; tr&#236;nh duy&#7879;t b&#225;o l&#7895;i kh&#244;ng th&#7875; focus.'),
        ],
        '1.10.33' => [
            $text('NgÄƒn trang Váº­n chuyá»ƒn tráº£ lá»—i 500 khi hosting chÆ°a cÃ³ Ä‘á»§ báº£ng hoáº·c cá»™t váº­n chuyá»ƒn; há»‡ thá»‘ng sáº½ hiá»ƒn thá»‹ cáº£nh bÃ¡o rÃµ Ä‘á»ƒ cháº¡y báº£o trÃ¬ sau cáº­p nháº­t.'),
            $text('Bá»• sung nÃºt ná»•i ThÃªm sáº£n pháº©m trong phiáº¿u mua/bÃ¡n Ä‘á»ƒ ngÆ°á»i nháº­p liá»‡u luÃ´n thÃªm Ä‘Æ°á»£c dÃ²ng má»›i khi cuá»™n sÃ¢u trong danh sÃ¡ch sáº£n pháº©m.'),
        ],
        '1.10.32' => [
            $text('T&#7921; &#273;&#7897;ng &#273;&#7891;ng b&#7897; app.js, app.css v&#224; features.css sang webroot th&#7853;t tr&#234;n hosting cPanel khi th&#432; m&#7909;c public c&#7911;a Laravel kh&#225;c webroot &#273;ang ph&#7909;c v&#7909; domain.'),
            $text('B&#7893; sung c&#417; ch&#7871; mirror public asset trong b&#7897; c&#7853;p nh&#7853;t &#273;&#7875; c&#225;c patch sau kh&#244;ng c&#242;n gi&#7919; giao di&#7879;n c&#361; do CSS/JS kh&#244;ng &#273;&#432;&#7907;c copy &#273;&#250;ng n&#417;i.'),
            $text('Th&#244;ng b&#225;o r&#245; nguy&#234;n nh&#226;n n&#7871;u hosting kh&#244;ng cho ghi file giao di&#7879;n v&#224;o webroot th&#7853;t trong l&#250;c c&#7853;p nh&#7853;t.'),
        ],
        '1.10.31' => [
            $text('Tá»± cuá»™n vÃ  focus vÃ o trÆ°á»ng báº¯t buá»™c Ä‘áº§u tiÃªn khi lÆ°u phiáº¿u mua/bÃ¡n cÃ²n thiáº¿u Ä‘á»‘i tÃ¡c hoáº·c dá»¯ liá»‡u báº¯t buá»™c.'),
            $text('Sáº¯p xáº¿p danh sÃ¡ch phiáº¿u mua, phiáº¿u bÃ¡n vÃ  bÃ¡o giÃ¡ theo ngÃ y chá»©ng tá»« má»›i, thá»i Ä‘iá»ƒm táº¡o má»›i vÃ  mÃ£ má»›i hÆ¡n.'),
            $text('Bá»• sung kiá»ƒm tra manifest patch an toÃ n vÃ  Ä‘á»“ng bá»™ láº¡i cÃ¡c file giao diá»‡n cáº§n thiáº¿t Ä‘á»ƒ giáº£m lá»—i cache khi cáº­p nháº­t trÃªn hosting.'),
        ],
        '1.10.30' => [
            $text('Chuáº©n hÃ³a Ä‘Æ°á»ng dáº«n tab lÃ m viá»‡c Ä‘á»ƒ khÃ´ng nhÃ¢n Ä‘Ã´i thÆ° má»¥c á»©ng dá»¥ng khi Ä‘Ã³ng tab, má»Ÿ láº¡i tab hoáº·c quay láº¡i báº±ng trÃ¬nh duyá»‡t.'),
            $text('ÄÃ³ng tab cuá»‘i cÃ¹ng sáº½ xÃ³a tráº¡ng thÃ¡i tab cÅ© vÃ  quay vá» trang máº·c Ä‘á»‹nh an toÃ n, trÃ¡nh khÃ´i phá»¥c láº¡i cÃ¡c tab Ä‘Ã£ Ä‘Ã³ng.'),
            $text('Bá»™ cáº­p nháº­t Ä‘á»c manifest.json an toÃ n hÆ¡n, tá»± bá» BOM UTF-8 vÃ  hiá»ƒn thá»‹ lá»—i manifest rÃµ nguyÃªn nhÃ¢n thay vÃ¬ chá»‰ bÃ¡o Syntax error.'),
        ],
        '1.10.29' => [
            $text('Kh&#7855;c ph&#7909;c thanh S&#7843;n ph&#7849;m trong phi&#7871;u mua/b&#225;n b&#7883; k&#233;o gi&#227;n sau khi c&#7853;p nh&#7853;t patch rollup t&#7915; 1.10.21 l&#234;n 1.10.28.'),
            $text('Chu&#7849;n h&#243;a c&#417; ch&#7871; ghim n&#250;t Th&#234;m s&#7843;n ph&#7849;m b&#7857;ng sticky CSS, lo&#7841;i b&#7887; ph&#7847;n JavaScript t&#237;nh left/width g&#226;y l&#7879;ch layout tr&#234;n hosting.'),
            $text('&#272;&#7891;ng b&#7897; app.css v&#224; features.css &#273;&#7875; local v&#224; hosting hi&#7875;n th&#7883; thanh s&#7843;n ph&#7849;m trong phi&#7871;u theo c&#249;ng m&#7897;t chu&#7849;n.'),
        ],
        '1.10.28' => [
            $text('Kh&#7855;c ph&#7909;c lu&#7891;ng tab l&#224;m vi&#7879;c &#273;&#7875; tab &#273;&#227; &#273;&#243;ng kh&#244;ng t&#7921; xu&#7845;t hi&#7879;n l&#7841;i khi &#273;&#243;ng tab cu&#7889;i ho&#7863;c quay l&#7841;i b&#7857;ng tr&#236;nh duy&#7879;t.'),
            $text('B&#7893; sung ki&#7875;m tra tr&#432;&#7901;ng &#273;&#7889;i t&#225;c b&#7855;t bu&#7897;c tr&#234;n phi&#7871;u mua/b&#225;n, t&#7921; cu&#7897;n v&#224; focus v&#224;o &#244; c&#7847;n nh&#7853;p tr&#432;&#7899;c khi l&#432;u.'),
            $text('S&#7855;p x&#7871;p danh s&#225;ch phi&#7871;u mua, phi&#7871;u b&#225;n v&#224; b&#225;o gi&#225; theo ng&#224;y m&#7899;i nh&#7845;t, &#432;u ti&#234;n b&#7843;n ghi t&#7841;o sau khi c&#249;ng ng&#224;y.'),
        ],
        '1.10.27' => [
            $text('Chuáº©n hÃ³a URL tab lÃ m viá»‡c theo Ä‘Æ°á»ng dáº«n gá»‘c cá»§a á»©ng dá»¥ng, trÃ¡nh nhÃ¢n Ä‘Ã´i /inventory/public khi Ä‘Ã³ng tab hoáº·c quay láº¡i báº±ng trÃ¬nh duyá»‡t.'),
            $text('LÃ m má»›i vÃ¹ng lÆ°u tab vÃ  Ä‘á»“ng bá»™ láº¡i danh sÃ¡ch tab khi trÃ¬nh duyá»‡t khÃ´i phá»¥c trang, giÃºp tab Ä‘Ã£ Ä‘Ã³ng khÃ´ng tá»± xuáº¥t hiá»‡n láº¡i.'),
        ],
        '1.10.26' => [
            $text('Sá»­a luá»“ng tab lÃ m viá»‡c: Ä‘Ã³ng tab hiá»‡n táº¡i dÃ¹ng Ä‘iá»u hÆ°á»›ng thay tháº¿, Ä‘Ã³ng tab cuá»‘i quay vá» báº£ng Ä‘iá»u khiá»ƒn an toÃ n vÃ  khÃ´ng khÃ´i phá»¥c tab Ä‘Ã£ Ä‘Ã³ng khi báº¥m Back.'),
            $text('KhÃ´i phá»¥c tÃ¹y chá»n hiá»ƒn thá»‹ báº£o hÃ nh HÃ£ng/NPP trÃªn phiáº¿u bÃ¡n cho hÃ ng cÅ©; phiáº¿u mua váº«n tá»± hiá»ƒn thá»‹ thÃ´ng tin báº£o hÃ nh theo serial.'),
            $text('Cá»‘ Ä‘á»‹nh thanh Sáº£n pháº©m trong phiáº¿u vÃ  nÃºt ThÃªm sáº£n pháº©m khi cuá»™n trong phiáº¿u mua/bÃ¡n dÃ i.'),
            $text('ÄÃ¡nh dáº¥u vÃ  khÃ³a serial Ä‘Ã£ Ä‘Æ°á»£c chá»n á»Ÿ dÃ²ng khÃ¡c trong popup chá»n serial bÃ¡n hÃ ng Ä‘á»ƒ trÃ¡nh chá»n trÃ¹ng.'),
        ],
        '1.10.25' => [
            $text('Chuáº©n hÃ³a thÃ´ng bÃ¡o kiá»ƒm tra dá»¯ liá»‡u tiáº¿ng Viá»‡t Ä‘á»ƒ trÃ¡nh lá»—i font khi hiá»ƒn thá»‹ lá»—i form.'),
            $text('Cá»‘ Ä‘á»‹nh khung in/PDF bÃ¡o cÃ¡o theo chiá»u rá»™ng vÃ¹ng in A4, háº¡n cháº¿ lá»‡ch sang pháº£i trÃªn local vÃ  hosting.'),
            $text('Siáº¿t láº¡i hiá»ƒn thá»‹ thao tÃ¡c táº¡o, sá»­a, xÃ³a trong Káº¿ toÃ¡n vÃ  Quáº£n lÃ½ file upload theo quyá»n tÃ i khoáº£n hiá»‡n táº¡i.'),
        ],
        '1.10.24' => [
            $text('Gia c&#7889; tab l&#224;m vi&#7879;c &#273;&#7875; t&#7921; lo&#7841;i b&#7887; tab tr&#249;ng c&#249;ng ch&#7913;c n&#259;ng, gi&#7919; m&#224;u tab &#273;ang ho&#7841;t &#273;&#7897;ng r&#245; r&#224;ng v&#224; l&#432;u l&#7841;i danh s&#225;ch tab s&#7841;ch sau khi render.'),
            $text('Tinh g&#7885;n khung ch&#7885;n &#273;&#7889;i t&#225;c v&#224; s&#7843;n ph&#7849;m trong phi&#7871;u mua/b&#225;n: autocomplete l&#224; tr&#432;&#7901;ng thao t&#225;c ch&#237;nh, dropdown g&#7889;c &#273;&#432;&#7907;c &#7849;n ho&#224;n to&#224;n &#273;&#7875; tr&#225;nh r&#7889;i m&#7855;t.'),
            $text('Chu&#7849;n h&#243;a khung ch&#7885;n ng&#224;y b&#7843;o h&#224;nh H&#227;ng/NPP &#273;&#7875; n&#250;t l&#7883;ch n&#7857;m trong c&#249;ng m&#7897;t &#244; nh&#7853;p v&#224; kh&#244;ng t&#7841;o th&#234;m tr&#432;&#7901;ng ng&#224;y ph&#7909;.'),
            $text('Gia c&#7889; n&#250;t Th&#234;m s&#7843;n ph&#7849;m trong phi&#7871;u mua/b&#225;n khi cu&#7897;n danh s&#225;ch d&#224;i, &#273;&#7891;ng th&#7901;i l&#224;m r&#245; vi&#7873;n v&#224; n&#7873;n c&#7911;a t&#7915;ng d&#242;ng s&#7843;n ph&#7849;m &#273;&#7875; nh&#7853;p li&#7879;u d&#7877; ph&#226;n bi&#7879;t h&#417;n.'),
            $text('R&#250;t g&#7885;n serial t&#7921; sinh cho tem QR/Barcode nh&#432;ng v&#7851;n ki&#7875;m tra duy nh&#7845;t tr&#234;n to&#224;n h&#7879; th&#7889;ng tr&#432;&#7899;c khi l&#432;u batch.'),
            $text('Chu&#7849;n h&#243;a t&#7921; g&#7897;p d&#242;ng s&#7843;n ph&#7849;m trong phi&#7871;u b&#225;n: ch&#7881; g&#7897;p khi c&#249;ng s&#7843;n ph&#7849;m v&#224; c&#249;ng t&#236;nh tr&#7841;ng serial, h&#224;ng c&#361; v&#224; h&#224;ng m&#7899;i lu&#244;n &#273;&#432;&#7907;c t&#225;ch ri&#234;ng.'),
        ],
        '1.10.23' => [
            $text('S&#7917;a hi&#7875;n th&#7883; k&#253; hi&#7879;u ti&#7873;n t&#7879; khi d&#7919; li&#7879;u c&#224;i &#273;&#7863;t c&#361; b&#7883; sai m&#227; h&#243;a, tr&#225;nh hi&#7875;n th&#7883; sai tr&#234;n B&#7843;ng &#273;i&#7873;u khi&#7875;n, K&#7871; to&#225;n, B&#7843;ng gi&#225;, V&#7853;n chuy&#7875;n v&#224; B&#7843;o h&#224;nh.'),
            $text('Gia c&#7889; n&#250;t Th&#234;m s&#7843;n ph&#7849;m trong phi&#7871;u mua/b&#225;n &#273;&#7875; b&#225;m theo v&#249;ng nh&#7853;p li&#7879;u khi cu&#7897;n danh s&#225;ch d&#242;ng s&#7843;n ph&#7849;m d&#224;i.'),
            $text('Chu&#7849;n h&#243;a CSS d&#249;ng chung gi&#7919;a local v&#224; hosting cho khung d&#242;ng s&#7843;n ph&#7849;m trong phi&#7871;u, h&#7841;n ch&#7871; sai kh&#225;c giao di&#7879;n sau khi c&#7853;p nh&#7853;t patch.'),
        ],
        '1.10.22' => [
            $text('Äá»“ng bá»™ CSS chá»n ngÃ y báº£o hÃ nh HÃ£ng/NPP giá»¯a app.css vÃ  features.css Ä‘á»ƒ local vÃ  hosting hiá»ƒn thá»‹ cÃ¹ng má»™t kiá»ƒu giao diá»‡n sau khi cáº­p nháº­t patch.'),
            $text('Äiá»u chá»‰nh logic tá»± gá»™p dÃ²ng sáº£n pháº©m trong phiáº¿u mua/bÃ¡n: chá»‰ gá»™p khi dÃ²ng Ä‘Ã£ cÃ³ dá»¯ liá»‡u Ä‘á»§ rÃµ nhÆ° serial, sá»‘ lÆ°á»£ng, Ä‘Æ¡n giÃ¡ hoáº·c tÃ¬nh tráº¡ng Ä‘Æ°á»£c xÃ¡c nháº­n, trÃ¡nh gá»™p nháº§m trÆ°á»›c khi chá»n hÃ ng cÅ©/hÃ ng má»›i.'),
            $text('Gia cá»‘ khung chá»n ngÃ y báº£o hÃ nh HÃ£ng/NPP Ä‘á»ƒ nÃºt lá»‹ch khÃ´ng lÃ m lá»‡ch form vÃ  khÃ´ng táº¡o cáº£m giÃ¡c cÃ³ hai Ã´ nháº­p ngÃ y riÃªng biá»‡t.'),
        ],
        '1.10.21' => [
            $text('B&#7893; sung autocomplete cho m&#7909;c ch&#7885;n s&#7843;n ph&#7849;m trong B&#7843;ng gi&#225;, gi&#250;p t&#236;m nhanh theo t&#234;n s&#7843;n ph&#7849;m ho&#7863;c SKU thay v&#236; ph&#7843;i cu&#7897;n danh s&#225;ch d&#224;i.'),
            $text('Tinh g&#7885;n khung ch&#7885;n ng&#224;y b&#7843;o h&#224;nh H&#227;ng/NPP &#273;&#7875; n&#250;t l&#7883;ch kh&#244;ng l&#224;m l&#7879;ch form v&#224; kh&#244;ng t&#7841;o c&#7843;m gi&#225;c c&#243; hai &#244; nh&#7853;p ng&#224;y.'),
            $text('S&#7917;a k&#253; hi&#7879;u ti&#7873;n t&#7879; tr&#234;n B&#7843;ng &#273;i&#7873;u khi&#7875;n v&#224; K&#7871; to&#225;n n&#7897;i b&#7897; &#273;&#7875; hi&#7875;n th&#7883; &#273;&#250;ng &#273;&#417;n v&#7883; &#273;&#7891;ng Vi&#7879;t Nam.'),
        ],
        '1.10.20' => [
            $text('C&#7889; &#273;&#7883;nh logic tab l&#224;m vi&#7879;c &#273;&#7875; kh&#244;ng t&#7841;o tr&#249;ng tab khi m&#7903; c&#249;ng m&#7897;t ch&#7913;c n&#259;ng v&#224; &#273;&#7891;ng nh&#7845;t URL gi&#7919;a local/hosting.'),
            $text('B&#7893; sung nh&#226;n vi&#234;n b&#225;n h&#224;ng tr&#234;n phi&#7871;u b&#225;n, th&#7889;ng k&#234; &#273;&#417;n b&#225;n theo nh&#226;n vi&#234;n v&#224; d&#249;ng &#273;&#250;ng t&#234;n nh&#226;n vi&#234;n tr&#234;n ch&#7919; k&#253; phi&#7871;u.'),
            $text('T&#7921; hi&#7875;n th&#7883; b&#7843;o h&#224;nh H&#227;ng/NPP c&#7911;a h&#224;ng c&#361; tr&#234;n phi&#7871;u mua khi serial c&#243; d&#7919; li&#7879;u h&#7907;p l&#7879; v&#224; &#7849;n l&#7921;a ch&#7885;n th&#7915;a tr&#234;n form.'),
            $text('Chu&#7849;n h&#243;a &#273;&#7883;nh d&#7841;ng ng&#224;y b&#7843;o h&#224;nh H&#227;ng/NPP, l&#224;m g&#7885;n n&#250;t ch&#7885;n ng&#224;y v&#224; c&#7843;i thi&#7879;n hi&#7875;n th&#7883; d&#242;ng s&#7843;n ph&#7849;m trong phi&#7871;u.'),
            $text('R&#250;t g&#7885;n serial sinh t&#7921; &#273;&#7897;ng, gi&#7919; ki&#7875;m tra duy nh&#7845;t v&#224; ch&#7881;nh b&#7889; c&#7909;c tem QR/Barcode.'),
            $text('B&#7893; sung c&#417; ch&#7871; t&#7921; s&#7917;a k&#253; hi&#7879;u ti&#7873;n t&#7879; b&#7883; sai m&#227; h&#243;a &#273;&#7875; tr&#225;nh hi&#7875;n th&#7883; sai tr&#234;n b&#7843;ng &#273;i&#7873;u khi&#7875;n.'),
        ],
        '1.10.19' => [
            $text('Chu&#7849;n h&#243;a tab l&#224;m vi&#7879;c &#273;&#7875; kh&#244;ng t&#7841;o tr&#249;ng tab c&#249;ng ch&#7913;c n&#259;ng v&#224; l&#224;m r&#245; tr&#7841;ng th&#225;i tab &#273;ang m&#7903; theo ki&#7875;u tr&#236;nh duy&#7879;t.'),
            $text('Tinh g&#7885;n &#244; ch&#7885;n s&#7843;n ph&#7849;m, &#273;&#7889;i t&#225;c trong phi&#7871;u mua b&#225;n b&#7857;ng c&#225;ch d&#249;ng autocomplete l&#224;m tr&#432;&#7901;ng nh&#7853;p ch&#237;nh v&#224; &#7849;n dropdown g&#7889;c.'),
            $text('C&#7843;i thi&#7879;n lu&#7891;ng serial h&#224;ng c&#361;: chu&#7849;n h&#243;a ng&#224;y b&#7843;o h&#224;nh H&#227;ng/NPP, t&#7921; g&#7897;p d&#242;ng s&#7843;n ph&#7849;m tr&#249;ng v&#224; kh&#244;ng g&#225;n b&#7843;o h&#224;nh H&#227;ng/NPP cho serial n&#7897;i b&#7897; t&#7921; t&#7841;o.'),
            $text('B&#7893; sung thi&#7871;t l&#7853;p &#273;&#417;n v&#7883; ti&#7873;n t&#7879; trong C&#224;i &#273;&#7863;t v&#224; c&#7853;p nh&#7853;t b&#7889; c&#7909;c tem QR/Barcode &#273;&#7875; th&#244;ng tin SKU, th&#7901;i gian, serial d&#7877; &#273;&#7885;c h&#417;n.'),
        ],
        '1.10.18' => [
            $text('Chu&#7849;n h&#243;a validation cho s&#7843;n ph&#7849;m, nh&#7853;p t&#7891;n kho, &#273;&#7889;i t&#225;c v&#224; d&#7919; li&#7879;u n&#7873;n &#273;&#7875; th&#244;ng b&#225;o r&#245; tr&#432;&#7901;ng c&#7847;n s&#7917;a khi nh&#7853;p thi&#7871;u ho&#7863;c sai d&#7919; li&#7879;u.'),
            $text('B&#7855;t l&#7895;i ng&#224;y b&#7843;o h&#224;nh H&#227;ng/NPP theo serial trong nh&#7853;p t&#7891;n kho, tr&#225;nh tr&#432;&#7901;ng h&#7907;p ng&#224;y sai &#273;&#7883;nh d&#7841;ng l&#224;m ph&#225;t sinh l&#7895;i 500.'),
            $text('Gia c&#7889; l&#432;u d&#7919; li&#7879;u khi c&#243; l&#7895;i database &#7903; c&#225;c m&#7909;c s&#7843;n ph&#7849;m, &#273;&#7889;i t&#225;c v&#224; danh m&#7909;c n&#7873;n, gi&#250;p ng&#432;&#7901;i d&#249;ng nh&#7853;n th&#244;ng b&#225;o c&#7909; th&#7875; thay v&#236; m&#224;n h&#236;nh l&#7895;i k&#7929; thu&#7853;t.'),
        ],
        '1.10.17' => [
            $text('Gia cá»‘ luá»“ng lÆ°u phiáº¿u mua, phiáº¿u bÃ¡n vÃ  bÃ¡o giÃ¡: kiá»ƒm tra sá»‘ dÃ²ng sáº£n pháº©m vÃ  váº­n chuyá»ƒn server nháº­n Ä‘Æ°á»£c Ä‘á»ƒ phÃ¡t hiá»‡n dá»¯ liá»‡u bá»‹ cáº¯t do giá»›i háº¡n hosting.'),
            $text('Bá»• sung thÃ´ng bÃ¡o cá»¥ thá»ƒ khi phiáº¿u cÃ³ dá»¯ liá»‡u quÃ¡ lá»›n hoáº·c sáº£n pháº©m thiáº¿u Ä‘Æ¡n vá»‹ tÃ­nh há»£p lá»‡, trÃ¡nh tráº£ vá» lá»—i 500 khÃ´ng rÃµ nguyÃªn nhÃ¢n.'),
            $text('Giá»¯ nguyÃªn dá»¯ liá»‡u ngÆ°á»i dÃ¹ng Ä‘Ã£ nháº­p khi validation tháº¥t báº¡i Ä‘á»ƒ nhÃ¢n viÃªn biáº¿t dÃ²ng nÃ o cáº§n sá»­a trÆ°á»›c khi lÆ°u láº¡i.'),
        ],
        '1.10.16' => [
            $text('Gia cá»‘ kiá»ƒm tra vai trÃ² vÃ  phÃ¢n quyá»n tÃ i khoáº£n Ä‘á»ƒ thÃ´ng bÃ¡o tá»« chá»‘i truy cáº­p luÃ´n dÃ¹ng ná»™i dung dá»‹ch rÃµ rÃ ng thay vÃ¬ lá»—i máº·c Ä‘á»‹nh.'),
            $text('Chuáº©n hÃ³a validation khi táº¡o vÃ  sá»­a tÃ i khoáº£n: vai trÃ², máº­t kháº©u vÃ  danh sÃ¡ch quyá»n Ä‘Æ°á»£c kiá»ƒm tra theo danh sÃ¡ch há»£p lá»‡, trÃ¡nh lÆ°u quyá»n khÃ´ng tá»“n táº¡i.'),
            $text('Bá»• sung thÃ´ng bÃ¡o song ngá»¯ cho lá»—i phÃ¢n quyá»n chi tiáº¿t, giÃºp super admin biáº¿t chÃ­nh xÃ¡c trÆ°á»ng cáº§n sá»­a khi cáº¥u hÃ¬nh tÃ i khoáº£n admin hoáº·c nhÃ¢n viÃªn.'),
        ],
        '1.10.15' => [
            $text('Gia cá»‘ luá»“ng lÆ°u phiáº¿u mua, phiáº¿u bÃ¡n vÃ  bÃ¡o giÃ¡ Ä‘á»ƒ lá»—i database hoáº·c lá»—i runtime Ä‘Æ°á»£c tráº£ vá» thÃ nh thÃ´ng bÃ¡o rÃµ rÃ ng thay vÃ¬ trang 500.'),
            $text('Bá»• sung thÃ´ng bÃ¡o validation cá»¥ thá»ƒ cho Ä‘á»‘i tÃ¡c, kho, ngÃ y láº­p phiáº¿u, thanh toÃ¡n, váº­n chuyá»ƒn, sáº£n pháº©m, serial number, Ä‘Æ¡n giÃ¡ vÃ  VAT.'),
            $text('Giá»›i háº¡n má»—i phiáº¿u tá»‘i Ä‘a 1.000 dÃ²ng sáº£n pháº©m vÃ  má»™t thÃ´ng tin váº­n chuyá»ƒn, Ä‘á»“ng thá»i cháº·n tá»•ng giÃ¡ trá»‹ phiáº¿u vÆ°á»£t 999.999.999.999 Ä‘á»ƒ trÃ¡nh lá»—i khi nháº­p dá»¯ liá»‡u lá»›n.'),
        ],
        '1.10.14' => [
            $text('Gá»™p cÃ¡c nhÃ³m ngÃ´n ngá»¯ bá»‹ khai bÃ¡o láº·p Ä‘á»ƒ trÃ¡nh PHP ghi Ä‘Ã¨ khÃ³a dá»‹ch khi cháº¡y trÃªn hosting.'),
            $text('Bá»• sung Ä‘áº§y Ä‘á»§ khÃ³a ngÃ´n ngá»¯ cho nháº­t kÃ½ thao tÃ¡c, chat ná»™i bá»™, thÃ´ng bÃ¡o, tá»“n kho vÃ  báº£ng Ä‘iá»u khiá»ƒn.'),
            $text('Gia cá»‘ hiá»ƒn thá»‹ vai trÃ² Ä‘á»‘i tÃ¡c vÃ  tiÃªu Ä‘á» phiáº¿u báº±ng báº£ng nhÃ£n rÃµ rÃ ng, trÃ¡nh lá»—i khÃ³a dá»‹ch Ä‘á»™ng khi dá»¯ liá»‡u cÅ© thiáº¿u giÃ¡ trá»‹.'),
            $text('Äiá»u chá»‰nh route bÃ¡o cÃ¡o Ä‘á»ƒ quyá»n Ä‘Æ°á»£c kiá»ƒm tra theo tá»«ng loáº¡i bÃ¡o cÃ¡o, giÃºp tÃ i khoáº£n chá»‰ cÃ³ quyá»n tá»“n kho váº«n má»Ÿ Ä‘Æ°á»£c bÃ¡o cÃ¡o tá»“n kho.'),
        ],
        '1.10.13' => [
            $text('Äiá»u hÆ°á»›ng tÃ i khoáº£n theo quyá»n Ä‘Æ°á»£c cáº¥p: tÃ i khoáº£n khÃ´ng cÃ³ quyá»n xem Báº£ng Ä‘iá»u khiá»ƒn sáº½ tá»± vÃ o trang Ä‘Æ°á»£c phÃ©p nhÆ° Tá»“n kho hoáº·c chá»©c nÄƒng Ä‘áº§u tiÃªn Ä‘Æ°á»£c phÃ¢n quyá»n.'),
            $text('áº¨n liÃªn káº¿t Báº£ng Ä‘iá»u khiá»ƒn trÃªn menu desktop/mobile khi tÃ i khoáº£n khÃ´ng Ä‘Æ°á»£c cáº¥p quyá»n xem, trÃ¡nh lá»™ dá»¯ liá»‡u tá»•ng há»£p vÆ°á»£t quyá»n.'),
            $text('Cáº­p nháº­t nÃºt quay láº¡i vÃ  tab lÃ m viá»‡c Ä‘á»ƒ dÃ¹ng trang máº·c Ä‘á»‹nh theo quyá»n, giÃºp tÃ i khoáº£n bá»‹ giá»›i háº¡n khÃ´ng bá»‹ Ä‘Æ°a vá» khu vá»±c khÃ´ng Ä‘Æ°á»£c phÃ©p.'),
        ],
        '1.10.12' => [
            $text('S&#7917;a Chat n&#7897;i b&#7897; &#273;&#7875; kh&#244;ng t&#7921; cu&#7897;n xu&#7889;ng tin nh&#7855;n m&#7899;i nh&#7845;t khi ng&#432;&#7901;i d&#249;ng &#273;ang &#273;&#7885;c tin c&#361;, &#273;&#7891;ng th&#7901;i b&#7893; sung n&#250;t Tin m&#7899;i nh&#7845;t trong khung h&#7897;i tho&#7841;i.'),
            $text('B&#7893; sung t&#236;m nhanh &#273;&#7889;i t&#225;c v&#224; s&#7843;n ph&#7849;m khi l&#7853;p phi&#7871;u mua, phi&#7871;u b&#225;n, b&#225;o gi&#225; &#273;&#7875; g&#245; t&#234;n, SKU ho&#7863;c s&#7889; &#273;i&#7879;n tho&#7841;i v&#224; ch&#7885;n t&#7915; g&#7907;i &#253;.'),
            $text('Gi&#7919; l&#7841;i serial &#273;&#227; nh&#7853;p khi t&#7841;o nhanh serial c&#242;n thi&#7871;u cho phi&#7871;u mua, tr&#225;nh ghi &#273;&#232; danh s&#225;ch serial h&#7907;p l&#7879;.'),
            $text('B&#7893; sung b&#7897; l&#7885;c th&#7901;i gian cho danh s&#225;ch ch&#7913;ng t&#7915; mua, b&#225;n, b&#225;o gi&#225; v&#224; th&#7889;ng k&#234; &#273;&#417;n b&#225;n theo ng&#432;&#7901;i b&#225;n.'),
        ],
        '1.10.11' => [
            $text('CÃ i Ä‘áº·t Laravel Tinker cho mÃ´i trÆ°á»ng local Ä‘á»ƒ kiá»ƒm tra nhanh cáº¥u hÃ¬nh, ngÃ´n ngá»¯, dá»¯ liá»‡u vÃ  phÃ¢n quyá»n báº±ng chÃ­nh á»©ng dá»¥ng Ä‘ang cháº¡y.'),
            $text('Chuáº©n hÃ³a thÃ´ng bÃ¡o cá»§a káº¿ toÃ¡n, nháº­t kÃ½ thao tÃ¡c, quáº£n lÃ½ file upload vÃ  cáº­p nháº­t há»‡ thá»‘ng sang file ngÃ´n ngá»¯ Ä‘á»ƒ giáº£m rá»§i ro lá»—i font khi Ä‘Ã³ng patch.'),
            $text('Kiá»ƒm tra láº¡i báº±ng Tinker: á»©ng dá»¥ng váº«n dÃ¹ng MySQL, tiáº¿ng Viá»‡t/tiáº¿ng Anh tráº£ Ä‘Ãºng ná»™i dung vÃ  quyá»n máº·c Ä‘á»‹nh cá»§a super admin, admin, nhÃ¢n viÃªn khÃ´ng bá»‹ thay Ä‘á»•i.'),
        ],
        '1.10.10' => [
            $text('Chuáº©n hÃ³a thÃªm cÃ¡c thÃ´ng bÃ¡o import sáº£n pháº©m, chat ná»™i bá»™ vÃ  thÃ´ng bÃ¡o há»‡ thá»‘ng sang file ngÃ´n ngá»¯ Ä‘á»ƒ giáº£m rá»§i ro lá»—i font khi phÃ¡t hÃ nh patch.'),
            $text('LÃ m sáº¡ch file ngÃ´n ngá»¯ tiáº¿ng Viá»‡t vÃ  tiáº¿ng Anh cho cÃ¡c nhÃ³m thao tÃ¡c, cÃ i Ä‘áº·t, Ä‘á»‘i tÃ¡c, giÃ¡ bÃ¡n, VAT, import, chat, thÃ´ng bÃ¡o, tÃ i khoáº£n, phÃ¢n quyá»n vÃ  lá»—i há»‡ thá»‘ng.'),
            $text('Gia cá»‘ migration phÃ¢n quyá»n Ä‘á»ƒ cÃ³ thá»ƒ cháº¡y láº¡i an toÃ n trÃªn hosting khi báº£ng phÃ¢n quyá»n hoáº·c báº£ng cÃ i Ä‘áº·t Ä‘Ã£ tá»“n táº¡i.'),
            $text('Bá»• sung kiá»ƒm quyá»n cho dá»¯ liá»‡u tÃ¹y chá»n giao dá»‹ch, chá»‰ tÃ i khoáº£n cÃ³ quyá»n táº¡o phiáº¿u mua, phiáº¿u bÃ¡n hoáº·c bÃ¡o giÃ¡ má»›i Ä‘Æ°á»£c truy cáº­p giÃ¡ vÃ  serial phá»¥c vá»¥ láº­p phiáº¿u.'),
        ],
        '1.10.9' => [
            $text('Bá»• sung lá»›p phÃ¢n quyá»n chi tiáº¿t á»Ÿ táº§ng route vÃ  controller cho sáº£n pháº©m, Ä‘á»‘i tÃ¡c, mua bÃ¡n, kho, váº­t tÆ°, káº¿ toÃ¡n, cÃ i Ä‘áº·t, máº«u phiáº¿u, tÃ i khoáº£n, file upload, cáº­p nháº­t há»‡ thá»‘ng vÃ  nháº­t kÃ½.'),
            $text('Cáº­p nháº­t menu desktop/mobile Ä‘á»ƒ chá»‰ hiá»ƒn thá»‹ cÃ¡c chá»©c nÄƒng tÃ i khoáº£n hiá»‡n táº¡i Ä‘Æ°á»£c phÃ©p sá»­ dá»¥ng, trÃ¡nh lá»™ thao tÃ¡c vÆ°á»£t quyá»n.'),
            $text('Chuáº©n hÃ³a quyá»n máº·c Ä‘á»‹nh khi táº¡o tÃ i khoáº£n má»›i: admin nháº­n bá»™ quyá»n quáº£n trá»‹ thÃ´ng thÆ°á»ng, nhÃ¢n viÃªn máº·c Ä‘á»‹nh chá»‰ cÃ³ quyá»n xem tá»“n kho, super admin giá»¯ toÃ n quyá»n.'),
            $text('HoÃ n thiá»‡n ná»n táº£ng Ä‘a ngÃ´n ngá»¯ cho form tÃ i khoáº£n vÃ  nhÃ£n phÃ¢n quyá»n, chuáº©n bá»‹ chuyá»ƒn dáº§n cÃ¡c giao diá»‡n cÃ²n láº¡i sang file lang Ä‘á»ƒ giáº£m lá»—i font khi phÃ¡t hÃ nh patch.'),
            $text('Chuyá»ƒn thÃ´ng bÃ¡o lÆ°u, xÃ³a vÃ  validation cá»§a Ä‘á»‘i tÃ¡c, báº£ng giÃ¡, danh sÃ¡ch VAT sang file lang Ä‘á»ƒ trÃ¡nh lá»—i mÃ£ hÃ³a chá»¯ khi triá»ƒn khai lÃªn hosting.'),
        ],
        '1.10.8' => [
            $text('S&#7917;a m&#7851;u PDF b&#225;o c&#225;o &#273;&#7875; khung A4 kh&#244;ng b&#7883; l&#7879;ch ho&#7863;c tr&#224;n sang ph&#7843;i khi xu&#7845;t b&#225;o c&#225;o thu chi, t&#7891;n kho v&#224; b&#7843;o h&#224;nh.'),
            $text('C&#7853;p nh&#7853;t b&#225;o c&#225;o thu chi theo th&#7901;i gian: t&#237;nh &#273;&#250;ng phi&#7871;u thu, phi&#7871;u chi v&#224; b&#7893; sung b&#7843;ng t&#7893;ng h&#7907;p theo ng&#224;y.'),
            $text('Chuy&#7875;n li&#234;n k&#7871;t b&#225;o c&#225;o v&#7873; &#273;&#250;ng nh&#243;m nghi&#7879;p v&#7909;: b&#225;o c&#225;o t&#7891;n kho trong Kho, b&#225;o c&#225;o thu chi trong K&#7871; to&#225;n v&#224; b&#225;o c&#225;o b&#7843;o h&#224;nh trong B&#7843;o h&#224;nh.'),
            $text('&#272;&#7891;ng b&#7897; b&#7843;n in/PDF b&#225;o c&#225;o b&#7843;o h&#224;nh v&#7899;i th&#7889;ng k&#234; theo tr&#7841;ng th&#225;i v&#224; lo&#7841;i h&#7891; s&#417;.'),
        ],
        '1.10.7' => [
            $text('B&#7893; sung n&#7873;n t&#7843;ng &#273;a ng&#244;n ng&#7919; cho giao di&#7879;n v&#224; validation, m&#7863;c &#273;&#7883;nh ti&#7871;ng Anh v&#224; c&#243; th&#7875; chuy&#7875;n sang ti&#7871;ng Vi&#7879;t trong C&#224;i &#273;&#7863;t.'),
            $text('Chu&#7849;n h&#243;a form T&#224;i kho&#7843;n v&#224; C&#224;i &#273;&#7863;t sang key d&#7883;ch, lo&#7841;i b&#7887; chu&#7895;i ti&#7871;ng Vi&#7879;t b&#7883; sai m&#227; h&#243;a trong c&#225;c khu v&#7921;c n&#224;y.'),
            $text('B&#7893; sung n&#7873;n t&#7843;ng ph&#226;n quy&#7873;n chi ti&#7871;t theo module v&#224; thao t&#225;c cho t&#224;i kho&#7843;n admin/nh&#226;n vi&#234;n, super admin gi&#7919; to&#224;n quy&#7873;n.'),
        ],
        '1.10.6' => [
            $text('B&#7893; sung module B&#225;o c&#225;o v&#7899;i ba nh&#243;m: t&#7891;n kho, thu chi v&#224; b&#7843;o h&#224;nh, k&#232;m b&#7897; l&#7885;c theo kho, th&#7901;i gian, tr&#7841;ng th&#225;i v&#224; lo&#7841;i h&#7891; s&#417;.'),
            $text('Th&#234;m ch&#7913;c n&#259;ng in v&#224; xu&#7845;t PDF cho t&#7915;ng b&#225;o c&#225;o, d&#249;ng m&#7851;u ri&#234;ng &#273;&#7875; gi&#7919; b&#7889; c&#7909;c A4 &#7893;n &#273;&#7883;nh tr&#234;n local v&#224; hosting.'),
            $text('B&#7893; sung nh&#243;m menu B&#225;o c&#225;o tr&#234;n desktop v&#224; mobile; nh&#226;n vi&#234;n ch&#7881; xem b&#225;o c&#225;o t&#7891;n kho, admin v&#224; super admin xem th&#234;m thu chi, b&#7843;o h&#224;nh.'),
        ],
        '1.10.5' => [
            $text('B&#7893; sung l&#7899;p kh&#244;i ph&#7909;c tab l&#224;m vi&#7879;c ngay trong layout, gi&#250;p danh s&#225;ch tab v&#7851;n ho&#7841;t &#273;&#7897;ng khi app.js tr&#234;n hosting c&#242;n b&#7883; cache.'),
            $text('T&#225;ch kh&#243;a l&#432;u tab theo t&#7915;ng domain v&#224; &#273;&#432;&#7901;ng d&#7851;n web app, tr&#225;nh c&#225;c b&#7843;n hosting kh&#225;c nhau ghi &#273;&#232; l&#7883;ch s&#7917; tab c&#7911;a nhau.'),
            $text('Th&#234;m fallback cookie cho danh s&#225;ch tab khi tr&#236;nh duy&#7879;t ho&#7863;c extension kh&#244;ng cho localStorage ghi d&#7919; li&#7879;u.'),
        ],
        '1.10.4' => [
            $text('B&#7893; sung header b&#7843;o m&#7853;t v&#224; charset UTF-8 &#7893;n &#273;&#7883;nh cho response HTML/JSON do Laravel tr&#7843; v&#7873;.'),
            $text('Gia c&#7889; .htaccess cho CSS, JavaScript, h&#236;nh &#7843;nh v&#224; font: th&#234;m X-Content-Type-Options, Content-Type ph&#249; h&#7907;p v&#224; cache-control d&#7921;a tr&#234;n version query.'),
            $text('Gi&#7843;m c&#225;c c&#7843;nh b&#225;o DevTools li&#234;n quan Content-Type, Cache-Control, Pragma/Expires v&#224; X-Content-Type-Options tr&#234;n hosting cPanel.'),
        ],
        '1.10.3' => [
            $text('B&#7893; sung controller S&#7843;n ph&#7849;m v&#224;o patch rollup &#273;&#7875; trang danh s&#225;ch s&#7843;n ph&#7849;m nh&#7853;n &#273;&#7911; d&#7919; li&#7879;u cho popup t&#7841;o nhanh.'),
            $text('Th&#234;m tab hi&#7875;n th&#7883; d&#7921; ph&#242;ng ngay trong HTML, gi&#250;p kh&#244;ng gian l&#224;m vi&#7879;c v&#7851;n c&#243; tab hi&#7879;n t&#7841;i khi tr&#236;nh duy&#7879;t ho&#7863;c hosting ch&#432;a t&#7843;i xong JavaScript m&#7899;i.'),
            $text('&#7848;n n&#250;t &#272;&#243;ng tab kh&#225;c m&#7863;c &#273;&#7883;nh cho t&#7899;i khi JavaScript x&#225;c nh&#7853;n c&#243; nhi&#7873;u tab, tr&#225;nh giao di&#7879;n th&#7915;a n&#250;t sau khi c&#7853;p nh&#7853;t.'),
        ],
        '1.10.2' => [
            $text('Gia c&#7889; b&#7897; c&#7853;p nh&#7853;t &#273;&#7875; &#273;&#7885;c &#273;&#250;ng patch ZIP tr&#234;n hosting d&#249; file &#273;&#432;&#7907;c n&#233;n t&#7915; Windows, cPanel ho&#7863;c c&#243; th&#432; m&#7909;c b&#7885;c ngo&#224;i.'),
            $text('Chu&#7849;n h&#243;a c&#244;ng c&#7909; build patch n&#7897;i b&#7897; &#273;&#7875; lu&#244;n ghi payload b&#7857;ng d&#7845;u /, tr&#225;nh l&#7895;i thi&#7871;u file khi upload l&#234;n hosting Linux.'),
            $text('Ph&#225;t h&#224;nh patch rollup t&#7915; 1.10.0 l&#234;n 1.10.2, bao g&#7891;m giao di&#7879;n tab l&#224;m vi&#7879;c, danh s&#225;ch thu g&#7885;n v&#224; c&#225;c b&#7843;o v&#7879; cache sau c&#7853;p nh&#7853;t.'),
        ],
        '1.10.1' => [
            $text('ÄÆ°a thao tÃ¡c táº¡o sáº£n pháº©m vá» popup ngay trÃªn danh sÃ¡ch Sáº£n pháº©m, váº«n há»— trá»£ SKU tá»± Ä‘á»™ng hoáº·c nháº­p tay khÃ´ng trÃ¹ng.'),
            $text('Chuáº©n hÃ³a Nháº­t kÃ½ Ä‘Äƒng nháº­p theo dáº¡ng báº£ng gá»n trÃªn desktop vÃ  tháº» thu gá»n trÃªn mobile, khÃ´ng cÃ²n Ã©p thÃ´ng tin thiáº¿t bá»‹ thÃ nh chá»¯ dá»c.'),
            $text('Äá»•i NhÃ³m / loáº¡i sáº£n pháº©m sang danh sÃ¡ch thu gá»n giá»‘ng Sáº£n pháº©m trÃªn mobile, Ä‘á»“ng thá»i giá»¯ breadcrumb chip rÃµ rÃ ng trÃªn desktop.'),
        ],
        '1.10.0' => [
            $text('ThÃªm khÃ´ng gian lÃ m viá»‡c dáº¡ng tab ngang trÃªn desktop, giÃºp má»Ÿ láº¡i nhanh cÃ¡c trang Ä‘ang dÃ¹ng nhÆ° Sáº£n pháº©m, Mua vÃ o, Tá»“n kho hoáº·c CÃ i Ä‘áº·t.'),
            $text('Ghi nhá»› tá»‘i Ä‘a 10 tab gáº§n Ä‘Ã¢y theo tá»«ng trÃ¬nh duyá»‡t, cÃ³ thá»ƒ Ä‘Ã³ng tá»«ng tab hoáº·c Ä‘Ã³ng nhanh cÃ¡c tab khÃ¡c mÃ  khÃ´ng áº£nh hÆ°á»Ÿng dá»¯ liá»‡u trong há»‡ thá»‘ng.'),
            $text('Tá»‘i Æ°u mobile báº±ng nÃºt Tab gáº§n Ä‘Ã¢y dáº¡ng thu gá»n, trÃ¡nh lÃ m vá»¡ giao diá»‡n vÃ  khÃ´ng táº¡o thanh kÃ©o ngang toÃ n trang.'),
        ],
        '1.9.60' => [
            $text('Gom c&#7909;m Thao t&#225;c trong danh s&#225;ch Mua v&#224;o, B&#225;n ra v&#224; B&#225;o gi&#225; th&#224;nh menu thu g&#7885;n, gi&#7843;m r&#7889;i m&#7855;t nh&#432;ng v&#7851;n gi&#7919; &#273;&#7911; Xem/S&#7917;a/In/PDF/X&#243;a v&#224; x&#225;c nh&#7853;n thanh to&#225;n.'),
            $text('Thi&#7871;t k&#7871; l&#7841;i Nh&#7853;t k&#253; thao t&#225;c v&#7899;i badge h&#224;nh &#273;&#7897;ng, b&#7897; l&#7885;c g&#7885;n v&#224; khung chi ti&#7871;t m&#7903; r&#7897;ng d&#7877; &#273;&#7885;c h&#417;n tr&#234;n desktop/mobile.'),
            $text('B&#7893; sung CSS b&#7843;o v&#7879; cho menu thao t&#225;c v&#224; b&#7843;ng audit, gi&#250;p giao di&#7879;n &#237;t ph&#7909; thu&#7897;c v&#224;o cache CSS c&#361; tr&#234;n hosting.'),
        ],
        '1.9.59' => [
            $text('Gia c&#7889; giao di&#7879;n mobile cho danh s&#225;ch Mua v&#224;o, B&#225;n ra, B&#225;o gi&#225; v&#224; T&#7891;n kho b&#7857;ng style nh&#250;ng tr&#7921;c ti&#7871;p trong view, gi&#7843;m ph&#7909; thu&#7897;c v&#224;o cache CSS tr&#234;n hosting.'),
            $text('T&#225;ch h&#7859;n b&#7843;ng desktop v&#224; danh s&#225;ch mobile, b&#7843;o &#273;&#7843;m m&#224;n h&#236;nh nh&#7887; ch&#7881; hi&#7875;n d&#7841;ng d&#242;ng t&#243;m t&#7855;t c&#243; th&#7875; m&#7903; chi ti&#7871;t.'),
            $text('B&#7893; sung c&#225;c quy t&#7855;c ch&#7889;ng tr&#224;n ch&#7919; cho t&#234;n s&#7843;n ph&#7849;m, m&#227; phi&#7871;u, &#273;&#7889;i t&#225;c v&#224; th&#244;ng tin t&#243;m t&#7855;t tr&#234;n mobile.'),
        ],
        '1.9.58' => [
            $text('B&#7893; sung &#244; SKU trong popup T&#7841;o s&#7843;n ph&#7849;m nhanh c&#7911;a phi&#7871;u mua: b&#7887; tr&#7889;ng th&#236; h&#7879; th&#7889;ng t&#7921; t&#7841;o, nh&#7853;p tay th&#236; ki&#7875;m tra kh&#244;ng tr&#249;ng tr&#432;&#7899;c khi l&#432;u.'),
            $text('R&#250;t g&#7885;n giao di&#7879;n mobile cho danh s&#225;ch Mua/B&#225;n/B&#225;o gi&#225; theo d&#7841;ng d&#242;ng t&#243;m t&#7855;t, c&#243; th&#7875; m&#7903; chi ti&#7871;t khi c&#7847;n thao t&#225;c th&#234;m.'),
            $text('B&#7893; sung ki&#7875;u danh s&#225;ch mobile g&#7885;n cho T&#7891;n kho, gi&#7919; th&#244;ng tin ch&#237;nh tr&#234;n m&#7897;t d&#242;ng v&#224; &#273;&#432;a th&#244;ng tin ph&#7909; v&#224;o ph&#7847;n m&#7903; r&#7897;ng.'),
        ],
        '1.9.57' => [
            $text('Batch t&#7841;o nhanh trong phi&#7871;u mua &#273;&#432;&#7907;c gi&#7919; &#7903; tr&#7841;ng th&#225;i t&#7841;m v&#224; kh&#244;ng hi&#7875;n th&#7883; trong C&#244;ng c&#7909; Serial / QR / Barcode cho t&#7899;i khi phi&#7871;u mua &#273;&#432;&#7907;c l&#432;u th&#224;nh c&#244;ng.'),
            $text('Khi l&#432;u phi&#7871;u mua, h&#7879; th&#7889;ng x&#225;c nh&#7853;n batch t&#7841;m &#273;&#250;ng s&#7843;n ph&#7849;m, &#273;&#250;ng serial v&#224; chuy&#7875;n batch sang tr&#7841;ng th&#225;i &#273;&#227; g&#7855;n v&#7899;i t&#7891;n kho.'),
            $text('Khi x&#243;a nh&#225;p, h&#7911;y phi&#7871;u ho&#7863;c r&#7901;i trang tr&#432;&#7899;c khi l&#432;u, h&#7879; th&#7889;ng d&#7885;n batch t&#7841;m &#273;&#7875; tr&#225;nh serial/tem m&#7891; c&#244;i.'),
        ],
        '1.9.56' => [
            $text('R&#250;t g&#7885;n t&#234;n c&#7897;t C&#226;y nh&#243;m / lo&#7841;i s&#7843;n ph&#7849;m th&#224;nh Nh&#243;m / lo&#7841;i s&#7843;n ph&#7849;m &#273;&#7875; d&#7877; nh&#236;n h&#417;n tr&#234;n desktop v&#224; mobile.'),
            $text('Nh&#250;ng style breadcrumb chip tr&#7921;c ti&#7871;p v&#224;o trang Nh&#243;m / lo&#7841;i s&#7843;n ph&#7849;m, gi&#250;p local v&#224; hosting hi&#7875;n th&#7883; c&#7897;t n&#224;y &#273;&#7891;ng nh&#7845;t.'),
            $text('L&#224;m s&#7841;ch l&#7841;i view Nh&#243;m / lo&#7841;i s&#7843;n ph&#7849;m b&#7857;ng UTF-8, gi&#7843;m r&#7911;i ro sai font khi tri&#7875;n khai patch tr&#234;n hosting.'),
        ],
        '1.9.55' => [
            $text('Thay giao di&#7879;n ph&#226;n trang m&#7863;c &#273;&#7883;nh c&#7911;a Laravel b&#7857;ng ph&#226;n trang n&#7897;i b&#7897; g&#7885;n, kh&#244;ng d&#249;ng SVG m&#361;i t&#234;n ph&#243;ng to.'),
            $text('Chu&#7849;n h&#243;a n&#250;t Tr&#432;&#7899;c, Sau v&#224; s&#7889; trang tr&#234;n desktop/mobile &#273;&#7875; kh&#244;ng l&#224;m v&#7905; layout danh s&#225;ch.'),
            $text('B&#7893; sung CSS b&#7843;o v&#7879; cho ph&#226;n trang, gi&#250;p c&#225;c b&#7843;ng c&#243; nhi&#7873;u trang hi&#7875;n th&#7883; &#273;&#7891;ng b&#7897; sau khi c&#7853;p nh&#7853;t patch.'),
        ],
        '1.9.54' => [
            $text('Chu&#7849;n h&#243;a b&#7843;ng Nh&#243;m / lo&#7841;i s&#7843;n ph&#7849;m, &#272;&#417;n v&#7883; t&#237;nh v&#224; c&#225;c danh s&#225;ch d&#249;ng chung tr&#234;n mobile theo d&#7841;ng th&#7867;, tr&#225;nh b&#7867; ch&#7919; t&#7915;ng k&#253; t&#7921;.'),
            $text('B&#7893; sung quy t&#7855;c CSS chung cho mobile-table &#273;&#7875; nh&#227;n c&#7897;t, n&#7897;i dung v&#224; n&#250;t thao t&#225;c hi&#7875;n th&#7883; &#273;&#7891;ng b&#7897; gi&#7919;a c&#225;c ch&#7913;c n&#259;ng.'),
            $text('Hi&#7875;n th&#7883; gi&#225; tr&#7883; Kh&#244;ng &#225;p d&#7909;ng theo d&#7841;ng badge nh&#7865;, gi&#250;p b&#7843;ng d&#7877; nh&#236;n h&#417;n tr&#234;n m&#224;n h&#236;nh nh&#7887;.'),
        ],
        '1.9.53' => [
            $text('Chu&#7849;n h&#243;a selector Hi&#7875;n th&#7883; s&#7889; d&#242;ng trong ph&#226;n trang b&#7857;ng markup v&#224; CSS t&#7921; b&#7843;o v&#7879;, gi&#250;p local v&#224; hosting hi&#7875;n th&#7883; &#273;&#7891;ng nh&#7845;t.'),
            $text('Gi&#7919; selector s&#7889; d&#242;ng d&#7841;ng g&#7885;n, label v&#224; danh s&#225;ch ch&#7885;n n&#7857;m c&#249;ng h&#224;ng tr&#234;n desktop, kh&#244;ng b&#7883; k&#233;o full-width do cache CSS c&#361;.'),
            $text('L&#224;m s&#7841;ch n&#7897;i dung ti&#7871;ng Vi&#7879;t trong partial ph&#226;n trang, tr&#225;nh hi&#7875;n th&#7883; sai font &#7903; c&#225;c trang danh s&#225;ch.'),
        ],
        '1.9.52' => [
            $text('Chu&#7849;n h&#243;a c&#7897;t Thao t&#225;c b&#7857;ng CSS b&#7843;o v&#7879; ngay trong layout chung, gi&#250;p c&#225;c b&#7843;ng Mua/B&#225;n, Lo&#7841;i s&#7843;n ph&#7849;m, VAT, &#272;&#7889;i t&#225;c, T&#224;i kho&#7843;n v&#224; c&#225;c danh s&#225;ch kh&#225;c gi&#7919; n&#250;t c&#249;ng h&#224;ng v&#7899;i &#273;&#432;&#7901;ng k&#7867;.'),
            $text('C&#7843;i thi&#7879;n m&#224;n Nh&#243;m / lo&#7841;i s&#7843;n ph&#7849;m: hi&#7875;n th&#7883; c&#226;y danh m&#7909;c theo chip breadcrumb gi&#7889;ng c&#7897;t Lo&#7841;i trong danh s&#225;ch S&#7843;n ph&#7849;m.'),
            $text('L&#224;m s&#7841;ch m&#227; hi&#7875;n th&#7883; c&#226;y lo&#7841;i s&#7843;n ph&#7849;m, tr&#225;nh k&#253; t&#7921; g&#7841;ch c&#7845;p b&#7883; sai m&#227; h&#243;a tr&#234;n hosting.'),
        ],
        '1.9.51' => [
            $text('B&#7893; sung ph&#226;n trang chu&#7849;n 10/20/30/50 d&#242;ng cho c&#225;c danh s&#225;ch ch&#237;nh: S&#7843;n ph&#7849;m, Lo&#7841;i s&#7843;n ph&#7849;m, B&#7843;ng gi&#225;, &#272;&#7889;i t&#225;c, Mua/B&#225;n/B&#225;o gi&#225;, VAT, T&#224;i kho&#7843;n, V&#7853;n chuy&#7875;n, Nh&#7853;t k&#253; v&#224; c&#225;c danh s&#225;ch nghi&#7879;p v&#7909; li&#234;n quan.'),
            $text('M&#7863;c &#273;&#7883;nh hi&#7875;n th&#7883; 20 d&#242;ng m&#7895;i trang &#273;&#7875; gi&#7843;m cu&#7897;n d&#224;i khi d&#7919; li&#7879;u t&#259;ng l&#234;n.'),
            $text('Gi&#7919; nguy&#234;n b&#7897; l&#7885;c, t&#7915; kh&#243;a t&#236;m ki&#7871;m v&#224; tr&#7841;ng th&#225;i khi &#273;&#7893;i s&#7889; d&#242;ng hi&#7875;n th&#7883; ho&#7863;c chuy&#7875;n trang.'),
        ],
        '1.9.50' => [
            $text('Chu&#7849;n h&#243;a c&#7897;t Thao t&#225;c cho c&#225;c b&#7843;ng Mua/B&#225;n, Lo&#7841;i s&#7843;n ph&#7849;m, &#272;&#417;n v&#7883; t&#237;nh, B&#7843;o h&#224;nh, VAT, &#272;&#7889;i t&#225;c v&#224; T&#224;i kho&#7843;n.'),
            $text('Gi&#7919; &#244; thao t&#225;c l&#224; table-cell tr&#234;n desktop, ch&#7881; d&#249;ng inline-flex cho n&#250;t v&#224; form b&#234;n trong &#273;&#7875; &#273;&#432;&#7901;ng k&#7867; h&#224;ng th&#7859;ng h&#224;ng.'),
            $text('Chu&#7849;n h&#243;a n&#7897;i dung changelog v&#224; ghi ch&#250; patch b&#7857;ng ti&#7871;ng Vi&#7879;t c&#243; d&#7845;u, r&#245; r&#224;ng v&#224; ph&#249; h&#7907;p khi tri&#7875;n khai cho kh&#225;ch h&#224;ng.'),
        ],
        '1.9.49' => [
            $text('T&#225;ch c&#7909;m n&#250;t trong c&#7897;t Thao t&#225;c c&#7911;a danh s&#225;ch S&#7843;n ph&#7849;m ra kh&#7887;i &#244; b&#7843;ng, gi&#250;p &#273;&#432;&#7901;ng k&#7867; h&#224;ng v&#224; c&#7909;m n&#250;t hi&#7875;n th&#7883; th&#7859;ng h&#224;ng.'),
        ],
        '1.9.48' => [
            $text('Thu g&#7885;n c&#7897;t Thao t&#225;c trong danh s&#225;ch S&#7843;n ph&#7849;m v&#224; cho c&#7909;m n&#250;t b&#225;m tr&#225;i trong c&#7897;t, x&#243;a kho&#7843;ng r&#7895;ng tr&#432;&#7899;c n&#250;t S&#7917;a/X&#243;a.'),
        ],
        '1.9.47' => [
            $text('Canh l&#7841;i c&#7897;t Thao t&#225;c trong danh s&#225;ch S&#7843;n ph&#7849;m: header, c&#7909;m n&#250;t v&#224; t&#7915;ng n&#250;t c&#249;ng t&#226;m, c&#249;ng chi&#7873;u cao &#273;&#7875; kh&#244;ng c&#242;n l&#7879;ch tr&#234;n hosting.'),
        ],
        '1.9.46' => [
            $text('&#272;&#7893;i cache-busting CSS/JS sang m&#227; hash theo n&#7897;i dung file &#273;&#7875; hosting lu&#244;n t&#7843;i &#273;&#250;ng giao di&#7879;n m&#7899;i sau khi c&#7853;p nh&#7853;t patch.'),
            $text('Gi&#7843;m cache t&#297;nh CSS/JS tr&#234;n hosting v&#224; nh&#250;ng CSS ch&#7889;ng v&#7905; tr&#7921;c ti&#7871;p cho trang S&#7843;n ph&#7849;m, tr&#225;nh t&#234;n s&#7843;n ph&#7849;m d&#224;i l&#224;m l&#7879;ch b&#7843;ng khi app.css c&#242;n b&#7883; gi&#7919; cache.'),
        ],
        '1.9.45' => [
            $text('Kh&#243;a c&#7897;t t&#234;n s&#7843;n ph&#7849;m tr&#234;n b&#7843;ng desktop, gi&#7899;i h&#7841;n t&#234;n d&#224;i t&#7889;i &#273;a 2 d&#242;ng &#273;&#7875; kh&#244;ng l&#224;m v&#7905; layout.'),
            $text('C&#7889; &#273;&#7883;nh t&#7927; l&#7879; c&#225;c c&#7897;t trong danh s&#225;ch S&#7843;n ph&#7849;m v&#224; gi&#7919; n&#250;t thao t&#225;c th&#7859;ng h&#224;ng khi t&#234;n s&#7843;n ph&#7849;m r&#7845;t d&#224;i.'),
        ],
        '1.9.44' => [
            $text('T&#7889;i &#432;u hi&#7875;n th&#7883; t&#234;n s&#7843;n ph&#7849;m d&#224;i trong T&#7891;n kho v&#224; S&#7843;n ph&#7849;m: gi&#7899;i h&#7841;n s&#7889; d&#242;ng, gi&#7919; layout g&#7885;n v&#224; v&#7851;n xem &#273;&#432;&#7907;c t&#234;n &#273;&#7847;y &#273;&#7911; khi hover.'),
            $text('Hi&#7875;n th&#7883; Nh&#243;m/Lo&#7841;i s&#7843;n ph&#7849;m theo d&#7841;ng breadcrumb chip r&#245; t&#7847;ng cha/con/ch&#225;u thay v&#236; chu&#7895;i d&#224;i kh&#243; nh&#236;n.'),
            $text('Ch&#7881;nh danh s&#225;ch Lo&#7841;i s&#7843;n ph&#7849;m sang th&#7909;t c&#7845;p b&#7857;ng CSS, kh&#244;ng d&#249;ng k&#253; t&#7921; c&#226;y d&#7877; l&#7895;i font tr&#234;n hosting.'),
        ],
        '1.9.43' => [
            $text('Gia c&#7889; CSS ri&#234;ng cho m&#224;n T&#7891;n kho ngay trong view, gi&#250;p hosting hi&#7875;n th&#7883; t&#7893;ng t&#7891;n theo lo&#7841;i s&#7843;n ph&#7849;m d&#7841;ng l&#432;&#7899;i g&#7885;n g&#224;ng ngay c&#7843; khi file CSS chung b&#7883; cache.'),
            $text('Th&#234;m h&#7895; tr&#7907; CSS theo t&#7915;ng trang trong layout chung &#273;&#7875; c&#225;c m&#224;n sau c&#243; th&#7875; t&#7921; ch&#7889;ng l&#7895;i cache giao di&#7879;n tr&#234;n hosting.'),
        ],
        '1.9.42' => [
            $text('T&#7891;n kho s&#7855;p x&#7871;p t&#7893;ng t&#7891;n theo lo&#7841;i s&#7843;n ph&#7849;m v&#224; danh s&#225;ch s&#7843;n ph&#7849;m theo s&#7889; l&#432;&#7907;ng t&#7891;n gi&#7843;m d&#7847;n.'),
            $text('B&#7893; sung ph&#226;n trang v&#224; l&#7921;a ch&#7885;n s&#7889; m&#7909;c hi&#7875;n th&#7883; cho t&#7893;ng t&#7891;n theo lo&#7841;i v&#224; danh s&#225;ch t&#7891;n kho.'),
            $text('T&#7889;i &#432;u l&#432;&#7899;i t&#7893;ng t&#7891;n kho theo lo&#7841;i s&#7843;n ph&#7849;m &#273;&#7875; v&#7915;a khung hi&#7875;n th&#7883; tr&#234;n desktop v&#224; mobile.'),
            $text('V&#225; t&#432;&#417;ng th&#237;ch lu&#7891;ng t&#7841;o s&#7843;n ph&#7849;m c&#361; c&#243; k&#232;m t&#7891;n &#273;&#7847;u, &#273;&#7843;m b&#7843;o v&#7851;n l&#432;u &#273;&#250;ng b&#7843;o h&#224;nh H&#227;ng/NPP theo t&#7915;ng serial.'),
        ],
        '1.9.41' => [
            $text('C&#244;ng c&#7909; t&#7841;o Serial / QR / Barcode ch&#7881; d&#249;ng &#273;&#7875; t&#7841;o serial n&#7897;i b&#7897; v&#224; g&#225;n v&#224;o t&#7891;n kho &#273;ang thi&#7871;u serial.'),
            $text('B&#7887; khung nh&#7853;p b&#7843;o h&#224;nh H&#227;ng/NPP trong tool t&#7841;o serial v&#236; h&#224;ng c&#361; c&#242;n b&#7843;o h&#224;nh H&#227;ng/NPP ph&#7843;i d&#249;ng serial th&#7853;t v&#224; khai b&#225;o theo t&#7915;ng serial trong phi&#7871;u mua/nh&#7853;p t&#7891;n.'),
            $text('L&#224;m r&#245; l&#7921;a ch&#7885;n h&#224;ng c&#361; trong tool t&#7841;o serial l&#224; h&#224;ng c&#361; kh&#244;ng theo d&#245;i b&#7843;o h&#224;nh H&#227;ng/NPP.'),
        ],
        '1.9.40' => [
            $text('Phi&#7871;u mua/b&#225;n h&#224;ng c&#361; ch&#7881; c&#242;n checkbox hi&#7875;n th&#7883; b&#7843;o h&#224;nh H&#227;ng/NPP tr&#234;n phi&#7871;u in/PDF; b&#7887; khung H&#227;ng/NPP v&#224; ng&#224;y b&#7843;o h&#224;nh &#273;&#7841;i di&#7879;n b&#234;n ngo&#224;i d&#242;ng s&#7843;n ph&#7849;m.'),
            $text('Checkbox hi&#7875;n th&#7883; b&#7843;o h&#224;nh H&#227;ng/NPP trong phi&#7871;u mua &#273;&#227; l&#7845;y &#273;&#250;ng d&#7919; li&#7879;u t&#7915; popup serial theo t&#7915;ng serial.'),
            $text('S&#7855;p x&#7871;p l&#7841;i ghi ch&#250; b&#7843;o h&#224;nh H&#227;ng/NPP tr&#234;n phi&#7871;u in/PDF th&#224;nh danh s&#225;ch ri&#234;ng, m&#7895;i serial m&#7897;t d&#242;ng d&#7877; &#273;&#7885;c.'),
        ],
        '1.9.39' => [
            $text('Chu&#7849;n h&#243;a ng&#224;y b&#7843;o h&#224;nh H&#227;ng/NPP khi t&#7841;o phi&#7871;u: t&#7921; &#273;&#7893;i 11/6/27 th&#224;nh 11/06/2027 tr&#432;&#7899;c khi ki&#7875;m tra d&#7919; li&#7879;u.'),
            $text('Phi&#7871;u b&#225;n h&#224;ng c&#361; c&#243; nhi&#7873;u serial kh&#225;c H&#227;ng/NPP ho&#7863;c ng&#224;y b&#7843;o h&#224;nh v&#7851;n &#273;&#432;&#7907;c n&#7857;m chung m&#7897;t d&#242;ng, ch&#7881; t&#225;ch khi l&#7851;n h&#224;ng c&#361; v&#224; h&#224;ng m&#7899;i.'),
            $text('Popup ch&#7885;n serial b&#225;n ra hi&#7875;n th&#234;m th&#244;ng tin c&#242;n b&#7843;o h&#224;nh H&#227;ng/NPP cho t&#7915;ng serial h&#224;ng c&#361;, v&#224; phi&#7871;u in/PDF ghi ch&#250; theo t&#7915;ng serial khi &#273;&#432;&#7907;c ch&#7885;n hi&#7875;n th&#7883;.'),
        ],
        '1.9.38' => [
            $text('Phi&#7871;u mua h&#224;ng c&#361; b&#7887; khung b&#7843;o h&#224;nh H&#227;ng/NPP m&#7863;c &#273;&#7883;nh b&#234;n ngo&#224;i d&#242;ng s&#7843;n ph&#7849;m; d&#7919; li&#7879;u b&#7843;o h&#224;nh l&#7845;y theo t&#7915;ng serial trong popup.'),
            $text('Th&#234;m t&#249;y ch&#7885;n hi&#7875;n th&#7883;/&#7849;n th&#244;ng tin c&#242;n b&#7843;o h&#224;nh H&#227;ng/NPP c&#7911;a serial h&#224;ng c&#361; tr&#234;n phi&#7871;u in/PDF ngay trong d&#242;ng s&#7843;n ph&#7849;m.'),
        ],
        '1.9.37' => [
            $text('T&#7841;o nhanh serial trong phi&#7871;u mua d&#249;ng chung chu&#7849;n v&#7899;i C&#244;ng c&#7909; Serial / QR / Barcode v&#224; t&#7921; l&#432;u batch &#273;&#7875; in tem sau n&#224;y.'),
            $text('Hi&#7875;n th&#7883; c&#226;y Nh&#243;m s&#7843;n ph&#7849;m / Lo&#7841;i s&#7843;n ph&#7849;m theo nhi&#7873;u t&#7847;ng, d&#7877; nh&#236;n h&#417;n so v&#7899;i ki&#7875;u g&#7897;p chung tr&#234;n m&#7897;t d&#242;ng.'),
            $text('B&#7855;t bu&#7897;c ch&#7885;n Lo&#7841;i s&#7843;n ph&#7849;m khi t&#7841;o s&#7843;n ph&#7849;m v&#224; khi t&#7841;o nhanh s&#7843;n ph&#7849;m trong phi&#7871;u.'),
            $text('B&#7893; sung n&#250;t X&#243;a nh&#225;p tr&#234;n phi&#7871;u mua/b&#225;n &#273;&#7875; x&#243;a nhanh d&#7919; li&#7879;u t&#7841;m &#273;ang l&#432;u trong tr&#236;nh duy&#7879;t.'),
            $text('Th&#234;m font n&#7897;i b&#7897; Be Vietnam Pro, Noto Sans v&#224; Source Sans 3 cho m&#7851;u in/PDF.'),
        ],
        '1.9.36' => [
            $text('Tra c&#7913;u b&#7843;o h&#224;nh ch&#7881; c&#7847;n serial number v&#224; hi&#7875;n th&#7883; t&#7845;t c&#7843; k&#7871;t qu&#7843; n&#7871;u c&#249;ng serial xu&#7845;t hi&#7879;n &#7903; nhi&#7873;u lo&#7841;i s&#7843;n ph&#7849;m.'),
            $text('Phi&#7871;u mua t&#7921; c&#7853;p nh&#7853;t s&#7889; l&#432;&#7907;ng theo serial &#273;&#227; nh&#7853;p v&#224; b&#7893; sung b&#7843;ng t&#7841;o nhanh serial &#273;&#7875; g&#225;n ngay v&#224;o phi&#7871;u mua.'),
            $text('T&#7891;n kho c&#243; th&#7875; t&#236;m nhanh theo t&#234;n s&#7843;n ph&#7849;m, SKU ho&#7863;c serial c&#242;n t&#7891;n trong kho.'),
            $text('M&#7851;u phi&#7871;u mua/b&#225;n/b&#225;o gi&#225; v&#224; m&#7851;u b&#7843;o h&#224;nh/s&#7917;a d&#7883;ch v&#7909; c&#243; th&#234;m t&#249;y ch&#7885;n font ch&#7919; h&#7895; tr&#7907; ti&#7871;ng Vi&#7879;t.'),
        ],
        '1.9.35' => [
            $text('T&#259;ng b&#7843;o m&#7853;t upload: ki&#7875;m tra ph&#7847;n m&#7903; r&#7897;ng, MIME/signature th&#7853;t, n&#7897;i dung text nguy hi&#7875;m v&#224; c&#7845;u tr&#250;c ZIP tr&#432;&#7899;c khi l&#432;u file.'),
            $text('Ch&#7863;n file gi&#7843; d&#7841;ng ho&#7863;c c&#243; nguy c&#417; inject &#7903; th&#432; vi&#7879;n file, import s&#7843;n ph&#7849;m, logo/n&#7873;n &#273;&#259;ng nh&#7853;p, m&#7851;u phi&#7871;u, patch update v&#224; file &#273;&#237;nh k&#232;m b&#7843;o h&#224;nh.'),
            $text('Thay chu&#7895;i x&#225;c nh&#7853;n c&#7853;p nh&#7853;t c&#7889; &#273;&#7883;nh b&#7857;ng m&#227; x&#225;c nh&#7853;n ng&#7851;u nhi&#234;n ri&#234;ng cho t&#7915;ng g&#243;i patch.'),
        ],
        '1.9.34' => [
            $text('Chu&#7849;n h&#243;a to&#224;n b&#7897; m&#224;n Nh&#7853;p t&#7891;n kho sang ti&#7871;ng Vi&#7879;t c&#243; d&#7845;u, tr&#225;nh hi&#7875;n th&#7883; ti&#7871;ng Vi&#7879;t kh&#244;ng d&#7845;u ho&#7863;c l&#7895;i m&#227; h&#243;a.'),
            $text('S&#7855;p x&#7871;p l&#7841;i khung nh&#7853;p serial h&#224;ng c&#361;: qu&#233;t serial tr&#432;&#7899;c, sau &#273;&#243; nh&#7853;p b&#7843;o h&#224;nh H&#227;ng/NPP theo m&#7863;c &#273;&#7883;nh ho&#7863;c theo t&#7915;ng serial.'),
            $text('Kh&#244;ng c&#7847;n nh&#7853;p th&#7911; c&#244;ng d&#7845;u ph&#226;n t&#225;ch khi serial h&#224;ng c&#361; c&#243; b&#7843;o h&#224;nh H&#227;ng/NPP; h&#7879; th&#7889;ng t&#7921; gom d&#7919; li&#7879;u b&#7843;o h&#224;nh khi l&#432;u.'),
        ],
        '1.9.33' => [
            $text('Phi&#7871;u b&#225;n t&#7921; c&#7853;p nh&#7853;t s&#7889; l&#432;&#7907;ng theo s&#7889; serial &#273;&#227; ch&#7885;n v&#224; phi&#7871;u mua/b&#225;n ch&#7881; cho ph&#233;p m&#7897;t th&#244;ng tin v&#7853;n chuy&#7875;n.'),
            $text('B&#7893; sung ch&#7863;n IP 5 ph&#250;t sau 5 l&#7847;n &#273;&#259;ng nh&#7853;p sai, &#273;&#7891;ng th&#7901;i ch&#7881;nh n&#250;t Chat mobile kh&#244;ng che &#272;&#259;ng xu&#7845;t.'),
            $text('Gi&#7843;m c&#7843;nh b&#225;o console do app g&#226;y ra: th&#234;m type cho c&#225;c n&#250;t ch&#237;nh v&#224; t&#7921; b&#7853;t Secure cookie khi APP_URL l&#224; HTTPS.'),
        ],
        '1.9.32' => [
            $text('B&#7893; sung t&#7893;ng t&#7891;n kho theo lo&#7841;i s&#7843;n ph&#7849;m v&#224; h&#7895; tr&#7907; lo&#7841;i cha/con nh&#432; CPU / CPU AMD.'),
            $text('T&#225;ch t&#7841;o s&#7843;n ph&#7849;m kh&#7887;i nh&#7853;p t&#7891;n kho, th&#234;m m&#224;n Nh&#7853;p t&#7891;n kho ri&#234;ng v&#7899;i gi&#7899;i h&#7841;n s&#7889; l&#432;&#7907;ng v&#224; s&#7889; ti&#7873;n an to&#224;n.'),
            $text('C&#7843;i thi&#7879;n import s&#7843;n ph&#7849;m, cho ph&#233;p nhi&#7873;u d&#242;ng c&#249;ng s&#7843;n ph&#7849;m/nhi&#7873;u serial v&#224; t&#7921; gom theo SKU ho&#7863;c t&#234;n.'),
            $text('Phi&#7871;u mua/b&#225;n c&#243; t&#7841;o nhanh s&#7843;n ph&#7849;m, l&#432;u draft khi F5 v&#224; h&#7895; tr&#7907; qu&#233;t serial tr&#432;&#7899;c &#273;&#7875; t&#7921; nh&#7853;n s&#7843;n ph&#7849;m.'),
            $text('C&#7853;p nh&#7853;t h&#432;&#7899;ng d&#7851;n s&#7917; d&#7909;ng, bao g&#7891;m quy tr&#236;nh b&#7843;o h&#224;nh/s&#7917;a ch&#7919;a d&#7883;ch v&#7909;.'),
        ],
        '1.9.31' => [
            $text('Lo&#7841;i tr&#249;ng danh s&#225;ch t&#224;i kho&#7843;n trong Chat n&#7897;i b&#7897; b&#7857;ng user_id v&#224; kh&#243;a t&#234;n/vai tr&#242; d&#7921; ph&#242;ng.'),
            $text('C&#7853;p nh&#7853;t cache-busting CSS/JS theo phi&#234;n b&#7843;n h&#7879; th&#7889;ng &#273;&#7875; hosting kh&#244;ng gi&#7919; app.js/app.css c&#361;.'),
            $text('Nh&#250;ng CSS ri&#234;ng cho checkbox trang C&#224;i &#273;&#7863;t, gi&#250;p c&#225;c n&#250;t b&#7853;t/t&#7855;t c&#243; m&#244; t&#7843; d&#224;i hi&#7875;n th&#7883; &#273;&#7891;ng &#273;&#7873;u.'),
        ],
        '1.9.30' => [
            $text('S&#7917;a l&#7895;i c&#250; ph&#225;p trong client d&#7921; ph&#242;ng Chat n&#7897;i b&#7897; l&#224;m danh s&#225;ch t&#224;i kho&#7843;n kh&#244;ng &#273;&#432;&#7907;c t&#7843;i tr&#234;n hosting.'),
            $text('N&#250;t &#273;&#243;ng X c&#7911;a khung chat gi&#7901; thu nh&#7887; panel &#273;&#250;ng vai tr&#242;, kh&#244;ng c&#7847;n b&#7845;m l&#7841;i n&#250;t Chat.'),
            $text('C&#259;n l&#7841;i checkbox trong C&#224;i &#273;&#7863;t th&#224;nh d&#7841;ng card &#273;&#7891;ng &#273;&#7873;u, kh&#244;ng b&#7883; b&#243;p k&#237;ch th&#432;&#7899;c khi c&#243; m&#244; t&#7843; d&#224;i.'),
        ],
        '1.9.29' => [
            $text('B&#7893; sung client d&#7921; ph&#242;ng ngay trong widget Chat n&#7897;i b&#7897; &#273;&#7875; t&#7843;i danh s&#225;ch t&#224;i kho&#7843;n v&#224; tin nh&#7855;n khi app.js tr&#234;n hosting b&#7883; cache ho&#7863;c kh&#244;ng ch&#7841;y t&#7899;i &#273;o&#7841;n chat.'),
            $text('Gi&#7919; nguy&#234;n layout chat &#273;&#227; &#7893;n &#273;&#7883;nh, &#273;&#7891;ng th&#7901;i hi&#7875;n th&#7883; l&#7895;i r&#245; h&#417;n n&#7871;u API chat kh&#244;ng ph&#7843;n h&#7891;i.'),
            $text('T&#7841;o g&#243;i patch rollup t&#7915; 1.9.22 l&#234;n b&#7843;n m&#7899;i &#273;&#7875; c&#225;c website c&#361; kh&#244;ng ph&#7843;i update l&#7847;n l&#432;&#7907;t qua t&#7915;ng b&#7843;n.'),
        ],
        '1.9.28' => [
            $text('Kh&#243;a l&#7841;i to&#224;n b&#7897; layout Chat n&#7897;i b&#7897; ngay trong widget &#273;&#7875; khung chat hi&#7875;n th&#7883; &#273;&#250;ng tr&#234;n hosting, kh&#244;ng ph&#7909; thu&#7897;c cache CSS.'),
            $text('B&#7893; sung CSS d&#7841;ng hai c&#7897;t cho danh s&#225;ch t&#224;i kho&#7843;n, v&#249;ng tin nh&#7855;n, emoji v&#224; &#244; nh&#7853;p tin nh&#7855;n tr&#234;n desktop/mobile.'),
            $text('Chu&#7849;n h&#243;a n&#7897;i dung widget v&#224; changelog b&#7857;ng UTF-8 an to&#224;n &#273;&#7875; tr&#225;nh l&#7895;i font sau khi upload patch.'),
        ],
        '1.9.27' => [
            $text('Gia c&#7889; CSS Chat n&#7897;i b&#7897; ngay trong widget v&#224; app.css &#273;&#7875; panel lu&#244;n n&#7893;i &#273;&#250;ng g&#243;c d&#432;&#7899;i, kh&#244;ng ch&#7841;y v&#224;o n&#7897;i dung trang.'),
            $text('B&#7893; sung middleware header chung: charset UTF-8, X-Content-Type-Options v&#224; Cache-Control cho c&#225;c response JSON n&#7897;i b&#7897;.'),
            $text('Gi&#7843;m c&#225;c c&#7843;nh b&#225;o DevTools li&#234;n quan Content-Type, X-Content-Type-Options v&#224; cache tr&#234;n c&#225;c route Laravel.'),
        ],
    ],
    'timezone' => 'Asia/Ho_Chi_Minh',
    'currency' => 'VND',
    'currency_suffix' => env('CURRENCY_SUFFIX', html_entity_decode('&#273;', ENT_QUOTES | ENT_HTML5, 'UTF-8')),
    'low_stock_quantity' => (int) env('LOW_STOCK_QUANTITY', 5),
    'stock_age_warning_days' => (int) env('STOCK_AGE_WARNING_DAYS', 90),
    'vat_enabled' => (bool) env('VAT_ENABLED', false),
    'used_goods_enabled' => (bool) env('USED_GOODS_ENABLED', false),
    'warehouses_enabled' => (bool) env('WAREHOUSES_ENABLED', false),
    'equipment_usage_enabled' => (bool) env('EQUIPMENT_USAGE_ENABLED', false),
    'shipping_enabled' => (bool) env('SHIPPING_ENABLED', true),
    'internal_chat_enabled' => (bool) env('INTERNAL_CHAT_ENABLED', false),
    'accounting_enabled' => (bool) env('ACCOUNTING_ENABLED', false),
    'warranty_management_enabled' => (bool) env('WARRANTY_MANAGEMENT_ENABLED', true),
    'warranty_storage_provider' => env('WARRANTY_STORAGE_PROVIDER', 'local'),
    'warranty_cloud_folder_url' => env('WARRANTY_CLOUD_FOLDER_URL'),
    'app_locale' => env('APP_LOCALE', 'en'),
];
