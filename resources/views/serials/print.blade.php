<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('ui.serials.print_labels') }} {{ $batch->product->name }}</title>
    <style>
        @page { margin: 5mm; }
        * { box-sizing: border-box; }
        body { font-family: Arial, sans-serif; margin: 0; color: #111; }
        .toolbar { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; margin-bottom: 10px; }
        .toolbar form { display: inline-flex; align-items: center; gap: 6px; }
        .labels { display: grid; grid-template-columns: max-content; gap: 3mm; }
        .label {
            border: 1px dashed #aaa;
            text-align: center;
            break-inside: avoid;
            display: grid;
            align-content: center;
            justify-items: center;
            overflow: hidden;
        }
        .label-size-small .label {
            width: 45mm;
            height: 20mm;
            padding: 1mm;
            gap: .5mm;
        }
        .label-size-medium .label {
            width: 60mm;
            height: 30mm;
            padding: 1.5mm;
            gap: .8mm;
        }
        .label-size-large .label {
            width: 100mm;
            height: 40mm;
            padding: 2mm;
            gap: 1mm;
        }
        .label-meta,
        .serial {
            font-size: 8px;
            font-weight: 700;
            line-height: 1.15;
            overflow-wrap: anywhere;
        }
        .label-meta span {
            display: block;
            font-weight: 400;
        }
        .label svg {
            display: block;
            flex: none;
        }
        .label-qr svg {
            width: 16mm;
            height: 16mm;
        }
        .label-barcode svg {
            width: 100%;
            max-width: none;
            height: auto;
        }
        .label-size-small .label-qr svg {
            width: 11mm;
            height: 11mm;
        }
        .label-size-small .label-meta span { display: none; }
        .label-size-small .label-meta,
        .label-size-small .serial { font-size: 7px; }
        .label-size-large .label-qr svg {
            width: 24mm;
            height: 24mm;
        }
        .serial { font-size: 9px; }
        @media print {
            .toolbar { display: none; }
            .label-size-small .labels { grid-template-columns: repeat(4, 45mm); }
            .label-size-medium .labels { grid-template-columns: repeat(3, 60mm); }
            .label-size-large .labels { grid-template-columns: 100mm; }
        }
    </style>
</head>
<body class="label-size-{{ $labelSize }}">
    <div class="toolbar">
        <button type="button" onclick="window.print()">{{ __('ui.common.print') }}</button>
        <form method="GET">
            <label for="label-size">{{ __('ui.serial_tools.label_size') }}</label>
            <select id="label-size" name="size" onchange="this.form.submit()">
                <option value="small" @selected($labelSize === 'small')>{{ __('ui.serial_tools.label_size_small_short') }}</option>
                <option value="medium" @selected($labelSize === 'medium')>{{ __('ui.serial_tools.label_size_medium_short') }}</option>
                <option value="large" @selected($labelSize === 'large')>{{ __('ui.serial_tools.label_size_large_short') }}</option>
            </select>
            <label for="label-type">{{ __('ui.serial_tools.label_type') }}</label>
            <select id="label-type" name="type" onchange="this.form.submit()">
                <option value="barcode" @selected($labelType === 'barcode')>{{ __('ui.serial_tools.label_barcode') }}</option>
                <option value="qr" @selected($labelType === 'qr')>{{ __('ui.serial_tools.label_qr') }}</option>
            </select>
        </form>
        <span>{{ __('ui.serial_tools.label_size_summary') }}</span>
    </div>
    <div class="labels">
        @foreach($labels as $label)
            <div class="label label-{{ $labelType }}">
                <div class="label-meta">
                    <strong>{{ $batch->product->sku }}</strong>
                    <span>{{ optional($batch->created_at)->format('d/m/Y H:i') }}</span>
                </div>
                {!! $label['svg'] !!}
                <div class="serial">{{ $label['serial'] }}</div>
            </div>
        @endforeach
    </div>
</body>
</html>
