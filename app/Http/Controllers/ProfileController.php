<?php

namespace App\Http\Controllers;

use App\Models\Address;
use App\Models\Orders;
use App\Models\Users;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Validator;

class ProfileController extends Controller
{
    function index()
    {
        $user_id = session()->get('user_id');
        $orders = Orders::getOrders($user_id);
        foreach ($orders as $order) {
            $order->enc_order_id = Crypt::encryptString((string) $order->order_id);
        }

        $user = Users::where('id', $user_id)->first();
        $address = Address::where('user_id', $user_id)->first();
        return view('frontend.profile', compact('orders', 'user', 'address'));
    }

    function user(Request $request)
    {
        $rules = [
            'fname' => 'required',
            'lname' => 'required',
            'email'     => 'required|email',
            'phone'     => 'required|digits:10',
        ];

        $validate = Validator::make($request->all(), $rules);

        if ($validate->fails()) {
            $errors = [];
            foreach ($validate->errors()->toArray() as $fields => $msg) {
                $errors[$fields] = $msg;
            }
            return response()->json([
                "status" => "error",
                "message" => "Validation Faild.",
                "errors" => $errors
            ]);
        }

        $user_id = session()->get('user_id');
        // $getUser = Users::where('id',$user_id)->first();


        $user = Users::findOrFail($user_id);

        $user_update =  $user->update([
            'fname'  => $request->fname,
            'lname'  => $request->lname,
            'mobile' => $request->phone,
        ]);

        if ($user_update) {
            return response()->json([
                "status" => "success",
                "message" => "Updated"
            ]);
        } else {
            return response()->json([
                "status" => "error",
                "message" => "Not Update"
            ]);
        }
    }

    function order_details($order)
    {
        $orderId = Crypt::decryptString($order);

        $order = Orders::getOrderSummary($orderId);
        $items = Orders::getOrderItems($orderId);
        $enc_order_id = Crypt::encryptString((string)$order->id);

        $discount = 0;

        if (!empty($order->coupon_code)) {
            if ($order->discount_type === 'percentage') {
                $discount = ($order->listing_price * $order->discount_value) / 100;
            } else {
                $discount = $order->discount_value;
            }
        }

        $order->discount_amount = $discount;
        $final_amount = $order->listing_price - $discount;
        return view('frontend.profile_order_details', compact('order', 'items', 'enc_order_id', 'final_amount'));
    }

    public function cancel_order(Request $request)
    {

        $order_id = $request->input('order_id');
        if (!$order_id) {
            return response()->json(['status' => 'error', 'message' => 'Invalid order ID']);
        }

        $order_id = Crypt::decryptString($order_id);
        $update = Orders::where('id', $order_id)
            ->where('user_id', session('user_id')) // 🔐 ownership check
            ->where('order_status', '!=', 'cancelled')
            ->update(['order_status' => 'cancelled']);

        if ($update) {
            return response()->json(['status' => 'success']);
        } else {
            return response()->json(['status' => 'error', 'message' => 'Failed to cancel order']);
        }
    }

    public function edit_billing_address(Request $request, $order = null)
    {
        //i will show change address  for use same address form
        $data['enc_order_id'] = null;
        if (!empty($order)) {
            $order_id = Crypt::decryptString($order);
            $address = Orders::getOrderSummary($order_id);
            $data['enc_order_id'] = $order;
            $data['is_shipping_same'] = $address->is_shipping_same ?? 1;
            $data['address'] = $address;
            $data['billing'] = 'billing';
        } else {
            $user_id = session()->get('user_id');
            $address = Address::where('user_id', $user_id)->first();
            $data['is_shipping_same'] = $address->is_shipping_same ?? 1;
            $data['address'] = $address;
            $data['billing'] = 'billing';
            // only for profile if there are no  address
            $data['profile'] = $request->query('profile'); // "address"
            ;
        }
        return view('frontend.address_form', $data);
    }

