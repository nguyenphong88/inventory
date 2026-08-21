@extends('layouts.app')
@section('title', __('ui.inventory_dispositions.title'))
@push('styles')
<link rel="stylesheet" href="{{ asset('css/graphite-operations-v2.css') }}?v={{ @filemtime(public_path('css/graphite-operations-v2.css')) ?: config('inventory.version') }}">
@endpush
@section('content')
@php
    $dispositionLabels = [
        'repair' => __('ui.inventory_dispositions.directions.repair'),
        'supplier_warranty' => __('ui.inventory_dispositions.directions.supplier_warranty'),
        'liquidation' => __('ui.inventory_dispositions.directions.liquidation'),
        'scrap' => __('ui.inventory_dispositions.directions.scrap'),
    ];
@endphp

<div class="graphite-module graphite-operations-v2 serial-disposition-page">
    <div class="topbar">
        <div>
            <p class="eyebrow">{{ __('ui.inventory_dispositions.eyebrow') }}</p>
            <h1>{{ __('ui.inventory_dispositions.title') }}</h1>
            <p class="muted">{{ __('ui.inventory_dispositions.intro') }}</p>
        </div>
        <a class="button" href="{{ route('inventory-returns.index') }}">{{ __('ui.inventory_dispositions.return_documents') }}</a>
    </div>

    <section class="serial-disposition-zones" aria-label="{{ __('ui.inventory_dispositions.zones_overview') }}">
        <a class="serial-disposition-zone is-quarantine {{ ($filters['zone'] ?? '') === 'quarantine' ? 'is-active' : '' }}" href="{{ route('inventory.dispositions.index', array_filter(['warehouse_id' => $filters['warehouse_id'] ?? null, 'zone' => 'quarantine'], fn ($value) => $value !== null && $value !== '')) }}" @if(($filters['zone'] ?? '') === 'quarantine') aria-current="page" @endif>
            <span>{{ __('ui.inventory_dispositions.inspection_zone') }}</span>
            <strong>{{ __('ui.inventory_dispositions.inspection_title') }}</strong>
            <b>{{ number_format($zoneSummary['quarantine'] ?? 0, 0, ',', '.') }} serial</b>
            <small>{{ __('ui.inventory_dispositions.inspection_help') }}</small>
        </a>
        <a class="serial-disposition-zone is-defective {{ ($filters['zone'] ?? '') === 'defective' ? 'is-active' : '' }}" href="{{ route('inventory.dispositions.index', array_filter(['warehouse_id' => $filters['warehouse_id'] ?? null, 'zone' => 'defective'], fn ($value) => $value !== null && $value !== '')) }}" @if(($filters['zone'] ?? '') === 'defective') aria-current="page" @endif>
            <span>{{ __('ui.inventory_dispositions.defective_zone') }}</span>
            <strong>{{ __('ui.inventory_dispositions.defective_title') }}</strong>
            <b>{{ number_format($zoneSummary['defective'] ?? 0, 0, ',', '.') }} serial</b>
            <span class="direction-summary" aria-label="{{ __('ui.inventory_dispositions.defective_breakdown') }}">
                @foreach($dispositionLabels as $value => $label)
                    <small>{{ $label }}: <strong>{{ number_format($defectiveDirectionSummary[$value] ?? 0, 0, ',', '.') }}</strong></small>
                @endforeach
            </span>
            <small>{{ __('ui.inventory_dispositions.defective_help') }}</small>
        </a>
    </section>

    <x-v2.filter-bar class="serial-disposition-filter-bar">
        <label>{{ __('ui.inventory_dispositions.search') }}<input name="q" value="{{ old('q', $filters['q'] ?? '') }}" maxlength="120"></label>
        <label>{{ __('ui.inventory_dispositions.physical_warehouse') }}<select name="warehouse_id"><option value="">{{ __('ui.inventory_dispositions.all') }}</option>@foreach($warehouses as $warehouse)<option value="{{ $warehouse->id }}" @selected((int)($filters['warehouse_id'] ?? 0)===$warehouse->id)>{{ $warehouse->name }}</option>@endforeach</select></label>
        <label>{{ __('ui.inventory_dispositions.zone') }}<select name="zone"><option value="">{{ __('ui.inventory_dispositions.all') }}</option><option value="quarantine" @selected(($filters['zone'] ?? '')==='quarantine')>{{ __('ui.inventory_dispositions.inspection_queue') }}</option><option value="defective" @selected(($filters['zone'] ?? '')==='defective')>{{ __('ui.inventory_dispositions.defective_stock') }}</option></select></label>
        <label>{{ __('ui.inventory_dispositions.processing_direction') }}<select name="disposition"><option value="">{{ __('ui.inventory_dispositions.all') }}</option>@foreach($dispositionLabels as $value=>$label)<option value="{{ $value }}" @selected(($filters['disposition'] ?? '')===$value)>{{ $label }}</option>@endforeach</select></label>
        <x-slot:actions><button class="primary" type="submit">{{ __('ui.actions.filter') }}</button><a class="button" href="{{ route('inventory.dispositions.index') }}">{{ __('ui.actions.clear_filter') }}</a></x-slot:actions>
    </x-v2.filter-bar>

    <div class="serial-disposition-list" aria-live="polite">
        @forelse($serials as $serial)
            @php($history = $serial->stateTransitions->sortByDesc('id')->values())
            @php($latestEvent = $history->first())
            <article class="panel serial-disposition-card">
                <header>
                    <div>
                        <span class="serial-code">{{ $serial->serial }}</span>
                        <strong>{{ $serial->product?->name ?: __('ui.inventory_dispositions.deleted_product') }}</strong>
                        <span class="muted">{{ $serial->product?->sku ?: '-' }}</span>
                    </div>
                    <span class="status {{ $serial->inventoryZone?->code === 'quarantine' ? 'unpaid' : 'overdue' }}">{{ $serial->inventoryZone?->name }}</span>
                </header>

                <dl>
                    <div><dt>{{ __('ui.inventory_dispositions.physical_warehouse') }}</dt><dd>{{ $serial->warehouse?->name ?: '-' }}</dd></div>
                    <div><dt>{{ __('ui.inventory_dispositions.classification') }}</dt><dd>{{ $serial->condition === 'used' ? __('ui.inventory_dispositions.used') : __('ui.inventory_dispositions.new') }}</dd></div>
                    <div><dt>{{ __('ui.inventory_dispositions.processing_direction') }}</dt><dd>{{ $dispositionLabels[$serial->disposition] ?? __('ui.inventory_dispositions.inspection_queue') }}</dd></div>
                    <div><dt>{{ __('ui.inventory_dispositions.last_updated') }}</dt><dd>{{ $latestEvent?->created_at?->format('d/m/Y H:i') ?: '-' }}</dd></div>
                </dl>

                @if($latestEvent?->reason)
                    <p class="serial-disposition-reason"><strong>{{ __('ui.inventory_dispositions.latest_reason') }}</strong> {{ $latestEvent->reason }}</p>
                @endif

                @if($serial->inventoryZone?->code === 'quarantine' && $canInspect)
                    <details class="serial-action-menu">
                        <summary>{{ __('ui.inventory_dispositions.inspect') }}</summary>
                        <form class="form-grid serial-inspection-form" method="POST" action="{{ route('inventory.dispositions.inspect', $serial) }}">
                            @csrf
                            <input type="hidden" name="idempotency_key" value="{{ 'inspection-'.$serial->id.'-'.Str::uuid() }}">
                            <label>{{ __('ui.inventory_dispositions.inspection_result') }}<select name="inspection_result" required><option value="passed">{{ __('ui.inventory_dispositions.passed_to_saleable') }}</option><option value="failed">{{ __('ui.inventory_dispositions.failed_to_defective') }}</option></select></label>
                            <label>{{ __('ui.inventory_dispositions.destination_warehouse') }}<select name="warehouse_id" required>@foreach($warehouses as $warehouse)<option value="{{ $warehouse->id }}" @selected($warehouse->id===$serial->warehouse_id)>{{ $warehouse->name }}</option>@endforeach</select></label>
                            <label>{{ __('ui.inventory_dispositions.condition_if_passed') }}<select name="condition"><option value="new">{{ __('ui.inventory_dispositions.new') }}</option><option value="used">{{ __('ui.inventory_dispositions.used') }}</option></select></label>
                            <label class="check-line"><input type="checkbox" name="new_criteria_confirmed" value="1"><span>{{ __('ui.inventory_dispositions.new_criteria_confirmed') }}</span></label>
                            <label>{{ __('ui.inventory_dispositions.direction_if_failed') }}<select name="disposition"><option value="repair">{{ __('ui.inventory_dispositions.directions.repair') }}</option><option value="supplier_warranty">{{ __('ui.inventory_dispositions.directions.supplier_warranty') }}</option><option value="liquidation">{{ __('ui.inventory_dispositions.directions.liquidation') }}</option><option value="scrap">{{ __('ui.inventory_dispositions.directions.scrap') }}</option></select></label>
                            <label class="full">{{ __('ui.inventory_dispositions.inspection_reason') }}<textarea name="reason" maxlength="1000" required></textarea></label>
                            <p class="full muted">{{ __('ui.inventory_dispositions.failed_notice') }}</p>
                            <div class="full actions"><button class="primary" type="submit">{{ __('ui.inventory_dispositions.record_inspection') }}</button></div>
                        </form>
                    </details>
                @elseif($serial->inventoryZone?->code === 'defective' && $canManageDefective && in_array($serial->disposition, ['repair','supplier_warranty'], true))
                    <details class="serial-action-menu">
                        <summary>{{ __('ui.inventory_dispositions.received_back_from', ['source' => $serial->disposition === 'repair' ? __('ui.inventory_dispositions.repair') : __('ui.inventory_dispositions.supplier_warranty')]) }}</summary>
                        <form class="form-grid" method="POST" action="{{ route('inventory.dispositions.return-to-quarantine', $serial) }}">
                            @csrf
                            <input type="hidden" name="idempotency_key" value="{{ 'defective-return-'.$serial->id.'-'.Str::uuid() }}">
                            <label>{{ __('ui.inventory_dispositions.receiving_warehouse') }}<select name="warehouse_id" required>@foreach($warehouses as $warehouse)<option value="{{ $warehouse->id }}" @selected($warehouse->id===$serial->warehouse_id)>{{ $warehouse->name }}</option>@endforeach</select></label>
                            <label>{{ __('ui.inventory_dispositions.repair_result_reason') }}<textarea name="reason" maxlength="1000" required></textarea></label>
                            <p class="full muted">{{ __('ui.inventory_dispositions.received_back_notice') }}</p>
                            <div class="actions full"><button class="primary" type="submit">{{ __('ui.inventory_dispositions.received_back_action') }}</button></div>
                        </form>
                    </details>
                @elseif($serial->inventoryZone?->code === 'defective')
                    <p class="serial-disposition-pending"><strong>{{ __('ui.inventory_dispositions.pending_direction', ['direction' => $dispositionLabels[$serial->disposition] ?? __('ui.inventory_dispositions.processing_direction')]) }}</strong></p>
                @endif

                @if($serial->inventoryZone?->code === 'defective' && $canFinalizeDefective)
                    @php($hasPurchaseSource = $serial->sourceItem?->document?->type === 'purchase' && $serial->sourceItem?->document?->partner_id)
                    <details class="serial-action-menu terminal-disposition-menu">
                        <summary>{{ __('ui.inventory_dispositions.terminal_title') }}</summary>
                        <form class="form-grid" method="POST" action="{{ route('inventory.dispositions.finalize', $serial) }}" data-confirm="{{ __('ui.inventory_dispositions.terminal_confirm') }}">
                            @csrf
                            <input type="hidden" name="idempotency_key" value="{{ 'terminal-disposition-'.$serial->id.'-'.Str::uuid() }}">
                            <label>{{ __('ui.inventory_dispositions.terminal_type') }}<select name="type" required>
                                @if($hasPurchaseSource)<option value="supplier_return">{{ __('ui.inventory_dispositions.return_to_supplier', ['code' => $serial->sourceItem->document->code]) }}</option>@endif
                                <option value="liquidation">{{ __('ui.inventory_dispositions.liquidation') }}</option>
                                <option value="scrap">{{ __('ui.inventory_dispositions.scrap') }}</option>
                            </select></label>
                            <label>{{ __('ui.inventory_dispositions.required_reason') }}<textarea name="reason" maxlength="1000" required></textarea></label>
                            <label class="full">{{ __('ui.inventory_dispositions.external_note') }}<input name="note" maxlength="1000"></label>
                            <p class="full muted">{{ __('ui.inventory_dispositions.terminal_notice') }}</p>
                            <div class="full actions"><button class="danger" type="submit">{{ __('ui.inventory_dispositions.confirm_terminal') }}</button></div>
                        </form>
                    </details>
                @endif

                <details class="serial-history"><summary>{{ __('ui.inventory_dispositions.history') }}</summary><ol>@forelse($history->take(8) as $event)<li><strong>{{ $event->created_at?->format('d/m/Y H:i') }}</strong> · {{ $event->action }} · {{ $event->actor?->name ?: __('ui.inventory_dispositions.system') }}@if($event->terminalDisposition)<br><span>{{ __('ui.inventory_dispositions.document') }} {{ $event->terminalDisposition->code }}</span>@endif<br><span>{{ $event->reason }}</span></li>@empty<li>{{ __('ui.inventory_dispositions.no_history') }}</li>@endforelse</ol></details>
            </article>
        @empty
            <section class="panel">{{ __('ui.inventory_dispositions.empty') }}</section>
        @endforelse
    </div>
    {{ $serials->links() }}
