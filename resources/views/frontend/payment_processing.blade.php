@extends('frontend.layouts.app')
@section('title')
Payment Processing
@endsection
@section('content')

<div class="container ">
    <h2 id="statusText" class="text-center">⏳ Payment Processing</h2>
    <p class="text-center">Please wait a moment...</p>
</div>
@endsection
@push('scripts')

<script>
    const orderEncId = @js($order_enc_id);
    let interval = setInterval(() => {

        fetch(`{{ route('payment.check', ':order') }}`.replace(':order', orderEncId))
            .then(res => res.json())
            .then(data => {
                if (data.payment_status === 'paid') {
                    document.getElementById('statusText').innerHTML = "✅ Payment Successful";
                    clearInterval(interval);

                    // Redirect after success
                    setTimeout(() => {
                        window.location.href = `{{route('thankyou' ,':order')}}`.replace(':order', orderEncId);
                    }, 1500);
                }
            })
            .catch(err => {
                console.error('Payment check failed', err);
            });
    }, 3000); // every 3 seconds
</script>

@endpush