    public  function edit_shipping_address()
    {
        $user_id = session()->get('user_id');
        $address = Address::where('user_id', $user_id)->first();
        $data['is_shipping_same'] = $address->is_shipping_same ?? 1;
        $data['address'] = $address;
        $data['shipping'] = 'shipping';
        return view('frontend.address_form', $data);
    }
    public function update_address(Request $request)
    {
        // $request->form_validation->reset_validation();
        $profile = $request->input('profile');
        $isBilling  = $request->input('is_billing') === 'billing';
        $isShipping = $request->input('is_shippingcheck') === 'shipping';

        $billing_is_shipping = $request->input('is_shipping');

        $rules    = [];
        $messages = [];

        if ($isBilling) {
            $rules = [
                'b_fname' => 'required',
                'b_lname' => 'required',
                'b_address' => 'required|min:10',
                'b_city' => 'required',
                'b_country' => 'required',
                'b_landmark' => 'required',
                'b_pin' => 'required|digits:6',
                'b_phone' => 'required|digits:10',
                'b_email' => 'required|email',
            ];
            $messages = [
                'b_fname.required'   => 'Please enter billing first name.',
                'b_lname.required'   => 'Please enter billing last name.',
                'b_address.required' => 'Please enter billing address.',
                'b_address.min'      => 'Billing address must be at least :min characters.',
                'b_city.required'    => 'Please select billing city.',
                'b_country.required' => 'Please select billing country.',
                'b_landmark.required' => 'Please enter billing landmark.',
                'b_pin.required'     => 'Please enter billing PIN code.',
                'b_pin.digits'       => 'Billing PIN must be exactly 6 digits.',
                'b_phone.required'   => 'Please enter billing phone number.',
                'b_phone.digits'     => 'Billing phone number must be 10 digits.',
                'b_email.required'   => 'Please enter billing email address.',
                'b_email.email'      => 'Please enter a valid billing email address.',
            ];
        }

        if ($isShipping || $billing_is_shipping == '1') {
            $rules = array_merge($rules, [
                's_fname' => 'required',
                's_lname' => 'required',
                's_address' => 'required|min:10',
                's_city' => 'required',
                's_country' => 'required',
                's_landmark' => 'required',
                's_pin' => 'required|digits:6',
                's_phone' => 'required|digits:10',
                's_email' => 'required|email',
            ]);
            $messages = array_merge($messages, [
                's_fname.required'   => 'Please enter shipping first name.',
                's_lname.required'   => 'Please enter shipping last name.',
                's_address.required' => 'Please enter shipping address.',
                's_address.min'      => 'Shipping address must be at least :min characters.',
                's_city.required'    => 'Please select shipping city.',
                's_country.required' => 'Please select shipping country.',
                's_landmark.required' => 'Please enter shipping landmark.',
                's_pin.required'     => 'Please enter shipping PIN code.',
                's_pin.digits'       => 'Shipping PIN must be exactly 6 digits.',
                's_phone.required'   => 'Please enter shipping phone number.',
                's_phone.digits'     => 'Shipping phone number must be 10 digits.',
                's_email.required'   => 'Please enter shipping email address.',
                's_email.email'      => 'Please enter a valid shipping email address.',
            ]);
        }

        $validate = Validator::make($request->all(), $rules, $messages);
        if ($validate->fails()) {

            $errors = [];
            foreach ($validate->errors()->toArray() as $fields => $messages) {
                $errors[$fields] = $messages[0];
            }
            return response()->json([
                'status' => 'validation_error',
                'errors' => $errors
            ]);
        }

        $enc_order_id = $request->input('order_id');
        $order_id = null;

        if (!empty($enc_order_id)) {
            try {
                $order_id = Crypt::decryptString($enc_order_id);
            } catch (\Exception $e) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Invalid order reference'
                ]);
            }
        }



        $address_id = $request->input('address_id');

        if ($request->input('is_shipping') == '1') {
            $shipping = 0;
        } else {
            $shipping = 1;
        }
        $data = [];
        if ($isBilling) {
            $data = [
                "b_fname" => $request->input('b_fname'),
                "b_lname" => $request->input('b_lname'),
                "b_address" => $request->input('b_address'),
                "b_state" => $request->input('b_state'),
                "b_city" => $request->input('b_city'),
                "b_country" => $request->input('b_country'),
                "b_pin" => $request->input('b_pin'),
                "b_landmark" => $request->input('b_landmark'),
                "b_phone" => $request->input('b_phone'),
                "b_email" => $request->input('b_email'),
                "is_shipping_same" => $shipping,
            ];
            if ($shipping == 0) {
                $data += [
                    "s_fname" => $request->input('s_fname'),
                    "s_lname" => $request->input('s_lname'),
                    "s_address" => $request->input('s_address'),
                    "s_city" => $request->input('s_city'),
                    "s_country" => $request->input('s_country'),
                    "s_state" => $request->input('s_state'),
                    "s_landmark" => $request->input('s_landmark'),
                    "s_pin" => $request->input('s_pin'),
                    "s_phone"  => $request->input('s_phone'),
                    "s_email" => $request->input('s_email'),
                ];
            } else {
                $data += [
                    "s_fname"  => '',
                    "s_lname" => '',
                    "s_address" =>  '',
                    "s_city" => '',
                    "s_country" => '',
                    "s_state" => '',
                    "s_landmark" => '',
                    "s_pin"   => '',
                    "s_phone"  => '',
                    "s_email" => '',
                ];
            }
        }
        if ($isShipping) {
            $data += [
                "s_fname" => $request->input('s_fname'),
                "s_lname" => $request->input('s_lname'),
                "s_address" => $request->input('s_address'),
                "s_city" => $request->input('s_city'),
                "s_country" => $request->input('s_country'),
                "s_state" => $request->input('s_state'),
                "s_landmark" => $request->input('s_landmark'),
                "s_pin" => $request->input('s_pin'),
                "s_phone"  => $request->input('s_phone'),
                "s_email" => $request->input('s_email'),
            ];
        }

        if (!empty($order_id) && !empty($data)) {
            $update = Orders::where('id', $order_id)->where('user_id', session('user_id'))->update($data);
        } else {
            $update = Address::where('id', $address_id)->update($data);
        }
        if (!empty($profile)) {
            $data += [
                "user_id" => session('user_id')
            ];
            // OR: auth()->id() if using Laravel auth

            $create = Address::create($data);

            return response()->json([
                'status'  => $create ? 'success' : 'error',
                'message' => $create
                    ? 'Address created successfully'
                    : 'Address cannot be created'
            ]);
        }

        if ($update) {
            return response()->json([
                'status' => 'success',
                'message' =>  'Address Successfully Saved'
            ]);
        } else {
            return response()->json([
                'status' => 'error',
                'message' => 'Address Cannot Saved'
            ]);
        }
    }

    public function is_shipping_same(Request $request)
    {
        $id = $request->input('id');
        $data = [

            'is_shipping_same' => 1,
            "s_fname"  => '',
            "s_lname" => '',
            "s_address" =>  '',
            "s_city" => '',
            "s_country" => '',
            "s_state" => '',
            "s_landmark" => '',
            "s_pin" => '',
            "s_phone"  => '',
            "s_email" => ''
        ];

        $is_shipping_same = Address::where('id',$id)->update($data);
        if ($is_shipping_same) {
            return response()->json([
                "status" => "success"
            ]);
        }
    }
}
