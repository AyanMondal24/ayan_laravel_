<?php

namespace App\Http\Controllers;

use App\Models\Orders;
use App\Models\Products;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Stripe\Stripe;
use Stripe\PaymentIntent;

// app / Http / Middleware / ContentSecurityPolicy . php

class PaymentController extends Controller
{

    function index(Request $request)
    {
        $order    = $request->attributes->get('order');
        $order_id = $request->attributes->get('order_id');


        $order_details = Orders::getOrderItems($order_id);
        $enc_order_id = Crypt::encryptString((string) $order_id);

        $subtotal = 0;
        foreach ($order_details as $od) {
            $subtotal += $od->price * $od->quantity;
        }

        $coupon = (object)[
            'discount_type'  => $order->discount_type,
            'discount_value' => $order->discount_value,
        ];

        $discount = calculate_discount($subtotal, $coupon);
        $grand_total = $subtotal - $discount;

        return view('frontend.payment', compact(
            'order',
            'order_details',
            'enc_order_id',
            'subtotal',
            'discount',
            'grand_total'
        ));
    }

    function get_intent(Request $request)
    {
        Stripe::setApiKey(config('stripe.secret'));

        $order    = $request->attributes->get('order');
        $order_id = $request->attributes->get('order_id');


        $order_details = Orders::getOrderItems($order_id);
        $subtotal = 0;

        foreach ($order_details as $od) {
            $subtotal += $od->price * $od->quantity;
        }

        $coupon = (object)[
            'discount_type'  => $order->discount_type,
            'discount_value' => $order->discount_value
        ];

        $discount = calculate_discount($subtotal, $coupon);
        $amount = (int) round(($subtotal - $discount) * 100);

        if (!empty($order->payment_intent_id)) {
            $intent = PaymentIntent::retrieve($order->payment_intent_id);

            if (!in_array($intent->status, ['succeeded', 'canceled']) && $intent->amount === $amount) {
                return response()->json([
                    'clientSecret' => $intent->client_secret
                ]);
            }
        }

        $intent = PaymentIntent::create([
            'amount'   => $amount,
            'currency' => 'inr',
            'automatic_payment_methods' => ['enabled' => true],
            'metadata' => [
                'order_id' => $order_id
            ]
        ]);

        Orders::updatePaymentIntent($order_id, $intent->id);

        return response()->json([
            'clientSecret' => $intent->client_secret
        ]);
    }

    public function check($orderEncId)
    {
        $orderId = Crypt::decryptString(urldecode($orderEncId));

        $status = DB::table('orders')
            ->where('id', $orderId)
            ->value('payment_status');

        return response()->json([
            'payment_status' => $status
        ]);
    }
}
