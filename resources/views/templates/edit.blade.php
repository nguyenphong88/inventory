@extends('layouts.app')
@section('title', 'Mẫu phiếu mua bán')
@php
    $fontOptions = [
        'dejavu_sans' => 'DejaVu Sans - khuyến nghị cho PDF',
        'arial' => 'Arial',
        'inter' => 'Inter',
        'roboto' => 'Roboto',
        'noto_sans' => 'Noto Sans',
        'be_vietnam_pro' => 'Be Vietnam Pro',
        'open_sans' => 'Open Sans',
        'source_sans_3' => 'Source Sans 3',
        'google_sans_flex' => 'Google Sans Flex / Google Sans nếu máy chủ có font',
    ];
    $defaultWidths = ['product'=>18,'category'=>12,'warranty'=>10,'serial'=>18,'unit'=>8,'quantity'=>7,'unit_price'=>12,'total'=>15];
@endphp
@section('content')
<div class="topbar">
    <div>
        <h1>Mẫu phiếu mua, bán và báo giá</h1>
        <p class="muted">Cấu hình này chỉ áp dụng cho chứng từ mua bán và báo giá.</p>
    </div>
    <div class="actions">
        <a class="button" href="{{ route('warranty-templates.edit') }}">Mẫu bảo hành / dịch vụ</a>
        <form method="POST" action="{{ route('templates.reset') }}" onsubmit="return confirm('Khôi phục mẫu mua bán mặc định?')">
            @csrf @method('DELETE')
            <button>Khôi phục mặc định</button>
        </form>
    </div>
</div>

