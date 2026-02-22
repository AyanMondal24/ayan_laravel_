<?php

namespace App\Http\Controllers;

use App\Models\Orders;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Mpdf\Mpdf;

class PdfController extends Controller
{

    public function index(Request $request,$order)
    {

        $order_id =Crypt::decryptString(urldecode($order));

        $order = Orders::getOrderSummary($order_id);
        $order_details = Orders::getOrderItems($order_id);

        $subtotal = 0;
        foreach ($order_details as $od) {
            $subtotal += $od->price * $od->quantity;
        }

        $coupon = (object) [
            'discount_type'  => $order->discount_type,
            'discount_value' => $order->discount_value
        ];

        $discount = calculate_discount($subtotal, $coupon);

        $html = view('frontend.invoice_view', compact('order','order_details','discount'))->render();

        $mpdf = new Mpdf([
            'tempDir' => storage_path('app/mpdf'),
            'mode' => 'utf-8',
            'format' => 'A4',
            'margin_top' => 10,
            'margin_bottom' => 10,
            'margin_left' => 10,
            'margin_right' => 10
        ]);

        $mpdf->WriteHTML($html);

        return response($mpdf->Output('', 'S'))
            ->header('Content-Type', 'application/pdf')
            ->header(
                'Content-Disposition',
                $request->query('action') === 'download'
                    ? 'attachment; filename="invoice-' . $order->order_number . '.pdf"'
                    : 'inline; filename="invoice-' . $order->order_number . '.pdf"'
            );
    }
}
