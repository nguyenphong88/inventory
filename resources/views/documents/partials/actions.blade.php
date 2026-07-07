@php($currentUser = auth()->user())
@if($currentUser?->canDo($type, 'view'))
    <a class="button" href="{{ route('documents.show', [$type, $document]) }}">{{ __('ui.actions.view') }}</a>
@endif
@if($currentUser?->canDo($type, 'edit'))
    <a class="button" href="{{ route('documents.edit', [$type, $document]) }}">{{ __('ui.actions.edit') }}</a>
@endif
@if($currentUser?->canDo($type, 'print'))
    <a class="button" target="_blank" href="{{ route('documents.print', [$type, $document]) }}">{{ __('ui.documents.print') }}</a>
    <a class="button" target="_blank" href="{{ route('documents.pdf', [$type, $document]) }}">PDF</a>
@endif
@if($type !== 'quotation' && $document->payment_status !== 'paid')
    @if(config('inventory.accounting_enabled') && $currentUser?->canDo('accounting', 'edit'))
        <a class="button payment-confirm" href="{{ route('accounting.index', ['document' => $document->id]) }}">
            {{ $type === 'sale' ? __('ui.documents.collect_sale_debt') : __('ui.documents.pay_purchase_debt') }}
        </a>
    @elseif($currentUser?->canDo($type, 'edit'))
        <form method="POST" action="{{ route('documents.payment', [$type, $document]) }}">
            @csrf
            @method('PATCH')
            <input type="hidden" name="payment_status" value="paid">
            <button type="submit" class="payment-confirm">{{ __('ui.documents.confirm_payment') }}</button>
        </form>
    @endif
@endif
@if($currentUser?->canDo($type, 'delete'))
    <form method="POST" action="{{ route('documents.destroy', [$type, $document]) }}" onsubmit="return confirm(@js(__('ui.documents.delete_confirm_short')))">
        @csrf
        @method('DELETE')
        <button type="submit" class="danger-button">{{ __('ui.actions.delete') }}</button>
    </form>
@endif