<form method="POST" enctype="multipart/form-data" action="{{ route('templates.update') }}" class="template-editor" id="template-form">
    @csrf @method('PUT')
    <section class="panel form-grid template-controls">
        <h2 class="full">Bố cục chung</h2>
        <label>Kiểu mẫu
            <select name="print_template">
                <option value="1" @selected(($settings['print_template']??'2')==='1')>Tối giản</option>
                <option value="2" @selected(($settings['print_template']??'2')==='2')>Khung A4</option>
            </select>
        </label>
        <label>Loại phiếu preview
            <select id="preview-type">
                <option value="sale">Phiếu bán hàng</option>
                <option value="purchase">Phiếu mua hàng</option>
                <option value="quotation">Báo giá</option>
            </select>
        </label>
        <label>Rộng logo (px)<input type="number" name="logo_width" min="30" max="300" value="{{ $settings['logo_width']??100 }}"></label>
        <label>Cao logo (px)<input type="number" name="logo_height" min="20" max="200" value="{{ $settings['logo_height']??80 }}"></label>
        <label class="full">Thay logo<input type="file" name="store_logo" accept="image/png,image/jpeg,image/webp"></label>
        <label>Lề trang (mm)<input type="number" name="print_margin" min="5" max="20" value="{{ $settings['print_margin']??8 }}"></label>
        <label>Cỡ chữ nội dung<input type="number" step="0.5" name="print_font_size" min="8" max="14" value="{{ $settings['print_font_size']??10.5 }}"></label>
        <label>Font chữ
            <select name="print_font_family">
                @foreach($fontOptions as $value => $label)
                    <option value="{{ $value }}" @selected(($settings['print_font_family']??'dejavu_sans')===$value)>{{ $label }}</option>
                @endforeach
            </select>
        </label>

        <h2 class="full">Tiêu đề và header</h2>
        <label>Tiêu đề phiếu mua<input name="title_purchase" value="{{ $settings['title_purchase']??'PHIẾU MUA HÀNG' }}"></label>
        <label>Tiêu đề phiếu bán<input name="title_sale" value="{{ $settings['title_sale']??'PHIẾU BÁN HÀNG' }}"></label>
        <label>Tiêu đề báo giá<input name="title_quotation" value="{{ $settings['title_quotation']??'BÁO GIÁ' }}"></label>
        <label>Vị trí tiêu đề
            <select name="title_align">
                <option value="left" @selected(($settings['title_align']??'center')==='left')>Trái</option>
                <option value="center" @selected(($settings['title_align']??'center')==='center')>Giữa</option>
                <option value="right" @selected(($settings['title_align']??'center')==='right')>Phải</option>
            </select>
        </label>
        <label>Cỡ chữ tiêu đề<input type="number" name="title_font_size" min="14" max="32" value="{{ $settings['title_font_size']??20 }}"></label>
        <label class="check"><input type="checkbox" name="title_bold" value="1" @checked(($settings['title_bold']??'1')==='1')> Đậm</label>
        <label class="check"><input type="checkbox" name="title_italic" value="1" @checked(($settings['title_italic']??'0')==='1')> Nghiêng</label>
        <div class="full">
            <strong>Header</strong>
            <div class="format-toolbar">
                <button type="button" data-command="bold"><b>B</b></button>
                <button type="button" data-command="italic"><i>I</i></button>
                <button type="button" data-size="2">Nhỏ</button>
                <button type="button" data-size="3">Vừa</button>
                <button type="button" data-size="5">Lớn</button>
            </div>
            <div id="header-editor" class="rich-editor" contenteditable="true">{!! $settings['print_header_html']??'<strong>Tên cửa hàng</strong><br>Địa chỉ<br>Số điện thoại' !!}</div>
            <textarea name="print_header_html" id="header-html" hidden></textarea>
        </div>

        <h2 class="full">Dòng thông tin</h2>
        @foreach(['show_partner'=>'Đối tác','show_payment'=>'Thanh toán','show_phone'=>'Số điện thoại','show_due_date'=>'Ngày đến hạn','show_address'=>'Địa chỉ','show_reference'=>'Mã chứng từ','show_tax_code'=>'Mã số thuế'] as $key=>$label)
            <label class="check"><input type="checkbox" name="{{ $key }}" value="1" @checked(($settings[$key]??($key==='show_reference'||$key==='show_tax_code'?'0':'1'))==='1')> {{ $label }}</label>
        @endforeach
        <label>Cột thông tin trái (%)<input type="number" name="meta_left_width" min="25" max="75" value="{{ $settings['meta_left_width']??50 }}"></label>
        <label>Cột thông tin phải (%)<input type="number" name="meta_right_width" min="25" max="75" value="{{ $settings['meta_right_width']??50 }}"></label>

        <h2 class="full">Cột sản phẩm</h2>
        @foreach(['product'=>'Sản phẩm','category'=>'Loại sản phẩm','warranty'=>'Bảo hành','serial'=>'Serial number','unit'=>'Đơn vị','quantity'=>'Số lượng','unit_price'=>'Đơn giá','total'=>'Thành tiền'] as $key=>$label)
            <div class="column-option full">
                <label class="check"><input type="checkbox" name="show_col_{{ $key }}" value="1" @checked(($settings['show_col_'.$key]??'1')==='1') @disabled(in_array($key,['product','category','total']))> {{ $label }}</label>
                @if(in_array($key,['product','category','total']))<input type="hidden" name="show_col_{{ $key }}" value="1">@endif
                <input type="number" name="col_width_{{ $key }}" min="5" max="50" value="{{ $settings['col_width_'.$key]??$defaultWidths[$key] }}">
            </div>
        @endforeach

        <h2 class="full">Cuối phiếu</h2>
        <label class="check"><input type="checkbox" name="show_amount_words" value="1" @checked(($settings['show_amount_words']??'1')==='1')> Hiện số tiền bằng chữ</label>
        <label class="check"><input type="checkbox" name="show_notes" value="1" @checked(($settings['show_notes']??'1')==='1')> Hiện ghi chú</label>
        <label class="check"><input type="checkbox" name="show_signatures" value="1" @checked(($settings['show_signatures']??'1')==='1')> Hiện chữ ký</label>
        <label>Nhãn người lập<input name="creator_label" value="{{ $settings['creator_label']??'Người lập phiếu' }}"></label>
        <label>Nhãn người nhận<input name="receiver_label" value="{{ $settings['receiver_label']??'Người nhận' }}"></label>
        <label class="full">Footer<textarea name="store_footer" rows="3">{{ $settings['store_footer']??'' }}</textarea></label>
        <div class="full"><button class="primary">Lưu mẫu mua bán</button></div>
    </section>

    <section class="panel preview-panel">
        <h2>Preview đúng bố cục in/PDF</h2>
        <div id="template-preview" class="print-preview-sheet">
            <table class="print-preview-store"><tr><td class="logo"><img id="preview-logo" src="{{ asset($settings['store_logo']??'images/store-logo.png') }}" alt="Logo"></td><td id="header-preview"></td></tr></table>
            <h2 id="preview-title"></h2>
            <div class="print-preview-code">Ngày: <strong>13/06/2026</strong><br>Mã phiếu: <strong>BH000001</strong></div>
            <table class="print-preview-meta"><tr><td>Khách hàng: <strong>Nguyễn Văn A</strong><br>Số điện thoại: <strong>0900000000</strong><br>Địa chỉ: <strong>123 Đường Mẫu</strong></td><td>Thanh toán: <strong>Thanh toán ngay</strong><br>Ngày đến hạn: <strong>20/06/2026</strong></td></tr></table>
            <table class="print-preview-items"><colgroup id="preview-colgroup"></colgroup><thead><tr id="preview-columns"></tr></thead><tbody><tr id="preview-values"></tr></tbody></table>
            <table class="print-preview-summary"><colgroup id="preview-summary-colgroup"></colgroup><tbody id="preview-summary-body"></tbody></table>
            <p id="preview-note"><strong>Ghi chú:</strong> Dữ liệu mẫu dùng để xem trước phiếu.</p>
            <table id="preview-signatures" class="print-preview-signatures"><colgroup><col style="width:50%"><col style="width:50%"></colgroup><tr><td><strong id="preview-creator-label">Người lập phiếu</strong></td><td><strong id="preview-receiver-label">Người nhận</strong></td></tr><tr><td>Administrator</td><td></td></tr></table>
            <div id="preview-footer" class="print-preview-footer"></div>
        </div>
    </section>
</form>
@endsection

