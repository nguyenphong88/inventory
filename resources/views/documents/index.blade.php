@extends('layouts.app')
@php
    $pageTitle = match($type) { 'purchase' => 'Mua vào', 'quotation' => 'Báo giá', default => 'Bán ra' };
    $heading = match($type) { 'purchase' => 'Phiếu mua hàng', 'quotation' => 'Báo giá', default => 'Phiếu bán hàng' };
    $partnerLabel = $type === 'purchase' ? 'Nhà cung cấp' : 'Khách hàng';
@endphp
@section('title', $pageTitle)
@push('styles')
<style>
.compact-browser{padding:14px}
.compact-mobile-list{display:none}
.compact-mobile-item{border-bottom:1px solid var(--border)}
.compact-mobile-summary{display:grid;grid-template-columns:22px minmax(0,1fr) auto;align-items:center;gap:9px;min-height:58px;padding:9px 4px}
.compact-expand{border:0;background:transparent;color:var(--muted);padding:4px 0;font-size:15px}
.compact-mobile-main{min-width:0;display:grid;gap:3px}
.compact-mobile-title{min-width:0;color:var(--primary);text-decoration:none;line-height:1.35;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.compact-mobile-main small{color:var(--muted);overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.compact-mobile-detail{margin:0;padding:4px 8px 12px 38px}
.compact-mobile-detail>div{display:grid;grid-template-columns:minmax(112px,38%) minmax(0,1fr);gap:8px;padding:7px 0;border-bottom:1px solid var(--border)}
.compact-mobile-detail>div:last-child{border-bottom:0}
.compact-mobile-detail dt{font-weight:700;color:var(--muted);font-size:12px;text-transform:uppercase}
.compact-mobile-detail dd{margin:0;min-width:0;overflow-wrap:break-word}
.compact-mobile-detail-actions dd{display:block}
@media(max-width:700px){
    .compact-browser .compact-desktop-table{display:none!important}
    .compact-browser .compact-mobile-list{display:block!important;border-top:1px solid var(--border)}
    .compact-browser table{display:table}
    .compact-browser .compact-mobile-summary{
        display:grid!important;
        grid-template-columns:22px minmax(0,1fr) auto;
        align-items:center;
        gap:9px;
        min-height:58px;
        padding:9px 4px;
    }
    .compact-browser .compact-mobile-title,
    .compact-browser .compact-mobile-main small{
        display:block;
        max-width:100%;
        overflow:hidden;
        text-overflow:ellipsis;
        white-space:nowrap;
        word-break:normal;
    }
    .compact-browser .compact-mobile-detail-actions dd>*{width:100%;min-width:0}
}
@media(min-width:701px){
    .compact-browser .compact-desktop-table{display:block!important}
    .compact-browser .compact-mobile-list{display:none!important}
}
</style>
@endpush
@section('content')
<div class="topbar document-topbar">
    <h1>{{ $heading }}</h1>
    <a class="button primary" href="{{ route('documents.create', $type) }}">+ {{ $type === 'quotation' ? 'Tạo báo giá' : 'Tạo phiếu' }}</a>
</div>

<form class="panel search-bar" method="GET">
    <label>Tìm chứng từ
        <input name="q" value="{{ request('q') }}" list="document-suggestions" placeholder="Nhập mã, đối tác hoặc số điện thoại..." autocomplete="off">
        <datalist id="document-suggestions">
            @foreach($suggestions as $item)
                <option value="{{ $item->code }}">{{ $item->partner?->name }}</option>
                <option value="{{ $item->partner?->name }}">{{ $item->code }}</option>
            @endforeach
        </datalist>
    </label>
    <button class="primary">Tìm kiếm</button>
    @if(request('q') || request('status'))
        <a class="button" href="{{ route('documents.index', $type) }}">Xóa lọc</a>
    @endif
</form>

<section class="panel compact-browser">
    <div class="list-tools">@include('partials.per-page')</div>

    <div class="compact-desktop-table">
        <table>
            <thead>
                <tr>
                    <th>Mã</th>
                    <th>Ngày</th>
                    <th>{{ $partnerLabel }}</th>
                    @if($type !== 'quotation' && config('inventory.warehouses_enabled'))<th>Kho</th>@endif
                    <th>{{ $type === 'quotation' ? 'Hiệu lực' : 'Thanh toán' }}</th>
                    <th>Tổng tiền</th>
                    <th>Người tạo</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
            @forelse($documents as $document)
                @php
                    $statusText = $type === 'quotation'
                        ? ($document->valid_until?->isPast() ? 'Hết hiệu lực' : 'Đến ' . $document->valid_until?->format('d/m/Y'))
                        : ($document->payment_status === 'paid'
                            ? 'Đã thanh toán'
                            : (($document->due_date && $document->due_date->isPast())
                                ? 'Quá hạn'
                                : 'Còn nợ ' . number_format(max(0, $document->grand_total - $document->paid_amount), 0, ',', '.') . 'đ'));
                    $statusClass = $type === 'quotation'
                        ? ($document->valid_until?->isPast() ? 'overdue' : 'paid')
                        : $document->payment_status;
                @endphp
                <tr>
                    <td>{{ $document->code }}</td>
                    <td>{{ $document->document_date->format('d/m/Y') }}</td>
                    <td>{{ $document->partner?->name }}</td>
                    @if($type !== 'quotation' && config('inventory.warehouses_enabled'))<td>{{ $document->warehouse?->name ?: '-' }}</td>@endif
                    <td><span class="status {{ $statusClass }}">{{ $statusText }}</span></td>
                    <td>{{ number_format($document->grand_total, 0, ',', '.') }}đ</td>
                    <td>{{ $document->creator?->name }}</td>
                    <td class="row-actions document-actions">
                        <details class="action-menu">
                            <summary>Thao tác</summary>
                            <div class="action-menu-panel">
                                @include('documents.partials.actions', ['document' => $document, 'type' => $type])
                            </div>
                        </details>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8">Chưa có dữ liệu.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <div class="compact-mobile-list">
        @forelse($documents as $document)
            @php
                $statusText = $type === 'quotation'
                    ? ($document->valid_until?->isPast() ? 'Hết hiệu lực' : 'Đến ' . $document->valid_until?->format('d/m/Y'))
                    : ($document->payment_status === 'paid'
                        ? 'Đã thanh toán'
                        : (($document->due_date && $document->due_date->isPast())
                            ? 'Quá hạn'
                            : 'Còn nợ ' . number_format(max(0, $document->grand_total - $document->paid_amount), 0, ',', '.') . 'đ'));
                $statusClass = $type === 'quotation'
                    ? ($document->valid_until?->isPast() ? 'overdue' : 'paid')
                    : $document->payment_status;
            @endphp
            <article class="compact-mobile-item">
                <div class="compact-mobile-summary">
                    <button type="button" class="compact-expand" aria-expanded="false" aria-controls="document-detail-{{ $document->id }}">▸</button>
                    <div class="compact-mobile-main">
                        <a class="compact-mobile-title" href="{{ route('documents.show', [$type, $document]) }}">{{ $document->code }}</a>
                        <small>{{ $document->document_date->format('d/m/Y') }} · {{ $document->partner?->name ?: '-' }}</small>
                    </div>
                    <span class="status {{ $statusClass }}">{{ $statusText }}</span>
                </div>
                <dl class="compact-mobile-detail" id="document-detail-{{ $document->id }}" hidden>
                    <div><dt>{{ $partnerLabel }}</dt><dd>{{ $document->partner?->name ?: '-' }}</dd></div>
                    @if($type !== 'quotation' && config('inventory.warehouses_enabled'))<div><dt>Kho</dt><dd>{{ $document->warehouse?->name ?: '-' }}</dd></div>@endif
                    <div><dt>Tổng tiền</dt><dd>{{ number_format($document->grand_total, 0, ',', '.') }}đ</dd></div>
                    <div><dt>Người tạo</dt><dd>{{ $document->creator?->name ?: '-' }}</dd></div>
                    <div class="compact-mobile-detail-actions">
                        <dt>Thao tác</dt>
                        <dd>
                            <details class="action-menu mobile-action-menu">
                                <summary>Thao tác</summary>
                                <div class="action-menu-panel">
                                    @include('documents.partials.actions', ['document' => $document, 'type' => $type])
                                </div>
                            </details>
                        </dd>
                    </div>
                </dl>
            </article>
        @empty
            <p class="compact-empty">Chưa có dữ liệu.</p>
        @endforelse
    </div>

    {{ $documents->links() }}
</section>
@endsection

@push('scripts')
<script>
document.querySelectorAll('.compact-expand').forEach(button => button.addEventListener('click', () => {
    const detail = document.getElementById(button.getAttribute('aria-controls'));
    const open = button.getAttribute('aria-expanded') === 'true';
    button.setAttribute('aria-expanded', String(!open));
    button.textContent = open ? '▸' : '▾';
    detail.hidden = open;
}));
</script>
@endpush
