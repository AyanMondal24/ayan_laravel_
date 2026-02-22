<?php

namespace App\Http\Controllers;

use App\Models\password_resets;
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
use App\Models\Users;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Carbon\Carbon;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Log;


class AuthController extends Controller
{
    function signup()
    {
        $active = 'signup';
        return view('frontend.auth_view', compact('active'));
    }

    function signup_store(Request $request)
    {
        $rules = [
            'firstname' => 'required|string',
            'lastname'  => 'required|string',
            'email'     => 'required|email',
            'phone'     => 'required|digits:10',

            'password' => [
                'required',
                'string',
                'min:8',
                'confirmed', // requires password_confirmation
                'regex:/^(?=.*[A-Z])(?=.*[a-z])(?=.*\d)(?=.*[\W_]).+$/'
            ],
        ];
        $messages = [
            'password.regex' =>
            'Password must contain at least 1 uppercase, 1 lowercase, 1 number and 1 special character.',
            'password.confirmed' => 'Password and Confirm Password do not match.',
        ];


        $validator = Validator::make($request->all(), $rules, $messages);
        if ($validator->fails()) {
            $error = [];
            foreach ($validator->errors()->toArray() as $fields => $messages) {
                $errors[$fields] = $messages[0];
            }

            return response()->json([
                'validation' => 'error',
                'errors' => $errors
            ]);
        }


        $fname = $request->input('firstname');
        $lname = $request->input('lastname');
        $email = $request->input('email');
        $phone = $request->input('phone');
        $password = $request->input('password');
        $confirm_password = $request->input('password_confirmation');

        $check_email = Users::getUserByEmail($email);

        if ($check_email) {
            return response()->json([
                "status" => 'error',
                "message" => "This email already exists. Please use another one."
            ]);
        }
        if ($password !== $confirm_password) {
            return response()->json([
                "status" => 'error',
                "message" => "Password do not match."
            ]);
        }

        $token  = Str::random(64); // better Laravel helper
        $expiry = Carbon::now()->addHours(24);
        $name = $fname . " " . $lname;
        $data = [
            'fname'              => $fname,
            'lname'              => $lname,
            'name' => $name,
            'email'              => $email,
            'mobile'             => $phone,
            'password'           => Hash::make($password),
            'is_verified'        => 0,
            'email_verify_token' => $token,
            'email_token_expiry' => $expiry,
        ];


        // if ($add_user) {
        try {

            $mail = new PHPMailer();
            $mail->isSMTP();
            $mail->Host = env('MAIL_HOST');
            $mail->SMTPAuth = true;
            $mail->Username = env('MAIL_USERNAME');
            $mail->Password = env('MAIL_PASSWORD');
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = env('MAIL_PORT');

            $mail->CharSet = 'UTF-8';

            $mail->setFrom(env('MAIL_FROM_ADDRESS'), env('MAIL_FROM_NAME'));
            $mail->addAddress($email);

            $mail->isHTML(true);

            $verify_link = url("verify-email?token=$token");

            $mail->Subject = "Verify Your Email - " . date('YmdHis');

            $mail->Body = "
                    <p>Click below to verify your email:</p>
                    <a href='$verify_link'>Verify email</a>
                    <p>This link expires in 24 hours.</p>
                    ";
            if ($mail->send()) {
                if (Users::create($data)) {
                    return response()->json([
                        "status" => "success",
                        "message" => "Please verify your email address. Check your inbox."
                    ]);
                }
            } else {
                return response()->json([
                    "status" => "error",
                    "message" => "Failed to send verify link."
                ]);
            }
        } catch (\Throwable $th) {
            Log::error('Password reset mail error', [
                'error' => $mail->ErrorInfo,
                'exception' => $th->getMessage(),
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'Mail sending failed. Please try again later.'
            ]);
        }
    }
    function verifyEmail(Request $request)
    {
        $token = $request->input('token');

        $user = Users::getByVerifyToken($token);

        if (!$user) {
            return redirect()->route('signup', [
                'verify' => 'invalid_link'
            ]);
        }

        if (time() > strtotime($user->email_token_expiry)) {
            return redirect()->route('login', [
                'verify' => 'expired_link'
            ]);
        }

        if (Users::verifyUser($user->id)) {
            return redirect()->route('login', [
                'verify' => '1'
            ]);
        }
    }
    function login(Request $request)
    {
        $active = 'login';
        $redirect_to = $request->input('redirect') ?? 'home';
        $check_verification = $request->query('verify');
        return view('frontend.auth_view', compact(
            'active',
            'redirect_to',
            'check_verification'
        ));
    }
    function login_user(Request $request)
    {
        $request->validate([]);
        $rules = [
            'email' => 'required|email',
            'password' => 'required',
        ];
        $validate = Validator::make($request->all(), $rules);
        if ($validate->fails()) {
            $errors = [];
            foreach ($validate->errors()->toArray() as $fields => $messages) {
                $errors[$fields] = $messages[0];
            }
            return response()->json([
                'status' => 'error',
                'errors' => $errors
            ]);
        }


        $email    = $request->input('email');
        $password = $request->input('password');
        $user = Users::getUserByEmail($email);
        if (!$user) {
            return response()->json([
                'status' => 'error',
                'errors' => ['email' => 'Email not registered']
            ]);
        }
        if (!$user || !Hash::check($password, $user->password)) {
            return response()->json([
                'status' => 'error',
                'errors' => ['password' => 'Incorrect password']
            ]);
        }
        session()->put([
            'user_id' => $user->id,
            'email'   => $user->email,
            'logged_in' => TRUE
        ]);

        $redirectTo = $request->input('redirect_to') ?? 'home';

        switch ($redirectTo) {
            case "profile":
                $redirect_url = route("profile");
                break;
            case "checkout":
                $redirect_url = route("checkout");
                break;
            default:
                $redirect_url = route("home"); // default login location
        }


        return response()->json([
            "status"  => "success",
            "message" => 'Login Successful.',
            "redirect" => $redirect_url // send redirect url
        ]);
        // return $this->set_page('success', 'Login Successful.', 'login');
    }

