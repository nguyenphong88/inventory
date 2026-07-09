<?php

$text = static fn (string $value): string => html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');

return [
    'version' => '1.10.35',
    'default_per_page' => (int) env('DEFAULT_PER_PAGE', 20),
    'per_page_options' => [10, 20, 30, 50],
    'changelog' => [
        '1.10.35' => [
            $text('B&#7893; sung bi&#7871;n quy&#7873;n t&#7841;o/s&#7917;a/x&#243;a v&#7853;n chuy&#7875;n tr&#7921;c ti&#7871;p t&#7915; controller v&#224; fallback trong giao di&#7879;n, tr&#225;nh l&#7895;i 500 khi trang V&#7853;n chuy&#7875;n render trong m&#244;i tr&#432;&#7901;ng hosting c&#243; cache giao di&#7879;n c&#361;.'),
            $text('Chu&#7849;n h&#243;a t&#234;n package Composer th&#224;nh inventory/inventory-management &#273;&#7875; kh&#244;ng g&#7855;n s&#7843;n ph&#7849;m g&#7889;c v&#7899;i t&#234;n d&#7921; &#225;n kh&#225;ch h&#224;ng.'),
        ],
        '1.10.34' => [
            $text('T&#259;ng c&#432;&#7901;ng c&#417; ch&#7871; d&#7921; ph&#242;ng cho trang V&#7853;n chuy&#7875;n &#273;&#7875; kh&#244;ng tr&#7843; l&#7895;i 500 khi hosting thi&#7871;u b&#7843;ng/c&#7897;t ho&#7863;c cache schema ch&#432;a &#273;&#7891;ng b&#7897; sau c&#7853;p nh&#7853;t.'),
            $text('Chu&#7849;n h&#243;a ki&#7875;m tra b&#7855;t bu&#7897;c cho &#244; ch&#7885;n d&#7841;ng autocomplete trong phi&#7871;u mua/b&#225;n, t&#7921; cu&#7897;n v&#224; focus v&#224;o tr&#432;&#7901;ng c&#242;n thi&#7871;u thay v&#236; &#273;&#7875; tr&#236;nh duy&#7879;t b&#225;o l&#7895;i kh&#244;ng th&#7875; focus.'),
        ],
        '1.10.33' => [
            $text('Ngăn trang Vận chuyển trả lỗi 500 khi hosting chưa có đủ bảng hoặc cột vận chuyển; hệ thống sẽ hiển thị cảnh báo rõ để chạy bảo trì sau cập nhật.'),
            $text('Bổ sung nút nổi Thêm sản phẩm trong phiếu mua/bán để người nhập liệu luôn thêm được dòng mới khi cuộn sâu trong danh sách sản phẩm.'),
        ],
        '1.10.32' => [
            $text('T&#7921; &#273;&#7897;ng &#273;&#7891;ng b&#7897; app.js, app.css v&#224; features.css sang webroot th&#7853;t tr&#234;n hosting cPanel khi th&#432; m&#7909;c public c&#7911;a Laravel kh&#225;c webroot &#273;ang ph&#7909;c v&#7909; domain.'),
            $text('B&#7893; sung c&#417; ch&#7871; mirror public asset trong b&#7897; c&#7853;p nh&#7853;t &#273;&#7875; c&#225;c patch sau kh&#244;ng c&#242;n gi&#7919; giao di&#7879;n c&#361; do CSS/JS kh&#244;ng &#273;&#432;&#7907;c copy &#273;&#250;ng n&#417;i.'),
            $text('Th&#244;ng b&#225;o r&#245; nguy&#234;n nh&#226;n n&#7871;u hosting kh&#244;ng cho ghi file giao di&#7879;n v&#224;o webroot th&#7853;t trong l&#250;c c&#7853;p nh&#7853;t.'),
        ],
        '1.10.31' => [
            $text('Tự cuộn và focus vào trường bắt buộc đầu tiên khi lưu phiếu mua/bán còn thiếu đối tác hoặc dữ liệu bắt buộc.'),
            $text('Sắp xếp danh sách phiếu mua, phiếu bán và báo giá theo ngày chứng từ mới, thời điểm tạo mới và mã mới hơn.'),
            $text('Bổ sung kiểm tra manifest patch an toàn và đồng bộ lại các file giao diện cần thiết để giảm lỗi cache khi cập nhật trên hosting.'),
        ],
        '1.10.30' => [
            $text('Chuẩn hóa đường dẫn tab làm việc để không nhân đôi thư mục ứng dụng khi đóng tab, mở lại tab hoặc quay lại bằng trình duyệt.'),
            $text('Đóng tab cuối cùng sẽ xóa trạng thái tab cũ và quay về trang mặc định an toàn, tránh khôi phục lại các tab đã đóng.'),
            $text('Bộ cập nhật đọc manifest.json an toàn hơn, tự bỏ BOM UTF-8 và hiển thị lỗi manifest rõ nguyên nhân thay vì chỉ báo Syntax error.'),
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
            $text('Chuẩn hóa URL tab làm việc theo đường dẫn gốc của ứng dụng, tránh nhân đôi /inventory/public khi đóng tab hoặc quay lại bằng trình duyệt.'),
            $text('Làm mới vùng lưu tab và đồng bộ lại danh sách tab khi trình duyệt khôi phục trang, giúp tab đã đóng không tự xuất hiện lại.'),
        ],
        '1.10.26' => [
            $text('Sửa luồng tab làm việc: đóng tab hiện tại dùng điều hướng thay thế, đóng tab cuối quay về bảng điều khiển an toàn và không khôi phục tab đã đóng khi bấm Back.'),
            $text('Khôi phục tùy chọn hiển thị bảo hành Hãng/NPP trên phiếu bán cho hàng cũ; phiếu mua vẫn tự hiển thị thông tin bảo hành theo serial.'),
            $text('Cố định thanh Sản phẩm trong phiếu và nút Thêm sản phẩm khi cuộn trong phiếu mua/bán dài.'),
            $text('Đánh dấu và khóa serial đã được chọn ở dòng khác trong popup chọn serial bán hàng để tránh chọn trùng.'),
        ],
        '1.10.25' => [
            $text('Chuẩn hóa thông báo kiểm tra dữ liệu tiếng Việt để tránh lỗi font khi hiển thị lỗi form.'),
            $text('Cố định khung in/PDF báo cáo theo chiều rộng vùng in A4, hạn chế lệch sang phải trên local và hosting.'),
            $text('Siết lại hiển thị thao tác tạo, sửa, xóa trong Kế toán và Quản lý file upload theo quyền tài khoản hiện tại.'),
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
            $text('Đồng bộ CSS chọn ngày bảo hành Hãng/NPP giữa app.css và features.css để local và hosting hiển thị cùng một kiểu giao diện sau khi cập nhật patch.'),
            $text('Điều chỉnh logic tự gộp dòng sản phẩm trong phiếu mua/bán: chỉ gộp khi dòng đã có dữ liệu đủ rõ như serial, số lượng, đơn giá hoặc tình trạng được xác nhận, tránh gộp nhầm trước khi chọn hàng cũ/hàng mới.'),
            $text('Gia cố khung chọn ngày bảo hành Hãng/NPP để nút lịch không làm lệch form và không tạo cảm giác có hai ô nhập ngày riêng biệt.'),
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
            $text('Gia cố luồng lưu phiếu mua, phiếu bán và báo giá: kiểm tra số dòng sản phẩm và vận chuyển server nhận được để phát hiện dữ liệu bị cắt do giới hạn hosting.'),
            $text('Bổ sung thông báo cụ thể khi phiếu có dữ liệu quá lớn hoặc sản phẩm thiếu đơn vị tính hợp lệ, tránh trả về lỗi 500 không rõ nguyên nhân.'),
            $text('Giữ nguyên dữ liệu người dùng đã nhập khi validation thất bại để nhân viên biết dòng nào cần sửa trước khi lưu lại.'),
        ],
        '1.10.16' => [
            $text('Gia cố kiểm tra vai trò và phân quyền tài khoản để thông báo từ chối truy cập luôn dùng nội dung dịch rõ ràng thay vì lỗi mặc định.'),
            $text('Chuẩn hóa validation khi tạo và sửa tài khoản: vai trò, mật khẩu và danh sách quyền được kiểm tra theo danh sách hợp lệ, tránh lưu quyền không tồn tại.'),
            $text('Bổ sung thông báo song ngữ cho lỗi phân quyền chi tiết, giúp super admin biết chính xác trường cần sửa khi cấu hình tài khoản admin hoặc nhân viên.'),
        ],
        '1.10.15' => [
            $text('Gia cố luồng lưu phiếu mua, phiếu bán và báo giá để lỗi database hoặc lỗi runtime được trả về thành thông báo rõ ràng thay vì trang 500.'),
            $text('Bổ sung thông báo validation cụ thể cho đối tác, kho, ngày lập phiếu, thanh toán, vận chuyển, sản phẩm, serial number, đơn giá và VAT.'),
            $text('Giới hạn mỗi phiếu tối đa 1.000 dòng sản phẩm và một thông tin vận chuyển, đồng thời chặn tổng giá trị phiếu vượt 999.999.999.999 để tránh lỗi khi nhập dữ liệu lớn.'),
        ],
        '1.10.14' => [
            $text('Gộp các nhóm ngôn ngữ bị khai báo lặp để tránh PHP ghi đè khóa dịch khi chạy trên hosting.'),
            $text('Bổ sung đầy đủ khóa ngôn ngữ cho nhật ký thao tác, chat nội bộ, thông báo, tồn kho và bảng điều khiển.'),
            $text('Gia cố hiển thị vai trò đối tác và tiêu đề phiếu bằng bảng nhãn rõ ràng, tránh lỗi khóa dịch động khi dữ liệu cũ thiếu giá trị.'),
            $text('Điều chỉnh route báo cáo để quyền được kiểm tra theo từng loại báo cáo, giúp tài khoản chỉ có quyền tồn kho vẫn mở được báo cáo tồn kho.'),
        ],
        '1.10.13' => [
            $text('Điều hướng tài khoản theo quyền được cấp: tài khoản không có quyền xem Bảng điều khiển sẽ tự vào trang được phép như Tồn kho hoặc chức năng đầu tiên được phân quyền.'),
            $text('Ẩn liên kết Bảng điều khiển trên menu desktop/mobile khi tài khoản không được cấp quyền xem, tránh lộ dữ liệu tổng hợp vượt quyền.'),
            $text('Cập nhật nút quay lại và tab làm việc để dùng trang mặc định theo quyền, giúp tài khoản bị giới hạn không bị đưa về khu vực không được phép.'),
        ],
        '1.10.12' => [
            $text('S&#7917;a Chat n&#7897;i b&#7897; &#273;&#7875; kh&#244;ng t&#7921; cu&#7897;n xu&#7889;ng tin nh&#7855;n m&#7899;i nh&#7845;t khi ng&#432;&#7901;i d&#249;ng &#273;ang &#273;&#7885;c tin c&#361;, &#273;&#7891;ng th&#7901;i b&#7893; sung n&#250;t Tin m&#7899;i nh&#7845;t trong khung h&#7897;i tho&#7841;i.'),
            $text('B&#7893; sung t&#236;m nhanh &#273;&#7889;i t&#225;c v&#224; s&#7843;n ph&#7849;m khi l&#7853;p phi&#7871;u mua, phi&#7871;u b&#225;n, b&#225;o gi&#225; &#273;&#7875; g&#245; t&#234;n, SKU ho&#7863;c s&#7889; &#273;i&#7879;n tho&#7841;i v&#224; ch&#7885;n t&#7915; g&#7907;i &#253;.'),
            $text('Gi&#7919; l&#7841;i serial &#273;&#227; nh&#7853;p khi t&#7841;o nhanh serial c&#242;n thi&#7871;u cho phi&#7871;u mua, tr&#225;nh ghi &#273;&#232; danh s&#225;ch serial h&#7907;p l&#7879;.'),
            $text('B&#7893; sung b&#7897; l&#7885;c th&#7901;i gian cho danh s&#225;ch ch&#7913;ng t&#7915; mua, b&#225;n, b&#225;o gi&#225; v&#224; th&#7889;ng k&#234; &#273;&#417;n b&#225;n theo ng&#432;&#7901;i b&#225;n.'),
        ],
        '1.10.11' => [
            $text('Cài đặt Laravel Tinker cho môi trường local để kiểm tra nhanh cấu hình, ngôn ngữ, dữ liệu và phân quyền bằng chính ứng dụng đang chạy.'),
            $text('Chuẩn hóa thông báo của kế toán, nhật ký thao tác, quản lý file upload và cập nhật hệ thống sang file ngôn ngữ để giảm rủi ro lỗi font khi đóng patch.'),
            $text('Kiểm tra lại bằng Tinker: ứng dụng vẫn dùng MySQL, tiếng Việt/tiếng Anh trả đúng nội dung và quyền mặc định của super admin, admin, nhân viên không bị thay đổi.'),
        ],
        '1.10.10' => [
            $text('Chuẩn hóa thêm các thông báo import sản phẩm, chat nội bộ và thông báo hệ thống sang file ngôn ngữ để giảm rủi ro lỗi font khi phát hành patch.'),
            $text('Làm sạch file ngôn ngữ tiếng Việt và tiếng Anh cho các nhóm thao tác, cài đặt, đối tác, giá bán, VAT, import, chat, thông báo, tài khoản, phân quyền và lỗi hệ thống.'),
            $text('Gia cố migration phân quyền để có thể chạy lại an toàn trên hosting khi bảng phân quyền hoặc bảng cài đặt đã tồn tại.'),
            $text('Bổ sung kiểm quyền cho dữ liệu tùy chọn giao dịch, chỉ tài khoản có quyền tạo phiếu mua, phiếu bán hoặc báo giá mới được truy cập giá và serial phục vụ lập phiếu.'),
        ],
        '1.10.9' => [
            $text('Bổ sung lớp phân quyền chi tiết ở tầng route và controller cho sản phẩm, đối tác, mua bán, kho, vật tư, kế toán, cài đặt, mẫu phiếu, tài khoản, file upload, cập nhật hệ thống và nhật ký.'),
            $text('Cập nhật menu desktop/mobile để chỉ hiển thị các chức năng tài khoản hiện tại được phép sử dụng, tránh lộ thao tác vượt quyền.'),
            $text('Chuẩn hóa quyền mặc định khi tạo tài khoản mới: admin nhận bộ quyền quản trị thông thường, nhân viên mặc định chỉ có quyền xem tồn kho, super admin giữ toàn quyền.'),
            $text('Hoàn thiện nền tảng đa ngôn ngữ cho form tài khoản và nhãn phân quyền, chuẩn bị chuyển dần các giao diện còn lại sang file lang để giảm lỗi font khi phát hành patch.'),
            $text('Chuyển thông báo lưu, xóa và validation của đối tác, bảng giá, danh sách VAT sang file lang để tránh lỗi mã hóa chữ khi triển khai lên hosting.'),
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
            $text('Đưa thao tác tạo sản phẩm về popup ngay trên danh sách Sản phẩm, vẫn hỗ trợ SKU tự động hoặc nhập tay không trùng.'),
            $text('Chuẩn hóa Nhật ký đăng nhập theo dạng bảng gọn trên desktop và thẻ thu gọn trên mobile, không còn ép thông tin thiết bị thành chữ dọc.'),
            $text('Đổi Nhóm / loại sản phẩm sang danh sách thu gọn giống Sản phẩm trên mobile, đồng thời giữ breadcrumb chip rõ ràng trên desktop.'),
        ],
        '1.10.0' => [
            $text('Thêm không gian làm việc dạng tab ngang trên desktop, giúp mở lại nhanh các trang đang dùng như Sản phẩm, Mua vào, Tồn kho hoặc Cài đặt.'),
            $text('Ghi nhớ tối đa 10 tab gần đây theo từng trình duyệt, có thể đóng từng tab hoặc đóng nhanh các tab khác mà không ảnh hưởng dữ liệu trong hệ thống.'),
            $text('Tối ưu mobile bằng nút Tab gần đây dạng thu gọn, tránh làm vỡ giao diện và không tạo thanh kéo ngang toàn trang.'),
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
    'currency_suffix' => env('CURRENCY_SUFFIX', 'đ'),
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
