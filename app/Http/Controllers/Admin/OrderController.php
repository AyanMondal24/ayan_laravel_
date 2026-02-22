<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Orders;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;

use function Ramsey\Uuid\v1;

class OrderController extends Controller
{

    public function index(Request $request)
    {
        $range = 1;
        $search = '';
        $filterBy = '';
        $filterValue = '';
        $sortOrder = '';
        $sortColumn = '';

        $pageno = (int) ($request->input('pageno') ?? 1);
        $search = $request->input('search') ?? '';
        $sortOrder = ($request->input('sortOrder') == 'desc') ? 'desc' : 'asc';

        $sortColumn = $request->input('sortColumn') ?? '';
        $filterBy = $request->input('filterBy') ?? '';
        $filterValue = $request->input('filterValue') ?? '';

        $orders = [];
        $pagination = '';

        $per_page = (int) $request->input('per_page');
        if ($per_page <= 0) {
            $per_page = 5; // safe default
        }

        $offset = ($pageno - 1) * $per_page;
        $total_item = Orders::countTotalOrder($search, $filterBy, $filterValue);

        $orders = Orders::getAllOrdersAdmin(
            $per_page,
            $offset,
            $search,
            $filterBy,
            $filterValue,
            $sortOrder,
            $sortColumn
        );


        $total_pages = ($per_page > 0) ? ceil($total_item / $per_page) : 1;

        // pagination
        $firstDisable = ($pageno == 1) ? 'disabled' : '';
        $firstPage = ($pageno == 1) ? 1 : 1;

        $pagination .= "<a href='javascript:void(0)' class='page-link $firstDisable' data-id='$firstPage'>First</a>";

        if ($pageno > 1) {
            $pagination .= "<a href='javascript:void(0)' class='' data-id='" . ($pageno - 1) . "'><i class='bi bi-chevron-left'></i> </a>";
        }
        // first 2 page
        for ($i = 1; $i <= min(2, $total_pages); $i++) {
            $active = ($pageno == $i) ? 'active' : '';
            $pagination .= "<a href='javascript:void(0)' class='" . $active . "'  data-id='" . $i . "'>" . $i . "</a>";
        }

        if ($pageno > 4) {
            $pagination .= "<span class='page-dots'>...</span>";
        }

        // middle page
        $start = max(3, $pageno - $range);
        $end   = min($total_pages - 2, $pageno + $range);

        for ($i = $start; $i <= $end; $i++) {
            if ($i <= 2 || $i > $total_pages - 2) continue;
            $active = ($pageno == $i) ? 'active' : '';
            $pagination .= "<a href='javascript:void(0)' class='" . $active . "'  data-id='" . $i . "'>" . $i . "</a>";
        }

        if ($pageno < $total_pages - 3) {
            $pagination .= "<span class='page-dots'>...</span>";
        }

        for ($i = max($total_pages - 1, 3); $i <= $total_pages; $i++) {
            $active = ($pageno == $i) ? 'active' : '';
            $pagination .= "<a href='javascript:void(0)' class='" . $active . "'  data-id='" . $i . "'>" . $i . "</a>";
        }


        if ($pageno < $total_pages) {
            $pagination .= "<a href='javascript:void(0)' class='' data-id='" . ($pageno + 1) . "'><i class='bi bi-chevron-right'></i> </a>";
        }

        $lastDisabled = ($pageno == $total_pages) ? 'disabled' : '';
        $lastPage = $total_pages;

        $pagination  .= "<a href='javascript:void(0)' class='page-link $lastDisabled' data-id='$lastPage'>Last</a>";

        foreach ($orders as &$order) {
            $order->enc_order_id = Crypt::encryptString((string)$order->order_id);
        }
        unset($order);

        if ($request->ajax()) {
            return response()->json([
                'orders' => $orders,
                'pagination' => $pagination,
                'offset' => $offset,
                'per_page' => $per_page,
                'total_item' => $total_item,
                'pageno' => $pageno,
                'sortOrder' => $sortOrder,
                'sortColumn' => $sortColumn,
            ]);
        }

        $data['orders'] = $orders;
        $data['offset'] = $offset;

        return view('admin.view_orders', $data);
    }
    public function getEntriesPerPage()
    {
        $total_item = Orders::countTotalOrder();
        return response()->json([
            'status' => 'success',
            'total' => $total_item
        ]);
    }
    public function set_select(Request $request)
    {
        $select = $request->input('select');

        if ($select == 'payment_status') {
            $data = [
                ['value' => 'paid', 'label' => 'Paid'],
                ['value' => 'pending', 'label' => 'Pending'],
                ['value' => 'cancel', 'label' => 'Cancel'],
            ];
        } elseif ($select == 'order_status') {
            $data = [
                ['value' => 'confirmed', 'label' => 'Confirmed'],
                ['value' => 'pending', 'label' => 'Pending'],
                ['value' => 'cancelled', 'label' => 'Cancelled'],
            ];
        }

        return response()->json(['selected' => $data]);
    }

    function view(Request $request, $enc_id)
    {
        $pageno = (int) $request->input('pageno', TRUE);
        $id = Crypt::decryptString($enc_id);

        $products = Orders::getOrderItems($id);
        // dd($id);
        $subtotal=0;
        $discount=0;
        $grandtotal=0;
        foreach ($products as $item) {
            $subtotal +=$item->total;
        }
        $order_details = Orders::getOrderSummary($id);

        $coupon = (object) [
            'discount_type'  => $order_details->discount_type,
            'discount_value' => $order_details->discount_value
        ];

        $discount = calculate_discount($subtotal, $coupon);

        $grandtotal= $subtotal - $discount;

        $order_enc_id = Crypt::encryptString((string) $order_details->id);

        return view('admin.order_single_view', compact('products','order_details','pageno','subtotal','discount','grandtotal', 'order_enc_id'));
    }

    public function confirm($enc_id)
    {
        try {
            $id = Crypt::decryptString($enc_id);
        } catch (\Exception $e) {
            abort(404, 'Invalid order ID');
        }

        Orders::where('id', $id)->update([
            'order_status' => 'confirmed'
        ]);

        return redirect()
            ->route('admin.order.view', ['enc_id' => $enc_id])
            ->with('success', 'Order confirmed successfully');
    }


    public function cancel($enc_id)
    {
        try {
            $id=Crypt::decryptString($enc_id);
        } catch (\Throwable $th) {
            abort(404,'Invalid order ID');
        }
        Orders::where('id', $id)->update([
            'order_status' => 'cancelled'
        ]);

        return redirect()
            ->route('admin.order.view',['enc_id'=>$enc_id])
            ->with('success', 'Order cancelled successfully');
    }
}
