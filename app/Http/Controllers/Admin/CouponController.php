<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Coupons;
use App\Rules\FileCheck;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Validator;

class CouponController extends Controller
{
    public function create($enc_id = null)
    {

        if (empty($enc_id)) {
            $data['title'] = "Add Coupon";
            // load_admin_views('add_coupon', $data);
        } else {
            $data['title'] = "Update Coupon";
            $id = Crypt::decryptString($enc_id);
            $data['coupons'] = Coupons::where('id', $id)->first();
        }
        return view('admin.add_coupon', $data);
    }
    public function store(Request $request)
    {

        $rules = [];
        $rules = [
            'code' => 'required',
            'discount_type' => 'required',
            'discount_value' => [
                'required',
                'regex:/^\d+(\.\d{1,2})?$/'
            ],
            'start_date' => 'required|date|after_or_equal:today',
            'expiry_date' => 'required|date|after:start_date',
            'status' => 'required|boolean',

        ];
        $rules['image'] = 'required|file|mimes:jpg,jpeg,png,webp|max:2048';
        $messages = [
            'image.max' => 'Image must not be greater than 2MB.',
            'image.mimes' => 'Only JPG, PNG or WEBP images are allowed.',
            'image.uploaded' => 'Image upload failed. Please try again.'

        ];
        $validate = Validator::make($request->all(), $rules,$messages);
        if ($validate->fails()) {
            $errors = [];
            foreach ($validate->errors()->toArray() as $field => $message) {
                $errors[$field] = $message[0];
            }
            return response()->json([
                "status" => "error",
                "errors" => $errors
            ]);
        }


        $folder = public_path('assets/uploads/coupons/original/');
        $id = $request->input('c_id');

        $old_img = $request->input('old_img');

        $image_file = '';
        if ($request->hasFile('image')) {
            $image=$request->file('image');
            $prefix = "coupon_";
            $unique_name = uniqid();
            $ext =$image->extension();
            $new_file = $prefix . $unique_name . '.' . $ext;
    
            if ($image->move($folder,$new_file)) {
                $image_file = $new_file;
                create_image_copy(
                    public_path('assets/uploads/coupons/'),
                    $new_file,
                    150,
                    150,
                    'thumb'
                );

                create_image_copy(
                    public_path('assets/uploads/coupons/'),
                    $new_file,
                    600,
                    600,
                    'medium'
                );
            }
        } else {
            $image_file = $old_img;
        }

        $data = [
            "code" => $request->input('code'),
            "discount_type" => $request->input('discount_type'),
            "discount_value" => $request->input('discount_value'),
            "min_purchase" => $request->input('min_purchase'),
            "start_date" => $request->input('start_date'),
            "expiry_date" => $request->input('expiry_date'),
            "status" => $request->input('status'),
            "image" => $image_file
        ];


        if (empty($id)) {
            if (Coupons::create($data)) {
                // add
                return response()->json([
                    'status' => 'success',
                    'message' => 'Coupon Saved.'
                ]);
            } else {
                $original = public_path('assets/uploads/coupons/original/' . $image_file);
                $medium   = public_path('assets/uploads/coupons/medium/'   . $image_file);
                $thumb    = public_path('assets/uploads/coupons/thumb/'    . $image_file);

                if (file_exists($original)) unlink($original);
                if (file_exists($medium)) unlink($medium);
                if (file_exists($thumb)) unlink($thumb);
                return response()->json([
                    'status' => 'error',
                    'message' => 'DB Coupon Save Faild.'
                ]);
            }
        } else {
            // update
            if (Coupons::where('id', $id)->update($data)) {
                if ($request->hasFile('image')) {

                    $original = public_path('assets/uploads/coupons/original/' . $old_img);
                    $medium   = public_path('assets/uploads/coupons/medium/'   . $old_img);
                    $thumb    = public_path('assets/uploads/coupons/thumb/'    . $old_img);

                    if (file_exists($original)) unlink($original);
                    if (file_exists($medium)) unlink($medium);
                    if (file_exists($thumb)) unlink($thumb);
                }
                return response()->json([
                    'status' => 'success',
                    'message' => 'Coupon Updated.'
                ]);
            } else {
                $original = public_path('assets/uploads/coupons/original/' . $image_file);
                $medium   = public_path('assets/uploads/coupons/medium/'   . $image_file);
                $thumb    = public_path('assets/uploads/coupons/thumb/'    . $image_file);

                if (file_exists($original)) unlink($original);
                if (file_exists($medium)) unlink($medium);
                if (file_exists($thumb)) unlink($thumb);
                return response()->json([
                    'status' => 'error',
                    'message' => 'Update DB Coupon Save Faild.'
                ]);
            }
        }
    }
    public function index()
    {
        $coupons = Coupons::get();
        foreach ($coupons as $coupon) {
            $coupon->enc_id = Crypt::encryptString((string)$coupon->id);
        }
        return view('admin.view_coupon', compact('coupons'));
    }

    public function delete($enc_id)
    {
        $id = Crypt::decryptString($enc_id);
        $coupon = Coupons::where('id', $id)->first();

        if (Coupons::where('id', $id)->delete()) {
            $original = public_path('assets/uploads/coupons/original/' . $coupon->image);
            $medium   = public_path('assets/uploads/coupons/medium/'   . $coupon->image);
            $thumb    = public_path('assets/uploads/coupons/thumb/'    . $coupon->image);

            if (file_exists($original)) unlink($original);
            if (file_exists($medium)) unlink($medium);
            if (file_exists($thumb)) unlink($thumb);
            return response()->json([
                'status' => 'success',
            ]);
        } else {
            return response()->json([
                'status' => 'error',
            ]);
        }
    }
}
