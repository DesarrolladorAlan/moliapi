<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class OAuthLoginController extends Controller
{
    /**
     * Show the login form for OAuth2 authorization.
     */
    public function showLoginForm(Request $request)
    {
        return view('auth.login');
    }

    /**
     * Handle a login request for OAuth2 authorization.
     */
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (Auth::attempt($credentials)) {
            $request->session()->regenerate();

            // Redirect back to the intended URL (oauth/authorize)
            return redirect()->intended('/');
        }

        return back()->withErrors([
            'email' => 'Las credenciales proporcionadas no coinciden con nuestros registros.',
        ])->onlyInput('email');
    }
}
