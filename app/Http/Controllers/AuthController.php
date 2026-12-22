<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function show()
    {
        return view('login');
    }

    public function login(Request $r)
    {
        $cred = [
            'username' => strtolower(trim((string) $r->input('username'))),
            'password' => (string) $r->input('password'),
        ];
        if (Auth::attempt($cred)) {
            $r->session()->regenerate();
            return redirect(Auth::user()->role === 'admin' ? '/admin' : '/');
        }
        return back()->with('msg', 'Wrong username or password');
    }

    public function logout(Request $r)
    {
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();
        return redirect('/login');
    }
}
