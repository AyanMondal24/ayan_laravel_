<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class Orders extends Model
{
    protected $table = 'orders';
    protected $fillable = ['user_id', 'order_number', 'coupon_id', 'coupon_discount', 'total_amount', 'final_amount', 'payment_method', 'payment_intent_id', 'payment_status', 'paid_at', 'transaction_id', 'order_status', 'b_fname', 'b_lname', 'b_address', 'b_state', 'b_city', 'b_country', 'b_pin', 'b_landmark', 'b_phone', 'b_email', 'is_shipping_same', 's_fname', 's_lname', 's_address', 's_state', 's_city', 's_country', 's_pin', 's_landmark', 's_phone', 's_email'];

    public static function createOrder(array $data)
    {
        $order = static::create($data);
        return $order->id;
    }

    public static function getPaymentMethod($order_id)
    {
        return static::where('id', $order_id)
            ->value('payment_method');
    }
    public static function getOrderSummary($order_id)
    {
        return DB::table('orders as o')
            ->leftJoin('coupons as c', 'c.id', '=', 'o.coupon_id')
            ->select(
                'o.*',
                'c.code as coupon_code',
                'c.discount_type',
                'c.discount_value',
                DB::raw('(
            SELECT SUM(quantity * price)
            FROM order_details
            WHERE order_id = o.id
        ) as listing_price')
            )
            ->where('o.id', $order_id)
            ->first();
    }

    public static function getOrderItems($order_id)
    {
        return DB::table('order_details as od')
            ->select(
                'od.quantity',
                'od.total'
            )
            ->addSelect('p.id AS product_id', 'p.name AS product_name', 'p.price', 'p.slug')
            ->addSelect('pi.image_name', 'pi.alt_text')
            ->addSelect('c.category_slug', 'c.name as category_name')
            ->addSelect('u.short_name as unit_name')

            ->leftJoin('products as p', 'p.id', '=', 'od.product_id')
            ->leftJoin('product_images as pi', function ($join) {
                $join->on('pi.product_id', '=', 'p.id')
                    ->where('pi.is_featured', 0);
            })
            ->leftJoin('categories as c', 'c.id', '=', 'p.category_id')
            ->leftJoin('product_units as u', 'u.id', '=', 'p.unit_id')

            ->where('od.order_id', $order_id)

            ->get();
    }

    public static function updatePaymentIntent($order_id, $intent_id)
    {
        if (!$order_id || !$intent_id) {
            return false;
        }

        return self::where('id', $order_id)
            ->update(['payment_intent_id' => $intent_id]);
    }

    public static function isPaymentProcessed($payment_intent_id)
    {
        $row = DB::table('orders')
            ->select('id')
            ->where('payment_intent_id', $payment_intent_id)
            ->where('payment_status', 'paid')
            ->limit(1)
            ->first();

        // If found → return order_id
        if ($row) {
            return $row->id;
        }

        // If not found → return false
        return false;
    }

    public static function markPaymentSuccess(string $payment_intent_id, string $charge_id): ?int
    {
        return DB::transaction(function () use ($payment_intent_id, $charge_id) {

            $existing = DB::table('orders')
                ->where('payment_intent_id', $payment_intent_id)
                ->whereIn('payment_status', ['paid', 'confirmed'])
                ->lockForUpdate()
                ->first();

            if ($existing) {
                return $existing->id;
            }

            DB::table('orders')
                ->where('payment_intent_id', $payment_intent_id)
                ->update([
                    'payment_status' => 'paid',
                    'order_status'   => 'confirmed',
                    'transaction_id' => $charge_id,
                    'paid_at'        => Carbon::now(),
                ]);

            return DB::table('orders')
                ->where('payment_intent_id', $payment_intent_id)
                ->value('id');
        });
    }

    public static function getOrders($user_id)
    {
        return DB::table('order_details as ord')
            ->selectRaw('
            o.id AS order_id,

            GROUP_CONCAT(p.name SEPARATOR ", ") AS product_names,
            SUM(ord.quantity * ord.price) AS subtotal,

            CASE
                WHEN c.id IS NULL THEN SUM(ord.quantity * ord.price)

                WHEN c.discount_type = "percentage"
                    THEN SUM(ord.quantity * ord.price)
                         - (SUM(ord.quantity * ord.price) * c.discount_value / 100)

                ELSE
                    SUM(ord.quantity * ord.price) - c.discount_value
            END AS final_amount,

            o.order_status,
            o.payment_method,
            o.order_number,
            o.payment_status,
            o.created_at,

            c.code,
            c.discount_type,
            c.discount_value
        ')
            ->join('orders as o', 'o.id', '=', 'ord.order_id')
            ->leftJoin('coupons as c', 'c.id', '=', 'o.coupon_id')
            ->join('products as p', 'p.id', '=', 'ord.product_id')
            ->where('o.user_id', $user_id)
            ->where('o.order_status', '!=', 'canceled')
            ->groupBy('o.id')
            ->orderByDesc('o.created_at')
            ->get();
    }

    public static  function getAdminHomeOrders()
    {
        return DB::table('order_details as od')
            ->select(
                "o.id AS order_id",
                "o.order_number",
                "o.order_status",
                DB::raw("GROUP_CONCAT(p.name SEPARATOR ', ') AS products")
            )
            ->leftJoin('orders as o', 'o.id', '=', 'od.order_id')
            ->leftJoin('products as p', 'p.id', '=', 'od.product_id')
            ->groupBy('o.id', 'o.order_number', 'o.order_status')

            // ORDER BY latest orders first
            ->orderBy('o.id', 'DESC')

            ->limit(6)
            ->get();
    }

    public static function countTotalOrder($search = null, $filterBy = null, $filterValue = null)
    {
        $query = DB::table('orders as o')
            ->leftJoin('order_details as od', 'od.order_id', '=', 'o.id')
            ->select(DB::raw('COUNT(DISTINCT o.id) as total_rows'));

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('o.order_number', 'LIKE', "%{$search}%")
                    ->orWhere('o.b_fname', 'LIKE', "%{$search}%")
                    ->orWhere('o.b_lname', 'LIKE', "%{$search}%")
                    ->orWhere('o.payment_method', 'LIKE', "%{$search}%")
                    ->orWhere('o.payment_status', 'LIKE', "%{$search}%")
                    ->orWhere('o.order_status', 'LIKE', "%{$search}%")
                    ->orWhere('o.created_at', 'LIKE', "%{$search}%");
            });
        }

        if (!empty($filterBy) && !empty($filterValue)) {

            // Skip if filter value is a sort direction
            if (!in_array(strtoupper($filterValue), ['ASC', 'DESC'])) {
                $query->where("o.$filterBy", $filterValue);
            }
        }

        return (int) $query->value('total_rows');
    }

    public static function getAllOrdersAdmin(
        $limit,
        $offset,
        $search = null,
        $filterBy = null,
        $filterValue = null,
        $sortOrder = null,
        $sortColumn = null
    ) {
        $query = DB::table('orders as o')
            ->select(
                'o.id AS order_id',
                'o.order_number',
                DB::raw("CONCAT(o.b_fname, ' ', o.b_lname) AS customer_name"),
                DB::raw("SUM(od.quantity) AS total_items"),
                'o.total_amount',
                'o.coupon_discount',
                'o.final_amount',
                'o.payment_method',
                'o.payment_status',
                'o.order_status',
                'o.created_at'
            )
            ->leftJoin('users as u', 'u.id', '=', 'o.user_id')
            ->leftJoin('order_details as od', 'od.order_id', '=', 'o.id')
            ->groupBy('o.id');

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('o.order_number', 'like', "%{$search}%")
                    ->orWhere('o.b_fname', 'like', "%{$search}%")
                    ->orWhere('o.b_lname', 'like', "%{$search}%")
                    ->orWhere('o.payment_method', 'like', "%{$search}%")
                    ->orWhere('o.payment_status', 'like', "%{$search}%")
                    ->orWhere('o.order_status', 'like', "%{$search}%")
                    ->orWhere('o.created_at', 'like', "%{$search}%");
            });
        }
        if (!empty($sortColumn) && !empty($sortOrder) && in_array($sortOrder, ['asc', 'desc'])) {

            switch ($sortColumn) {
                case 'customer':
                    $query->orderBy('o.b_fname', $sortOrder)
                        ->orderBy('o.b_lname', $sortOrder);
                    break;

                case 'total_item':
                    $query->orderByRaw("total_items {$sortOrder}");
                    break;

                case 'order_date':
                case 'created_at':
                    $query->orderBy('o.created_at', $sortOrder);
                    break;

                case 'total_amount':
                    $query->orderBy('o.total_amount', $sortOrder);
                    break;

                case 'final_amount':
                    $query->orderBy('o.final_amount', $sortOrder);
                    break;

                case 'id':
                    $query->orderBy('o.id', $sortOrder);
                    break;
            }
        } else {
            $query->orderBy('o.id', 'desc');
        }
        if (!empty($filterBy) && !empty($filterValue)) {
            $query->where('o.' . $filterBy, $filterValue);
        }
        return $query
            ->limit((int) $limit)
            ->offset((int) $offset)
            ->get();
    }


}
