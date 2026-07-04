@php
$availableColumns=[
 'product'=>['label'=>'Sản phẩm','width'=>(int)($settings['col_width_product']??18)],
 'category'=>['label'=>'Loại sản phẩm','width'=>(int)($settings['col_width_category']??12)],
 'warranty'=>['label'=>'Bảo hành','width'=>(int)($settings['col_width_warranty']??10)],
 'serial'=>['label'=>'Serial number','width'=>(int)($settings['col_width_serial']??18)],
 'unit'=>['label'=>'Đơn vị','width'=>(int)($settings['col_width_unit']??8)],
 'quantity'=>['label'=>'Số lượng','width'=>(int)($settings['col_width_quantity']??7)],
 'unit_price'=>['label'=>'Đơn giá','width'=>(int)($settings['col_width_unit_price']??12)],
 'total'=>['label'=>'Thành tiền','width'=>(int)($settings['col_width_total']??15)],
];
$columns=collect($availableColumns)->filter(function($column,$key)use($settings,$type){if($key==='serial'&&$type==='quotation')return false;return ($settings['show_col_'.$key]??'1')==='1';});
$widthTotal=max(1,$columns->sum('width'));$columnCount=$columns->count();
$title=match($type){'purchase'=>$settings['title_purchase']??'PHIẾU MUA HÀNG','quotation'=>$settings['title_quotation']??'BÁO GIÁ',default=>$settings['title_sale']??'PHIẾU BÁN HÀNG'};
$manufacturerNotes=$document->items->filter(fn($item)=>$item->condition==='used'&&$item->show_manufacturer_warranty&&($type==='purchase'?$item->sourceSerials:$item->soldSerials)->contains(fn($serial)=>$serial->manufacturer_warranty_until?->isFuture()));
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
$printFontFamily=$fontFamilies[$settings['print_font_family']??'dejavu_sans']??$fontFamilies['dejavu_sans'];
@endphp
<!doctype html><html lang="vi"><head><meta charset="utf-8"><title>{{ $document->code }}</title><style>
@font-face{font-family:"Be Vietnam Pro";src:url("{{ public_path('fonts/BeVietnamPro-Regular.ttf') }}") format("truetype");font-weight:400}
@font-face{font-family:"Be Vietnam Pro";src:url("{{ public_path('fonts/BeVietnamPro-Bold.ttf') }}") format("truetype");font-weight:700}
@font-face{font-family:"Noto Sans";src:url("{{ public_path('fonts/NotoSans.ttf') }}") format("truetype")}
@font-face{font-family:"Source Sans 3";src:url("{{ public_path('fonts/SourceSans3.ttf') }}") format("truetype")}
@page{size:A4 portrait;margin:{{ (int)($settings['print_margin']??8) }}mm}
*{box-sizing:border-box}
html,body{margin:0;padding:0;font-family:{!! $printFontFamily !!};font-size:{{ (float)($settings['print_font_size']??10.5) }}px;color:#111}
.sheet{position:relative;min-height:277mm;padding:4mm 4mm 18mm;overflow:hidden;border:{{ ($settings['print_template']??'2')==='2'?'1px solid #111':'0' }}
.store{width:100%;border-collapse:collapse;table-layout:fixed;border-bottom:1px solid #111}
.store td{padding:1mm 2mm 4mm;vertical-align:middle;border:0}
.store-logo{width:34%}.store-logo img{display:block;max-width:100%;height:auto}.store-info{width:66%;overflow-wrap:anywhere;word-break:break-word}.store-info img,.store-info table{max-width:100%!important}
.title{text-align:{{ $settings['title_align']??'center' }};font-size:{{ (int)($settings['title_font_size']??20) }}px;margin:5mm 0 3mm}
.document-code{text-align:right;line-height:1.55;overflow-wrap:anywhere}
.meta,.items,.summary,.signatures{width:100%;border-collapse:collapse;table-layout:fixed}
.meta{margin:3mm 0;border-bottom:1px solid #111}.meta td{padding:1.5mm 2mm;vertical-align:top;overflow-wrap:anywhere;word-break:break-word}
.items th,.items td,.summary td{border:1px solid #222;padding:1.5mm .8mm;vertical-align:top;overflow-wrap:anywhere;word-break:break-word}
.items th{text-align:center;font-size:.9em}.items td:not(:first-child){text-align:center}.items td.money,.summary .total-value{text-align:right;font-size:.94em}
.serial-cell{font-size:.88em;word-break:break-all}
.summary{margin-top:-1px}.total-label{text-align:right;font-weight:700}.total-value{font-weight:700}.words{text-align:left}
.notes{margin-top:4mm;white-space:pre-line;overflow-wrap:anywhere}.warranty-notes{margin:1.5mm 0 0 0;padding-left:4mm}.warranty-notes li{margin-bottom:.8mm}.signatures{margin-top:8mm;text-align:center;page-break-inside:avoid}.signatures td{width:50%;height:16mm;vertical-align:top}.signatures .names td{height:10mm;vertical-align:bottom}
.footer{position:absolute;left:4mm;right:4mm;bottom:3mm;border-top:1px solid #bbb;padding-top:2mm;text-align:center;color:#555}
@media print{.sheet{min-height:277mm}}
</style></head><body><div class="sheet">
<table class="store"><colgroup><col style="width:34%"><col style="width:66%"></colgroup><tr><td class="store-logo">@if($logoDataUri)<img src="{{ $logoDataUri }}" alt="Logo" style="width:{{ (int)($settings['logo_width']??100) }}px;max-height:{{ (int)($settings['logo_height']??80) }}px">@endif</td><td class="store-info">{!! $settings['print_header_html']??('<strong>'.e($settings['store_name']??'Inventory Management').'</strong><br>'.e($settings['store_address']??'').'<br>'.e($settings['store_phone']??'')) !!}</td></tr></table>
<h1 class="title">{{ $title }}</h1><div class="document-code">Ngày: <strong>{{ $document->document_date->format('d/m/Y') }}</strong><br>Mã {{ $type==='quotation'?'báo giá':'phiếu' }}: <strong>{{ $document->code }}</strong>@if($type==='quotation')<br>Hiệu lực đến: <strong>{{ $document->valid_until?->format('d/m/Y') }}</strong>@endif</div>
<table class="meta"><colgroup><col style="width:50%"><col style="width:50%"></colgroup><tr><td>{{ $type==='purchase'?'Nhà cung cấp':'Khách hàng' }}: <strong>{{ $document->partner->name }}</strong></td><td>@if($type!=='quotation')Thanh toán: <strong>{{ $document->payment_method==='debt'?'Công nợ':'Thanh toán ngay' }}</strong>@endif</td></tr><tr><td>Số điện thoại: <strong>{{ $document->partner->phone }}</strong></td><td>@if($type!=='quotation'&&$document->payment_method==='debt'&&$document->due_date)Ngày đến hạn: <strong>{{ $document->due_date->format('d/m/Y') }}</strong>@endif</td></tr><tr><td>Địa chỉ: <strong>{{ $document->partner->address }}</strong></td><td>@if($document->partner->tax_code)Mã số thuế: <strong>{{ $document->partner->tax_code }}</strong>@endif</td></tr></table>
@if(config('inventory.shipping_enabled') && $document->shipments->where('show_on_print',true)->isNotEmpty())<table class="meta"><tr><td><strong>Vận chuyển:</strong> @foreach($document->shipments->where('show_on_print',true) as $shipment){{ $shipment->method_name }}{{ $shipment->tracking_code?' · Mã vận đơn '.$shipment->tracking_code:'' }}{{ $shipment->contact_phone?' · '.$shipment->contact_phone:'' }}{{ $shipment->charge_amount>0?' · Thu '.number_format($shipment->charge_amount,0,',','.').'đ':'' }}@if(!$loop->last)<br>@endif @endforeach</td></tr></table>@endif
<table class="items"><colgroup>@foreach($columns as $column)<col style="width:{{ round($column['width']/$widthTotal*100,2) }}%">@endforeach</colgroup><thead><tr>@foreach($columns as $column)<th>{{ $column['label'] }}</th>@endforeach</tr></thead><tbody>
@foreach($document->items as $item)<tr>@foreach($columns as $key=>$column)<td class="{{ in_array($key,['unit_price','total'])?'money':'' }} {{ $key==='serial'?'serial-cell':'' }}">@switch($key)@case('product')<strong>{{ $item->product->name }}</strong>@break @case('category'){{ $item->product->category?->display_name?:'Chưa phân loại' }}@break @case('warranty'){{ $item->warranty?->name?:'-' }}@break @case('serial'){{ ($type==='purchase'?$item->sourceSerials:$item->soldSerials)->pluck('serial')->join(', ') }}@break @case('unit'){{ $item->product->unit?->name?:'Chưa gán' }}@break @case('quantity'){{ $item->quantity }}@break @case('unit_price'){{ number_format($item->net_unit_price,0,',','.') }}đ@break @case('total'){{ number_format($item->net_unit_price*$item->quantity,0,',','.') }}đ@break @endswitch</td>@endforeach</tr>@endforeach
</tbody></table>
<table class="summary"><colgroup>@foreach($columns as $column)<col style="width:{{ round($column['width']/$widthTotal*100,2) }}%">@endforeach</colgroup>@if($document->tax_total>0)<tr><td class="total-label" colspan="{{ $columnCount-1 }}">Cộng tiền hàng chưa VAT:</td><td class="total-value">{{ number_format($document->subtotal,0,',','.') }}đ</td></tr>@foreach($document->items->where('vat_rate','>',0)->groupBy(fn($item)=>number_format((float)$item->vat_rate,2,'.','').'|'.($item->vat_name?:'VAT')) as $taxKey=>$items)@php([$rate,$taxName]=explode('|',$taxKey,2))<tr><td class="total-label" colspan="{{ $columnCount-1 }}">{{ $taxName }} {{ rtrim(rtrim($rate,'0'),'.') }}%:</td><td class="total-value">{{ number_format($items->sum('tax_amount'),0,',','.') }}đ</td></tr>@endforeach @endif @if(config('inventory.shipping_enabled') && $document->shipping_cost>0)<tr><td class="total-label" colspan="{{ $columnCount-1 }}">Phí vận chuyển thu lại:</td><td class="total-value">{{ number_format($document->shipping_cost,0,',','.') }}đ</td></tr>@endif<tr><td class="total-label" colspan="{{ $columnCount-1 }}">{{ $document->tax_total>0?'Tổng thanh toán sau VAT':'Tổng thanh toán' }}:</td><td class="total-value">{{ number_format($printTotal ?? $document->grand_total,0,',','.') }}đ</td></tr>@if(($settings['show_amount_words']??'1')==='1')<tr><td class="words" colspan="{{ $columnCount }}"><strong>Số tiền ghi bằng chữ:</strong> {{ $amountInWords }}</td></tr>@endif</table>
@if(($settings['show_notes']??'1')==='1')<div class="notes"><strong>Ghi chú:</strong>@if(filled($document->note)) {{ $document->note }}@endif
@if($manufacturerNotes->isNotEmpty())<br><strong>Bảo hành Hãng/NPP:</strong><ul class="warranty-notes">@foreach($manufacturerNotes as $item)@foreach(($type==='purchase'?$item->sourceSerials:$item->soldSerials)->filter(fn($serial)=>$serial->manufacturer_warranty_until?->isFuture()) as $serial)<li>{{ $item->product->name }} ({{ $serial->serial }}): còn bảo hành tại {{ $serial->manufacturer_warranty_provider?:'Hãng/NPP' }} tới {{ $serial->manufacturer_warranty_until->format('d/m/Y') }}</li>@endforeach @endforeach</ul>@endif</div>@endif
@if(($settings['show_signatures']??'1')==='1')<table class="signatures"><tr><td><strong>{{ $settings['creator_label']??'Người lập phiếu' }}</strong></td><td><strong>{{ $settings['receiver_label']??'Người nhận' }}</strong></td></tr><tr class="names"><td>{{ $document->creator->name }}</td><td></td></tr></table>@endif
<div class="footer">{{ $settings['store_footer']??'' }}</div></div>@if($autoPrint)<script>window.addEventListener('load',()=>window.print())</script>@endif</body></html>
