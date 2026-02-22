<?php

namespace App\Services;

use Mpdf\Mpdf;
use Illuminate\Support\Facades\File;

class InvoicePdfService
{
    public static function generateInvoicePdf($order, $order_details, $discount)
    {
        // Render Blade view to HTML
        $html = view('frontend.invoice_view', compact(
            'order',
            'order_details',
            'discount'
        ))->render();

        // Directory: storage/app/public/invoices
        $dir = storage_path('app/public/invoices');

        if (!File::exists($dir)) {
            File::makeDirectory($dir, 0755, true);
        }

        $pdfPath = $dir . '/invoice-' . $order->order_number . '.pdf';

        $mpdf = new Mpdf([
            'tempDir'      => storage_path('app/mpdf'),
            'mode'         => 'utf-8',
            'format'       => 'A4',
            'margin_top'    => 10,
            'margin_bottom' => 10,
            'margin_left'   => 10,
            'margin_right'  => 10,
        ]);

        $mpdf->WriteHTML($html);
        $mpdf->Output($pdfPath, 'F'); // Save file

        return $pdfPath;
    }
}
