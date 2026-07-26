@extends('layouts.app')
@section('title', __('ui.serial_tools.page_title'))
@push('styles')<link rel="stylesheet" href="{{ asset('css/graphite-operations-v2.css') }}?v={{ filemtime(public_path('css/graphite-operations-v2.css')) }}">@endpush
@section('content')
<div class="graphite-module graphite-operations-v2 graphite-serial-tools">
<div class="topbar operations-heading"><div class="operations-heading-copy"><span class="operations-kicker">C&#244;ng c&#7909; kho</span><h1>{{ __('ui.serial_tools.heading') }}</h1><p class="muted">T&#7841;o, g&#225;n v&#224; in tem serial theo quy tr&#236;nh ba b&#432;&#7899;c.</p></div></div>

<ol class="tool-progress" aria-label="Quy tr&#236;nh t&#7841;o serial">
    <li class="is-active"><span>1</span><strong>Ch&#7885;n &#273;&#7889;i t&#432;&#7907;ng</strong><small>S&#7843;n ph&#7849;m v&#224; kho</small></li>
    <li><span>2</span><strong>C&#7845;u h&#236;nh</strong><small>S&#7889; l&#432;&#7907;ng v&#224; lo&#7841;i tem</small></li>
    <li><span>3</span><strong>T&#7841;o v&#224; in</strong><small>Ki&#7875;m tra tr&#432;&#7899;c khi in</small></li>
</ol>

<div class="tool-workspace">
<main class="tool-main">
<form class="panel serial-tool-form" method="POST">
    @csrf
    <label class="serial-tool-target"><span>{{ __('ui.serial_tools.target') }}</span>
        <select id="serial-target" required>
            @forelse($targets as $target)
                <option value="{{ $target['product']->id }}:{{ $target['warehouse']->id }}"
                    data-product="{{ $target['product']->id }}"
                    data-warehouse="{{ $target['warehouse']->id }}"
                    data-missing="{{ $target['missing'] }}">
                    {{ __('ui.serial_tools.target_option', [
                        'product' => $target['product']->name,
                        'warehouse' => $target['warehouse']->name,
                        'missing' => $target['missing'],
                    ]) }}
                </option>
            @empty
                <option value="">{{ __('ui.serial_tools.no_missing') }}</option>
            @endforelse
        </select>
    </label>
    <p class="muted serial-tool-guidance">{{ __('ui.serial_tools.target_hint') }}</p>

    <input type="hidden" name="product_id" id="serial-product">
    <input type="hidden" name="warehouse_id" id="serial-warehouse">

    <div class="serial-tool-settings">
    <label class="serial-tool-setting"><span>{{ __('ui.serial_tools.quantity') }}</span>
        <input name="quantity" id="serial-quantity" type="number" min="1" max="1000" required>
    </label>

    @if(config('inventory.used_goods_enabled'))
        <label class="serial-tool-setting"><span>{{ __('ui.serial_tools.condition') }}</span>
            <select name="condition" id="serial-condition">
                <option value="new" @selected(old('condition','new')==='new')>{{ __('ui.serial_tools.condition_new') }}</option>
                <option value="used" @selected(old('condition')==='used')>{{ __('ui.serial_tools.condition_used_no_vendor_warranty') }}</option>
            </select>
        </label>
    @else
        <input type="hidden" name="condition" value="new">
    @endif

    <label class="serial-tool-setting"><span>{{ __('ui.serial_tools.label_type') }}</span>
        <select name="label_type" id="serial-label-type">
            <option value="qr" @selected(old('label_type', 'qr') === 'qr')>{{ __('ui.serial_tools.label_qr') }}</option>
            <option value="barcode" @selected(old('label_type') === 'barcode')>{{ __('ui.serial_tools.label_barcode') }}</option>
        </select>
    </label>

    <label class="serial-tool-setting"><span>{{ __('ui.serial_tools.label_size') }}</span>
        <select name="label_size" id="serial-label-size" required>
            <option value="small" @selected(old('label_size') === 'small')>{{ __('ui.serial_tools.label_size_small') }}</option>
            <option value="medium" @selected(old('label_size', 'medium') === 'medium')>{{ __('ui.serial_tools.label_size_medium') }}</option>
            <option value="large" @selected(old('label_size') === 'large')>{{ __('ui.serial_tools.label_size_large') }}</option>
        </select>
    </label>
    </div>
    <p class="muted serial-tool-guidance">{{ __('ui.serial_tools.label_size_hint') }}</p>

    @if(config('inventory.used_goods_enabled'))
        <p class="muted serial-tool-guidance">{{ __('ui.serial_tools.used_hint') }}</p>
    @endif

    <div class="serial-tool-actions">
        <button class="primary" @disabled(empty($targets))>{{ __('ui.serial_tools.create_and_assign') }}</button>
    </div>
