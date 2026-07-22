@extends('layouts.app')
@section('title', __('ui.shipping_page.title'))
@push('styles')<link rel="stylesheet" href="{{ asset('css/graphite-operations-v2.css') }}?v={{ filemtime(public_path('css/graphite-operations-v2.css')) }}">@endpush
@section('content')
@php
    $money = fn ($value) => number_format((float) $value, 0, ',', '.') . config('inventory.currency_suffix', __('ui.common.currency_suffix'));
    $currentUser = auth()->user();
    $shippingCanCreate = isset($canCreateShipping) ? (bool) $canCreateShipping : (bool) $currentUser?->canDo('shipping', 'create');
    $shippingCanEdit = isset($canEditShipping) ? (bool) $canEditShipping : (bool) $currentUser?->canDo('shipping', 'edit');
    $shippingCanDelete = isset($canDeleteShipping) ? (bool) $canDeleteShipping : (bool) $currentUser?->canDo('shipping', 'delete');
    $canCreateShipping = $shippingCanCreate;
    $canEditShipping = $shippingCanEdit;
    $canDeleteShipping = $shippingCanDelete;
    $shippingTypeLabels = [
        'self' => __('ui.shipping_page.self_short'),
        'staff' => __('ui.shipping_page.staff'),
        'carrier' => __('ui.shipping_page.carrier'),
        'third_party' => __('ui.shipping_page.third_party'),
        'other' => __('ui.shipping_page.other'),
    ];
    $stageLabels = [
        'incoming' => __('ui.shipping_page.incoming'),
        'outgoing' => __('ui.shipping_page.outgoing'),
        'provider_out' => __('ui.shipping_page.provider_out'),
        'provider_in' => __('ui.shipping_page.provider_in'),
        'purchase_inbound' => __('ui.shipping_page.purchase_inbound'),
    ];
    $shippingStatusLabels = [
        'pending' => __('ui.shipping_page.pending'),
        'shipping' => __('ui.shipping_page.shipping'),
        'received' => __('ui.shipping_page.received'),
        'cancelled' => __('ui.shipping_page.cancelled'),
        'lost' => __('ui.shipping_page.lost'),
    ];
@endphp
<div class="graphite-module graphite-operations-v2 graphite-shipping graphite-list-page">
<div class="topbar"><h1>{{ __('ui.shipping_page.title') }}</h1><span class="muted">{{ __('ui.shipping_page.subtitle') }}</span></div>

@if(!empty($schemaWarning))
    <div class="alert error">{{ $schemaWarning }}</div>
@endif

@if($shippingCanCreate ?? false)<section class="panel">
    <h2>{{ __('ui.shipping_page.create_method') }}</h2>
    <form method="POST" action="{{ route('shipping.store') }}" class="form-grid">
        @csrf
        <label>{{ __('ui.shipping_page.method_name') }}<input name="name" required placeholder="{{ __('ui.shipping_page.method_placeholder') }}"></label>
        <label>{{ __('ui.shipping_page.type') }}<select name="type"><option value="self">{{ __('ui.shipping_page.self') }}</option><option value="staff">{{ __('ui.shipping_page.staff') }}</option><option value="carrier">{{ __('ui.shipping_page.carrier') }}</option><option value="third_party">{{ __('ui.shipping_page.third_party') }}</option><option value="other">{{ __('ui.shipping_page.other') }}</option></select></label>
        <label>{{ __('ui.shipping_page.contact_name') }}<input name="contact_name"></label>
        <label>{{ __('ui.shipping_page.contact_phone') }}<input name="contact_phone"></label>
        <label class="full">{{ __('ui.shipping_page.tracking_template') }}<input name="tracking_url_template" placeholder="https://.../{code}"><small>{{ __('ui.shipping_page.tracking_template_help') }}</small></label>
        <label class="check"><input type="checkbox" name="requires_staff" value="1"> {{ __('ui.shipping_page.requires_staff') }}</label>
        <label class="check"><input type="checkbox" name="requires_tracking_code" value="1"> {{ __('ui.shipping_page.requires_tracking_code') }}</label>
        <label class="check"><input type="checkbox" name="active" value="1" checked> {{ __('ui.shipping_page.active') }}</label>
        <div class="full actions"><button type="submit" class="primary">{{ __('ui.shipping_page.create_button') }}</button></div>
    </form>
</section>@endif

