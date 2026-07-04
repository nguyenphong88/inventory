@extends('layouts.app')
@section('title','Đối tác')
@section('content')
<div class="topbar partner-topbar">
    <h1>{{ request('role')==='customer'?'Khách hàng':(request('role')==='supplier'?'Nhà cung cấp':'Đối tác') }}</h1>
    <div class="partner-header-actions"><a class="button primary" href="{{ route('partners.create') }}"><span aria-hidden="true">＋</span> Thêm đối tác</a></div>
</div>

<section class="panel partner-browser">
    <form class="partner-search" method="GET">
        @if(request('role'))<input type="hidden" name="role" value="{{ request('role') }}">@endif
        <label class="sr-only" for="partner-search-input">Tìm đối tác</label>
        <div class="partner-search-input">
            <input id="partner-search-input" name="q" value="{{ request('q') }}" list="partner-suggestions" placeholder="Tìm theo tên, điện thoại hoặc địa chỉ..." autocomplete="off">
            <button class="partner-search-button" aria-label="Tìm kiếm" title="Tìm kiếm">⌕</button>
        </div>
        <datalist id="partner-suggestions">@foreach($suggestions as $item)<option value="{{ $item->name }}">{{ $item->phone }}</option><option value="{{ $item->phone }}">{{ $item->name }}</option>@endforeach</datalist>
        @if(request('q'))<a class="button partner-reset" href="{{ route('partners.index',request('role')?['role'=>request('role')]:[]) }}">↻ Tải lại</a>@endif
    </form>

    <div class="list-tools">@include('partials.per-page')</div>

    <div class="partner-desktop-table">
        <table><thead><tr><th>Tên</th><th>Vai trò</th><th>Loại</th><th>Số điện thoại</th><th>Địa chỉ</th><th>Doanh thu bán hàng</th><th>Thao tác</th></tr></thead><tbody>
        @forelse($partners as $partner)<tr><td>{{ $partner->name }}</td><td>{{ ['supplier'=>'Nhà cung cấp','customer'=>'Khách hàng','both'=>'Mua và bán'][$partner->role] }}</td><td>{{ $partner->type==='company'?'Công ty':'Khách lẻ' }}</td><td>{{ $partner->phone }}</td><td>{{ $partner->address }}</td><td>{{ number_format($partner->sales_revenue??0,0,',','.') }}đ</td><td class="row-actions"><a class="button" href="{{ route('partners.edit',$partner) }}">Sửa</a>@if(auth()->user()->isAdmin())<form method="POST" action="{{ route('partners.destroy',$partner) }}" onsubmit="return confirm('Bạn chắc chắn muốn xóa đối tác?')">@csrf @method('DELETE')<button class="danger-button">Xóa</button></form>@endif</td></tr>@empty<tr><td colspan="7">Không tìm thấy đối tác.</td></tr>@endforelse
        </tbody></table>
    </div>

    <div class="partner-mobile-list">
        @forelse($partners as $partner)
            <article class="partner-mobile-item">
                <div class="partner-mobile-summary">
                    <button type="button" class="partner-expand" aria-expanded="false" aria-controls="partner-detail-{{ $partner->id }}" title="Xem chi tiết">▸</button>
                    <div class="partner-mobile-id">{{ $partner->id }}</div>
                    <a class="partner-mobile-name" href="{{ route('partners.edit',$partner) }}">{{ $partner->name }}</a>
                    <div class="partner-mobile-actions">
                        <a class="partner-icon-button edit" href="{{ route('partners.edit',$partner) }}" aria-label="Sửa {{ $partner->name }}" title="Sửa">✎</a>
                        @if(auth()->user()->isAdmin())<form method="POST" action="{{ route('partners.destroy',$partner) }}" onsubmit="return confirm('Bạn chắc chắn muốn xóa đối tác?')">@csrf @method('DELETE')<button class="partner-icon-button delete" aria-label="Xóa {{ $partner->name }}" title="Xóa">▥</button></form>@endif
                    </div>
                </div>
                <dl class="partner-mobile-detail" id="partner-detail-{{ $partner->id }}" hidden>
                    <div><dt>Vai trò</dt><dd>{{ ['supplier'=>'Nhà cung cấp','customer'=>'Khách hàng','both'=>'Mua và bán'][$partner->role] }}</dd></div>
                    <div><dt>Loại đối tác</dt><dd>{{ $partner->type==='company'?'Công ty':'Khách lẻ' }}</dd></div>
                    <div><dt>Số điện thoại</dt><dd><a href="tel:{{ $partner->phone }}">{{ $partner->phone }}</a></dd></div>
                    <div><dt>Địa chỉ</dt><dd>{{ $partner->address }}</dd></div>
                    @if($partner->type==='company')
                        <div><dt>Mã số thuế</dt><dd>{{ $partner->tax_code?:'-' }}</dd></div>
                        <div><dt>Người đại diện</dt><dd>{{ $partner->representative?:'-' }}</dd></div>
                        <div><dt>Email hóa đơn</dt><dd>{{ $partner->invoice_email?:'-' }}</dd></div>
                        <div><dt>Trạng thái MST</dt><dd>{{ $partner->tax_status?:'Chưa tra cứu' }}</dd></div>
                        <div><dt>Nguồn tra cứu</dt><dd>{{ $partner->tax_lookup_source?:'-' }}@if($partner->tax_lookup_at) · {{ $partner->tax_lookup_at->format('d/m/Y H:i') }}@endif</dd></div>
                    @endif
                    <div><dt>Doanh thu bán hàng</dt><dd>{{ number_format($partner->sales_revenue??0,0,',','.') }}đ</dd></div>
                </dl>
            </article>
        @empty
            <p class="partner-empty">Không tìm thấy đối tác.</p>
        @endforelse
    </div>

    <div class="partner-pagination">{{ $partners->links() }}</div>
</section>
@endsection

@push('scripts')
<script>
document.querySelectorAll('.partner-expand').forEach(button => button.addEventListener('click', () => {
    const detail = document.getElementById(button.getAttribute('aria-controls'));
    const open = button.getAttribute('aria-expanded') === 'true';
    button.setAttribute('aria-expanded', String(!open));
    button.textContent = open ? '▸' : '▾';
    detail.hidden = open;
}));
</script>
@endpush

