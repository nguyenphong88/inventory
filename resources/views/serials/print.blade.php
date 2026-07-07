<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('ui.serials.print_labels') }} {{ $batch->product->name }}</title>
    <style>
        @page { margin: 5mm; }
        * { box-sizing: border-box; }
        body { font-family: Arial, sans-serif; margin: 0; color: #111; }
        .toolbar { margin-bottom: 10px; }
        .labels { display: grid; grid-template-columns: repeat(4, 1fr); gap: 3mm; }
        .label {
            border: 1px dashed #aaa;
            min-height: 34mm;
            padding: 2mm;
            text-align: center;
            break-inside: avoid;
            display: grid;
            align-content: center;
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
            width: 100%;
            height: 18mm;
            display: block;
        }
        .serial { font-size: 9px; }
        @media print { .toolbar { display: none; } }
    </style>
</head>
<body>
    <div class="toolbar"><button type="button" onclick="window.print()">{{ __('ui.common.print') }}</button></div>
    <div class="labels">
        @foreach($labels as $label)
            <div class="label">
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
