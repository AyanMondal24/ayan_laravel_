<?php

namespace App\Http\Controllers;

use App\Models\Address;
use App\Models\Coupons;
use App\Models\Order_details;
use App\Models\Orders;
use App\Models\Products;
use App\Models\Users;
use Illuminate\Http\Request;
use Livewire\Attributes\Validate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Crypt;

class CheckoutController extends Controller
{
    function store_address(Request $request)
    {
        if (empty(session('cart'))) {
            return response()->json([
                'status' => 'error',
                'message' => 'Cart is empty'
            ]);
        }

        $rules = [
            'b_fname' => 'required|string',
            'b_lname' => 'required|string',
            'b_address' => 'required|min:10',
            'b_city' => 'required|string',
            'b_country' => 'required|string',
            'b_pin' => 'required|digits:6',
            'b_phone' => 'required|digits:10',
            'b_email' => 'required|email',
        ];

        if ($request->input('is_shipping') == "shipped") {
            // Shipping section checked
            $rules = array_merge($rules, [
                's_fname'   => 'required|string',
                's_lname'   => 'required|string',
                's_address' => 'required|min:10',
                's_city'    => 'required',
                's_country' => 'required',
                's_pin'     => 'required|digits:6',
                's_phone'   => 'required|digits:10',
                's_email'   => 'required|email',
            ]);
        }
        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            $errors = [];
            foreach ($validator->errors()->toArray() as $field => $messages) {
                $errors[$field] = $messages[0];
            }
            return response()->json([
                'status' => 'validation_error',
                'errors' => $errors
            ]);
        }


        if ($request->input('is_shipping') === 'shipped') {
            $shipping = 0;
        } else {
            $shipping = 1;
        }


        if (empty($request->session()->get('email'))) {
            $guest = 1;

            $bill_email = $request->input('b_email');
            // check email exist or not in user table
            $check_user = Users::getUserByEmailForGuest($bill_email);
            if ($check_user) {
                $user_id = $check_user->id;

                Users::where('id', $user_id)->update([
                    "is_guest" => $guest,
                    "fname" => $request->input('b_fname'),
                    "lname" => $request->input('b_lname'),
                    // "email" => $this->input->post('b_email'),
                    "mobile" => $request->input('b_phone'),
                    "password" => '',
                ]);
            } else {
                $data = [
                    "is_guest" => $guest,
                    "fname" => $request->input('b_fname'),
                    "lname" => $request->input('b_lname'),
                    "email" => $request->input('b_email'),
                    "mobile" => $request->input('b_phone'),
                    "password" => ''
                ];
                $user_id = Users::addUser($data);
                $user_id = $user_id;
            }
        } else {
            $guest = 0;
            $user_id = session()->has('user_id')
                ? session()->get('user_id')
                : 0;
        }
        $data = [
            "user_id" => $user_id,
            "b_fname" => $request->input('b_fname'),
            "b_lname" => $request->input('b_lname'),
            "b_address" => $request->input('b_address'),
            "b_city" => $request->input('b_city'),
            "b_country" => $request->input('b_country'),
            "b_state" => $request->input('b_state'),
            "b_landmark" => $request->input('b_landmark'),
            "b_pin" => $request->input('b_pin'),
            "b_phone" => $request->input('b_phone'),
            "b_email" => $request->input('b_email'),
            "is_shipping_same" => $shipping,
        ];

        if ($shipping == 0) {
            $data["s_fname"]  = $request->input('s_fname');
            $data["s_lname"]  = $request->input('s_lname');
            $data["s_address"] = $request->input('s_address');
            $data["s_city"]   = $request->input('s_city');
            $data["s_country"] = $request->input('s_country');
            $data["s_state"] = $request->input('s_state');
            $data["s_landmark"] = $request->input('s_landmark');
            $data["s_pin"]    = $request->input('s_pin');
            $data["s_phone"]  = $request->input('s_phone');
            $data["s_email"]  = $request->input('s_email');
        } else {
            $data["s_fname"]  = '';
            $data["s_lname"]  = '';
            $data["s_address"] =  '';
            $data["s_city"]   = '';
            $data["s_country"] = '';
            $data["s_state"] = '';
            $data["s_landmark"] = '';
            $data["s_pin"]    = '';
            $data["s_phone"]  = '';
            $data["s_email"]  = '';
        }

        // check guest or user
        if (empty($request->session()->get('email'))) {
            $existing_address = Address::getAddressByUserIdcheck($user_id);
            if ($existing_address) {
                $address_id = $existing_address->id;
            }
        } else {
            $address_id = $request->input("address_id");
        }
        // $check_user = $this->user_model->getUserByEmail();

        $address = false;
        $order = false;
        $order_details_check = true;
        // new user
        if (empty($address_id)) {

            $address_id = Address::addAddress($data);
            if ($address_id) {
                $address = true;
            } else {
                $address = false;
                return response()->json([
                    "status" => "error",
                    "message" => "Data Cannot Saved."
                ]);
            }
        } else {
            // old user
            // echo $data['updated_at'];
            if (Address::updateAddress($data, $address_id)) {
                $address = true;
            } else {
                $address = false;
                return response()->json([
                    "status" => "error",
                    "message" => "Data Cannot Updated."
                ]);
            }
        }

