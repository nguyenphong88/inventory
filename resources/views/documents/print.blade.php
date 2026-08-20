@php
    $money = fn ($amount) => number_format((float) $amount, 0, ',', '.') . config('inventory.currency_suffix', __('ui.common.currency_suffix'));

    $availableColumns = [
        'product' => ['label' => __('ui.documents.print_col_product'), 'width' => (int) ($settings['col_width_product'] ?? 18)],
        'category' => ['label' => __('ui.documents.print_col_category'), 'width' => (int) ($settings['col_width_category'] ?? 12)],
        'warranty' => ['label' => __('ui.documents.print_col_warranty'), 'width' => (int) ($settings['col_width_warranty'] ?? 10)],
        'serial' => ['label' => __('ui.documents.print_col_serial'), 'width' => (int) ($settings['col_width_serial'] ?? 18)],
        'unit' => ['label' => __('ui.documents.print_col_unit'), 'width' => (int) ($settings['col_width_unit'] ?? 8)],
        'quantity' => ['label' => __('ui.documents.print_col_quantity'), 'width' => (int) ($settings['col_width_quantity'] ?? 7)],
        'unit_price' => ['label' => __('ui.documents.print_col_unit_price'), 'width' => (int) ($settings['col_width_unit_price'] ?? 12)],
        'total' => ['label' => __('ui.documents.print_col_total'), 'width' => (int) ($settings['col_width_total'] ?? 15)],
    ];

    $columns = collect($availableColumns)->filter(function ($column, $key) use ($settings, $type) {
        if ($key === 'serial' && $type === 'quotation') {
            return false;
        }

        return ($settings['show_col_' . $key] ?? '1') === '1';
    });

    $widthTotal = max(1, $columns->sum('width'));
    $columnCount = $columns->count();
    $title = match ($type) {
        'purchase' => $settings['title_purchase'] ?? __('ui.documents.default_title_purchase'),
        'quotation' => $settings['title_quotation'] ?? __('ui.documents.default_title_quotation'),
        default => $settings['title_sale'] ?? __('ui.documents.default_title_sale'),
    };
    $signatureName = $type === 'sale'
        ? ($document->salesperson?->name ?? $document->creator?->name)
        : ($document->creator?->name);
    $showWarehouseSignature = $type === 'sale'
        && $document->fulfillment_mode === 'warehouse'
        && $document->fulfillment_status === 'fulfilled';

    $manufacturerNotes = $document->items->filter(fn ($item) => $item->condition === 'used'
        && $item->show_manufacturer_warranty
        && ($type === 'purchase' ? $item->sourceSerials : $item->soldSerials)
            ->contains(fn ($serial) => $serial->manufacturer_warranty_until?->isFuture()));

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
    $printFontFamily = $fontFamilies[$settings['print_font_family'] ?? 'dejavu_sans'] ?? $fontFamilies['dejavu_sans'];
    $printMarginMm = max(0, (int) ($settings['print_margin'] ?? 8));
    $sheetHeightMm = max(232, 297 - ($printMarginMm * 2) - 10);
    $sheetHeightCss = number_format($sheetHeightMm, 2, '.', '');
    $additionalContent = app(\App\Services\PrintRichTextSanitizer::class)
        ->sanitize($settings['print_additional_content_html'] ?? '');
    $hasAdditionalContent = ($settings['show_additional_content'] ?? '0') === '1'
        && filled($additionalContent);
    $footerText = trim((string) ($settings['store_footer'] ?? ''));
    $footerLines = preg_split('/\R/u', $footerText) ?: [''];
    $footerIsLong = str_contains($footerText, "\n") || mb_strlen($footerText) > 160;
    $serialChunkMaxItems = 6;
    $serialChunkMaxCharacters = 96;
    $chunkSerials = static function ($serials) use ($serialChunkMaxItems, $serialChunkMaxCharacters) {
        $chunks = collect();
        $chunk = [];
        $characters = 0;

        foreach ($serials as $serial) {
            $serial = trim((string) $serial);
            if ($serial === '') {
                continue;
            }

            $projectedCharacters = $characters + ($chunk === [] ? 0 : 2) + mb_strlen($serial);
            if ($chunk !== [] && (count($chunk) >= $serialChunkMaxItems || $projectedCharacters > $serialChunkMaxCharacters)) {
                $chunks->push($chunk);
                $chunk = [];
                $characters = 0;
            }

            $chunk[] = $serial;
            $characters += ($characters === 0 ? 0 : 2) + mb_strlen($serial);
        }

        if ($chunk !== [] || $chunks->isEmpty()) {
            $chunks->push($chunk);
        }

        return $chunks;
    };
