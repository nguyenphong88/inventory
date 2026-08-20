@extends('layouts.app')
@section('title', __('ui.inventory_dispositions.terminal_document_title'))
@section('content')
@php
    $labels = ['supplier_return' => __('ui.inventory_returns.supplier_return'), 'liquidation' => __('ui.inventory_dispositions.liquidation'), 'scrap' => __('ui.inventory_dispositions.scrap')];
@endphp
<div class="graphite-module graphite-operations-v2 serial-disposition-page">
    <div class="topbar">
        <div>
            <p class="eyebrow">{{ __('ui.inventory_dispositions.terminal_eyebrow') }}</p>
            <h1>{{ $terminalDisposition->code }}</h1>
            <p class="muted">{{ __('ui.inventory_dispositions.terminal_intro') }}</p>
        </div>
        <a class="button" href="{{ route('inventory.serial.show', $terminalDisposition->serialNumber) }}">Xem serial</a>
    </div>

    <section class="panel form-grid">
        <div><strong>{{ __('ui.inventory_dispositions.terminal_type_label') }}</strong><br>{{ $labels[$terminalDisposition->type] ?? $terminalDisposition->type }}</div>
        <div><strong>{{ __('ui.inventory_dispositions.terminal_processed_at') }}</strong><br>{{ $terminalDisposition->processed_at?->format('d/m/Y H:i') }}</div>
        <div><strong>{{ __('ui.inventory_dispositions.terminal_authorizer') }}</strong><br>{{ $terminalDisposition->authorizer?->name ?: '-' }}</div>
        <div><strong>{{ __('ui.inventory_dispositions.terminal_warehouse') }}</strong><br>{{ $terminalDisposition->warehouse?->name ?: '-' }}</div>
        <div><strong>Serial</strong><br>{{ $terminalDisposition->serialNumber?->serial ?: '-' }}</div>
        <div><strong>{{ __('ui.inventory_dispositions.terminal_product') }}</strong><br>{{ $terminalDisposition->serialNumber?->product?->name ?: '-' }}</div>
        @if($terminalDisposition->type === 'supplier_return')
            <div><strong>{{ __('ui.inventory_dispositions.terminal_source_purchase') }}</strong><br>{{ $terminalDisposition->sourceDocument?->code ?: '-' }}</div>
            <div><strong>{{ __('ui.inventory_dispositions.terminal_supplier') }}</strong><br>{{ $terminalDisposition->partner?->name ?: '-' }}</div>
        @endif
        <div class="full"><strong>{{ __('ui.inventory_dispositions.terminal_reason') }}</strong><br>{{ $terminalDisposition->reason }}</div>
        @if($terminalDisposition->note)<div class="full"><strong>{{ __('ui.inventory_dispositions.terminal_note') }}</strong><br>{{ $terminalDisposition->note }}</div>@endif
    </section>
    <p class="alert warning">{{ __('ui.inventory_dispositions.terminal_warning') }}</p>
</div>
@endsection
