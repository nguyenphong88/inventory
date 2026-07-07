@php
    $perPageOptions = \App\Support\Pagination::options();
    $currentPerPage = (int) request('per_page', config('inventory.default_per_page', 20));
@endphp
@once
    <style>
        .list-tools{
            display:flex!important;
            justify-content:flex-end!important;
            align-items:center!important;
            gap:12px!important;
            margin:0 0 12px!important;
        }
        .per-page-form{
            display:inline-flex!important;
            justify-content:flex-end!important;
            align-items:center!important;
            width:auto!important;
            max-width:100%!important;
            margin:0!important;
        }
        .per-page-form label{
            display:inline-flex!important;
            flex-direction:row!important;
            align-items:center!important;
            gap:10px!important;
            width:auto!important;
            min-width:0!important;
            margin:0!important;
            font-weight:700!important;
            line-height:1.25!important;
        }
        .per-page-label{
            display:inline-block!important;
            white-space:nowrap!important;
            min-width:auto!important;
        }
        .per-page-form select{
            width:140px!important;
            min-width:120px!important;
            max-width:160px!important;
        }
        @media(max-width:700px){
            .list-tools{justify-content:flex-start!important}
            .per-page-form,.per-page-form label{width:auto!important}
            .per-page-form select{width:130px!important}
        }
    </style>
@endonce
<form class="per-page-form" method="GET">
    @foreach(request()->except(['per_page', 'page']) as $key => $value)
        @if(is_array($value))
            @foreach($value as $item)
                <input type="hidden" name="{{ $key }}[]" value="{{ $item }}">
            @endforeach
        @elseif($value !== null && $value !== '')
            <input type="hidden" name="{{ $key }}" value="{{ $value }}">
        @endif
    @endforeach
    <label>
        <span class="per-page-label">{{ __('ui.pagination.per_page_label') }}</span>
        <select name="per_page" onchange="this.form.submit()">
            @foreach($perPageOptions as $option)
                <option value="{{ $option }}" @selected($currentPerPage === $option)>{{ __('ui.pagination.rows', ['count' => $option]) }}</option>
            @endforeach
        </select>
    </label>
</form>
