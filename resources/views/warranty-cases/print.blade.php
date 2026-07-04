@php
$fontFamilies=[
 'dejavu_sans'=>'"DejaVu Sans", Arial, sans-serif',
 'arial'=>'Arial, "DejaVu Sans", sans-serif',
 'inter'=>'Inter, "DejaVu Sans", Arial, sans-serif',
 'roboto'=>'Roboto, "DejaVu Sans", Arial, sans-serif',
 'noto_sans'=>'"Noto Sans", "DejaVu Sans", Arial, sans-serif',
 'be_vietnam_pro'=>'"Be Vietnam Pro", "DejaVu Sans", Arial, sans-serif',
 'open_sans'=>'"Open Sans", "DejaVu Sans", Arial, sans-serif',
 'source_sans_3'=>'"Source Sans 3", "DejaVu Sans", Arial, sans-serif',
 'google_sans_flex'=>'"Google Sans Flex", "Google Sans", "Noto Sans", "DejaVu Sans", Arial, sans-serif',
];
$printFontFamily=$fontFamilies[$settings['warranty_print_font_family']??'dejavu_sans']??$fontFamilies['dejavu_sans'];
@endphp
<!doctype html><html lang="vi"><head><meta charset="utf-8"><title>{{ $case->code }}</title><style>
@font-face{font-family:"Be Vietnam Pro";src:url("{{ public_path('fonts/BeVietnamPro-Regular.ttf') }}") format("truetype");font-weight:400}
@font-face{font-family:"Be Vietnam Pro";src:url("{{ public_path('fonts/BeVietnamPro-Bold.ttf') }}") format("truetype");font-weight:700}
@font-face{font-family:"Noto Sans";src:url("{{ public_path('fonts/NotoSans.ttf') }}") format("truetype")}
@font-face{font-family:"Source Sans 3";src:url("{{ public_path('fonts/SourceSans3.ttf') }}") format("truetype")}
@page{size:A4 portrait;margin:10mm}*{box-sizing:border-box}body{font-family:{!! $printFontFamily !!};font-size:12px;color:#111;margin:0}.page{position:relative;min-height:276mm;border:1px solid #222;overflow:hidden}.content{padding:10mm 10mm 22mm}.store-header{width:100%;border-collapse:collapse;table-layout:fixed;border-bottom:1px solid #222}.store-header td{border:0;padding:0 0 10px;vertical-align:middle}.store-logo{width:28%}.store-info{width:72%;overflow-wrap:anywhere;word-break:break-word}.store-header img{display:block;max-width:80px;max-height:65px}h1{text-align:center;font-size:20px;margin:22px 0}.details,.signatures{border-collapse:collapse;width:100%;table-layout:fixed}.details td,.details th{border:1px solid #555;padding:7px;vertical-align:top;overflow-wrap:anywhere;word-break:break-word}.note{margin-top:14px;white-space:pre-line;overflow-wrap:anywhere}.signatures{text-align:center;margin-top:36px}.signatures td{width:50%;border:0;height:70px;vertical-align:top}.footer{position:absolute;left:10mm;right:10mm;bottom:5mm;text-align:center;border-top:1px solid #bbb;padding-top:8px}.no-print{margin-bottom:10px}@media print{.no-print{display:none}}
</style></head><body>
@php
$titles=['intake'=>$settings['title_warranty_intake']??'PHIẾU NHẬN BẢO HÀNH / SỬA CHỮA','return'=>$settings['title_warranty_return']??'PHIẾU TRẢ BẢO HÀNH / SỬA CHỮA','rejection'=>$settings['title_warranty_rejection']??'THÔNG BÁO TỪ CHỐI BẢO HÀNH / SỬA CHỮA'];
$notes=['intake'=>$settings['warranty_intake_note']??'Khách hàng xác nhận tình trạng ngoại quan, phụ kiện và dữ liệu đã ghi trên phiếu.','return'=>$settings['warranty_return_note']??'Khách hàng kiểm tra sản phẩm và ký xác nhận khi nhận lại.','rejection'=>$settings['warranty_rejection_note']??'Kết luận từ chối được lập theo kết quả kiểm tra và bằng chứng kèm hồ sơ.'];
@endphp
<div class="page"><div class="content"><table class="store-header"><colgroup><col style="width:28%"><col style="width:72%"></colgroup><tr><td class="store-logo">@if($logoDataUri)<img src="{{ $logoDataUri }}" alt="Logo">@endif</td><td class="store-info"><strong>{{ $settings['store_name']??config('inventory.store_name') }}</strong><br>{{ $settings['store_address']??'' }}<br>{{ $settings['store_phone']??'' }}</td></tr></table>
<h1>{{ $titles[$document] }}</h1>
<table class="details"><tr><th>Mã hồ sơ</th><td>{{ $case->code }}</td><th>Ngày nhận</th><td>{{ $case->received_date->format('d/m/Y') }}</td></tr><tr><th>Người mang đến</th><td>{{ $case->customer_name }}</td><th>Điện thoại</th><td>{{ $case->customer_phone }}</td></tr><tr><th>Sản phẩm</th><td>{{ $case->product->name }} · {{ $case->product->category?->display_name }}</td><th>Serial</th><td>{{ $case->serial_text }}</td></tr><tr><th>Hình thức</th><td>{{ $case->service_type==='warranty'?'Bảo hành':'Sửa chữa dịch vụ' }}</td><th>Dự kiến trả</th><td>{{ $case->expected_return_date?->format('d/m/Y')?:'-' }}</td></tr>@if(config('inventory.shipping_enabled') && $case->shipments->where('show_on_print',true)->isNotEmpty())<tr><th>Vận chuyển</th><td colspan="3">@foreach($case->shipments->where('show_on_print',true) as $shipment){{ $shipment->method_name }}{{ $shipment->tracking_code?' · Mã '.$shipment->tracking_code:'' }}{{ $shipment->contact_phone?' · '.$shipment->contact_phone:'' }}{{ $shipment->charge_amount>0?' · Thu '.number_format($shipment->charge_amount,0,',','.').'đ':'' }}@if(!$loop->last)<br>@endif @endforeach</td></tr>@endif<tr><th>Lỗi khách báo</th><td colspan="3">{{ $case->symptoms }}</td></tr><tr><th>Ngoại quan</th><td colspan="3">{{ $case->physical_condition?:'-' }}</td></tr><tr><th>Phụ kiện</th><td colspan="3">{{ $case->accessories?:'-' }}</td></tr>@if($document!=='intake')<tr><th>Kết luận</th><td colspan="3">{{ $case->diagnosis?:'-' }}</td></tr><tr><th>Kết quả / lý do</th><td colspan="3">{{ $document==='rejection'?($case->denial_reason?:'-'):($case->resolution_note?:$case->resolution) }}</td></tr>@endif</table>
<div class="note"><strong>Ghi chú:</strong><br>{{ $notes[$document] }}</div><table class="signatures"><tr><td><strong>Nhân viên tiếp nhận</strong><br><br><br>{{ $case->creator?->name }}</td><td><strong>Khách hàng</strong><br><br><br>{{ $case->customer_name }}</td></tr></table></div><div class="footer">{{ $settings['store_footer']??'' }}</div></div>@if($autoPrint)<script>window.addEventListener('load',()=>window.print())</script>@endif</body></html>
