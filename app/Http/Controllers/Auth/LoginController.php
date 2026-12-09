<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(Request $request): View
    {
        // Повернення на сторінку готелю після входу (лише внутрішні адреси).
        $redirect = (string) $request->query('redirect', '');
        if ($redirect !== '' && Str::startsWith($redirect, url('/'))) {
            $request->session()->put('url.intended', $redirect);
        }

        return view('auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        if (! Auth::attempt($request->only('email', 'password'), $request->boolean('remember'))) {
            return back()
                ->withErrors(['email' => 'Невірна електронна адреса або пароль.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();
        $user = $request->user();

        $default = $user->isAdmin() ? route('admin.dashboard') : route('account');

        return redirect()->intended($default)->with('success', "Ви увійшли як {$user->name}.");
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('success', 'Ви вийшли з облікового запису.');
    }
}
