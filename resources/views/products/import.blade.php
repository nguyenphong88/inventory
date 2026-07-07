@extends('layouts.app')
@section('title', __('ui.products.import.title'))
@section('content')
<div class="topbar">
    <h1>{{ __('ui.products.import.title') }}</h1>
    <a class="button" href="{{ route('products.index') }}">{{ __('ui.common.back') }}</a>
</div>

<section class="panel">
    <h2>{{ __('ui.products.import.guide_heading') }}</h2>
    <p class="muted">
        {{ __('ui.products.import.guide_intro') }}
    </p>
    <ul>
        @foreach(__('ui.products.import.guide_items') as $item)
            <li>{!! $item !!}</li>
        @endforeach
    </ul>
</section>

<form class="panel" method="POST" enctype="multipart/form-data" action="{{ route('products.import.preview') }}">
    @csrf
    <label>File CSV/XLSX
        <input type="file" name="file" accept=".csv,.xlsx,.xls" required>
    </label>
    <div class="actions">
        <button class="primary">{{ __('ui.products.import.upload_map') }}</button>
        <a class="button" href="{{ route('products.import.template') }}">{{ __('ui.products.import.download_template') }}</a>
    </div>
</form>

@if($path)
<form class="panel" method="POST" action="{{ route('products.import.store') }}">
    @csrf
    <h2>{{ __('ui.products.import.map_heading') }}</h2>
    <p class="muted">
        {{ __('ui.products.import.map_notice') }}
    </p>
    @php($fields = __('ui.products.import.fields'))
    <div class="form-grid">
        @foreach($fields as $field=>$label)
            <label>{{ $label }}
                <select name="{{ $field }}" {{ $field==='name_col'?'required':'' }}>
                    <option value="">{{ __('ui.products.import.skip_column') }}</option>
                    @foreach($headers as $i=>$header)
                        <option value="{{ $i }}" @selected(mb_stripos($header,str_replace(' *','',$label))!==false)>{{ $header }}</option>
                    @endforeach
                </select>
            </label>
        @endforeach
        @if(config('inventory.used_goods_enabled'))
            <label>{{ __('ui.products.import.default_condition') }} *
                <select name="default_condition" required>
                    <option value="">{{ __('ui.products.import.choose_condition') }}</option>
                    <option value="new" @selected(old('default_condition')==='new')>{{ __('ui.products.conditions.new') }}</option>
                    <option value="used" @selected(old('default_condition')==='used')>{{ __('ui.products.conditions.used') }}</option>
                </select>
                <small>{{ __('ui.products.import.default_condition_help') }}</small>
            </label>
        @else
            <input type="hidden" name="default_condition" value="new">
        @endif
    </div>

    <h3>{{ __('ui.products.import.preview_heading') }}</h3>
    <div class="table-wrap">
        <table>
            <thead><tr>@foreach($headers as $h)<th>{{ $h }}</th>@endforeach</tr></thead>
            <tbody>
                @foreach($preview as $row)
                    <tr>@foreach($headers as $i=>$h)<td>{{ $row[$i]??'' }}</td>@endforeach</tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="actions">
        <button class="primary">{{ __('ui.products.import.start') }}</button>
    </div>
</form>
@endif
@endsection
