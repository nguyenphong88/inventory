<?php

return [
    'widget' => [
        'launch' => 'Trợ lý thao tác', 'title' => 'Trợ lý thao tác', 'subtitle' => 'Hướng dẫn theo quyền và dữ liệu hiện tại',
        'close' => 'Đóng Trợ lý thao tác', 'prompt' => 'Bạn muốn làm gì?', 'placeholder' => 'Ví dụ: Tôi muốn bắt đầu bán hàng',
        'search' => 'Tìm', 'suggestions' => 'Gợi ý thao tác', 'previous' => 'Trước', 'open' => 'Mở trang thực hiện',
        'next' => 'Tiếp tục', 'pause' => 'Tạm dừng', 'restart' => 'Làm lại', 'new_session' => 'Bắt đầu phiên mới', 'setup' => 'Xem hướng dẫn thiết lập',
    ],
    'setup' => [
        'title' => 'Thiết lập hệ thống', 'description' => 'Checklist dựa trên dữ liệu và cấu hình thực tế; không xóa hoặc đặt lại dữ liệu.',
        'start' => 'Bắt đầu / Tiếp tục', 'progress' => 'Tiến độ :percentage%', 'complete' => ':completed/:total mục đã đạt',
        'progress_label' => 'Tiến độ thiết lập :percentage phần trăm', 'ready' => 'Đã đạt theo dữ liệu hiện tại.', 'check' => 'Kiểm tra', 'configure' => 'Thiết lập',
    ],
    'js' => [
        'request_failed' => 'Không thể thực hiện thao tác.', 'step_unavailable' => 'Bước này chưa có trang hoặc trường thao tác phù hợp. Hãy đọc hướng dẫn và dùng nút phù hợp khi sẵn sàng.',
        'navigation_failed' => 'Không thể mở trang thao tác. Vui lòng tải lại trang và thử lại.', 'page_changed' => 'Trang đã thay đổi. Bấm “Mở trang thực hiện” để quay lại đúng trường của bước này.',
        'target_missing' => 'Không tìm thấy trường thao tác của bước này trên trang hiện tại. Hãy dùng phần hướng dẫn hoặc mở lại trang thực hiện.',
        'progress' => ':workflow · Bước :position/:total', 'next' => 'Tiếp tục', 'complete' => 'Hoàn tất', 'paused' => 'Phiên đã tạm dừng.',
        'checking' => 'Đang kiểm tra quyền và trạng thái…', 'opening' => 'Đang mở hướng dẫn: :title.', 'choose_goal' => 'Chọn một mục đích phù hợp.',
        'not_understood' => 'Tôi chưa hiểu. Hãy chọn một mục đích được phép bên dưới.', 'verifying_return' => 'Đang xác minh phiếu và chuẩn bị hướng dẫn…',
        'return_selected' => 'Đã chọn phiếu hợp lệ. Bấm “Mở trang thực hiện” để mở đúng form trả hàng.', 'start_first' => 'Hãy bắt đầu hướng dẫn trước khi chọn dữ liệu.',
        'required_missing' => 'Chưa tìm thấy trường bắt buộc của bước này. Hãy mở lại đúng trang thực hiện.', 'complete_field' => 'Hãy hoàn thành đúng trường đang được đánh dấu trước khi tiếp tục.',
        'password_mismatch' => 'Xác nhận mật khẩu chưa khớp.', 'password_not_stored' => 'Mật khẩu xác nhận chưa khớp. Trợ lý không lưu giá trị mật khẩu.', 'context_selected' => 'Đã chọn dữ liệu cho bước hướng dẫn.',
        'new_session_confirm' => 'Bắt đầu phiên hướng dẫn mới? Tiến độ và dữ liệu đã chọn của phiên hiện tại sẽ được đóng.',
    ],
    'errors' => [
        'context_not_allowed' => 'Ngữ cảnh này không được workflow cho phép.', 'choose_valid_context' => 'Hãy chọn dữ liệu hợp lệ trước khi tiếp tục.',
        'invalid_action' => 'Thao tác trợ lý không hợp lệ.', 'invalid_selection' => 'Lựa chọn không hợp lệ.', 'context_not_supported' => 'Loại ngữ cảnh trợ lý không được hỗ trợ.',
        'invalid_sale_document' => 'Phiếu bán không hợp lệ.', 'choose_warranty_case_first' => 'Hãy chọn hồ sơ bảo hành trước.',
    ],
    'readiness' => [
        'store_profile' => ['label' => 'Lựa chọn nghiệp vụ', 'reason' => 'Chưa lưu lựa chọn nghiệp vụ của cửa hàng.'],
        'store_information' => ['label' => 'Thông tin cửa hàng', 'reason' => 'Thiếu tên, số điện thoại hoặc địa chỉ cửa hàng.'],
        'store_name' => ['label' => 'Tên cửa hàng', 'reason' => 'Chưa nhập tên cửa hàng.'],
        'store_phone' => ['label' => 'Số điện thoại cửa hàng', 'reason' => 'Chưa nhập số điện thoại cửa hàng.'],
        'store_address' => ['label' => 'Địa chỉ cửa hàng', 'reason' => 'Chưa nhập địa chỉ cửa hàng.'],
        'warehouse' => ['label' => 'Kho vật lý', 'reason' => 'Chưa có kho đang hoạt động.'],
        'inventory_zones' => ['label' => 'Khu tồn kho hệ thống', 'reason' => 'Mỗi kho phải có đủ khu bán được, cách ly và hàng lỗi.'],
        'catalog_basics' => ['label' => 'Danh mục cơ bản', 'reason' => 'Cần loại sản phẩm, đơn vị và dữ liệu VAT/bảng giá khi chức năng tương ứng được dùng.'],
        'products' => ['label' => 'Sản phẩm', 'reason' => 'Chưa có sản phẩm đang hoạt động.'],
        'opening_stock' => ['label' => 'Tồn đầu kỳ và serial', 'reason' => 'Tồn đầu kỳ phải có đủ serial sở hữu cửa hàng; hiện có :opening đơn vị mở sổ và :serials serial hợp lệ.'],
        'partners' => ['label' => 'Đối tác', 'reason' => 'Chưa có khách hàng hoặc nhà cung cấp.'],
        'employee_accounts' => ['label' => 'Tài khoản nhân viên', 'reason' => 'Chưa có tài khoản nhân viên hoạt động.'],
        'document_pdf' => ['label' => 'Mẫu phiếu và PDF', 'reason' => 'Chưa có cấu hình mẫu phiếu để kiểm tra bản in/PDF.'],
        'warranty_service' => ['label' => 'Bảo hành và dịch vụ', 'reason' => 'Chức năng bảo hành đang bật nhưng dữ liệu nền chưa sẵn sàng.'],
        'go_live' => ['label' => 'Sẵn sàng bắt đầu bán hàng', 'reason' => 'Còn điều kiện bắt buộc cho bán hàng chưa hoàn tất.'],
        'ready_hidden' => 'Hệ thống đã sẵn sàng cho bước này.',
        'restricted' => ['warehouse' => 'Hệ thống chưa sẵn sàng: chưa có kho hoặc khu tồn kho phù hợp; hãy liên hệ quản trị viên.', 'opening_stock' => 'Hệ thống chưa sẵn sàng: chưa có tồn kho đủ serial hợp lệ; hãy liên hệ quản trị viên.', 'default' => 'Hệ thống chưa sẵn sàng cho bước này; hãy liên hệ quản trị viên.'],
    ],
    'workflows' => [
        'catalog.create_product' => [
            'title' => 'Tạo sản phẩm',
            'description' => 'Hướng dẫn nhập tên, loại sản phẩm và đơn vị tính. Trợ lý không tự lưu hoặc tạo dữ liệu.',
            'steps' => [
                'name' => ['title' => 'Tên sản phẩm', 'body' => 'Nhập tên dễ nhận biết. Bạn chưa cần lưu sản phẩm ở bước này.'],
                'setup-category' => ['title' => 'Thiếu loại sản phẩm', 'body' => 'Nếu có quyền, bấm nút Tạo nhanh cạnh ô chọn để mở popup, tự nhập loại mới rồi tự xác nhận tạo.'],
                'setup-unit' => ['title' => 'Thiếu đơn vị tính', 'body' => 'Nếu có quyền, bấm nút Tạo nhanh cạnh ô chọn để mở popup, tự nhập đơn vị mới rồi tự xác nhận tạo.'],
                'category' => ['title' => 'Loại sản phẩm', 'body' => 'Chọn đúng loại sản phẩm.'],
                'unit' => ['title' => 'Đơn vị và serial', 'body' => 'Chọn đơn vị có hệ số serial phù hợp.'],
            ],
        ],
    ],
];
