@extends('layouts.app')
@section('title', __('ui.navigation.warehouse'))
@push('styles')<link rel="stylesheet" href="{{ asset('css/graphite-operations-v2.css') }}?v={{ filemtime(public_path('css/graphite-operations-v2.css')) }}">@endpush
@section('content')
@php
    $currentUser = auth()->user();
    $canCreateWarehouse = $currentUser?->canDo('warehouse', 'create');
    $canEditWarehouse = $currentUser?->canDo('warehouse', 'edit');
@endphp
<x-v2.page class="graphite-warehouse graphite-list-page" :title="__('ui.warehouse_page.title')">
    @if(config('inventory.warehouses_enabled') && $currentUser?->canDo('warehouse', 'create'))
        <x-slot:actions>
            <a class="button primary" href="{{ route('warehouse-transfers.index') }}">{{ __('ui.warehouse_page.transfer') }}</a>
        </x-slot:actions>
    @endif

    @if($canCreateWarehouse)
        <x-v2.panel as="form" method="POST" action="{{ route('warehouses.store') }}">
            @csrf
            <div class="form-grid">
                <x-v2.field :label="__('ui.warehouse_page.name')"><input name="name" required></x-v2.field>
                <x-v2.field :label="__('ui.warehouse_page.location')"><input name="location"></x-v2.field>
                <x-v2.field><label class="check"><input type="checkbox" name="is_default" value="1"> {{ __('ui.warehouse_page.make_default') }}</label></x-v2.field>
                <x-v2.action-group align="start"><button type="submit" class="primary">{{ __('ui.warehouse_page.create') }}</button></x-v2.action-group>
            </div>
        </x-v2.panel>
    @endif

    <x-v2.panel>
        <x-v2.responsive-list :label="__('ui.warehouse_page.title')">
            <table><thead><tr><th>{{ __('ui.warehouse_page.name') }}</th><th>{{ __('ui.warehouse_page.location') }}</th><th>{{ __('ui.warehouse_page.available_serials') }}</th><th>{{ __('ui.warehouse_page.default') }}</th><th>{{ __('ui.warehouse_page.status') }}</th>@if($canEditWarehouse)<th>{{ __('ui.actions.actions') }}</th>@endif</tr></thead><tbody>@foreach($warehouses as $warehouse)@php($formId='warehouse-'.$warehouse->id)<tr>@if($canEditWarehouse)<td data-label="{{ __('ui.warehouse_page.name') }}"><input form="{{ $formId }}" name="name" value="{{ $warehouse->name }}" required></td><td data-label="{{ __('ui.warehouse_page.location') }}"><input form="{{ $formId }}" name="location" value="{{ $warehouse->location }}"></td>@else<td data-label="{{ __('ui.warehouse_page.name') }}">{{ $warehouse->name }}</td><td data-label="{{ __('ui.warehouse_page.location') }}">{{ $warehouse->location ?: '-' }}</td>@endif<td data-label="{{ __('ui.warehouse_page.available_serials') }}">{{ $warehouse->serial_numbers_count }}</td><td data-label="{{ __('ui.warehouse_page.default') }}">@if($canEditWarehouse)<label class="check"><input form="{{ $formId }}" type="checkbox" name="is_default" value="1" @checked($warehouse->is_default)> {{ __('ui.warehouse_page.default') }}</label>@else{{ $warehouse->is_default ? __('ui.warehouse_page.default') : '-' }}@endif</td><td data-label="{{ __('ui.warehouse_page.status') }}">@if($canEditWarehouse)<label class="check"><input form="{{ $formId }}" type="checkbox" name="active" value="1" @checked($warehouse->active)> {{ __('ui.warehouse_page.active') }}</label>@else{{ $warehouse->active ? __('ui.warehouse_page.active') : __('ui.warehouse_page.inactive') }}@endif</td>@if($canEditWarehouse)<td data-label="{{ __('ui.actions.actions') }}"><form id="{{ $formId }}" method="POST" action="{{ route('warehouses.update',$warehouse) }}">@csrf @method('PUT')<button type="submit">{{ __('ui.actions.save') }}</button></form></td>@endif</tr>@endforeach</tbody></table>
        </x-v2.responsive-list>
        @if($canEditWarehouse && $warehouses->contains(fn ($warehouse) => $warehouse->needs_system_zone_repair))
            <div class="muted" style="margin-top:12px">{{ __('ui.warehouse_page.system_zones_missing') }}</div>
            @foreach($warehouses->filter(fn ($warehouse) => $warehouse->needs_system_zone_repair) as $warehouse)
                <form method="POST" action="{{ route('warehouses.system-zones.ensure', $warehouse) }}" style="margin-top:8px">
                    @csrf
                    <button type="submit" class="secondary" data-assistant-target="warehouse.ensure-zones">{{ __('ui.warehouse_page.ensure_system_zones', ['warehouse' => $warehouse->name]) }}</button>
                </form>
            @endforeach
        @endif
    </x-v2.panel>
</x-v2.page>
@endsection