@endphp
<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <title>{{ $document->code }}</title>
    <style>
        @font-face{font-family:"Be Vietnam Pro";src:url("{{ public_path('fonts/BeVietnamPro-Regular.ttf') }}") format("truetype");font-weight:400}
        @font-face{font-family:"Be Vietnam Pro";src:url("{{ public_path('fonts/BeVietnamPro-Bold.ttf') }}") format("truetype");font-weight:700}
        @font-face{font-family:"Noto Sans";src:url("{{ public_path('fonts/NotoSans.ttf') }}") format("truetype")}
        @font-face{font-family:"Source Sans 3";src:url("{{ public_path('fonts/SourceSans3.ttf') }}") format("truetype")}
        @page{size:A4 portrait;margin:{{ $printMarginMm }}mm}
        *{box-sizing:border-box}
        html,body{margin:0;padding:0;font-family:{!! $printFontFamily !!};font-size:{{ (float) ($settings['print_font_size'] ?? 10.5) }}px;color:#111}
        .sheet{position:relative;height:{{ $sheetHeightCss }}mm;max-height:{{ $sheetHeightCss }}mm;min-height:0;box-sizing:border-box;padding:4mm 4mm {{ $footerIsLong ? 4 : 18 }}mm;overflow:hidden;border:{{ ($settings['print_template'] ?? '2') === '2' ? '1px solid #111' : '0' }};page-break-after:auto;break-after:auto;page-break-inside:avoid;break-inside:avoid}
        .store{width:100%;border-collapse:collapse;table-layout:fixed;border-bottom:1px solid #111}
        .store td{padding:1mm 2mm 4mm;vertical-align:middle;border:0}
        .store-logo{width:34%}.store-logo img{display:block;max-width:100%;height:auto}
        .store-info{width:66%;overflow-wrap:anywhere;word-break:break-word}.store-info img,.store-info table{max-width:100%!important}
        .title{text-align:{{ $settings['title_align'] ?? 'center' }};font-size:{{ (int) ($settings['title_font_size'] ?? 20) }}px;margin:5mm 0 3mm}
        .document-code{text-align:right;line-height:1.55;overflow-wrap:anywhere}
        .meta,.items,.summary,.signatures{width:100%;border-collapse:collapse;table-layout:fixed}
        .meta{margin:3mm 0;border-bottom:1px solid #111}.meta td{padding:1.5mm 2mm;vertical-align:top;overflow-wrap:anywhere;word-break:break-word}
        .items th,.items td,.summary td{border:1px solid #222;padding:1.5mm .8mm;vertical-align:top;overflow-wrap:anywhere;word-break:break-word}
        .items th{text-align:center;font-size:.9em}.items td:not(:first-child){text-align:center}.items td.money,.summary .total-value{text-align:right;font-size:.94em}
        .items tbody{page-break-inside:auto;break-inside:auto}.items .item-row{page-break-inside:avoid;break-inside:avoid}
        .serial-cell{font-size:.88em;word-break:break-all}
        .summary{margin-top:-1px}.total-label{text-align:right;font-weight:700}.total-value{font-weight:700}.words{text-align:left}
        .notes{margin-top:4mm;white-space:pre-line;overflow-wrap:anywhere}.warranty-notes{margin:1.5mm 0 0 0;padding-left:4mm}.warranty-notes li{margin-bottom:.8mm}
        .additional-content{margin-top:4mm;line-height:1.45;overflow-wrap:anywhere}.additional-content p{margin:0 0 1.5mm}.additional-content ul,.additional-content ol{margin:1.5mm 0;padding-left:5mm}
        .signatures{margin-top:8mm;text-align:center;page-break-inside:avoid}.signatures td{width:50%;height:16mm;vertical-align:top}.signatures.three-signatures td{width:33.333%}.signatures .names td{height:10mm;vertical-align:bottom}
        .footer{border-top:1px solid #bbb;padding-top:2mm;line-height:1.4;overflow-wrap:anywhere;word-break:break-word;text-align:center;color:#555;page-break-inside:avoid;break-inside:avoid}
        .footer-line{display:block;min-height:1.4em}
        .footer-fixed{position:absolute;left:4mm;right:4mm;bottom:10mm}
        .footer-flow{position:relative;margin-top:12mm}
        .sheet.sheet-flow{display:flex;flex-direction:column;height:auto;max-height:none;min-height:{{ $sheetHeightCss }}mm;overflow:visible;page-break-inside:auto;break-inside:auto}
        .sheet-flow .additional-content{page-break-inside:auto;break-inside:auto}
        .sheet-flow .additional-content p,.sheet-flow .additional-content li{page-break-inside:avoid;break-inside:avoid}
        @media print{.sheet{height:{{ $sheetHeightCss }}mm;max-height:{{ $sheetHeightCss }}mm;min-height:0}.sheet.sheet-flow{height:auto;max-height:none;min-height:{{ $sheetHeightCss }}mm;overflow:visible}}
    </style>
</head>
<body>
<div class="sheet sheet-flow">
    <table class="store">
        <colgroup><col style="width:34%"><col style="width:66%"></colgroup>
        <tr>
            <td class="store-logo">
                @if($logoDataUri)
                    <img src="{{ $logoDataUri }}" alt="Logo" style="width:{{ (int) ($settings['logo_width'] ?? 100) }}px;max-height:{{ (int) ($settings['logo_height'] ?? 80) }}px">
                @endif
            </td>
            <td class="store-info">
                {!! app(\App\Services\PrintRichTextSanitizer::class)->sanitize($settings['print_header_html'] ?? ('<strong>' . e($settings['store_name'] ?? 'Inventory Management') . '</strong><br>' . e($settings['store_address'] ?? '') . '<br>' . e($settings['store_phone'] ?? ''))) !!}
            </td>
        </tr>
    </table>

    <h1 class="title">{{ $title }}</h1>
    <div class="document-code">
        {{ __('ui.documents.date') }}: <strong>{{ $document->document_date->format('d/m/Y') }}</strong><br>
        {{ $type === 'quotation' ? __('ui.documents.quotation_code') : __('ui.documents.document_code') }}: <strong>{{ $document->code }}</strong>
        @if($type === 'quotation')
            <br>{{ __('ui.documents.validity_until') }}: <strong>{{ $document->valid_until?->format('d/m/Y') }}</strong>
        @endif
    </div>

    <table class="meta">
        <colgroup><col style="width:50%"><col style="width:50%"></colgroup>
        <tr>
            <td>{{ $type === 'purchase' ? __('ui.documents.supplier') : __('ui.documents.customer') }}: <strong>{{ $document->partner->name }}</strong></td>
            <td>
                @if($type !== 'quotation')
                    {{ __('ui.documents.payment') }}: <strong>{{ $document->payment_method === 'debt' ? __('ui.documents.debt_payment') : __('ui.documents.paid_payment') }}</strong>
                @endif
            </td>
        </tr>
        <tr>
            <td>{{ __('ui.documents.phone') }}: <strong>{{ $document->partner->phone }}</strong></td>
            <td>
                @if($type !== 'quotation' && $document->payment_method === 'debt' && $document->due_date)
                    {{ __('ui.documents.due_date') }}: <strong>{{ $document->due_date->format('d/m/Y') }}</strong>
                @endif
            </td>
        </tr>
        <tr>
            <td>{{ __('ui.documents.address') }}: <strong>{{ $document->partner->address }}</strong></td>
            <td>
                @if($document->partner->tax_code)
                    {{ __('ui.documents.tax_code') }}: <strong>{{ $document->partner->tax_code }}</strong>
                @endif
            </td>
        </tr>
    </table>

    @if(config('inventory.shipping_enabled') && $document->shipments->where('show_on_print', true)->isNotEmpty())
        <table class="meta">
            <tr>
                <td>
                    <strong>{{ __('ui.documents.shipping') }}:</strong>
                    @foreach($document->shipments->where('show_on_print', true) as $shipment)
                        {{ $shipment->method_name }}
                        {{ $shipment->tracking_code ? ' - ' . __('ui.documents.tracking_code') . ' ' . $shipment->tracking_code : '' }}
                        {{ $shipment->contact_phone ? ' - ' . $shipment->contact_phone : '' }}
                        {{ $shipment->charge_amount > 0 ? ' - ' . __('ui.documents.shipping_charge_short', ['amount' => $money($shipment->charge_amount)]) : '' }}
                        @if(!$loop->last)<br>@endif
                    @endforeach
                </td>
            </tr>
        </table>
    @endif

    <table class="items">
        <colgroup>
            @foreach($columns as $column)
                <col style="width:{{ round($column['width'] / $widthTotal * 100, 2) }}%">
            @endforeach
        </colgroup>
        <thead>
            <tr>
                @foreach($columns as $column)
                    <th>{{ $column['label'] }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach($document->items as $item)
                @php
                    $serialValues = ($type === 'purchase' ? $item->sourceSerials : $item->soldSerials)->pluck('serial');
                    $serialChunks = $columns->has('serial') ? $chunkSerials($serialValues) : collect([[]]);
                @endphp
                @foreach($serialChunks as $serialChunk)
                    <tr @class(['item-row', 'item-row-primary' => $loop->first, 'item-row-continuation' => !$loop->first])>
                        @foreach($columns as $key => $column)
                            <td data-column="{{ $key }}" class="{{ in_array($key, ['unit_price', 'total']) ? 'money' : '' }} {{ $key === 'serial' ? 'serial-cell' : '' }}">
                                @if($key === 'serial')
                                    {{ implode(', ', $serialChunk) }}
                                @elseif($loop->parent->first)
                                    @switch($key)
                                        @case('product')
                                            <strong>{{ $item->product->name }}</strong>
                                            @break
                                        @case('category')
                                            {{ $item->product->category?->display_name ?: __('ui.documents.uncategorized') }}
                                            @break
                                        @case('warranty')
                                            {{ $item->warranty?->name ?: '-' }}
                                            @break
                                        @case('unit')
                                            {{ $item->product->unit?->name ?: __('ui.common.unassigned') }}
                                            @break
                                        @case('quantity')
                                            {{ $item->quantity }}
                                            @break
                                        @case('unit_price')
                                            {{ $money($item->net_unit_price) }}
                                            @break
                                        @case('total')
                                            {{ $money($item->net_unit_price * $item->quantity) }}
                                            @break
                                    @endswitch
                                @else
                                    &nbsp;
                                @endif
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            @endforeach
        </tbody>
    </table>

    <table class="summary">
        <colgroup>
            @foreach($columns as $column)
                <col style="width:{{ round($column['width'] / $widthTotal * 100, 2) }}%">
            @endforeach
        </colgroup>
        @if($document->tax_total > 0)
            <tr>
                <td class="total-label" colspan="{{ $columnCount - 1 }}">{{ __('ui.documents.goods_total_before_vat') }}:</td>
                <td class="total-value">{{ $money($document->subtotal) }}</td>
            </tr>
            @foreach($document->items->where('vat_rate', '>', 0)->groupBy(fn ($item) => number_format((float) $item->vat_rate, 2, '.', '') . '|' . ($item->vat_name ?: 'VAT')) as $taxKey => $items)
                @php([$rate, $taxName] = explode('|', $taxKey, 2))
                <tr>
                    <td class="total-label" colspan="{{ $columnCount - 1 }}">{{ $taxName }} {{ rtrim(rtrim($rate, '0'), '.') }}%:</td>
                    <td class="total-value">{{ $money($items->sum('tax_amount')) }}</td>
                </tr>
            @endforeach
        @endif
        @if(config('inventory.shipping_enabled') && $document->shipping_cost > 0)
            <tr>
                <td class="total-label" colspan="{{ $columnCount - 1 }}">{{ __('ui.documents.shipping_charge_summary') }}:</td>
                <td class="total-value">{{ $money($document->shipping_cost) }}</td>
            </tr>
        @endif
        <tr>
            <td class="total-label" colspan="{{ $columnCount - 1 }}">{{ $document->tax_total > 0 ? __('ui.documents.total_after_vat') : __('ui.documents.total_payment') }}:</td>
            <td class="total-value">{{ $money($printTotal ?? $document->grand_total) }}</td>
        </tr>
        @if(($settings['show_amount_words'] ?? '1') === '1')
            <tr>
                <td class="words" colspan="{{ $columnCount }}"><strong>{{ __('ui.documents.amount_in_words') }}:</strong> {{ $amountInWords }}</td>
            </tr>
        @endif
    </table>

    @if(($settings['show_notes'] ?? '1') === '1')
        <div class="notes">
            <strong>{{ __('ui.documents.note') }}:</strong>@if(filled($document->note)) {{ $document->note }}@endif
            @if($manufacturerNotes->isNotEmpty())
                <br><strong>{{ __('ui.documents.manufacturer_warranty_note_title') }}:</strong>
                <ul class="warranty-notes">
                    @foreach($manufacturerNotes as $item)
                        @foreach(($type === 'purchase' ? $item->sourceSerials : $item->soldSerials)->filter(fn ($serial) => $serial->manufacturer_warranty_until?->isFuture()) as $serial)
                            <li>{{ __('ui.documents.manufacturer_warranty_note_item', [
                                'product' => $item->product->name,
                                'serial' => $serial->serial,
                                'provider' => $serial->manufacturer_warranty_provider ?: __('ui.documents.manufacturer_warranty_provider_fallback'),
                                'date' => $serial->manufacturer_warranty_until->format('d/m/Y'),
                            ]) }}</li>
                        @endforeach
                    @endforeach
                </ul>
            @endif
        </div>
    @endif

    @if($hasAdditionalContent)
        <div class="additional-content">
            {!! $additionalContent !!}
        </div>
    @endif

    @if(($settings['show_signatures'] ?? '1') === '1')
        <table @class(['signatures', 'three-signatures' => $showWarehouseSignature])>
            <tr>
                <td><strong>{{ $settings['creator_label'] ?? __('ui.documents.creator_signature') }}</strong></td>
                @if($showWarehouseSignature)<td><strong>{{ __('ui.warehouse_fulfillment.keeper_signature') }}</strong></td>@endif
                <td><strong>{{ $settings['receiver_label'] ?? __('ui.documents.receiver_signature') }}</strong></td>
            </tr>
            <tr class="names">
                <td>{{ $signatureName }}</td>
                @if($showWarehouseSignature)<td>{{ $document->fulfiller?->name }}</td>@endif
                <td></td>
            </tr>
        </table>
    @endif

    <div @class(['footer', 'footer-flow' => $footerIsLong, 'footer-fixed' => ! $footerIsLong])>
        @foreach($footerLines as $footerLine)
            <span class="footer-line">{{ $footerLine }}</span>
        @endforeach
    </div>
</div>
@if($autoPrint)
    <script>window.addEventListener('load', () => window.print())</script>
@endif
</body>
</html>
