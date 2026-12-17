<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;

class AuthController extends Controller
{
    public function form()
    {
        return view('auth.login');
    }

    public function login(LoginRequest $request)
    {
        $key = 'login:'.hash('sha256', mb_strtolower($request->string('login')).'|'.$request->ip());
        if (RateLimiter::tooManyAttempts($key, 5)) {
            return back()->withErrors(['login' => 'Повторите вход через '.RateLimiter::availableIn($key).' сек.'])->withInput($request->only('login'));
        }
        if (! Auth::attempt($request->only('login', 'password'))) {
            RateLimiter::hit($key, 60);
            $message = RateLimiter::tooManyAttempts($key, 5) ? 'Повторите вход через '.RateLimiter::availableIn($key).' сек.' : 'Неверный логин или пароль';

            return back()->withErrors(['login' => $message])->withInput($request->only('login'));
        }
        RateLimiter::clear($key);
        $request->session()->regenerate();

        return redirect()->intended('/admin/polls');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/admin/login');
    }
}
