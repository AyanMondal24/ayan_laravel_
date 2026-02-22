<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admins;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class AuthController extends Controller
{
    public function signupForm()
    {
        return view('admin.auth.signup');
    }

    public function signup(Request $request)
    {
        $rules = [];
        $rules = [
            'first_name' => 'required',
            'last_name' => 'required',
            'phone'             => 'required|digits_between:10,15|unique:admins,phone',
            'email'             => 'required|email|unique:admins,email',
            'image'             => 'required|image|mimes:jpg,jpeg,png,webp|max:2048',
            'password'          => ['required', 'min:8', 'regex:/^(?=.*[A-Z])(?=.*[a-z])(?=.*\d)(?=.*[\W_]).+$/'],
            'confirm_password'  => 'required|same:password',
        ];
        $messages = [
            'first_name.required'       => 'First name is required.',
            'last_name.required'        => 'Last name is required.',

            'phone.required'            => 'Phone number is required.',
            'phone.digits_between'      => 'Phone number must be between 10 and 15 digits.',
            'phone.unique'              => 'This phone number is already registered.',

            'email.required'            => 'Email address is required.',
            'email.email'               => 'Please enter a valid email address.',
            'email.unique'              => 'This email is already registered.',

            'image.required'            => 'Profile image is required.',
            'image.image'               => 'The uploaded file must be an image.',
            'image.mimes'               => 'Image must be jpg, jpeg, png, or webp.',
            'image.max'                 => 'Image size must not exceed 2MB.',

            'password.required' => 'Password is required.',
            'password.min'      => 'Password must be at least 8 characters.',
            'password.regex'    => 'Password must contain at least one uppercase letter, one lowercase letter, one number, and one special character.',

            'confirm_password.required' => 'Confirm password is required.',
            'confirm_password.same'     => 'Confirm password must match the password.',
        ];
        $validate = Validator::make($request->all(), $rules);
        if ($validate->fails()) {
            $errors = [];
            foreach ($validate->errors()->toArray() as $field => $message) {
                $errors[$field] = $message[0];
            }
            return response()->json([
                'status' => 'validation_error',
                'errors' => $errors
            ]);
        }


        $password = $request->input('password');
        $confirm_password = $request->input('confirm_password');

        if ($password !== $confirm_password) {
            return response()->json([
                "status" => 'validation_error',
                "errors" => ["confirm_password" => "Password do not match."]
            ]);
            // return $this->set_page("error", "Password do not match.");
        }


        if (!empty($_FILES['image']['name'])) {

            $upload_dir = public_path('assets/uploads/admin/original/');
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }


            $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
            $unique_name = "img_" . date("Ymd_His") . "_" . uniqid() . "." . $ext;
            $destination = $upload_dir . $unique_name;
            $temp_name = $_FILES['image']['tmp_name'];
            if (move_uploaded_file($temp_name, $destination)) {
                create_image_copy(
                    public_path('assets/uploads/admin/'),
                    $unique_name,
                    150,
                    150,
                    'thumb'
                );

                $data = [
                    "fname" => $request->input('first_name'),
                    "lname" => $request->input('last_name'),
                    "email" => $request->input('email'),
                    "phone" => $request->input('phone'),
                    "password" => Hash::make($password),
                    "image" => $unique_name
                ];


                if (Admins::create($data)) {
                    return response()->json([
                        "status"  => "success",
                        "message" => 'Signup Completed.',
                        "redirect" => route('admin.login.form') // send redirect url
                    ]);
                } else {
                    return response()->json([
                        "status" => 'error',
                        "message" => 'Signup Not Complete.'
                    ]);
                    return;
                }
            }
        } else {
            return response()->json([
                "status" => "error",
                "message" => "Something Wrong!"
            ]);
            return;
        }
    }
    public function loginForm()
    {
        if (Auth::guard('admin')->check()) {
            return redirect('/admin/dashboard');
        }
        return view('admin.auth.login');
    }

    public function login(Request $request)
    {

        $rules = [];
        $rules = [
            'email'             => 'required|email',
            'password'          => ['required', 'min:8', 'regex:/^(?=.*[A-Z])(?=.*[a-z])(?=.*\d)(?=.*[\W_]).+$/'],
        ];
        $messages = [
            'email.required'            => 'Email address is required.',
            'email.email'               => 'Please enter a valid email address.',

            'password.required' => 'Password is required.',
            'password.min'      => 'Password must be at least 8 characters.',
            'password.regex'    => 'Password must contain at least one uppercase letter, one lowercase letter, one number, and one special character.',

        ];
        $validate = Validator::make($request->all(), $rules);
        if ($validate->fails()) {
            $errors = [];
            foreach ($validate->errors()->toArray() as $field => $message) {
                $errors[$field] = $message[0];
            }
            return response()->json([
                'status' => 'error',
                'errors' => $errors
            ]);
        }

        $email    = $request->input('email');
        $password = $request->input('password');

        $admin =Admins::where('email',$email)->first();
        if (!$admin) {
            return response()->json([
                'status' => 'error',
                'errors' => ['email' => 'Email not registered']
            ]);
        }
        if (!Hash::check($password, $admin->password)) {
            return response()->json([
                'status' => 'error',
                'errors' => ['password' => "Passsword Not Match"]
            ]);
        }

        Auth::guard('admin')->login($admin, $request->filled('remember'));
        return response()->json([
            "status"  => "success",
            "message" => 'Login Successful.',
            "redirect" => route("admin.home")
        ]);


    }

    public function logout(Request $request)
    {
        Auth::guard('admin')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('admin.dashboard');
    }
}
