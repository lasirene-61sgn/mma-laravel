<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Staff;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class StaffAuthController extends Controller
{
    public function showLoginForm()
    {
        if (Auth::guard('staff')->check()) {
            return redirect()->route('admin.dashboard');
        }

        return view('staff.login');
    }

    public function login(Request $request)
    {
        $request->validate([
            'login' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $login = trim($request->login);
        $password = $request->password;

        $staff = filter_var($login, FILTER_VALIDATE_EMAIL)
            ? Staff::where('email', $login)->first()
            : Staff::where('number', $login)->first();

        if (!$staff || empty($staff->password) || !Hash::check($password, $staff->password)) {
            return back()->withErrors([
                'login' => 'The provided credentials do not match our records.',
            ])->onlyInput('login');
        }

        if (!$staff->admin_id || !$staff->admin) {
            return back()->withErrors([
                'login' => 'Your staff account is not linked to an admin. Please contact your administrator.',
            ])->onlyInput('login');
        }

        // Clear any existing admin or committee member session before logging in as staff
        Auth::guard('admin')->logout();
        $request->session()->forget('committee_member');

        Auth::guard('staff')->login($staff, $request->boolean('remember'));
        $request->session()->regenerate();

        return redirect()->intended(route('admin.dashboard'));
    }

    public function logout(Request $request)
    {
        Auth::guard('staff')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('staff.login');
    }
}
