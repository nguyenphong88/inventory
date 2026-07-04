@extends('layouts.app')
@section('title','Hướng dẫn sử dụng')
@section('content')
<div class="topbar">
    <div>
        <h1>Hướng dẫn sử dụng</h1>
        <p class="muted">Từ thiết lập ban đầu đến vận hành hằng ngày.</p>
    </div>
    <a class="button" href="#muc-luc">Mục lục</a>
</div>

@php($sections=[
['dang-nhap','1. Đăng nhập và giao diện',[
    'Đăng nhập bằng tài khoản được cấp. Không dùng chung tài khoản để nhật ký ghi đúng người thao tác.',
    'Nếu có phiên đăng nhập mới cùng tài khoản, phiên hiện tại sẽ được hỏi cho phép hay từ chối.',
    'Menu trái ghi nhớ nhóm đang mở. Dùng Sáng/Tối để đổi giao diện.'
]],
['tai-khoan','2. Tài khoản và phân quyền',[
    'Super Admin có toàn quyền, gồm khóa/xóa tài khoản khác và xóa toàn bộ dữ liệu.',
    'Admin được tạo/sửa admin hoặc nhân viên, nhưng không tạo/sửa Super Admin.',
    'Nhân viên chỉ xem các vùng được phép, không được xóa dữ liệu hoặc thao tác thay đổi kho.'
]],
['cai-dat','3. Cài đặt hệ thống',[
    'Nhập tên cửa hàng, địa chỉ, điện thoại, logo, ảnh nền đăng nhập và footer in/PDF.',
    'Bật/tắt VAT, hàng mới/cũ, nhiều kho, vận chuyển, vật tư sử dụng, kế toán, chat nội bộ và bảo hành.',
    'Nếu không bật nhiều kho, hệ thống dùng Kho mặc định cho mọi phát sinh tồn.'
]],
['danh-muc','4. Danh mục nền',[
    'Tạo Loại sản phẩm. Có thể tạo loại cha/con, ví dụ CPU / CPU AMD.',
    'Tạo Đơn vị tính và số serial trên mỗi đơn vị. Không nên đổi hệ số serial sau khi đã phát sinh giao dịch.',
    'Nếu bật VAT, tạo danh sách VAT và gán mức mặc định theo loại sản phẩm.'
]],
['san-pham-ton','5. Sản phẩm và nhập tồn kho',[
    'Tạo sản phẩm chỉ gồm tên, loại sản phẩm, SKU, đơn vị và mô tả. SKU có thể để trống để hệ thống tự tạo.',
    'Nhập tồn kho nằm ở màn riêng: chọn sản phẩm, kho, số lượng, tình trạng, giá vốn, serial và ghi chú.',
    'Mỗi lần nhập tồn tối đa 1.000 sản phẩm. Một sản phẩm có thể nhập tồn nhiều lần ở các ngày khác nhau.'
]],
['serial','6. Serial / QR và nhập serial',[
    'Serial có thể nhập tay, quét nhiều dòng hoặc tạo bằng công cụ Serial / QR.',
    'Khi nhập trùng trong popup, hệ thống phát âm báo, bỏ dòng trùng và dừng ở danh sách serial hợp lệ.',
    'Ở phiếu bán, có thể quét serial trước; nếu serial còn tồn, hệ thống tự chọn đúng sản phẩm tương ứng.'
]],
['doi-tac','7. Đối tác',[
    'Đối tác gồm Khách hàng, Nhà cung cấp hoặc cả hai.',
    'Khách lẻ không cần mã số thuế/người đại diện. Công ty bắt buộc có mã số thuế và người đại diện.',
    'Có thể tạo nhanh đối tác khi lập phiếu và tra cứu mã số thuế nếu có cấu hình phù hợp.'
]],
['mua-ban','8. Mua vào, bán ra và báo giá',[
    'Phiếu mua làm tăng tồn; phiếu bán làm giảm tồn; báo giá không phụ thuộc tồn và không trừ kho.',
    'Số lượng mua/bán tối đa 99.999 mỗi dòng. Số tiền tối đa 999.999.999.999.',
    'Thanh toán ngay không hiện hạn công nợ. Công nợ nhập số ngày được nợ để tự tính ngày đến hạn.'
]],
['van-chuyen','9. Vận chuyển',[
    'Vận chuyển có thể bật/tắt trong Cài đặt. Khi tắt, thông tin vận chuyển bị ẩn nhưng dữ liệu khác không bị ảnh hưởng.',
    'Phí cửa hàng chịu dùng để theo dõi chi phí nội bộ. Phí thu lại sẽ cộng vào tổng phiếu nếu có.',
    'Có thể lưu hình thức, mã vận đơn, người liên hệ, số điện thoại, bên chịu phí và trạng thái.'
]],
['kho','10. Tồn kho và chuyển kho',[
    'Tồn kho có bộ lọc và tổng tồn theo loại sản phẩm để xem nhanh nhóm hàng.',
    'Khi bật nhiều kho, có thể tạo kho, chọn kho nhập/xuất, và chuyển serial từ kho nguồn sang kho đích.',
    'Kho đích không được trùng kho nguồn. Chuyển kho không làm thay đổi tổng tồn toàn hệ thống.'
]],
['import','11. Import sản phẩm',[
    'Có thể import một dòng cho một sản phẩm hoặc nhiều dòng cùng sản phẩm với nhiều serial khác nhau.',
    'Nếu cùng SKU hoặc cùng tên, hệ thống gom thành một sản phẩm và nhập tồn theo tổng số lượng/serial.',
    'Loại sản phẩm trong file có thể ghi dạng CPU / CPU AMD để tự tạo loại cha/con.'
]],
['bao-hanh','12. Bảo hành và sửa chữa dịch vụ',[
    'Tạo hồ sơ bằng serial, loại sản phẩm, sản phẩm, người mang đến, lỗi khách báo, ngoại quan, phụ kiện và ảnh/video bằng chứng.',
    'Nếu serial thuộc hàng đã bán tại cửa hàng và còn bảo hành, hồ sơ đi theo luồng bảo hành. Nếu không đủ điều kiện, có thể từ chối hoặc nhận sửa dịch vụ.',
    'Luồng bảo hành có thể gửi Hãng/NPP, ghi kết quả Hãng/NPP, đổi serial, sửa chữa, hoàn tiền hoặc trả nguyên trạng.',
    'Luồng sửa dịch vụ tập trung vào chẩn đoán, báo giá sửa, chi phí sửa, ngày hẹn trả và kết quả trả khách.',
    'Các mẫu phiếu nhận, từ chối và trả bảo hành/sửa dịch vụ dùng mẫu riêng, footer lấy từ Cài đặt.'
]],
['cloud','13. Lưu bằng chứng và cloud',[
    'Mặc định hệ thống lưu file trên hosting hiện tại.',
    'Nếu muốn tiết kiệm dung lượng hosting, nhập liên kết thư mục cloud dùng chung hoặc cấu hình Dropbox/Box API theo hướng dẫn trong Cài đặt.',
    'Khi chưa kết nối API, có thể dán link chia sẻ ảnh/video vào hồ sơ để lưu vết xử lý.'
]],
['mau-phieu','14. Mẫu phiếu, in và PDF',[
    'Mẫu mua/bán/báo giá tách riêng với mẫu bảo hành/sửa chữa dịch vụ.',
    'Có thể chỉnh logo, header, footer, cột hiển thị, độ rộng cột, chữ ký và tiêu đề.',
    'PDF dùng khung A4 cố định để hạn chế lệch/tràn ngang khi thêm dữ liệu.'
]],
['ke-toan','15. Kế toán và báo cáo thuế',[
    'Khi bật Kế toán, thanh toán ngay có thể chọn Tiền mặt hoặc Chuyển khoản.',
    'Công nợ hỗ trợ xác nhận thu/chi theo từng phiếu.',
    'Báo cáo VAT tổng hợp đầu vào/đầu ra theo kỳ để đối chiếu.'
]],
])

<div class="guide-layout">
    <aside class="panel guide-toc" id="muc-luc">
        <h2>Mục lục</h2>
        @foreach($sections as [$id,$heading,$items])
            <a href="#{{ $id }}">{{ $heading }}</a>
        @endforeach
    </aside>
    <div class="guide-content">
        @foreach($sections as [$id,$heading,$items])
            <section class="panel guide-section" id="{{ $id }}">
                <h2>{{ $heading }}</h2>
                <ol>
                    @foreach($items as $item)
                        <li>{{ $item }}</li>
                    @endforeach
                </ol>
            </section>
        @endforeach
    </div>
</div>
@endsection