@push('scripts')
<script>
(() => {
    const form = document.getElementById('template-form');
    const editor = document.getElementById('header-editor');
    const input = document.getElementById('header-html');
    const sheet = document.getElementById('template-preview');
    const fontFamilies = {
        dejavu_sans: '"DejaVu Sans", Arial, sans-serif',
        arial: 'Arial, "DejaVu Sans", sans-serif',
        inter: 'Inter, "DejaVu Sans", Arial, sans-serif',
        roboto: 'Roboto, "DejaVu Sans", Arial, sans-serif',
        noto_sans: '"Noto Sans", "DejaVu Sans", Arial, sans-serif',
        be_vietnam_pro: '"Be Vietnam Pro", "DejaVu Sans", Arial, sans-serif',
        open_sans: '"Open Sans", "DejaVu Sans", Arial, sans-serif',
        source_sans_3: '"Source Sans 3", "DejaVu Sans", Arial, sans-serif',
        google_sans_flex: '"Google Sans Flex", "Google Sans", "Noto Sans", "DejaVu Sans", Arial, sans-serif',
    };
    const labels = {product:'Sản phẩm',category:'Loại sản phẩm',warranty:'Bảo hành',serial:'Serial number',unit:'Đơn vị',quantity:'Số lượng',unit_price:'Đơn giá',total:'Thành tiền'};
    const values = {product:'Laptop mẫu',category:'Laptop',warranty:'12 tháng',serial:'SN-DEMO-001',unit:'Chiếc',quantity:'2',unit_price:'1.500.000đ',total:'3.000.000đ'};
    function refresh() {
        input.value = editor.innerHTML;
        document.getElementById('header-preview').innerHTML = editor.innerHTML;
        sheet.classList.toggle('bordered', form.print_template.value === '2');
        sheet.style.fontSize = form.print_font_size.value + 'px';
        sheet.style.fontFamily = fontFamilies[form.print_font_family.value] || fontFamilies.dejavu_sans;
        const type = document.getElementById('preview-type').value;
        const title = form[type === 'sale' ? 'title_sale' : type === 'purchase' ? 'title_purchase' : 'title_quotation'];
        const titleEl = document.getElementById('preview-title');
        titleEl.textContent = title.value;
        titleEl.style.textAlign = form.title_align.value;
        titleEl.style.fontSize = form.title_font_size.value + 'px';
        titleEl.style.fontWeight = form.title_bold.checked ? '700' : '400';
        titleEl.style.fontStyle = form.title_italic.checked ? 'italic' : 'normal';
        document.getElementById('preview-logo').style.width = form.logo_width.value + 'px';
        document.getElementById('preview-logo').style.maxHeight = form.logo_height.value + 'px';
        let cols = [], heads = '', cells = '', colgroup = '';
        Object.keys(labels).forEach(key => {
            const box = form.querySelector(`[name="show_col_${key}"]`);
            const enabled = ['product','category','total'].includes(key) || (box && box.checked);
            if (key === 'serial' && type === 'quotation') return;
            if (enabled) {
                cols.push(key);
                const width = form.querySelector(`[name="col_width_${key}"]`).value;
                colgroup += `<col style="width:${width}%">`;
                heads += `<th>${labels[key]}</th>`;
                cells += `<td>${values[key]}</td>`;
            }
        });
        document.getElementById('preview-colgroup').innerHTML = colgroup;
        document.getElementById('preview-summary-colgroup').innerHTML = colgroup;
        document.getElementById('preview-columns').innerHTML = heads;
        document.getElementById('preview-values').innerHTML = cells;
        const span = Math.max(1, cols.length - 1);
        const words = form.show_amount_words.checked ? `<tr class="words"><td colspan="${cols.length}"><strong>Số tiền ghi bằng chữ:</strong> Ba triệu hai trăm bốn mươi nghìn đồng</td></tr>` : '';
        document.getElementById('preview-summary-body').innerHTML = `<tr><td colspan="${span}">Cộng tiền hàng chưa VAT:</td><td>3.000.000đ</td></tr><tr><td colspan="${span}">GTGT 8%:</td><td>240.000đ</td></tr><tr><td colspan="${span}">Tổng thanh toán sau VAT:</td><td>3.240.000đ</td></tr>${words}`;
        document.getElementById('preview-note').hidden = !form.show_notes.checked;
        document.getElementById('preview-signatures').hidden = !form.show_signatures.checked;
        document.getElementById('preview-creator-label').textContent = form.creator_label.value;
        document.getElementById('preview-receiver-label').textContent = form.receiver_label.value;
        document.getElementById('preview-footer').textContent = form.store_footer.value;
    }
    document.querySelectorAll('.format-toolbar button').forEach(button => button.onmousedown = event => {
        event.preventDefault();
        editor.focus();
        if (button.dataset.command) document.execCommand(button.dataset.command, false);
        if (button.dataset.size) document.execCommand('fontSize', false, button.dataset.size);
        refresh();
    });
    form.addEventListener('input', refresh);
    form.addEventListener('change', refresh);
    form.addEventListener('submit', refresh);
    refresh();
})();
</script>
@endpush
