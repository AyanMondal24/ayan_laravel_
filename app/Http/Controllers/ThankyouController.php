<?php

namespace App\Http\Controllers;

use App\Services\InvoicePdfService;
use App\Services\EmailService;
use App\Models\Orders;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Stripe\Stripe;
use Stripe\PaymentIntent;

class ThankyouController extends Controller
{
    public function index(Request $request, $order)
    {
        try {
            $order_id = Crypt::decryptString(urldecode($order));
        } catch (\Exception $e) {
            return redirect()->route('home');
        }

        if (session('thankyou_order_id') != $order_id) {
            return redirect()->route('shop');
        }

        session()->forget('thankyou_order_id');

        $order = Orders::getOrderSummary($order_id);
        if (!$order) {
            return redirect()->route('home');
        }
        $download_btn = '';
        $order_details = Orders::getOrderItems($order_id);

        $enc_order_id = urlencode(Crypt::encryptString((string) $order_id));

        $discount = 0;
        if ($order->payment_method === 'Cash On Delivery') {
            $subtotal = 0;
            foreach ($order_details as $order_detail) {
                $subtotal += $order_detail->price * $order_detail->quantity;
            }
            $coupon = (object)[
                'discount_type'  => $order->discount_type,
                'discount_value' => $order->discount_value
            ];
            $discount = calculate_discount($subtotal, $coupon);

            $pdfPath = InvoicePdfService::generateInvoicePdf($order, $order_details, $discount);

            $invoice_html = view('frontend.invoice_view', compact('order', 'order_details', 'discount'))->render();


            $downloadUrl = route('invoice', ['order' => $enc_order_id, 'action' => 'download']);

            $download_btn = '<a href="' . $downloadUrl . '" target="_blank" style=" display:inline-block;padding:14px 24px;background-color:#000000;color:#ffffff;font-size:14px;font-weight:bold;text-decoration:none;border-radius:6px;border:1px solid #000000;font-family:Arial, Helvetica, sans-serif;">Download Invoice</a>';

            $emailHtml = "
                    <h2>Thank you for your order!</h2>
                    <p><b>Order No:</b> {$order->order_number}</p>
                    <p>Please find your invoice attached.</p>
                    {$download_btn}
                    {$invoice_html}
                    ";
            $mailSent = EmailService::sendEmail(
                $order->b_email,
                'Invoice - ' . $order->order_number,
                $emailHtml,
                $pdfPath
            );
            if (!$mailSent) {
                Log::error('Invoice email failed for Order: ' . $order->order_number);
            }
        }


        // return view('frontend.thank_you',compact('order','order_details','discount','enc_order_id'));
        return response()
            ->view('frontend.thank_you', compact('order', 'order_details', 'discount', 'enc_order_id'))
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache');
    }


    public function verifyIntent(Request $request)
    {
        $enc_order_id = $request->input('order_id');
        try {
            $order_id = Crypt::decryptString(urldecode($enc_order_id));
        } catch (\Exception $e) {
            return redirect()->route('home');
        }

        // Get PaymentIntent ID and client secret from URL
        $payment_intent_id = $request->input('payment_intent');
        // $client_secret = $request->input('payment_intent_client_secret');
        $redirect_status   = $request->input('redirect_status');

        if (!$payment_intent_id) {
            abort(400, 'Invalid PaymentIntent');
        }

        // Initialize Stripe
        Stripe::setApiKey(config('stripe.secret'));

        try {
            // Retrieve PaymentIntent from Stripe
            $intent = PaymentIntent::retrieve($payment_intent_id);

            // Verify client secret matches (security check)
            if ($redirect_status !== 'succeeded') {
                abort(400, "Payment not completed. Status: " . $redirect_status);
            }

            $status = $intent->status;
            $charge_id = $intent->latest_charge;

            // Check if payment is already processed in DB
            $existingOrderId  = Orders::isPaymentProcessed($payment_intent_id);
            if (!empty($existingOrderId)) {
                $order_enc_id = urlencode(Crypt::encryptString((string) $existingOrderId));
                // Redirect to already paid page (avoid re-processing)
                return redirect()->route('thankyou.alreadypaid', $order_enc_id);
            }

            // Handle based on status
            if ($status === 'succeeded') {

                // Mark as success (idempotent)
                $order_id = Orders::markPaymentSuccess($payment_intent_id, $charge_id);

                $order = Orders::getOrderSummary($order_id);
                $order_details = Orders::getOrderItems($order_id);

                // Calculate discount (same logic as PDF controller)
                $subtotal = 0;

                foreach ($order_details as $od) {
                    $subtotal += $od->price * $od->quantity;
                }

                $coupon = (object)[
                    'discount_type'  => $order->discount_type,
                    'discount_value' => $order->discount_value
                ];

                $discount = calculate_discount($subtotal, $coupon);

                // Generate PDF
                $pdfPath = InvoicePdfService::generateInvoicePdf($order, $order_details, $discount);

                $invoice_html = view('frontend.invoice_view', compact('discount', 'order', 'order_details'))->render();

                $downloadUrl = route('invoice', ['order' => $enc_order_id, 'action' => 'download']);

                $download_btn = '<a href="' . $downloadUrl . '" target="_blank" style=" display:inline-block;padding:14px 24px;background-color:#000000;color:#ffffff;font-size:14px;font-weight:bold;text-decoration:none;border-radius:6px;border:1px solid #000000;font-family:Arial, Helvetica, sans-serif;">Download Invoice</a>';

                $emailHtml = "
                    <h2>Thank you for your order!</h2>
                    <p><b>Order No:</b> {$order->order_number}</p>
                    <p>Please find your invoice attached.</p>
                    {$download_btn}
                    {$invoice_html}
                    ";

                // Send email
                $mailSent = EmailService::sendEmail(
                    $order->b_email,
                    'Invoice - ' . $order->order_number,
                    $emailHtml,
                    $pdfPath
                );
                if (!$mailSent) {
                    Log::error('Invoice email failed for Order: ' . $order->order_number);
                }
                session()->put('thankyou_order_id', $order_id);

                session()->forget('applied_coupon');

                session()->forget('cart');


                // Redirect to thank you (secure encoding)
                return redirect()->route('thankyou', urlencode(Crypt::encryptString((string)$order_id)));
                
            } elseif ($status === 'processing') {
                // Payment is still processing
                return view('frontend.payment_processing', compact('enc_order_id'));
            } else {
                // Failed or requires action
                abort(400, "Payment not successful. Status: " . $status);
            }
        } catch (\Stripe\Exception\ApiErrorException $e) {
            // Log the error for debugging
            Log::error('Stripe API Error: ' . $e->getMessage());
            abort(400, "Stripe API Error: " . $e->getMessage());
        }
    }

    public function already_paid($order)
    {
        // $order = encrypted or encoded order id
        return view('frontend.already_paid', compact('order_enc_id'));
    }
}