<section class="panel mobile-table">
    <h2>{{ __('ui.shipping_page.methods') }}</h2>
    <table><thead><tr><th>{{ __('ui.shipping_page.method_name') }}</th><th>{{ __('ui.shipping_page.type') }}</th><th>{{ __('ui.shipping_page.contact_name') }}</th><th>{{ __('ui.shipping_page.requirements') }}</th><th>{{ __('ui.shipping_page.status') }}</th><th>{{ __('ui.actions.actions') }}</th></tr></thead><tbody>
    @foreach($methods as $method)
        @if(! ($shippingCanEdit ?? false))
        <tr><td data-label="{{ __('ui.shipping_page.method_name') }}">{{ $method->name }}</td><td data-label="{{ __('ui.shipping_page.type') }}">{{ $shippingTypeLabels[$method->type] ?? $method->type }}</td><td data-label="{{ __('ui.shipping_page.contact_name') }}">{{ trim(($method->contact_name?:'').' '.$method->contact_phone)?:'-' }}</td><td data-label="{{ __('ui.shipping_page.requirements') }}">{{ collect([$method->requires_staff?__('ui.shipping_page.staff'):null,$method->requires_tracking_code?__('ui.shipping_page.tracking_code'):null])->filter()->join(', ') ?: '-' }}</td><td data-label="{{ __('ui.shipping_page.status') }}">{{ $method->active?__('ui.shipping_page.active'):__('ui.warehouse_page.inactive') }}</td><td></td></tr>
        @else
        <tr><form method="POST" action="{{ route('shipping.update',$method) }}">@csrf @method('PUT')
            <td data-label="{{ __('ui.shipping_page.method_name') }}"><input name="name" value="{{ $method->name }}" required></td>
            <td data-label="{{ __('ui.shipping_page.type') }}"><select name="type"><option value="self" @selected($method->type==='self')>{{ __('ui.shipping_page.self_short') }}</option><option value="staff" @selected($method->type==='staff')>{{ __('ui.shipping_page.staff') }}</option><option value="carrier" @selected($method->type==='carrier')>{{ __('ui.shipping_page.carrier') }}</option><option value="third_party" @selected($method->type==='third_party')>{{ __('ui.shipping_page.third_party') }}</option><option value="other" @selected($method->type==='other')>{{ __('ui.shipping_page.other') }}</option></select></td>
            <td data-label="{{ __('ui.shipping_page.contact_name') }}"><input name="contact_name" value="{{ $method->contact_name }}" placeholder="{{ __('ui.shipping_page.contact_name') }}"><input name="contact_phone" value="{{ $method->contact_phone }}" placeholder="{{ __('ui.shipping_page.contact_phone') }}"></td>
            <td data-label="{{ __('ui.shipping_page.requirements') }}"><label class="check"><input type="checkbox" name="requires_staff" value="1" @checked($method->requires_staff)> {{ __('ui.shipping_page.staff') }}</label><label class="check"><input type="checkbox" name="requires_tracking_code" value="1" @checked($method->requires_tracking_code)> {{ __('ui.shipping_page.tracking_code') }}</label><input name="tracking_url_template" value="{{ $method->tracking_url_template }}" placeholder="{{ __('ui.shipping_page.lookup_link') }}"></td>
            <td data-label="{{ __('ui.shipping_page.status') }}"><label class="check"><input type="checkbox" name="active" value="1" @checked($method->active)> {{ __('ui.shipping_page.active') }}</label></td>
            <td data-label="{{ __('ui.actions.actions') }}"><div class="row-actions"><button type="submit">{{ __('ui.actions.save') }}</button></form>@if($shippingCanDelete ?? false)<form method="POST" action="{{ route('shipping.destroy',$method) }}" onsubmit="return confirm('{{ __('ui.shipping_page.delete_confirm') }}')">@csrf @method('DELETE')<button type="submit" class="danger-button">{{ __('ui.actions.delete') }}</button></form>@endif</div></td>
        </tr>
        @endif
    @endforeach
    </tbody></table>
</section>

<section class="panel mobile-table">
    <h2>{{ __('ui.shipping_page.recent_shipments') }}</h2>
    <div class="list-tools">@include('partials.per-page')</div>
    <table><thead><tr><th>{{ __('ui.shipping_page.linked_record') }}</th><th>{{ __('ui.shipping_page.stage') }}</th><th>{{ __('ui.shipping_page.method') }}</th><th>{{ __('ui.shipping_page.tracking_code') }}</th><th>{{ __('ui.shipping_page.store_cost') }}</th><th>{{ __('ui.shipping_page.charge_back') }}</th><th>{{ __('ui.shipping_page.status') }}</th></tr></thead><tbody>
    @forelse($shipments as $shipment)
        @php($document=$shipment->document)
        <tr>
            <td data-label="{{ __('ui.shipping_page.linked_record') }}">@if($document)<a href="{{ route('documents.show',[$document->type,$document]) }}">{{ $document->code }}</a><small>{{ $document->partner?->name }}</small>@elseif(($hasWarrantyCaseTable ?? false) && $shipment->warrantyCase)<a href="{{ route('warranty-cases.show',$shipment->warrantyCase) }}">{{ $shipment->warrantyCase->code }}</a>@else - @endif</td>
            <td data-label="{{ __('ui.shipping_page.stage') }}">{{ $stageLabels[$shipment->stage] ?? $shipment->stage }}</td>
            <td data-label="{{ __('ui.shipping_page.method') }}">{{ $shipment->method_name }}</td>
            <td data-label="{{ __('ui.shipping_page.tracking_code') }}">{{ $shipment->tracking_code ?: '-' }}</td>
            <td data-label="{{ __('ui.shipping_page.store_cost') }}">{{ $money($shipment->cost) }}</td>
            <td data-label="{{ __('ui.shipping_page.charge_back') }}">{{ $money($shipment->charge_amount) }}</td>
            <td data-label="{{ __('ui.shipping_page.status') }}">{{ $shippingStatusLabels[$shipment->status] ?? $shipment->status }}</td>
        </tr>
    @empty<tr><td colspan="7">{{ __('ui.shipping_page.none') }}</td></tr>@endforelse
    </tbody></table>{{ $shipments->links() }}
</section>
</div>
@endsection
