@extends('layouts.app')

@section('title', __('ui.tax_reports.page_title'))
@push('styles')<link rel="stylesheet" href="{{ asset('css/graphite-operations-v2.css') }}?v={{ filemtime(public_path('css/graphite-operations-v2.css')) }}">@endpush

@section('content')
@php
    $money = fn ($amount) => number_format((float) $amount, 0, ',', '.') . config('inventory.currency_suffix', __('ui.common.currency_suffix'));
    $output = $summary->get('sale', ['net' => 0, 'tax' => 0, 'gross' => 0]);
    $input = $summary->get('purchase', ['net' => 0, 'tax' => 0, 'gross' => 0]);
@endphp

<div class="graphite-module graphite-operations-v2 graphite-reports graphite-tax-reports graphite-list-page">
<div class="topbar operations-heading">
    <div>
        <h1>{{ __('ui.tax_reports.heading') }}</h1>
        <p class="muted">{{ __('ui.tax_reports.description') }}</p>
    </div>
    <div class="actions"><a class="button" href="{{ route('tax-reports.export', ['from' => $from, 'to' => $to]) }}">{{ __('ui.tax_reports.export_csv') }}</a></div>
</div>

<form class="panel filters tax-report-filters" method="GET">
    <label>
        {{ __('ui.reports.from_date') }}
        <input type="date" name="from" value="{{ $from }}">
    </label>
    <label>
        {{ __('ui.reports.to_date') }}
        <input type="date" name="to" value="{{ $to }}">
    </label>
    <div class="actions"><button class="primary">{{ __('ui.tax_reports.view_report') }}</button></div>
</form>

<div class="accounting-summary">
    <section class="metric-card">
        <span>{{ __('ui.tax_reports.output_vat') }}</span>
        <strong>{{ $money($output['tax']) }}</strong>
        <small>{{ __('ui.tax_reports.output_net', ['amount' => $money($output['net'])]) }}</small>
    </section>
    <section class="metric-card">
        <span>{{ __('ui.tax_reports.input_vat') }}</span>
        <strong>{{ $money($input['tax']) }}</strong>
        <small>{{ __('ui.tax_reports.input_net', ['amount' => $money($input['net'])]) }}</small>
    </section>
    <section class="metric-card">
        <span>{{ __('ui.tax_reports.estimated_balance') }}</span>
        <strong>{{ $money($output['tax'] - $input['tax']) }}</strong>
        <small>{{ __('ui.tax_reports.estimated_balance_hint') }}</small>
    </section>
</div>

<section class="panel mobile-table">
    <h2>{{ __('ui.tax_reports.by_rate') }}</h2>
    <table>
        <thead>
            <tr>
                <th>{{ __('ui.tax_reports.type') }}</th>
                <th>{{ __('ui.tax_reports.rate') }}</th>
                <th>{{ __('ui.tax_reports.net_amount') }}</th>
                <th>{{ __('ui.tax_reports.tax_amount') }}</th>
                <th>{{ __('ui.tax_reports.gross_amount') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rates as $rate)
                <tr>
                    <td data-label="{{ __('ui.tax_reports.type') }}">{{ $rate->type === 'sale' ? __('ui.tax_reports.output') : __('ui.tax_reports.input') }}</td>
                    <td data-label="{{ __('ui.tax_reports.rate') }}">{{ (float) $rate->vat_rate }}%</td>
                    <td data-label="{{ __('ui.tax_reports.net_amount') }}">{{ $money($rate->net_amount) }}</td>
                    <td data-label="{{ __('ui.tax_reports.tax_amount') }}">{{ $money($rate->tax_amount) }}</td>
                    <td data-label="{{ __('ui.tax_reports.gross_amount') }}">{{ $money($rate->gross_amount) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="5">{{ __('ui.tax_reports.empty_period') }}</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</section>

<section class="panel mobile-table">
    <h2>{{ __('ui.tax_reports.reconciliation_documents') }}</h2>
    <table>
        <thead>
            <tr>
                <th>{{ __('ui.reports.date') }}</th>
                <th>{{ __('ui.tax_reports.document_code') }}</th>
                <th>{{ __('ui.tax_reports.input_output') }}</th>
                <th>{{ __('ui.reports.partner') }}</th>
                <th>{{ __('ui.tax_reports.tax_code') }}</th>
                <th>{{ __('ui.tax_reports.vat') }}</th>
                <th>{{ __('ui.tax_reports.tax_amount') }}</th>
                <th>{{ __('ui.tax_reports.gross_amount') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $row)
                <tr>
                    <td data-label="{{ __('ui.reports.date') }}">{{ \Carbon\Carbon::parse($row->document_date)->format('d/m/Y') }}</td>
                    <td data-label="{{ __('ui.tax_reports.document_code') }}">{{ $row->code }}</td>
                    <td data-label="{{ __('ui.tax_reports.type') }}">{{ $row->type === 'sale' ? __('ui.tax_reports.output') : __('ui.tax_reports.input') }}</td>
                    <td data-label="{{ __('ui.reports.partner') }}">{{ $row->partner_name }}</td>
                    <td data-label="{{ __('ui.tax_reports.tax_code') }}">{{ $row->tax_code ?: '-' }}</td>
                    <td data-label="{{ __('ui.tax_reports.vat') }}">{{ (float) $row->vat_rate }}%</td>
                    <td data-label="{{ __('ui.tax_reports.tax_amount') }}">{{ $money($row->tax_amount) }}</td>
                    <td data-label="{{ __('ui.tax_reports.gross_amount') }}">{{ $money($row->gross_amount) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="8">{{ __('ui.common.no_data') }}</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</section>

<section class="panel">
    <h2>{{ __('ui.tax_reports.before_official_declaration') }}</h2>
    <ul>
        <li>{{ __('ui.tax_reports.requirement_invoice_number') }}</li>
        <li>{{ __('ui.tax_reports.requirement_deductible_input') }}</li>
        <li>{{ __('ui.tax_reports.requirement_adjustments') }}</li>
        <li>{{ __('ui.tax_reports.requirement_company_legal') }}</li>
    </ul>
</section>
</div>
@endsection
