<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('ui.warranty_print.serial_label_title', ['serial' => $identity->serial]) }}</title>
    <style>
        *{box-sizing:border-box}body{margin:0;font-family:DejaVu Sans,Arial,sans-serif;color:#111;background:#fff}.sheet{width:90mm;max-width:100%;margin:0 auto;padding:5mm;text-align:center}.product{font-weight:700;overflow-wrap:anywhere}.code{font-size:16px;font-weight:700;overflow-wrap:anywhere}.alias{font-size:11px;overflow-wrap:anywhere}.codes{display:grid;grid-template-columns:1fr 1.7fr;gap:4mm;align-items:center}.codes svg{display:block;width:100%;height:auto;max-height:30mm}@media(max-width:500px){.sheet{width:100%;padding:16px}.codes{grid-template-columns:1fr}.codes svg{max-height:160px}}@media print{@page{size:90mm 55mm;margin:0}.sheet{width:90mm;height:55mm;padding:4mm}.no-print{display:none}}
    </style>
</head>
<body>
<main class="sheet">
    <div class="product">{{ $item->product?->name ?: __('ui.warranty_print.default_product_name') }}</div>
    <div class="code" data-assistant-target="warranty.label.code">{{ __('ui.warranty_print.internal_tracking_code') }}: {{ $identity->serial }}</div>
    @if($identity->manufacturer_serial)<div class="alias">{{ __('ui.warranty_print.manufacturer_serial') }}: {{ $identity->manufacturer_serial }}</div>@endif
    <div class="codes"><div>{!! $qr !!}</div><div>{!! $barcode !!}</div></div>
    <button class="no-print" type="button" onclick="window.print()">{{ __('ui.warranty_print.print_label') }}</button>
</main>
</body>
</html>