        // --------------------------- ORDER TABLE ----------------------
        // getting product price
        $cart = $request->session()->get('cart') ?? [];
        $subtotal = 0;
        foreach ($cart as $item) {
            $product = Products::getProductById($item['product_id']);
            $subtotal += $item['qty'] * $product->price;
        }
        // getting coupons data
        $applied_coupon = $request->session()->get('applied_coupon');

        $coupon = null;
        if (!empty($applied_coupon)) {
            $coupon = Coupons::getCouponById($applied_coupon['coupon_id']);

            $data['coupon_id'] = $coupon->id;
            // $order_data['coupon_code '] = $coupon->code;
            $discount = calculate_discount($subtotal, $coupon);
            $data['coupon_discount'] = $discount;
            $data['final_amount'] = $subtotal - $discount;
        } else {
            $data['final_amount'] = $subtotal;
        }
        $data['total_amount'] = $subtotal;

        $data['payment_method'] = $request->input('payment');

        // insert order data
        $order_id = Orders::createOrder($data);

        if ($order_id) {
            // $order_id = Crypt::decryptString(urldecode($enc_order_id));
            $enc_order_id = urlencode(Crypt::encryptString((string) $order_id));
            $order = true;

            $order_number = 'ORD-' . str_pad($order_id, 10, '0', STR_PAD_LEFT);

            // update order number
            $updateOrder =  Orders::where('id', $order_id)->update(['order_number' => $order_number]);
            if ($updateOrder) {
                $order = true;
            }
        }


        // order details
        $cart = $request->session()->get('cart') ?? [];

        foreach ($cart as $item) {
            // Get product data
            $product = Products::getProductById($item['product_id']);

            $order_details = [
                'order_id'   => $order_id,
                'product_id' => $item['product_id'],
                'quantity'   => $item['qty'],
                'price'      => $product->price,
                'total'      => $product->price * $item['qty']
            ];

            // Insert order_items
            if (!Order_details::create($order_details)) {
                $order_details_check = false;
                break;
            }
        }


        // FINAL RESPONSE
        if ($address && $order && $order_details_check) {
            // getting payment details

            $payment_method = Orders::getPaymentMethod($order_id);
            if ($payment_method == 'Card') {
                // $this->session->set_userdata('payment_pending', true);

                return response()->json([
                    "status" => "success",
                    "message" => "Order placed successfully!",
                    "order_id" => $order_id,
                    "redirect" => route('payment.page', $enc_order_id)
                ]);
            }
            if ($payment_method == 'Cash On Delivery') {

                session()->forget('cart');
                session()->forget('applied_coupon');
                // session()->flash('order_success', true);
                session()->put('thankyou_order_id', $order_id);

                // session()->put('order_success', true);

                return response()->json([
                    "status" => "success",
                    "message" => "Order placed successfully!",
                    "order_id" => $order_id,
                    "redirect" => route('thankyou', ['order' => $enc_order_id])
                ]);
            }
        } else {
            return response()->json([
                "status" => "error",
                "message" => "Something went wrong. Please try again."
            ]);
        }
    }

    function index()
    {
        // BLOCK checkout if cart is empty
        $cart = session()->get('cart');
        if (empty($cart)) {
            return redirect()->route('shop');
        }
        $subtotal = 0;
        $discount = 0;
        $discount_type = '';
        $discount_value = '';
        $address = '';
        $userdata = '';

        $cart = session()->get('cart');
        $cart_products = [];

        if (!empty($cart)) {
            foreach ($cart as $item) {
                $product = Products::getProductById($item['product_id']);

                if ($product) {
                    $product->qty = $item['qty'];
                    $cart_products[] = $product;
                }
            }
            $product = $cart_products; //1
            // load_views('checkout', $data);

            $user_id = session()->get('user_id');

            $email = session()->get('email');
            if (!empty($user_id)) {
                $address = Address::where('user_id', $user_id)->first();
                if ($address) {
                    if ($address->user_id == $user_id) {
                        $address = $address; //2
                    }
                } else {
                    $user_details = Users::getUserById($user_id);
                    $userdata = $user_details; //3
                }
            }
            $applied_coupon = session()->get('applied_coupon');



            foreach ($cart_products  as $item) {
                $subtotal += $item->qty * $item->price;
            }
            $coupon = null;
            if (!empty($applied_coupon)) {
                $coupon = Coupons::getCouponById($applied_coupon['coupon_id']);
                $discount = calculate_discount($subtotal, $coupon);

                $discount_type = $coupon->discount_type;
                $discount_value = $coupon->discount_value;
            }
            $coupon = $coupon; //4

            $grand_total = $subtotal - $discount;
            return view('frontend.checkout', compact(
                'product',
                'address',
                'userdata',
                'coupon',
                'applied_coupon',
                'discount_type',
                'discount_value',
                'discount',
                'subtotal',
                'grand_total'
            ));
            return;
        }
        return view('frontend.checkout');
    }
}