</div>

<style>
.serial-disposition-page{display:grid;gap:16px}.serial-disposition-page .topbar{align-items:flex-start}.serial-disposition-page .eyebrow{margin:0 0 6px;color:var(--muted);font-size:12px;font-weight:800;letter-spacing:.06em}.serial-disposition-zones{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}.serial-disposition-zone{display:grid;gap:7px;min-height:168px;padding:18px;border:1px solid var(--border,#4b5563);border-radius:14px;text-decoration:none;color:inherit;background:var(--panel,#272727)}.serial-disposition-zone:hover,.serial-disposition-zone:focus-visible,.serial-disposition-zone.is-active{outline:3px solid #f59e0b;outline-offset:2px}.serial-disposition-zone>span:first-child{font-size:12px;font-weight:800;letter-spacing:.04em}.serial-disposition-zone>strong{font-size:20px}.serial-disposition-zone>b{font-size:28px}.serial-disposition-zone>small{line-height:1.45}.serial-disposition-zone.is-quarantine{border-left:5px solid #f59e0b}.serial-disposition-zone.is-defective{border-left:5px solid #ef4444}.direction-summary{display:flex;flex-wrap:wrap;gap:6px}.direction-summary small{padding:3px 7px;border:1px solid var(--border,#4b5563);border-radius:999px}.serial-disposition-filters .filter-actions{display:flex;align-items:end;gap:10px}.serial-disposition-filters .filter-actions>*{min-height:44px}.serial-disposition-list{display:grid;gap:14px}.serial-disposition-card{display:grid;gap:14px}.serial-disposition-card>header{display:flex;align-items:flex-start;justify-content:space-between;gap:12px}.serial-disposition-card>header>div{display:grid;gap:3px;min-width:0}.serial-disposition-card strong,.serial-disposition-card span,.serial-disposition-card dd{overflow-wrap:anywhere}.serial-code{font-weight:800;color:var(--accent,#d88746)}.serial-disposition-card dl{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px;margin:0}.serial-disposition-card dl>div{display:grid;gap:3px}.serial-disposition-card dt{color:var(--muted);font-size:13px}.serial-disposition-card dd{margin:0}.serial-disposition-reason,.serial-disposition-pending{margin:0;padding:10px 12px;border-radius:10px;background:rgba(216,135,70,.11);line-height:1.5}.serial-disposition-pending{background:rgba(239,68,68,.11)}.serial-action-menu,.serial-history{border:1px solid var(--border,#4b5563);border-radius:10px;padding:0 12px}.serial-action-menu[open],.serial-history[open]{padding-bottom:12px}.serial-action-menu summary,.serial-history summary{min-height:44px;display:flex;align-items:center;font-weight:800;cursor:pointer}.serial-action-menu form{padding-top:8px}.check-line{display:grid;grid-template-columns:18px minmax(0,1fr);align-items:start;gap:8px}.check-line input{width:16px;height:16px;margin:2px 0}.serial-history ol{display:grid;gap:8px;padding-left:20px}@media(max-width:700px){.serial-disposition-zones{grid-template-columns:1fr}.serial-disposition-card>header,.serial-disposition-card dl{display:grid}.serial-disposition-card dl{grid-template-columns:repeat(2,minmax(0,1fr))}.serial-disposition-filters .filter-actions{display:grid;grid-template-columns:1fr 1fr}.serial-disposition-filters .filter-actions>*{width:100%}.serial-disposition-card .actions>*{width:100%}.direction-summary{gap:5px}}
</style>
<style>
.serial-disposition-page{--serial-zone-surface:var(--surface-2);--serial-zone-text:var(--text);--serial-zone-muted:var(--muted);--serial-zone-border:var(--border);--serial-zone-chip-border:var(--border)}
:root[data-theme="light"] .serial-disposition-page{--serial-zone-surface:#322e29;--serial-zone-text:#fff7ee;--serial-zone-muted:#eadbc8;--serial-zone-border:#655a4e;--serial-zone-chip-border:#827260}
.serial-disposition-zone{background:var(--serial-zone-surface);border-color:var(--serial-zone-border);color:var(--serial-zone-text)}
.serial-disposition-zone>small{color:var(--serial-zone-muted)}
.serial-disposition-zone .direction-summary small{border-color:var(--serial-zone-chip-border);color:var(--serial-zone-muted)}
.serial-disposition-filter-bar{margin:0}.serial-disposition-filter-bar .v2-filter-bar__fields{grid-template-columns:repeat(auto-fit,minmax(min(190px,100%),1fr))}.serial-disposition-filter-bar .v2-filter-bar__fields>label>:is(input,select){width:100%;min-height:44px}.serial-disposition-filter-bar .v2-filter-bar__actions>:is(.primary,.button){min-height:44px}
@media(max-width:700px){.serial-disposition-filter-bar .v2-filter-bar__actions{justify-content:flex-start}.serial-disposition-filter-bar .v2-filter-bar__actions>:is(.primary,.button){flex:0 1 auto;width:auto;min-width:104px}}
</style>
@endsection
