@extends('layouts.app')
@push('styles')
<style>
.product-desktop-table table{table-layout:fixed}
.product-desktop-table th:nth-child(1){width:24%}
.product-desktop-table th:nth-child(2){width:13%}
.product-desktop-table th:nth-child(3){width:16%}
.product-desktop-table th:nth-child(4){width:12%}
.product-desktop-table th:nth-child(5){width:10%}
.product-desktop-table th:nth-child(6){width:12%}
.product-desktop-table th:nth-child(7){width:13%}
.product-name-cell{max-width:260px;vertical-align:middle}
.product-actions-cell{vertical-align:middle;text-align:left;padding-top:10px;padding-bottom:10px}
.product-action-buttons{display:flex;align-items:center;justify-content:flex-start;gap:7px;min-height:40px}
.product-action-buttons form{display:inline-flex;align-items:center;margin:0}
.product-action-buttons .button,
.product-action-buttons button{display:inline-flex;align-items:center;justify-content:center;min-width:54px;height:40px;padding:0 12px;line-height:1}
.product-desktop-table th:nth-child(7),
.product-desktop-table td:nth-child(7){text-align:left}
.product-desktop-table td:nth-child(7){vertical-align:middle}
.text-clamp{display:block;max-height:2.7em;line-height:1.35;overflow:hidden;word-break:normal;overflow-wrap:anywhere}
.category-breadcrumb{display:flex;align-items:center;gap:5px;flex-wrap:wrap;min-width:0}
.category-chip{display:inline-flex;align-items:center;max-width:180px;padding:3px 7px;border:1px solid var(--border);border-radius:999px;background:var(--surface-2);font-size:12px;line-height:1.25;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.category-chip.root{border-color:color-mix(in srgb,var(--primary) 45%,var(--border));background:color-mix(in srgb,var(--primary) 10%,var(--surface))}
.category-separator{color:var(--muted);font-size:12px}
@media(max-width:700px){
    .product-name-cell{max-width:none}
    .text-clamp{max-height:4.05em}
    .category-chip{max-width:140px}
    .category-breadcrumb{gap:4px}
}
</style>
@endpush
@section('title', 'Sản phẩm')
@section('content')
<div class="topbar product-topbar">
    <h1>Sản phẩm</h1>
    <div class="product-header-actions">
        <a class="button product-import" href="{{ route('products.import') }}">↑ Import</a>
        <a class="button" href="{{ route('products.opening-stock') }}">Nhập tồn kho</a>
        <button type="button" class="button primary" id="open-product-create">+ Tạo sản phẩm</button>
    </div>
</div>

<section class="panel product-browser">
    <form class="product-search" method="GET">
        <label class="sr-only" for="product-search-input">Tìm sản phẩm</label>
        <div class="product-search-input">
            <input id="product-search-input" name="q" value="{{ request('q') }}" list="product-suggestions" placeholder="Tìm theo tên hoặc SKU..." autocomplete="off">
            <button class="product-search-button" aria-label="Tìm kiếm" title="Tìm kiếm">⌕</button>
        </div>
        <datalist id="product-suggestions">@foreach($suggestions as $item)<option value="{{ $item->name }}">{{ $item->sku }}</option><option value="{{ $item->sku }}">{{ $item->name }}</option>@endforeach</datalist>
        @if(request('q'))<a class="button product-reset" href="{{ route('products.index') }}">↻ Tải lại</a>@endif
    </form>

    <div class="list-tools">@include('partials.per-page')</div>

    <div class="product-desktop-table">
        <table>
            <thead><tr><th>Tên sản phẩm</th><th>SKU</th><th>Loại</th><th>Đơn vị</th><th>Tồn</th><th>Serial tồn</th><th>Thao tác</th></tr></thead>
            <tbody>
            @forelse($products as $product)
                <tr>
                    <td class="product-name-cell"><span class="text-clamp" title="{{ $product->name }}">{{ $product->name }}</span></td>
                    <td>{{ $product->sku }}</td>
                    <td>@include('partials.category-breadcrumb', ['category' => $product->category])</td>
                    <td>{{ $product->unit?->name ?: 'Chưa gán' }}</td>
                    <td>{{ $product->stock_quantity }}</td>
                    <td>{{ $product->available_serial_count }}</td>
                    <td class="product-actions-cell">
                        <div class="product-action-buttons">
                        <a class="button" href="{{ route('products.edit', $product) }}">Sửa</a>
                        @if(auth()->user()->isAdmin())
                            <form method="POST" action="{{ route('products.destroy', $product) }}" onsubmit="return confirm('Bạn chắc chắn muốn xóa sản phẩm?')">@csrf @method('DELETE')<button class="danger-button">Xóa</button></form>
                        @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7">Không tìm thấy sản phẩm.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <div class="product-mobile-list">
        @forelse($products as $product)
            <article class="product-mobile-item">
                <div class="product-mobile-summary">
                    <button type="button" class="product-expand" aria-expanded="false" aria-controls="product-detail-{{ $product->id }}" title="Xem chi tiết">▸</button>
                    <div class="product-mobile-id">{{ $product->id }}</div>
                    <a class="product-mobile-name text-clamp" href="{{ route('products.edit', $product) }}" title="{{ $product->name }}">{{ $product->name }}</a>
                    <div class="product-mobile-actions">
                        <a class="product-icon-button edit" href="{{ route('products.edit', $product) }}" aria-label="Sửa {{ $product->name }}" title="Sửa">✎</a>
                        @if(auth()->user()->isAdmin())<form method="POST" action="{{ route('products.destroy', $product) }}" onsubmit="return confirm('Bạn chắc chắn muốn xóa sản phẩm?')">@csrf @method('DELETE')<button class="product-icon-button delete" aria-label="Xóa {{ $product->name }}" title="Xóa">🗑</button></form>@endif
                    </div>
                </div>
                <dl class="product-mobile-detail" id="product-detail-{{ $product->id }}" hidden>
                    <div><dt>Loại sản phẩm</dt><dd>@include('partials.category-breadcrumb', ['category' => $product->category])</dd></div>
                    <div><dt>Mã SKU</dt><dd>{{ $product->sku }}</dd></div>
                    <div><dt>Đơn vị</dt><dd>{{ $product->unit?->name ?: 'Chưa gán' }}</dd></div>
                    <div><dt>Tồn kho</dt><dd>{{ $product->stock_quantity }}</dd></div>
                    <div><dt>Serial còn tồn</dt><dd>{{ $product->available_serial_count }}</dd></div>
                    <div><dt>Trạng thái</dt><dd><span class="status {{ $product->active ? 'paid' : 'unpaid' }}">{{ $product->active ? 'Đang sử dụng' : 'Tạm ngừng' }}</span></dd></div>
                </dl>
            </article>
        @empty
            <p class="product-empty">Không tìm thấy sản phẩm.</p>
        @endforelse
    </div>

    <div class="product-pagination">{{ $products->links() }}</div>
</section>

<dialog id="product-create-dialog" class="app-dialog">
    <div class="dialog-header">
        <h2>Tạo sản phẩm</h2>
        <button type="button" id="close-product-create" aria-label="Đóng">×</button>
    </div>
    <form id="product-create-form" class="dialog-body form-grid">
        <label>Tên sản phẩm
            <input name="name" required maxlength="255" autocomplete="off">
        </label>
        <label>SKU
            <input name="sku" maxlength="120" placeholder="Để trống để tự tạo">
        </label>
        <label>Loại sản phẩm
            <select name="product_category_id" required>
                <option value="">Chọn loại sản phẩm</option>
                @foreach($categories as $id => $name)
                    <option value="{{ $id }}">{{ $name }}</option>
                @endforeach
            </select>
        </label>
        <label>Đơn vị tính
            <select name="unit_id" required>
                <option value="">Chọn đơn vị</option>
                @foreach($units as $id => $name)
                    <option value="{{ $id }}">{{ $name }}</option>
                @endforeach
            </select>
        </label>
        <div id="product-create-errors" class="full field-error"></div>
        <div class="full actions">
            <button type="button" id="cancel-product-create">Hủy</button>
            <button type="submit" class="primary">Lưu sản phẩm</button>
        </div>
    </form>
</dialog>
@endsection

@push('scripts')
<script>
document.querySelectorAll('.product-expand').forEach(button => button.addEventListener('click', () => {
    const detail = document.getElementById(button.getAttribute('aria-controls'));
    const open = button.getAttribute('aria-expanded') === 'true';
    button.setAttribute('aria-expanded', String(!open));
    button.textContent = open ? '▸' : '▾';
    detail.hidden = open;
}));

(() => {
    const dialog = document.getElementById('product-create-dialog');
    const form = document.getElementById('product-create-form');
    const errors = document.getElementById('product-create-errors');
    const openButton = document.getElementById('open-product-create');
    const close = () => {
        dialog.close();
        form.reset();
        errors.textContent = '';
    };

    openButton?.addEventListener('click', () => dialog.showModal());
    document.getElementById('close-product-create')?.addEventListener('click', close);
    document.getElementById('cancel-product-create')?.addEventListener('click', close);

    form?.addEventListener('submit', async event => {
        event.preventDefault();
        errors.textContent = '';
        const submit = form.querySelector('button[type="submit"]');
        submit.disabled = true;
        try {
            const response = await fetch(@json(route('products.quick')), {
                method: 'POST',
                headers: {'X-CSRF-TOKEN': @json(csrf_token()), 'Accept': 'application/json'},
                body: new FormData(form)
            });
            const data = await response.json();
            if (!response.ok) {
                errors.textContent = Object.values(data.errors || {}).flat().join(' ') || 'Không thể lưu sản phẩm.';
                return;
            }
            window.location.href = @json(route('products.index')) + '?q=' + encodeURIComponent(data.sku || data.name || '');
        } catch (error) {
            errors.textContent = 'Không thể kết nối máy chủ. Vui lòng thử lại.';
        } finally {
            submit.disabled = false;
        }
    });
})();
</script>
@endpush