</form>
</main>
<aside class="tool-guidance-panel">
    <div class="operations-section-heading"><div><span class="operations-kicker">H&#432;&#7899;ng d&#7851;n</span><h2>Tr&#432;&#7899;c khi t&#7841;o</h2></div></div>
    <article><span aria-hidden="true">✓</span><div><strong>Ki&#7875;m tra t&#7891;n thi&#7871;u serial</strong><p>Ch&#7881; t&#7841;o &#273;&#250; s&#7889; l&#432;&#7907;ng c&#242;n thi&#7871;u, kh&#244;ng l&#224;m t&#259;ng t&#7891;n kho.</p></div></article>
    <article><span aria-hidden="true">⌁</span><div><strong>Ch&#7885;n &#273;&#250;ng t&#236;nh tr&#7841;ng</strong><p>H&#224;ng c&#361; c&#7847;n d&#249;ng serial th&#7853;t &#273;&#7875; theo d&#245;i b&#7843;o h&#224;nh.</p></div></article>
    <article><span aria-hidden="true">▦</span><div><strong>In sau khi x&#225;c nh&#7853;n</strong><p>M&#7895;i l&#244; &#273;&#432;&#7907;c l&#432;u trong danh s&#225;ch g&#7847;n &#273;&#226;y.</p></div></article>
</aside>
</div>

<section class="panel responsive-card-table">
    <h2>{{ __('ui.serial_tools.batch_list') }}</h2>
    <div class="list-tools">@include('partials.per-page')</div>
    <table>
        <thead>
            <tr>
                <th>{{ __('ui.serial_tools.created_at') }}</th>
                <th>{{ __('ui.serial_tools.product') }}</th>
                <th>{{ __('ui.serial_tools.serial_count') }}</th>
                <th>{{ __('ui.serial_tools.label_type') }}</th>
                <th>{{ __('ui.serial_tools.creator') }}</th>
                <th>{{ __('ui.actions.actions') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse($batches as $batch)
                <tr>
                    <td data-label="{{ __('ui.serial_tools.created_at') }}">{{ $batch->created_at->format('d/m/Y H:i') }}</td>
                    <td data-label="{{ __('ui.serial_tools.product') }}">{{ $batch->product->name }}</td>
                    <td data-label="{{ __('ui.serial_tools.serial_count') }}">{{ $batch->quantity }}</td>
                    <td data-label="{{ __('ui.serial_tools.label_type') }}">{{ strtoupper($batch->label_type) }}</td>
                    <td data-label="{{ __('ui.serial_tools.creator') }}">{{ $batch->creator?->name }}</td>
                    <td data-label="{{ __('ui.actions.actions') }}">
                        <a class="button" target="_blank" href="{{ route('serials.print', $batch) }}">{{ __('ui.serial_tools.print_labels') }}</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6">{{ __('ui.serial_tools.no_batches') }}</td></tr>
            @endforelse
        </tbody>
    </table>
    {{ $batches->links() }}
</section>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const target = document.getElementById('serial-target');
    const product = document.getElementById('serial-product');
    const warehouse = document.getElementById('serial-warehouse');
    const quantity = document.getElementById('serial-quantity');
    const sync = () => {
        const option = target?.selectedOptions[0];
        product.value = option?.dataset.product || '';
        warehouse.value = option?.dataset.warehouse || '';
        quantity.max = option?.dataset.missing || 1;
        quantity.value = option?.dataset.missing ? 1 : '';
    };
    target?.addEventListener('change', sync);
    sync();
})();
</script>
@endpush
