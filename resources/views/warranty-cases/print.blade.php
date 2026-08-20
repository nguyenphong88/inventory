@php
    $fontFamilies = [
        'dejavu_sans' => '"DejaVu Sans", Arial, sans-serif',
        'arial' => 'Arial, "DejaVu Sans", sans-serif',
        'inter' => 'Inter, "DejaVu Sans", Arial, sans-serif',
        'roboto' => 'Roboto, "DejaVu Sans", Arial, sans-serif',
        'noto_sans' => '"Noto Sans", "DejaVu Sans", Arial, sans-serif',
        'be_vietnam_pro' => '"Be Vietnam Pro", "DejaVu Sans", Arial, sans-serif',
        'open_sans' => '"Open Sans", "DejaVu Sans", Arial, sans-serif',
        'source_sans_3' => '"Source Sans 3", "DejaVu Sans", Arial, sans-serif',
        'google_sans_flex' => '"Google Sans Flex", "Google Sans", "Noto Sans", "DejaVu Sans", Arial, sans-serif',
    ];
    $printFontFamily = $fontFamilies[$settings['warranty_print_font_family'] ?? 'dejavu_sans'] ?? $fontFamilies['dejavu_sans'];
    $fallbackTitles = [
        'intake' => __('ui.warranty_print.title_intake'),
        'return' => __('ui.warranty_print.title_return'),
        'rejection' => __('ui.warranty_print.title_rejection'),
    ];
    $titles = [
        'intake' => $settings['title_warranty_intake'] ?? $fallbackTitles['intake'],
        'return' => $settings['title_warranty_return'] ?? $fallbackTitles['return'],
        'rejection' => $case->service_type === 'repair_service'
            ? ($settings['title_service_rejection'] ?? __('ui.warranty_print.title_service_rejection'))
            : ($settings['title_warranty_rejection'] ?? $fallbackTitles['rejection']),
    ];
    $notes = [
        'intake' => $settings['warranty_intake_note'] ?? __('ui.warranty_print.note_intake'),
        'return' => $settings['warranty_return_note'] ?? __('ui.warranty_print.note_return'),
        'rejection' => $settings['warranty_rejection_note'] ?? __('ui.warranty_print.note_rejection'),
    ];
    $serviceType = $case->service_type === 'warranty' ? __('ui.warranty_show.service_warranty') : __('ui.warranty_show.service_repair');
    $money = fn ($value) => number_format((float) $value, 0, ',', '.') . config('inventory.currency_suffix', __('ui.common.currency_suffix'));
