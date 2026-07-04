@extends('layouts.app')
@section('title','Vận chuyển')
@section('content')
<div class="topbar"><h1>Vận chuyển</h1><span class="muted">Quản lý hình thức, vận đơn và chi phí vận chuyển.</span></div>

@if(auth()->user()->isAdmin())<section class="panel">
    <h2>Tạo hình thức vận chuyển</h2>
    <form method="POST" action="{{ route('shipping.store') }}" class="form-grid">
        @csrf
        <label>Tên hình thức<input name="name" required placeholder="Tự giao, Viettel Post, J&T Express..."></label>
        <label>Loại<select name="type"><option value="self">Khách tự mang / tự lấy</option><option value="staff">Nhân viên giao</option><option value="carrier">Đơn vị chuyển phát</option><option value="third_party">Dịch vụ ngoài / Grab</option><option value="other">Khác</option></select></label>
        <label>Người/đầu mối liên hệ<input name="contact_name"></label>
        <label>Số điện thoại liên hệ<input name="contact_phone"></label>
        <label class="full">Link tra cứu vận đơn<input name="tracking_url_template" placeholder="https://.../{code}"><small>Dùng {code} làm vị trí thay mã vận đơn nếu đơn vị vận chuyển hỗ trợ.</small></label>
        <label class="check"><input type="checkbox" name="requires_staff" value="1"> Cần chọn nhân viên giao hàng</label>
        <label class="check"><input type="checkbox" name="requires_tracking_code" value="1"> Cần mã vận đơn</label>
        <label class="check"><input type="checkbox" name="active" value="1" checked> Đang sử dụng</label>
        <div class="full actions"><button class="primary">Tạo hình thức</button></div>
    </form>
</section>@endif

<section class="panel mobile-table">
    <h2>Hình thức vận chuyển</h2>
    <table><thead><tr><th>Tên</th><th>Loại</th><th>Liên hệ</th><th>Yêu cầu</th><th>Trạng thái</th><th>Thao tác</th></tr></thead><tbody>
    @foreach($methods as $method)
        @if(!auth()->user()->isAdmin())
        <tr><td data-label="Tên">{{ $method->name }}</td><td data-label="Loại">{{ ['self'=>'Tự mang/lấy','staff'=>'Nhân viên giao','carrier'=>'Chuyển phát','third_party'=>'Dịch vụ ngoài','other'=>'Khác'][$method->type]??$method->type }}</td><td data-label="Liên hệ">{{ trim(($method->contact_name?:'').' '.$method->contact_phone)?:'-' }}</td><td data-label="Yêu cầu">{{ collect([$method->requires_staff?'Nhân viên':null,$method->requires_tracking_code?'Mã vận đơn':null])->filter()->join(', ') ?: '-' }}</td><td data-label="Trạng thái">{{ $method->active?'Đang dùng':'Tắt' }}</td><td></td></tr>
        @else
        <tr><form method="POST" action="{{ route('shipping.update',$method) }}">@csrf @method('PUT')
            <td data-label="Tên"><input name="name" value="{{ $method->name }}" required></td>
            <td data-label="Loại"><select name="type"><option value="self" @selected($method->type==='self')>Tự mang/lấy</option><option value="staff" @selected($method->type==='staff')>Nhân viên giao</option><option value="carrier" @selected($method->type==='carrier')>Chuyển phát</option><option value="third_party" @selected($method->type==='third_party')>Dịch vụ ngoài</option><option value="other" @selected($method->type==='other')>Khác</option></select></td>
            <td data-label="Liên hệ"><input name="contact_name" value="{{ $method->contact_name }}" placeholder="Người liên hệ"><input name="contact_phone" value="{{ $method->contact_phone }}" placeholder="SĐT"></td>
            <td data-label="Yêu cầu"><label class="check"><input type="checkbox" name="requires_staff" value="1" @checked($method->requires_staff)> Nhân viên</label><label class="check"><input type="checkbox" name="requires_tracking_code" value="1" @checked($method->requires_tracking_code)> Mã vận đơn</label><input name="tracking_url_template" value="{{ $method->tracking_url_template }}" placeholder="Link tra cứu"></td>
            <td data-label="Trạng thái"><label class="check"><input type="checkbox" name="active" value="1" @checked($method->active)> Đang dùng</label></td>
            <td data-label="Thao tác"><div class="row-actions"><button>Lưu</button></form><form method="POST" action="{{ route('shipping.destroy',$method) }}" onsubmit="return confirm('Xóa hình thức vận chuyển này?')">@csrf @method('DELETE')<button class="danger-button">Xóa</button></form></div></td>
        </tr>
        @endif
    @endforeach
    </tbody></table>
</section>

<section class="panel mobile-table">
    <h2>Danh sách vận chuyển gần đây</h2>
    <div class="list-tools">@include('partials.per-page')</div>
    <table><thead><tr><th>Liên kết</th><th>Chặng</th><th>Hình thức</th><th>Mã vận đơn</th><th>Phí cửa hàng</th><th>Thu lại</th><th>Trạng thái</th></tr></thead><tbody>
    @forelse($shipments as $shipment)
        @php($document=$shipment->document)
        <tr>
            <td data-label="Liên kết">@if($document)<a href="{{ route('documents.show',[$document->type,$document]) }}">{{ $document->code }}</a><small>{{ $document->partner?->name }}</small>@elseif($shipment->warrantyCase)<a href="{{ route('warranty-cases.show',$shipment->warrantyCase) }}">{{ $shipment->warrantyCase->code }}</a>@else - @endif</td>
            <td data-label="Chặng">{{ ['incoming'=>'Mang đến/nhận vào','outgoing'=>'Gửi đi/trả khách','provider_out'=>'Gửi Hãng/NPP','provider_in'=>'Nhận từ Hãng/NPP','purchase_inbound'=>'Nhập hàng về kho'][$shipment->stage] ?? $shipment->stage }}</td>
            <td data-label="Hình thức">{{ $shipment->method_name }}</td>
            <td data-label="Mã vận đơn">{{ $shipment->tracking_code ?: '-' }}</td>
            <td data-label="Phí cửa hàng">{{ number_format($shipment->cost,0,',','.') }}đ</td>
            <td data-label="Thu lại">{{ number_format($shipment->charge_amount,0,',','.') }}đ</td>
            <td data-label="Trạng thái">{{ ['pending'=>'Chờ gửi','shipping'=>'Đang vận chuyển','received'=>'Đã nhận','cancelled'=>'Đã hủy','lost'=>'Thất lạc'][$shipment->status] ?? $shipment->status }}</td>
        </tr>
    @empty<tr><td colspan="7">Chưa có lượt vận chuyển.</td></tr>@endforelse
    </tbody></table>{{ $shipments->links() }}
</section>
@endsection
