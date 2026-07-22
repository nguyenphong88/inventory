@props(['product', 'size' => 56, 'loading' => 'lazy'])
@php
    $customPath = trim((string) ($product?->image_path ?? ''));
    $usesFallback = $customPath === '';
    $source = asset($usesFallback ? config('inventory.store_logo', 'images/store-logo.png') : $customPath);
    $dimension = max(24, min(160, (int) $size));
    $name = trim((string) ($product?->name ?? ''));
@endphp
<span {{ $attributes->class(['product-thumbnail-frame', 'is-fallback' => $usesFallback]) }} style="display:inline-flex;width:{{ $dimension }}px;height:{{ $dimension }}px;align-items:center;justify-content:center;flex:0 0 auto;overflow:hidden;border-radius:10px;background:var(--surface-2);border:1px solid var(--border)">
    <img
        src="{{ $source }}"
        alt="{{ $usesFallback ? __('product_images.fallback_alt', ['name' => $name]) : __('product_images.preview_alt', ['name' => $name]) }}"
        loading="{{ $loading }}"
        style="display:block;width:100%;height:100%;object-fit:contain;padding:5px;opacity:{{ $usesFallback ? '0.5' : '1' }}"
    >
</span>
