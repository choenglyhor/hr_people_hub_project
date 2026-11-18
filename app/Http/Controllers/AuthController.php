<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\User;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        $remember = $request->boolean('remember');

        // Check if user exists
        $user = User::with('employee')->where('Username', $credentials['username'])->first();

        if ($user && password_verify($credentials['password'], $user->PasswordHash)) {
            // Verify employee status
            if ($user->employee && in_array($user->employee->Status, ['Inactive', 'Terminated'])) {
                return back()->withInput()->with('error', 'Your employee account is currently marked as ' . $user->employee->Status . '. Please contact HR.');
            }

            Auth::login($user, $remember);
            $request->session()->regenerate();

            // Update LastLogin timestamp
            $user->update(['LastLogin' => now()]);

            return redirect()->intended(route('dashboard'))->with('success', 'Welcome back, ' . ($user->employee ? $user->employee->FullName : $user->Username) . '!');
        }

        return back()->withInput()->with('error', 'Invalid username or password. Please try again.');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('info', 'You have been successfully signed out.');
    }
}
