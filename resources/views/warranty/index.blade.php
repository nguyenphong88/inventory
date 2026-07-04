@extends('layouts.app')
@section('title', 'Tra cứu bảo hành')
@section('content')
<h1>Tra cứu bảo hành</h1>

<form class="panel filters" method="GET">
    <label>Serial number
        <input name="serial" value="{{ request('serial') }}" placeholder="Nhập hoặc quét serial..." required autofocus>
    </label>
    <button class="primary">Tra cứu</button>
    <a class="button" href="{{ route('warranty.index') }}">Xóa lọc</a>
</form>

@if($searched)
    <section class="panel">
        @forelse($results as $serial)
            @php
                $sale = $serial->saleItem?->document;
                $months = $serial->saleItem?->warranty?->months ?? 0;
                $expires = $serial->sold_at && $months > 0 ? $serial->sold_at->copy()->addMonths($months) : null;
                $active = $expires?->isFuture() ?? false;
            @endphp
            <article class="lookup-card">
                <h2>{{ $serial->product?->name ?: 'Sản phẩm không còn tồn tại' }}</h2>
                <div class="form-grid">
                    <p>Serial: <strong>{{ $serial->serial }}</strong></p>
                    <p>Loại sản phẩm: <strong>{{ $serial->product?->category?->display_name ?: '-' }}</strong></p>
                    <p>Tình trạng: <strong>{{ $serial->condition === 'used' ? 'Hàng cũ' : 'Hàng mới' }}</strong></p>
                    <p>Phiếu bán: <strong>{{ $sale?->code ?: '-' }}</strong></p>
                    <p>Người mua: <strong>{{ $sale?->partner?->name ?: '-' }}</strong></p>
                    <p>Số điện thoại: <strong>{{ $sale?->partner?->phone ?: '-' }}</strong></p>
                    <p>Ngày mua: <strong>{{ $serial->sold_at?->format('d/m/Y') ?: '-' }}</strong></p>
                    <p>Bảo hành cửa hàng: <strong>{{ $serial->saleItem?->warranty?->name ?: 'Không bảo hành' }}</strong></p>
                    <p>Hết bảo hành: <strong>{{ $expires?->format('d/m/Y') ?: '-' }}</strong></p>
                    <p>Trạng thái: <strong class="{{ $active ? 'positive' : 'negative' }}">{{ $active ? 'Còn bảo hành' : 'Hết bảo hành' }}</strong></p>
                    <p class="full">Bảo hành Hãng/NPP: <strong>{{ $serial->manufacturer_warranty_provider ?: '-' }} {{ $serial->manufacturer_warranty_until?->format('d/m/Y') }}</strong></p>
                </div>
            </article>
        @empty
            <p>Không tìm thấy serial đã bán phù hợp.</p>
        @endforelse
    </section>
@endif
@endsection