    function logout()
    {
        Session::forget(['user_id', 'email', 'logged_in']);
        return redirect()->route('home');
    }

    function forgot_pass()
    {
        return view('frontend.auth_forgot_pass');
    }


    public function forgot_password(Request $request)
    {
        $email = $request->input('email');

        $user = Users::getUserByEmail($email);
        if (!$user) {
            return response()->json([
                'status' => 'error',
                'message' => 'Email not found, please enter registered email'
            ]);
        }

        // Generate token
        $token  = Str::random(64); // better Laravel helper
        $expiry = Carbon::now()->addMinutes(15);

        $storeToken = password_resets::updateOrCreate(
            ['email' => $email],
            [
                'token' => $token,
                'expires_at'  => $expiry,
                'created_at' => now(),
            ]
        );
        $enc_user_id =  urlencode(Crypt::encryptString((string) $user->id));

        if (!empty($storeToken)) {
            $mail = new PHPMailer(true);
            try {
                $mail->isSMTP();
                $mail->Host = env('MAIL_HOST');
                $mail->SMTPAuth = true;
                $mail->Username = env('MAIL_USERNAME');
                $mail->Password = env('MAIL_PASSWORD');
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                $mail->Port = env('MAIL_PORT');

                $mail->CharSet = 'UTF-8';

                $mail->setFrom(env('MAIL_FROM_ADDRESS'), env('MAIL_FROM_NAME'));
                $mail->addAddress($email);

                $mail->isHTML(true);
                $resetLink = route("reset.pass", ["token" => $token, "id" => $enc_user_id]);

                $mail->Subject = "Reset Your Password - " . date('YmdHis');

                $mail->Body = "
                    <p>Click below to reset your password:</p>
                    <a href='$resetLink'>Reset Password</a>
                    <p>This link expires in 15 minutes.</p>
                    ";
                if ($mail->send()) {
                    return response()->json([
                        "status" => "success",
                        "message" => "Reset link sent to your email."
                    ]);
                } else {
                    return response()->json([
                        "status" => "error",
                        "message" => "Failed to send reset link."
                    ]);
                }
            } catch (\Throwable $th) {
                Log::error('Password reset mail error', [
                    'error' => $mail->ErrorInfo,
                    'exception' => $th->getMessage(),
                ]);

                return response()->json([
                    'status' => 'error',
                    'message' => 'Mail sending failed. Please try again later.'
                ]);
            }
        }
    }

    function reset_pass(Request $request)
    {
        $token = $request->input('token');
        $id = $request->input('id');

        return view('frontend.auth_reset_pass', compact('token', 'id'));
    }
    function reset_pass_submit(Request $request)
    {
        $rules = [
            'password' => 'required',
            'min:8',
            'confirmed',
            'regex:/^(?=.*[A-Z])(?=.*[a-z])(?=.*\d)(?=.*[\W_]).+$/'
        ];
        $messages = [
            'password.regex' =>
            'Password must contain at least 1 uppercase, 1 lowercase, 1 number and 1 special character.',
            'password.confirmed' => 'Password and Confirm Password do not match.',
        ];
        $validate = Validator::make($request->all(), $rules, $messages);
        if ($validate->fails()) {
            $errors = [];
            foreach ($validate->errors()->toArray() as $fields => $messages) {
                $errors[$fields] = $messages[0];
            }
            return response()->json([
                'validation' => 'error',
                'errors' => $errors
            ]);
        }

        $password = $request->input('password');
        $confirm_password = $request->input('password_confirmation');

        if ($password !== $confirm_password) {
            return response()->json([
                "status" => 'error',
                "message" => "Password do not match."
            ]);
        }
        $token = $request->input('token');
        $enc_user_id = $request->input('id');
        $user_id = Crypt::decryptString(urldecode((string) $enc_user_id));
        
        $get_token_from_db = password_resets::where('token', $token)->first();
        if (!$get_token_from_db) {
            return response()->json([
                "status" => 'error',
                "message" => "Invalid Reset link."
            ]);
        }

        // $currentTime = date('Y-m-d H:i:s');
        $expiry = $get_token_from_db->expires_at;
        if (time() > strtotime($expiry)) {
            return response()->json([
                "status" => 'error',
                "message" => "Reset link has expired."
            ]);
        } else {
            // $user_id = $get_token_from_db->id;
            $password_hash = Hash::make($password);

            $update_user = Users::where('id', $user_id)->update(['password' => $password_hash]);

            if ($update_user) {
                password_resets::where('token', $token)->delete();
                return response()->json([
                    "status" => 'success',
                    "message" => "Password changed successfully.",
                    "redirect" => route('login')
                ]);
            } else {
                return response()->json([
                    "status" => 'error',
                    "message" => "Password not changed.",
                ]);
            }
        }
    }
}