@endphp
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <title>{{ $case->code }}</title>
    <style>
        @font-face{font-family:"Be Vietnam Pro";src:url("{{ public_path('fonts/BeVietnamPro-Regular.ttf') }}") format("truetype");font-weight:400}
        @font-face{font-family:"Be Vietnam Pro";src:url("{{ public_path('fonts/BeVietnamPro-Bold.ttf') }}") format("truetype");font-weight:700}
        @font-face{font-family:"Noto Sans";src:url("{{ public_path('fonts/NotoSans.ttf') }}") format("truetype")}
        @font-face{font-family:"Source Sans 3";src:url("{{ public_path('fonts/SourceSans3.ttf') }}") format("truetype")}
        @page{size:A4 portrait;margin:10mm}
        *{box-sizing:border-box}
        body{font-family:{!! $printFontFamily !!};font-size:12px;color:#111;margin:0}
        .page{position:relative;min-height:276mm;border:1px solid #222;overflow:hidden}
        .content{padding:10mm 10mm 22mm}
        .store-header{width:100%;border-collapse:collapse;table-layout:fixed;border-bottom:1px solid #222}
        .store-header td{border:0;padding:0 0 10px;vertical-align:middle}
        .store-logo{width:28%}
        .store-info{width:72%;overflow-wrap:anywhere;word-break:break-word}
        .store-header img{display:block;max-width:80px;max-height:65px}
        h1{text-align:center;font-size:20px;margin:22px 0}
        .details,.signatures{border-collapse:collapse;width:100%;table-layout:fixed}
        .details td,.details th{border:1px solid #555;padding:7px;vertical-align:top;overflow-wrap:anywhere;word-break:break-word}
        .details th{width:18%;background:#f5f5f5}
        .note{margin-top:14px;white-space:pre-line;overflow-wrap:anywhere}
        .additional-content{margin-top:14px;line-height:1.45;overflow-wrap:anywhere}.additional-content p{margin:0 0 7px}.additional-content ul,.additional-content ol{margin:6px 0;padding-left:22px}
        .signatures{text-align:center;margin-top:36px}
        .signatures td{width:50%;border:0;height:70px;vertical-align:top}
        .footer{position:absolute;left:10mm;right:10mm;bottom:5mm;text-align:center;border-top:1px solid #bbb;padding-top:8px}
        .no-print{margin-bottom:10px}
        @media print{.no-print{display:none}}
    </style>
</head>
<body data-assistant-target="warranty.print.document">
<div class="page">
    <div class="content">
        <table class="store-header">
            <colgroup><col style="width:28%"><col style="width:72%"></colgroup>
            <tr>
                <td class="store-logo">@if($logoDataUri)<img src="{{ $logoDataUri }}" alt="Logo">@endif</td>
                <td class="store-info">
                    <strong>{{ $settings['store_name'] ?? config('inventory.store_name') }}</strong><br>
                    {{ $settings['store_address'] ?? '' }}<br>
                    {{ $settings['store_phone'] ?? '' }}
                </td>
            </tr>
        </table>

        <h1>{{ $titles[$document] }}</h1>

        <table class="details">
            <tr>
                <th>{{ __('ui.warranty_print.case_code') }}</th>
                <td>{{ $case->code }}</td>
                <th>{{ __('ui.warranty_print.received_date') }}</th>
                <td>{{ $case->received_date->format('d/m/Y') }}</td>
            </tr>
            <tr>
                <th>{{ __('ui.warranty_print.customer') }}</th>
                <td>{{ $case->customer_name }}</td>
                <th>{{ __('ui.warranty_print.phone') }}</th>
                <td>{{ $case->customer_phone }}</td>
            </tr>
            <tr>
                <th>{{ __('ui.warranty_print.service_type') }}</th>
                <td>{{ $serviceType }}</td>
                <th>{{ __('ui.warranty_print.expected_return') }}</th>
                <td>{{ $case->expected_return_date?->format('d/m/Y') ?: '-' }}</td>
            </tr>
            @if(config('inventory.shipping_enabled') && $case->shipments->where('show_on_print', true)->isNotEmpty())
                <tr>
                    <th>{{ __('ui.warranty_print.shipping') }}</th>
                    <td colspan="3">
                        @foreach($case->shipments->where('show_on_print', true) as $shipment)
                            {{ $shipment->method_name }}
                            {{ $shipment->tracking_code ? ' · ' . __('ui.warranty_print.tracking_code') . ' ' . $shipment->tracking_code : '' }}
                            {{ $shipment->contact_phone ? ' · ' . $shipment->contact_phone : '' }}
                            {{ $shipment->charge_amount > 0 ? ' · ' . __('ui.warranty_print.collect') . ' ' . $money($shipment->charge_amount) : '' }}
                            @if(!$loop->last)<br>@endif
                        @endforeach
                    </td>
                </tr>
            @endif
            @foreach($case->items as $item)
                <tr><th colspan="4">{{ __('ui.warranty_print.item_number', ['number' => $loop->iteration]) }}</th></tr>
                <tr><th>{{ __('ui.warranty_print.product') }}</th><td>{{ $item->product?->name }} · {{ $item->category?->display_name ?: $item->product?->category?->display_name }}</td><th>{{ __('ui.warranty_print.internal_tracking_code') }}</th><td>{{ $item->serialNumber?->serial ?: $item->serial_text }}@if($item->serialNumber?->manufacturer_serial)<br><small>{{ __('ui.warranty_print.manufacturer_serial') }}: {{ $item->serialNumber->manufacturer_serial }}</small>@endif</td></tr>
                <tr><th>{{ __('ui.warranty_print.symptoms') }}</th><td colspan="3">{{ $item->symptoms ?: '-' }}</td></tr>
                <tr><th>{{ __('ui.warranty_print.physical_condition') }}</th><td colspan="3">{{ $item->physical_condition ?: '-' }}</td></tr>
                <tr><th>{{ __('ui.warranty_print.accessories') }}</th><td colspan="3">{{ $item->accessories ?: '-' }}</td></tr>
                @if($document !== 'intake')
                    <tr><th>{{ __('ui.warranty_print.diagnosis') }}</th><td colspan="3">{{ $item->diagnosis ?: '-' }}</td></tr>
                    <tr><th>{{ __('ui.warranty_print.result_or_reason') }}</th><td colspan="3">{{ $document === 'rejection' ? ($case->denial_reason ?: '-') : ($item->resolution_note ?: $item->resolution ?: '-') }}@if($item->replacementSerial) · Serial thay: {{ $item->replacementSerial->serial }}@endif</td></tr>
                @endif
            @endforeach
        </table>

        <div class="note"><strong>{{ __('ui.warranty_print.note') }}:</strong><br>{{ $notes[$document] }}</div>
        @if(($settings['show_warranty_additional_content'] ?? '0') === '1' && filled($settings['warranty_additional_content_html'] ?? null))
            <div class="additional-content">
                {!! app(\App\Services\PrintRichTextSanitizer::class)->sanitize($settings['warranty_additional_content_html']) !!}
            </div>
        @endif
        <table class="signatures">
            <tr>
                <td><strong>{{ __('ui.warranty_print.staff_signature') }}</strong><br><br><br>{{ $case->creator?->name }}</td>
                <td><strong>{{ __('ui.warranty_print.customer_signature') }}</strong><br><br><br>{{ $case->customer_name }}</td>
            </tr>
        </table>
    </div>
    <div class="footer">{{ $settings['store_footer'] ?? '' }}</div>
</div>
@if($autoPrint)
    <script>window.addEventListener('load', () => window.print())</script>
@endif
</body>
</html>
