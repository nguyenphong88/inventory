@extends('layouts.app')
@section('title', 'Mẫu phiếu bảo hành')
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
@endphp
@section('content')
<div class="topbar">
    <div>
        <h1>Mẫu bảo hành và sửa chữa dịch vụ</h1>
        <p class="muted">Tách riêng hoàn toàn với mẫu mua, bán và báo giá.</p>
    </div>
    <div class="actions">
        <a class="button" href="{{ route('templates.edit') }}">Mẫu mua bán</a>
        <form method="POST" action="{{ route('warranty-templates.reset') }}" onsubmit="return confirm('Khôi phục mẫu bảo hành mặc định?')">
            @csrf @method('DELETE')
            <button>Khôi phục mặc định</button>
        </form>
    </div>
</div>

<form method="POST" action="{{ route('warranty-templates.update') }}" class="template-editor" id="warranty-template-form">
    @csrf @method('PUT')
    <section class="panel form-grid template-controls">
        <h2 class="full">Tiêu đề và điều khoản</h2>
        <label>Loại phiếu preview
            <select id="warranty-preview-type">
                <option value="intake">Phiếu nhận</option>
                <option value="return">Phiếu trả</option>
                <option value="rejection">Phiếu từ chối</option>
            </select>
        </label>
        <label>Font chữ
            <select name="warranty_print_font_family">
                @foreach($fontOptions as $value => $label)
                    <option value="{{ $value }}" @selected(($settings['warranty_print_font_family']??'dejavu_sans')===$value)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <label>Tiêu đề phiếu nhận<input name="title_warranty_intake" value="{{ $settings['title_warranty_intake']??'PHIẾU NHẬN BẢO HÀNH / SỬA CHỮA' }}" required></label>
        <label>Tiêu đề phiếu trả<input name="title_warranty_return" value="{{ $settings['title_warranty_return']??'PHIẾU TRẢ BẢO HÀNH / SỬA CHỮA' }}" required></label>
        <label class="full">Tiêu đề phiếu từ chối<input name="title_warranty_rejection" value="{{ $settings['title_warranty_rejection']??'THÔNG BÁO TỪ CHỐI BẢO HÀNH / SỬA CHỮA' }}" required></label>
        <label class="full">Điều khoản phiếu nhận<textarea name="warranty_intake_note" rows="4">{{ $settings['warranty_intake_note']??'Khách hàng xác nhận tình trạng ngoại quan, phụ kiện và dữ liệu đã ghi trên phiếu.' }}</textarea></label>
        <label class="full">Ghi chú phiếu trả<textarea name="warranty_return_note" rows="4">{{ $settings['warranty_return_note']??'Khách hàng kiểm tra sản phẩm và ký xác nhận khi nhận lại.' }}</textarea></label>
        <label class="full">Ghi chú phiếu từ chối<textarea name="warranty_rejection_note" rows="4">{{ $settings['warranty_rejection_note']??'Kết luận từ chối được lập theo kết quả kiểm tra và bằng chứng kèm hồ sơ.' }}</textarea></label>
        <div class="full"><button class="primary">Lưu mẫu bảo hành</button></div>
    </section>

    <section class="panel preview-panel">
        <h2>Preview đúng bố cục in/PDF</h2>
        <div class="warranty-preview-sheet" id="warranty-preview-sheet">
            <table class="print-preview-store"><tr><td class="logo"><img src="{{ asset($settings['store_logo']??'images/store-logo.png') }}" alt="Logo"></td><td><strong>{{ $settings['store_name']??config('inventory.store_name') }}</strong><br>{{ $settings['store_address']??'Địa chỉ cửa hàng' }}<br>{{ $settings['store_phone']??'Số điện thoại' }}</td></tr></table>
            <h2 id="warranty-preview-title"></h2>
            <table class="warranty-preview-details">
                <tr><th>Mã hồ sơ</th><td>BH-20260613-0001</td><th>Ngày nhận</th><td>13/06/2026</td></tr>
                <tr><th>Người mang đến</th><td>Nguyễn Văn A</td><th>Điện thoại</th><td>0900000000</td></tr>
                <tr><th>Sản phẩm</th><td>Laptop mẫu · Laptop</td><th>Serial</th><td>SN-DEMO-001</td></tr>
                <tr><th>Hình thức</th><td>Bảo hành</td><th>Dự kiến trả</th><td>20/06/2026</td></tr>
                <tr><th>Lỗi khách báo</th><td colspan="3">Máy không lên nguồn.</td></tr>
                <tr><th>Ngoại quan</th><td colspan="3">Không móp vỡ, đủ tem.</td></tr>
                <tr><th>Phụ kiện</th><td colspan="3">Máy và sạc.</td></tr>
                <tr class="warranty-result-row" hidden><th>Kết luận</th><td colspan="3">Đã kiểm tra và xử lý.</td></tr>
                <tr class="warranty-result-row" hidden><th>Kết quả / lý do</th><td colspan="3">Sản phẩm sẵn sàng trả khách.</td></tr>
            </table>
            <p><strong>Ghi chú:</strong><br><span id="warranty-preview-note"></span></p>
            <table class="print-preview-signatures"><tr><td><strong>Nhân viên tiếp nhận</strong></td><td><strong>Khách hàng</strong></td></tr><tr><td>Administrator</td><td>Nguyễn Văn A</td></tr></table>
            <div class="print-preview-footer">{{ $settings['store_footer']??'' }}</div>
        </div>
    </section>
</form>
@endsection

@push('scripts')
<script>
(() => {
    const form = document.getElementById('warranty-template-form');
    const type = document.getElementById('warranty-preview-type');
    const sheet = document.getElementById('warranty-preview-sheet');
    const title = document.getElementById('warranty-preview-title');
    const note = document.getElementById('warranty-preview-note');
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
    function refresh() {
        const value = type.value;
        title.textContent = form[value === 'intake' ? 'title_warranty_intake' : value === 'return' ? 'title_warranty_return' : 'title_warranty_rejection'].value;
        note.textContent = form[value === 'intake' ? 'warranty_intake_note' : value === 'return' ? 'warranty_return_note' : 'warranty_rejection_note'].value;
        sheet.style.fontFamily = fontFamilies[form.warranty_print_font_family.value] || fontFamilies.dejavu_sans;
        document.querySelectorAll('.warranty-result-row').forEach(row => row.hidden = value === 'intake');
    }
    form.addEventListener('input', refresh);
    form.addEventListener('change', refresh);
    refresh();
})();
</script>
@endpush
