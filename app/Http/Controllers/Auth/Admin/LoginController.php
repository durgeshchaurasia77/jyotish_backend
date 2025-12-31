<?php

namespace App\Http\Controllers\Auth\Admin;

use App\Http\Controllers\Controller;
use App\Providers\RouteServiceProvider;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

class LoginController extends Controller
{
    public function login_view()
    {
        Auth::logout();
        return view('admin.login');
    }

    // public function login(Request $request)
    // {
    //     $request->validate(
    //         [
    //             'email' => 'required|email:rfc,dns|exists:users,email',
    //             'password' => 'required',
    //         ],
    //         [
    //             'email.exists' => 'This Email is Not Registered in Our System',
    //         ]
    //     );

    //     $deactive = User::where(['email' => $request->email, 'status' => '0'])
    //         ->latest()
    //         ->first();

    //     if ($deactive != null) {
    //         Session::flash('message', 'Your Account Has Been Deactivated, Please Contact to System Administrator !!');
    //         Session::flash('alert-class', 'alert-danger');

    //         return redirect()->back();
    //     }
    //     $available = User::where(['email' => $request->email])->latest()->first();
    //     if ($available->user_type == '0' || $available->user_type == '3') {
    //         $check = $request->only('email', 'password');

    //         if (Auth::attempt($check)) {
    //             return redirect()->route('admin.dashboard');
    //         } else {
    //             Session::flash('message', 'Credentials Not Matched!');
    //             Session::flash('alert-class', 'alert-danger');

    //             return redirect()->back();
    //         }
    //     } else {
    //         Session::flash('message', 'Your Account is not adminstrator !!');
    //         Session::flash('alert-class', 'alert-danger');

    //         return redirect()->back();
    //     }
    // }
    public function login(Request $request)
{
    $request->validate([
        'email' => 'required|string',
        'password' => 'required|string',
    ]);

    $loginInput = $request->input('email'); // Could be email or username
    $password = $request->input('password');

    // Determine whether input is an email or username
    $fieldType = filter_var($loginInput, FILTER_VALIDATE_EMAIL) ? 'email' : 'display_name';

    // Attempt to find user by email or username
    $user = User::where($fieldType, $loginInput)->latest()->first();

    if ($user) {
        // Check if user is allowed to login (user_type = 0 or 3)
        if (in_array($user->user_type, ['0', '3'])) {
            // Attempt login
            if (Auth::attempt([$fieldType => $loginInput, 'password' => $password])) {
                return redirect()->route('admin.dashboard');
            } else {
                Session::flash('message', 'Incorrect password!');
                Session::flash('alert-class', 'alert-danger');
                return redirect()->back();
            }
        } else {
            Session::flash('message', 'You are not authorized to login!');
            Session::flash('alert-class', 'alert-danger');
            return redirect()->back();
        }
    } else {
        Session::flash('message', 'User not found!');
        Session::flash('alert-class', 'alert-danger');
        return redirect()->back();
    }
}

    public function logout(Request $request)
    {
        Auth::logout();
        return redirect()->route('admin.login');
    }
}
