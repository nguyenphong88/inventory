@extends('layouts.app')
@section('title',$document->code)
@section('content')
<div class="topbar">
    <h1>{{ match($type){'purchase'=>'Phiếu mua','quotation'=>'Báo giá',default=>'Phiếu bán'} }} {{ $document->code }}</h1>
    <div class="row-actions">
        <a class="button" target="_blank" href="{{ route('documents.print',[$type,$document]) }}">In</a>
        <a class="button" target="_blank" href="{{ route('documents.pdf',[$type,$document]) }}">PDF</a>
        @if($type!=='quotation' && $document->payment_status!=='paid')
            <form method="POST" action="{{ route('documents.payment',[$type,$document]) }}">@csrf @method('PATCH')
                <input type="hidden" name="payment_status" value="paid"><button class="primary">Xác nhận đã thanh toán</button>
            </form>
        @endif
        @if(auth()->user()->isAdmin())
            <form method="POST" action="{{ route('documents.destroy',[$type,$document]) }}" onsubmit="return confirm('Xóa chứng từ này? Dữ liệu kho và serial liên quan sẽ được hoàn tác.')">@csrf @method('DELETE')<button class="danger-button">Xóa</button></form>
        @endif
    </div>
</div>
<section class="panel form-grid">
    <div><strong>Đối tác:</strong> {{ $document->partner->name }}</div><div><strong>Ngày:</strong> {{ $document->document_date->format('d/m/Y') }}</div>
    @if($type==='quotation')
        <div><strong>Hiệu lực đến:</strong> {{ $document->valid_until?->format('d/m/Y') }}</div><div><strong>Trạng thái:</strong> {{ $document->valid_until?->isPast()?'Hết hiệu lực':'Còn hiệu lực' }}</div>
    @else
        <div><strong>Hình thức:</strong> {{ $document->payment_method==='debt'?'Công nợ':'Thanh toán ngay' }}@if($document->payment_method==='paid'&&$document->payment_channel) · {{ $document->payment_channel==='bank'?'Chuyển khoản':'Tiền mặt' }}@endif</div>
        <div><strong>Trạng thái:</strong> {{ $document->payment_status==='paid'?'Đã thanh toán':'Còn nợ '.number_format(max(0,$document->grand_total-$document->paid_amount),0,',','.').'đ' }}</div>
        @if(config('inventory.accounting_enabled'))<div><strong>Đã thu/chi:</strong> {{ number_format($document->paid_amount,0,',','.') }}đ</div>@endif
    @endif
    <div class="full"><strong>Ghi chú:</strong> {{ $document->note?:'-' }}</div>
</section>
<section class="panel mobile-table"><table><thead><tr><th>Sản phẩm</th>@if($type!=='quotation')<th>Serial</th>@endif<th>Bảo hành</th><th>Tình trạng</th><th>Số lượng</th><th>Đơn giá chưa VAT</th>@if(config('inventory.vat_enabled'))<th>VAT</th>@endif<th>Thành tiền chưa VAT</th></tr></thead><tbody>
@foreach($document->items as $item)
<tr><td data-label="Sản phẩm"><strong>{{ $item->product->name }}</strong><small>{{ $item->product->category?->display_name?:'Chưa phân loại' }}</small></td>@if($type!=='quotation')<td data-label="Serial">{{ ($type==='purchase'?$item->sourceSerials:$item->soldSerials)->pluck('serial')->join(', ') }}</td>@endif<td data-label="Bảo hành">{{ $item->warranty?->name?:'-' }}</td><td data-label="Tình trạng">{{ $item->condition==='used'?'Hàng cũ':'Hàng mới' }}</td><td data-label="Số lượng">{{ $item->quantity }}</td><td data-label="Đơn giá">{{ number_format($item->net_unit_price,0,',','.') }}đ</td>@if(config('inventory.vat_enabled'))<td data-label="VAT">{{ $item->vat_rate>0?(($item->vat_name?:'VAT').' '.$item->vat_rate.'%'):'-' }}</td>@endif<td data-label="Thành tiền">{{ number_format($item->net_unit_price*$item->quantity,0,',','.') }}đ</td></tr>
@endforeach
</tbody></table><div class="total-line">Tiền hàng: <strong>{{ number_format($document->subtotal,0,',','.') }}đ</strong> · VAT: <strong>{{ number_format($document->tax_total,0,',','.') }}đ</strong> · Tổng: <strong>{{ number_format($document->grand_total,0,',','.') }}đ</strong></div></section>
@if(config('inventory.shipping_enabled') && $document->shipments->isNotEmpty())
<section class="panel mobile-table"><h2>Vận chuyển</h2><table><thead><tr><th>Chặng</th><th>Hình thức</th><th>Mã vận đơn</th><th>Liên hệ</th><th>Phí cửa hàng</th><th>Thu lại</th><th>Trạng thái</th></tr></thead><tbody>
@foreach($document->shipments as $shipment)<tr><td data-label="Chặng">{{ ['incoming'=>'Mang đến/nhận vào','outgoing'=>'Gửi đi/giao trả','purchase_inbound'=>'Nhập hàng về kho'][$shipment->stage]??$shipment->stage }}</td><td data-label="Hình thức">{{ $shipment->method_name }}</td><td data-label="Mã vận đơn">{{ $shipment->tracking_code?:'-' }}</td><td data-label="Liên hệ">{{ trim(($shipment->contact_name?:'').' '.$shipment->contact_phone)?:'-' }}</td><td data-label="Phí cửa hàng">{{ number_format($shipment->cost,0,',','.') }}đ</td><td data-label="Thu lại">{{ number_format($shipment->charge_amount,0,',','.') }}đ</td><td data-label="Trạng thái">{{ ['pending'=>'Chờ gửi','shipping'=>'Đang vận chuyển','received'=>'Đã nhận','cancelled'=>'Đã hủy','lost'=>'Thất lạc'][$shipment->status]??$shipment->status }}</td></tr>@endforeach
</tbody></table></section>
@endif
@endsection
