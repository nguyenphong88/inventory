<a class="button" href="{{ route('documents.show', [$type, $document]) }}">Xem</a>
@if(auth()->user()->isAdmin())
    <a class="button" href="{{ route('documents.edit', [$type, $document]) }}">Sửa</a>
@endif
<a class="button" target="_blank" href="{{ route('documents.print', [$type, $document]) }}">In</a>
<a class="button" target="_blank" href="{{ route('documents.pdf', [$type, $document]) }}">PDF</a>
@if($type !== 'quotation' && $document->payment_status !== 'paid')
    @if(config('inventory.accounting_enabled') && auth()->user()->isAdmin())
        <a class="button payment-confirm" href="{{ route('accounting.index', ['document' => $document->id]) }}">{{ $type === 'sale' ? 'Thu công nợ' : 'Chi công nợ' }}</a>
    @else
        <form method="POST" action="{{ route('documents.payment', [$type, $document]) }}">
            @csrf
            @method('PATCH')
            <input type="hidden" name="payment_status" value="paid">
            <button class="payment-confirm">Xác nhận thanh toán</button>
        </form>
    @endif
@endif
@if(auth()->user()->isAdmin())
    <form method="POST" action="{{ route('documents.destroy', [$type, $document]) }}" onsubmit="return confirm('Xóa chứng từ này?')">
        @csrf
        @method('DELETE')
        <button class="danger-button">Xóa</button>
    </form>
@endif
