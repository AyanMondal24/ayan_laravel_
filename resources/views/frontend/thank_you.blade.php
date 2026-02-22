@extends('frontend.layouts.app')

@section('title')
Thank You
@endsection

@section('content')
<div class="thank-you-container">

    @if(!empty($order))

    <div class="box">
        <h1>Thank You!</h1>

        <p>Your order id is {{ $order->order_number }}</p>

        @if(!empty($order->payment_method) && $order->payment_method !== 'Cash On Delivery')
        <p>Your transaction id is {{ $order->transaction_id }}</p>
        <p>Your order has been placed successfully.</p>
        @endif

        <a href="{{ route('invoice', ['order' => $enc_order_id]) }}"
            class="btn btn-warning text-light d-block">
            Download Invoice
        </a>

        <a href="{{ route('shop') }}" class="text-underline">
            Shop More
        </a>
    </div>

    @else
    <div class="box">No order found</div>
    @endif

</div>
@endsection

@push('scripts')
<script>
    // Replace current history state
    window.history.replaceState(null, null, "{{ route('shop') }}");

    // Handle back/forward navigation
    window.addEventListener("popstate", function() {
        window.location.href = "{{ route('shop') }}";
    });
</script>

@endpush
