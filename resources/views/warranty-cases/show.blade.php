@extends('layouts.app')
@section('title', $case->code)
@push('styles')<link rel="stylesheet" href="{{ asset('css/graphite-operations-v2.css') }}?v={{ filemtime(public_path('css/graphite-operations-v2.css')) }}">@endpush
@section('content')
@php
    $money = fn ($value) => number_format((float) $value, 0, ',', '.') . config('inventory.currency_suffix', __('ui.common.currency_suffix'));
    $currentUser = auth()->user();
    $canPrintWarranty = $currentUser?->canDo('warranty_cases', 'print');
    $canDeleteWarranty = $currentUser?->canDo('warranty_cases', 'delete');
    $canEditWarranty = $currentUser?->canDo('warranty_cases', 'edit');
    $serviceLabels = [
        'warranty' => __('ui.warranty_show.service_warranty'),
        'repair_service' => __('ui.warranty_show.service_repair'),
    ];
    $eligibilityLabels = [
        'eligible' => __('ui.warranty_show.eligible'),
        'expired' => __('ui.warranty_show.expired'),
        'not_sold_here' => __('ui.warranty_show.not_sold_here'),
        'user_damage' => __('ui.warranty_show.user_damage'),
        'pending_inspection' => __('ui.warranty_show.pending_inspection'),
    ];
    $providerOutcomeLabels = [
        'repaired' => __('ui.warranty_show.repaired'),
        'replaced' => __('ui.warranty_show.replaced'),
        'refunded' => __('ui.warranty_show.provider_refunded_store'),
        'rejected' => __('ui.warranty_show.rejected'),
        'returned_unchanged' => __('ui.warranty_show.returned_unchanged'),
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
<div class="graphite-module graphite-operations-v2 graphite-warranty graphite-warranty-show" data-assistant-target="warranty.case.progress" data-assistant-context-key="warranty_case_id" data-assistant-context-value="{{ $case->id }}">
<div class="topbar">
    <div>
        <h1>{{ $case->code }}</h1>
        <span class="status {{ in_array($case->status, ['returned', 'refunded']) ? 'paid' : (in_array($case->status, ['rejected', 'provider_rejected']) ? 'overdue' : 'unpaid') }}">{{ $case->status === 'rejected' && $case->service_type === 'repair_service' ? __('ui.warranty_cases.status_repair_rejected') : ($statuses[$case->status] ?? $case->status) }}</span>
    </div>
    <div class="row-actions">
        @if($canPrintWarranty)
            <a class="button" target="_blank" href="{{ route('warranty-cases.print', [$case, 'intake']) }}">{{ __('ui.warranty_show.print_intake') }}</a>
            <a class="button" target="_blank" href="{{ route('warranty-cases.pdf', [$case, 'intake']) }}">{{ __('ui.warranty_show.pdf_intake') }}</a>
            @if(in_array($case->status, ['ready_return', 'returned', 'refunded']))
                <a class="button" target="_blank" href="{{ route('warranty-cases.print', [$case, 'return']) }}">{{ __('ui.warranty_show.print_return') }}</a>
                <a class="button" target="_blank" href="{{ route('warranty-cases.pdf', [$case, 'return']) }}">{{ __('ui.warranty_show.pdf_return') }}</a>
            @endif
            @if(in_array($case->status, ['rejected', 'provider_rejected']))
                <a class="button" target="_blank" href="{{ route('warranty-cases.print', [$case, 'rejection']) }}">{{ $case->service_type === 'repair_service' ? __('ui.warranty_show.print_service_rejection') : __('ui.warranty_show.print_rejection') }}</a>
                <a class="button" target="_blank" href="{{ route('warranty-cases.pdf', [$case, 'rejection']) }}">{{ $case->service_type === 'repair_service' ? __('ui.warranty_show.pdf_service_rejection') : __('ui.warranty_show.pdf_rejection') }}</a>
            @endif
        @endif
        @if($canDeleteWarranty)
            <form method="POST" action="{{ route('warranty-cases.destroy', $case) }}" onsubmit="return confirm('{{ __('ui.warranty_show.delete_confirm', ['code' => $case->code]) }}')">
                @csrf
                @method('DELETE')
                <button type="submit" class="danger-button">{{ __('ui.warranty_show.delete_case') }}</button>
            </form>
        @endif
    </div>
</div>

<div class="warranty-layout">
    <div>
        <section class="panel">
            <h2>{{ __('ui.warranty_show.intake_info') }}</h2>
            <dl class="detail-grid">
                <div><dt>{{ __('ui.warranty_show.customer') }}</dt><dd>{{ $case->customer_name }} · {{ $case->customer_phone }}</dd></div>
                <div><dt>{{ __('ui.warranty_show.case_type') }}</dt><dd>{{ $serviceLabels[$case->service_type] ?? $case->service_type }}</dd></div>
                <div><dt>{{ __('ui.warranty_show.assignee') }}</dt><dd>{{ $case->assignee?->name ?: __('ui.warranty_show.unassigned') }}</dd></div>
                <div><dt>{{ __('ui.warranty_show.expected_return_date') }}</dt><dd>{{ $expectedReturnDate ? \Illuminate\Support\Carbon::parse($expectedReturnDate)->format('d/m/Y') : '-' }}@if($case->expected_return_days)<small> · {{ __('ui.warranty_show.expected_return_after_days', ['days' => $case->expected_return_days]) }}</small>@endif</dd></div>
            </dl>
            <div class="warranty-case-items">
                @foreach($case->items as $item)
                    <article class="warranty-case-item" data-assistant-target="warranty.case.item" data-assistant-context-key="warranty_case_item_id" data-assistant-context-value="{{ $item->id }}">
                        <x-product-thumbnail :product="$item->product" :size="48" class="warranty-item-thumbnail" />
                        <h3>{{ __('ui.warranty_show.item_number', ['number' => $loop->iteration]) }}: {{ $item->product?->name }}</h3>
                        <dl class="detail-grid">
                            <div><dt>{{ __('ui.warranty_show.internal_tracking_code') }}</dt><dd>{{ $item->serialNumber?->serial ?: $item->serial_text }}</dd></div>
                            @if($item->serialNumber?->manufacturer_serial)
                                <div><dt>{{ __('ui.warranty_show.manufacturer_serial') }}</dt><dd>{{ $item->serialNumber->manufacturer_serial }}</dd></div>
                            @endif
                            <div><dt>{{ __('ui.warranty_show.product') }}</dt><dd>{{ $item->product?->name }} · {{ $item->category?->display_name ?: $item->product?->category?->display_name }}</dd></div>
                            <div><dt>{{ __('ui.warranty_show.eligibility') }}</dt><dd>{{ $eligibilityLabels[$item->eligibility] ?? $item->eligibility }}</dd></div>
                            <div><dt>{{ __('ui.warranty_show.warranty_until') }}</dt><dd>{{ $item->warranty_expires_at?->format('d/m/Y') ?: '-' }}@if($item->warranty_name) · {{ $item->warranty_name }}@endif</dd></div>
                            <div class="full"><dt>{{ __('ui.warranty_show.symptoms') }}</dt><dd>{{ $item->symptoms ?: '-' }}</dd></div>
                            <div class="full"><dt>{{ __('ui.warranty_show.condition') }}</dt><dd>{{ $item->physical_condition ?: '-' }}</dd></div>
                            <div><dt>{{ __('ui.warranty_show.accessories') }}</dt><dd>{{ $item->accessories ?: '-' }}</dd></div>
                            <div><dt>{{ __('ui.warranty_show.item_resolution') }}</dt><dd>{{ $item->resolution ?: '-' }}@if($item->replacementSerial) · {{ __('ui.warranty_show.replacement_serial_label') }}: {{ $item->replacementSerial->serial }}@endif</dd></div>
                            @if($item->diagnosis || $item->resolution_note)<div class="full"><dt>{{ __('ui.warranty_show.diagnosis_resolution_note') }}</dt><dd>{{ $item->diagnosis ?: '-' }} · {{ $item->resolution_note ?: '-' }}</dd></div>@endif
                        </dl>
                        <div class="warranty-item-actions" data-assistant-target="warranty.case.alias">
                            @if($canPrintWarranty && $item->serialNumber)
                                <a class="button" target="_blank" href="{{ route('warranty-cases.label', [$case, $item]) }}">{{ __('ui.warranty_show.print_serial_label') }}</a>
                            @endif
                            @if($canEditWarranty && $item->serialNumber?->ownership === 'customer_asset' && !$item->serialNumber->manufacturer_serial)
                                <form method="POST" action="{{ route('warranty-cases.manufacturer-serial', [$case, $item]) }}">
                                    @csrf
                                    <label>{{ __('ui.warranty_show.manufacturer_serial') }}
                                        <input name="manufacturer_serial" maxlength="255" required autocomplete="off">
                                    </label>
                                    <button type="submit">{{ __('ui.warranty_show.add_manufacturer_serial') }}</button>
                                </form>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
        </section>

        @if(config('inventory.shipping_enabled') && $case->shipments->isNotEmpty())
            <section class="panel mobile-table">
                <h2>{{ __('ui.warranty_show.shipping') }}</h2>
                <table>
                    <thead><tr><th>{{ __('ui.shipping_page.stage') }}</th><th>{{ __('ui.shipping_page.method') }}</th><th>{{ __('ui.shipping_page.tracking_code') }}</th><th>{{ __('ui.shipping_page.contact_name') }}</th><th>{{ __('ui.shipping_page.store_cost') }}</th><th>{{ __('ui.shipping_page.charge_back') }}</th><th>{{ __('ui.shipping_page.status') }}</th></tr></thead>
                    <tbody>
                    @foreach($case->shipments as $shipment)
                        <tr>
                            <td data-label="{{ __('ui.shipping_page.stage') }}">{{ $stageLabels[$shipment->stage] ?? $shipment->stage }}</td>
                            <td data-label="{{ __('ui.shipping_page.method') }}">{{ $shipment->method_name }}</td>
                            <td data-label="{{ __('ui.shipping_page.tracking_code') }}">{{ $shipment->tracking_code ?: '-' }}</td>
                            <td data-label="{{ __('ui.shipping_page.contact_name') }}">{{ trim(($shipment->contact_name ?: '') . ' ' . $shipment->contact_phone) ?: '-' }}</td>
                            <td data-label="{{ __('ui.shipping_page.store_cost') }}">{{ $money($shipment->cost) }}</td>
                            <td data-label="{{ __('ui.shipping_page.charge_back') }}">{{ $money($shipment->charge_amount) }}</td>
                            <td data-label="{{ __('ui.shipping_page.status') }}">{{ $shippingStatusLabels[$shipment->status] ?? $shipment->status }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </section>
        @endif

        @if($case->externalPartner || $case->provider_outcome)
            <section class="panel">
                <h2>{{ __('ui.warranty_show.provider_result') }}</h2>
                <dl class="detail-grid">
                    <div><dt>{{ __('ui.warranty_show.provider') }}</dt><dd>{{ $case->externalPartner?->name ?: '-' }}</dd></div>
                    <div><dt>{{ __('ui.warranty_show.result') }}</dt><dd>{{ $providerOutcomeLabels[$case->provider_outcome] ?? '-' }}</dd></div>
                    @if($case->provider_compensation_amount)
                        <div><dt>{{ __('ui.warranty_show.provider_refund') }}</dt><dd>{{ $money($case->provider_compensation_amount) }}</dd></div>
                    @endif
                    <div class="full"><dt>{{ __('ui.warranty_show.note') }}</dt><dd>{{ $case->provider_note ?: '-' }}</dd></div>
                </dl>
            </section>
        @endif

        <section class="panel">
            <h2>{{ __('ui.warranty_show.timeline') }}</h2>
            <div class="warranty-timeline">
                @foreach($case->events->sortByDesc('created_at') as $event)
                    <article><strong>{{ $statuses[$event->to_status] ?? $event->to_status }}</strong><span>{{ $event->created_at->format('d/m/Y H:i') }} · {{ $event->user->name }}</span><p>{{ $event->note }}</p></article>
                @endforeach
            </div>
        </section>

        <section class="panel">
            <h2>{{ __('ui.warranty_show.attachments') }}</h2>
            <div class="file-grid">
                @forelse($case->attachments as $file)
                    <article class="file-card"><strong>{{ $file->original_name }}</strong><small>{{ strtoupper($file->stage) }} · {{ $file->storage_provider }}</small><a class="button" target="_blank" rel="noopener" href="{{ $file->storage_provider === 'local' ? asset($file->path) : $file->path }}">{{ __('ui.warranty_show.open_file') }}</a></article>
                @empty
                    <p>{{ __('ui.warranty_show.no_files') }}</p>
                @endforelse
            </div>
        </section>
    </div>

    <aside>
        @if($canEditWarranty && !in_array($case->status, ['returned', 'refunded', 'rejected']))
            <section class="panel warranty-action">
                <h2>{{ $case->service_type === 'warranty' ? __('ui.warranty_show.process_warranty') : __('ui.warranty_show.process_service') }}</h2>
                <form method="POST" enctype="multipart/form-data" action="{{ route('warranty-cases.transition', $case) }}" class="form-grid" data-assistant-target="warranty.case.progress">
                    @csrf
                    @method('PATCH')
                    @if($errors->any())<div class="full alert error" role="alert" tabindex="-1" data-warranty-transition-errors>Vui lòng kiểm tra các trường được đánh dấu; dữ liệu bạn đã nhập vẫn được giữ lại.</div>@endif
                    <label class="full">{{ __('ui.warranty_show.next_step') }}<select name="status" id="next-status" required @if($errors->has('status')) aria-invalid="true" @endif><option value="">{{ __('ui.warranty_show.choose_step') }}</option>@foreach($nextStatuses as $status)<option value="{{ $status }}" @selected(old('status') === $status)>{{ $status === 'rejected' && $case->service_type === 'repair_service' ? __('ui.warranty_cases.status_repair_rejected') : ($statuses[$status] ?? $status) }}</option>@endforeach</select></label>
                    <label>{{ __('ui.warranty_show.assignee') }}<select name="assigned_to"><option value="">{{ __('ui.warranty_show.keep_assignee') }}</option>@foreach($users as $user)<option value="{{ $user->id }}" @selected(old('assigned_to', $case->assigned_to) == $user->id)>{{ $user->name }}</option>@endforeach</select></label>

                    @if($case->service_type === 'warranty')
                        <fieldset class="full conditional-field" data-status="sent_provider">
                            <legend>{{ __('ui.warranty_show.send_provider') }}</legend>
                            <label>{{ __('ui.warranty_show.provider_receiver') }}<select name="external_partner_id"><option value="">{{ __('ui.warranty_show.choose_provider') }}</option>@foreach($suppliers as $partner)<option value="{{ $partner->id }}" @selected($case->external_partner_id === $partner->id)>{{ $partner->name }}</option>@endforeach</select></label>
                        </fieldset>
                    @endif

                    @if($case->service_type === 'warranty' && $case->status === 'sent_provider')
                        <fieldset class="full">
                            <legend>{{ __('ui.warranty_show.provider_processing_result') }}</legend>
                            <label>{{ __('ui.warranty_show.result') }}<select name="provider_outcome" id="provider-outcome"><option value="">{{ __('ui.warranty_show.choose_result') }}</option><option value="repaired">{{ __('ui.warranty_show.provider_repaired') }}</option><option value="replaced">{{ __('ui.warranty_show.provider_replaced') }}</option><option value="refunded">{{ __('ui.warranty_show.provider_refunded_store') }}</option><option value="rejected">{{ __('ui.warranty_show.provider_rejected') }}</option><option value="returned_unchanged">{{ __('ui.warranty_show.returned_unchanged') }}</option></select></label>
                            <label class="provider-refund" hidden>{{ __('ui.warranty_show.provider_refund') }}<input class="money-input" name="provider_compensation_amount" value="0"></label>
                            <label class="full">{{ __('ui.warranty_show.provider_note') }}<textarea name="provider_note"></textarea></label>
                        </fieldset>
                    @endif

                    <label class="full conditional-field" data-status="inspecting repairing ready_return rejected provider_rejected">{{ __('ui.warranty_show.diagnosis') }}<textarea name="diagnosis" @if($errors->has('diagnosis')) aria-invalid="true" @endif>{{ old('diagnosis', $case->diagnosis) }}</textarea></label>
                    <label class="full conditional-field" data-status="rejected provider_rejected">{{ $case->service_type === 'repair_service' ? __('ui.warranty_show.service_denial_reason') : __('ui.warranty_show.denial_reason') }}<textarea name="denial_reason">{{ old('denial_reason', $case->denial_reason) }}</textarea></label>

                    <fieldset class="full conditional-field" data-status="ready_return">
                        <legend>{{ __('ui.warranty_show.store_resolution') }}</legend>
                        <label>{{ __('ui.warranty_show.result') }}<select name="resolution" id="resolution"><option value="">{{ __('ui.warranty_show.choose_result') }}</option><option value="repaired">{{ __('ui.warranty_show.repaired') }}</option>@if($case->service_type === 'warranty')<option value="replaced">{{ __('ui.warranty_show.customer_replaced') }}</option><option value="refunded">{{ __('ui.warranty_show.customer_refunded_result') }}</option>@endif<option value="returned_unchanged">{{ __('ui.warranty_show.returned_unchanged') }}</option>@if($case->service_type === 'repair_service')<option value="service_completed">{{ __('ui.warranty_show.service_completed') }}</option>@endif</select></label>
                        <label class="resolution-field" data-resolution="refunded" hidden>{{ __('ui.warranty_show.customer_refund') }}<input class="money-input" name="refund_amount" value="0"></label>
                        <label class="resolution-field" data-resolution="repaired service_completed" hidden>{{ __('ui.warranty_show.service_cost') }}<input class="money-input" name="service_cost" value="{{ $case->service_cost }}"></label>
                        <label class="full">{{ __('ui.warranty_show.resolution_note') }}<textarea name="resolution_note">{{ old('resolution_note') }}</textarea></label>
                    </fieldset>

                    <fieldset class="full conditional-field warranty-item-results" data-status="inspecting repairing ready_return rejected provider_rejected">
                        <legend>{{ __('ui.warranty_show.item_results') }}</legend>
                        @foreach($case->items as $item)
                            <section class="warranty-item-result">
                                <strong>{{ __('ui.warranty_show.item_number', ['number' => $loop->iteration]) }}: {{ $item->product?->name }} · {{ $item->serial_text }}</strong>
                                <label>{{ __('ui.warranty_show.diagnosis_label') }}<textarea name="item_updates[{{ $item->id }}][diagnosis]">{{ old('item_updates.'.$item->id.'.diagnosis', $item->diagnosis) }}</textarea></label>
                                <label>{{ __('ui.warranty_show.result_label') }}<select name="item_updates[{{ $item->id }}][resolution]"><option value="">{{ __('ui.warranty_show.unknown') }}</option><option value="repaired" @selected(old('item_updates.'.$item->id.'.resolution', $item->resolution) === 'repaired')>{{ __('ui.warranty_show.repaired') }}</option>@if($case->service_type === 'warranty')<option value="replaced" @selected(old('item_updates.'.$item->id.'.resolution', $item->resolution) === 'replaced')>{{ __('ui.warranty_show.customer_replaced') }}</option><option value="refunded" @selected(old('item_updates.'.$item->id.'.resolution', $item->resolution) === 'refunded')>{{ __('ui.warranty_show.customer_refunded_result') }}</option>@endif<option value="returned_unchanged" @selected(old('item_updates.'.$item->id.'.resolution', $item->resolution) === 'returned_unchanged')>{{ __('ui.warranty_show.returned_unchanged') }}</option>@if($case->service_type === 'repair_service')<option value="service_completed" @selected(old('item_updates.'.$item->id.'.resolution', $item->resolution) === 'service_completed')>{{ __('ui.warranty_show.service_completed') }}</option>@endif</select></label>
                                @if($case->service_type === 'warranty')<label>{{ __('ui.warranty_show.replacement_serial') }}<select name="item_replacements[{{ $item->id }}]"><option value="">{{ __('ui.warranty_show.choose_replacement_serial') }}</option>@foreach($replacementSerialsByProduct->get($item->product_id, collect()) as $serial)<option value="{{ $serial->id }}">{{ $serial->serial }} · {{ $serial->warehouse?->name }}</option>@endforeach</select></label>@endif
                                <label>{{ __('ui.warranty_show.resolution_note_label') }}<textarea name="item_updates[{{ $item->id }}][resolution_note]">{{ old('item_updates.'.$item->id.'.resolution_note', $item->resolution_note) }}</textarea></label>
                            </section>
                        @endforeach
                    </fieldset>

                    <label class="conditional-field" data-status="inspecting sent_provider repairing awaiting_replacement ready_return">{{ __('ui.warranty_show.expected_return_date') }}<x-date-control value="{{ $expectedReturnDate }}" disabled />@if($case->expected_return_days)<small class="muted">{{ __('ui.warranty_show.expected_return_after_days', ['days' => $case->expected_return_days]) }}</small>@endif</label>
                    <label class="full">{{ __('ui.warranty_show.update_note') }}<textarea name="note">{{ old('note') }}</textarea></label>
                    <label class="full">{{ __('ui.warranty_show.upload_files') }}<input type="file" name="attachments[]" multiple accept="image/*,video/mp4,video/quicktime,video/webm,application/pdf"></label>
                    <label>{{ __('ui.warranty_show.external_provider') }}<select name="external_provider"><option value="external">{{ __('ui.warranty_show.other_link') }}</option><option value="dropbox">{{ __('ui.warranty_show.dropbox') }}</option><option value="box">{{ __('ui.warranty_show.box') }}</option></select></label>
                    <label>{{ __('ui.warranty_show.external_url') }}<input type="url" name="external_url"></label>
                    <div class="full actions"><button type="submit" class="primary" data-warranty-transition-submit>{{ __('ui.warranty_show.update_case') }}</button></div>
                </form>
            </section>
        @endif
    </aside>
</div>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const status = document.getElementById('next-status');
    const resolution = document.getElementById('resolution');
    const provider = document.getElementById('provider-outcome');
    const transitionForm = document.querySelector('.warranty-action form[data-assistant-target="warranty.case.progress"]');
    const transitionSubmit = transitionForm?.querySelector('[data-warranty-transition-submit]');
    const requestTransitionSubmit = (form, submitter) => form.requestSubmit(submitter);
    transitionSubmit?.addEventListener('click', event => {
        event.preventDefault();
        requestTransitionSubmit(transitionForm, transitionSubmit);
    });
    transitionForm?.addEventListener('submit', () => {
        transitionSubmit.disabled = true;
        transitionForm.dataset.submitting = '1';
    });
    const refresh = () => {
        document.querySelectorAll('.conditional-field').forEach(field => field.hidden = !String(field.dataset.status || '').split(' ').includes(status?.value));
        document.querySelectorAll('.resolution-field').forEach(field => field.hidden = !String(field.dataset.resolution || '').split(' ').includes(resolution?.value));
        document.querySelectorAll('.provider-refund').forEach(field => field.hidden = provider?.value !== 'refunded');
    };
    status?.addEventListener('change', refresh);
    resolution?.addEventListener('change', refresh);
    provider?.addEventListener('change', refresh);
    refresh();
    const transitionError = document.querySelector('[data-warranty-transition-errors]');
    const invalidField = document.querySelector('.warranty-action [aria-invalid="true"]');
    if (transitionError && invalidField) {
        transitionError.focus({ preventScroll: true });
        invalidField.scrollIntoView({ block: 'center', behavior: 'smooth' });
        invalidField.focus({ preventScroll: true });
    }
    document.querySelectorAll('.money-input').forEach(input => {
        const format = () => {
            const value = input.value.replace(/\D/g, '');
            input.value = value ? Number(value).toLocaleString('vi-VN') : '';
        };
        input.addEventListener('input', format);
        format();
        input.form?.addEventListener('submit', () => input.value = input.value.replace(/\D/g, ''));
    });
})();
</script>
@endpush
