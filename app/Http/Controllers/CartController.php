<?php

namespace App\Http\Controllers;

use App\Models\Coupons;
use App\Models\Products;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function add_to_cart(Request $request)
    {
        $id = $request->input('product_id');
        $quantity = $request->input('quantity');

        $mode = $request->input('update_mode');

        $cart = $request->session()->get('cart', []);
       
        $found = false;

        foreach ($cart as &$item) {

            if ($item['product_id'] == $id) {

                if ($mode == 'add') {
                    $item['qty'] += $quantity;
                } else {
                    $item['qty'] = $quantity;
                }

                $found = true;
                break;
            }
        }


        if (!$found) {
            $cart[] = [
                'product_id' => $id,
                'qty' => $quantity
            ];
        }

        $request->session()->put('cart', $cart);

        return $this->cart_response($request);
    }


    public function index(Request $request)
    {

        $cart = $request->session()->get('cart') ?? [];
        $cart_products = [];

        foreach ($cart as $item) {

            $product = Products::getProductById($item['product_id']);

            if ($product) {
                $product->qty = $item['qty'];  // attach session qty
                $cart_products[] = $product;  // push to final array
            }
        }

        $product = $cart_products;

        $applied_coupon = $request->session()->get('applied_coupon');

        $coupon = null;
        if (!empty($applied_coupon)) {
            $coupon = Coupons::getCouponById($applied_coupon['coupon_id']);
        }
        $subtotal=0;
        foreach($product as $item){
            $subtotal += $item->qty * $item->price;
        }
        $discount=0;
        $coupon_code=null;
        $discount_type=null;
        $discount_value=null;
        if(!empty($coupon)){
            $discount = calculate_discount($subtotal, $coupon);
            $coupon_code=$coupon->code;
            $discount_type=$coupon->discount_type;
            $discount_value=$coupon->discount_value;
        }
        $grand_total =$subtotal - $discount;
        return view('frontend.cart', compact(
            'product',
            'coupon_code',
            'subtotal',
            'discount',
            'grand_total',
            'discount_type',
            'discount_value',
            'applied_coupon'
        ));
    }


    public function remove_item(Request $request)
    {
        $product_id = $request->input('product_id');

        $cart = session()->get('cart', []);
        $itemRemoved = false;

        foreach ($cart as $key => $item) {
            if ($item['product_id'] == $product_id) {
                unset($cart[$key]);
                $itemRemoved = true;
                break;
            }
        }

        if (!$itemRemoved) {
            return response()->json([
                'status' => 'error',
                'message' => 'Item not found in cart'
            ]);
        }

        $cart = array_values($cart);

        if (count($cart) > 0) {
            session()->put('cart', $cart);
        } else {
            session()->forget('cart');
            session()->forget('applied_coupon'); // 🔥 VERY IMPORTANT
        }

        return $this->cart_response($request);
    }


    public function apply_coupon(Request $request)
    {
        $cart = $request->session()->get('cart', []);

        if (empty($cart)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Cart Empty'
            ]);
        }

        $coupon_code = $request->input('code');
        $subtotal = 0;

        foreach ($cart as $item) {
            $product = Products::getProductById($item['product_id']);
            if ($product) {
                $subtotal += $product->price * $item['qty'];
            }
        }

        $coupon = Coupons::getCouponByCode($coupon_code);

        if (!$coupon) {
            session()->forget('applied_coupon');
            return $this->cart_response($request);
        }

        if (strtotime($coupon->expiry_date) < time()) {
            session()->forget('applied_coupon');

            return response()->json([
                "status" => "couponError",
                "message" => "Coupon Expired"
            ]);
        }

        $request->session()->put('applied_coupon', [
            'coupon_id' => $coupon->id
        ]);

        return $this->cart_response($request);
    }



    public function cart_response($request)
    {

        // Read cart session
        $cart = session()->get('cart');
        $cart_count = is_array($cart) ? count($cart) : 0;

        if ($cart_count === 0) {
            return response()->json([
                "status" => "error",
                "cart_items" => 0,
                "message" => "Cart is empty"
            ]);
        }

        // Get IDs
        $cart_keys = array_column($cart, 'product_id');

        //Fetch products
        $db_products = Products::getProductByIds($cart_keys);

        //  Maintain order
        $ordered_products = [];
        foreach ($cart_keys as $pid) {
            foreach ($db_products as $p) {
                if ($p->product_id == $pid) {
                    $ordered_products[] = $p;
                    break;
                }
            }
        }

        // Build cart products
        $products = [];
        $subtotal = 0;

        foreach ($ordered_products as $p) {
            $qty = 0;
            foreach ($cart as $item) {
                if ($item['product_id'] == $p->product_id) {
                    $qty = $item['qty'];
                    break;
                }
            }

            if ($qty === 0) continue;

            $itemSubtotal = $p->price * $qty;

            $products[] = [
                "product_id" => $p->product_id,
                "name" => $p->product_name,
                "quantity" => $qty,
                "price" => $p->price,
                "subtotal" => $itemSubtotal,
                "image" => $p->image_name,
                "alt_text" => $p->alt_text,
                "unit" => $p->short_name,
            ];

            $subtotal += $itemSubtotal;
        }

        // Coupons
        $discount = 0;
        $coupon_applied = false;
        $coupon_data = null;
        $session_coupon = session()->get('applied_coupon');


        if (!empty($session_coupon)) {
            $coupon = Coupons::getCouponById($session_coupon['coupon_id']);

            $discount = calculate_discount($subtotal, $coupon);

            $coupon_applied = true;

            $coupon_data = [
                "code" => $coupon->code,
                "type" => $coupon->discount_type,
                "discount_value" => $coupon->discount_value,
                "discount" => $discount
            ];
        }


        // coupon exist and also new coupon comes
        $input_coupon   = $request->input("code");
        if ($input_coupon) {

            $coupon = Coupons::getCouponByCode($input_coupon);

            if (!$coupon) {
                session()->forget('applied_coupon');
                $discount = 0;
                $coupon_applied = false;

                $coupon_data = [
                    "code" => '',
                    "type" => '',
                    "discount_value" => '',
                    "discount" => ''
                ];
            } else {

                if (strtotime($coupon->expiry_date) < time()) {
                    session()->forget('applied_coupon');

                    $discount = 0;
                    $total = $subtotal;

                    return response()->json([
                        "status" => "couponError",
                        "message" => "Coupon Expired",
                        "subtotal" => $subtotal,
                        "discount" => 0,
                        "total" => $total,
                        "coupon_applied" => false,
                        "coupon" => null,
                        "cart_items" => $cart_count,
                        "products" => $products
                    ]);
                }

                // New discount calculate with updated subtotal
                $discount = calculate_discount($subtotal, $coupon);

                $coupon_applied = true;

                $request->session()->put('applied_coupon', [
                    'coupon_id' => $coupon->id
                ]);

                $coupon_data = [
                    "code" => $coupon->code,
                    "type" => $coupon->discount_type,
                    "discount_value" => $coupon->discount_value,
                    "discount" => $discount
                ];
            }
        }

        //  Final Total

        $total = $subtotal - $discount;

        //Final JSON Response
        return response()->json([
            "status" => "success",
            "subtotal" => $subtotal,
            "discount" => $discount,
            "total" => $total,
            "coupon_applied" => $coupon_applied,
            "coupon" => $coupon_data,
            "cart_items" => $cart_count,
            "products" => $products
        ]);
    }
}
