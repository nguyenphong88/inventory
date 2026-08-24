@php($currentUser = auth()->user())
@php($warehouseProfile = !$currentUser?->isAdmin() && $currentUser?->permissionRole() === 'warehouse')
@php($salesProfile = !$currentUser?->isAdmin() && $currentUser?->permissionRole() === 'sales')
@php($businessEditable = !$warehouseProfile && $currentUser?->canDo($type, 'edit'))
@php($businessDeletable = !$warehouseProfile && $currentUser?->canDo($type, 'delete'))
@php($warehouseSale = $type === 'sale' && $document->fulfillment_mode === 'warehouse')
@php($warehouseEditable = !$warehouseSale || in_array($document->fulfillment_status, ['pending', 'returned'], true))
@php($customerReady = !$warehouseSale || $document->fulfillment_status === 'fulfilled')
@php($paymentStatus = $document->paymentStatusKey())
@php($warehouseOperable = $warehouseSale && $currentUser?->canDo('warehouse', 'manage') && in_array($document->fulfillment_status, ['pending', 'picking', 'ready'], true))
@if($currentUser?->canDo($type, 'view'))
    <a class="button" href="{{ route('documents.show', [$type, $document]) }}">{{ __('ui.actions.view') }}</a>
@endif
@if($type === 'sale' && $customerReady && $currentUser?->canDo('sale', 'view') && $currentUser?->canDo('sale', 'create') && $currentUser?->canAccessDocumentRecord($document))
    <button type="button" class="button" data-assistant-workflow="customer_return.create" data-assistant-context-key="document_id" data-assistant-context-value="{{ $document->id }}">{{ __('ui.documents.choose_for_return_assistant') }}</button>
@endif
@if($businessEditable && $warehouseEditable)
    <a class="button" href="{{ route('documents.edit', [$type, $document]) }}">{{ __('ui.actions.edit') }}</a>
@elseif($warehouseOperable && $document->fulfillment_status === 'ready')
    <a class="button primary" href="{{ route('documents.edit', [$type, $document]) }}">{{ __('ui.warehouse_fulfillment.complete') }}</a>
@elseif($warehouseOperable)
    <a class="button" href="{{ route('documents.edit', [$type, $document]) }}">{{ __('ui.warehouse_fulfillment.update_serials') }}</a>
@endif
@if($currentUser?->canDo($type, 'print') && $customerReady)
    <a class="button" target="_blank" href="{{ route('documents.print', [$type, $document]) }}">{{ __('ui.documents.print') }}</a>
    <a class="button" target="_blank" href="{{ route('documents.pdf', [$type, $document]) }}">PDF</a>
@endif
@if(!$salesProfile && $type !== 'quotation' && $paymentStatus !== 'paid' && $customerReady)
    @if(config('inventory.accounting_enabled') && $currentUser?->canDo('accounting', 'edit'))
        <a class="button payment-confirm" href="{{ route('accounting.index', ['document' => $document->id]) }}">
            {{ $type === 'sale' ? __('ui.documents.collect_sale_debt') : __('ui.documents.pay_purchase_debt') }}
        </a>
    @elseif($businessEditable)
        <form method="POST" action="{{ route('documents.payment', [$type, $document]) }}">
            @csrf
            @method('PATCH')
            <input type="hidden" name="payment_status" value="paid">
            <button type="submit" class="payment-confirm">{{ __('ui.documents.confirm_payment') }}</button>
        </form>
    @endif
@endif
@if($businessDeletable && $warehouseEditable)
    <form method="POST" action="{{ route('documents.destroy', [$type, $document]) }}" onsubmit="return confirm(@js(__('ui.documents.delete_confirm_short')))">
        @csrf
        @method('DELETE')
        <button type="submit" class="danger-button">{{ __('ui.actions.delete') }}</button>
    </form>
@endif
