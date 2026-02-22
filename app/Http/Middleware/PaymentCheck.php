<?php

namespace App\Http\Middleware;

use App\Models\Orders;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Crypt;

class PaymentCheck
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next)
    {
        $enc_id = $request->route('order') ?? $request->input('order_id');
        if (!$enc_id) {
            return redirect()->route('home');
        }

        try {
            $orderId = Crypt::decryptString($enc_id);
        } catch (\Throwable $e) {
            return redirect()->route('home');
        }

        $order = Orders::getOrderSummary($orderId);

        if (!$order) {
            return redirect()->route('home');
        }

        if ($order->payment_status === 'paid') {
            return redirect()->route('shop');
        }

        $request->attributes->set('order_id', $orderId);
        $request->attributes->set('order', $order);


        return $next($request);
    }
}
