<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function edit(): View
    {
        return view('settings.edit');
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($request->user())],
        ]);

        $request->user()->update($data);

        return back()->with('success', 'Perfil atualizado.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => $request->user()->password ? ['required', 'current_password'] : ['nullable'],
            'password' => ['required', 'confirmed', Password::min(8), ...($request->user()->password ? ['different:current_password'] : [])],
        ], [], ['current_password' => 'senha atual', 'password' => 'nova senha']);

        $wasProvisional = $request->user()->must_change_password;
        $request->user()->update(['password' => $data['password'], 'must_change_password' => false]);
        $request->session()->regenerate();

        return $wasProvisional
            ? redirect()->route('dashboard')->with('success', 'Senha definida. Bem-vindo(a)!')
            : back()->with('success', 'Senha alterada.');
    }

    public function updateTheme(Request $request): RedirectResponse
    {
        $data = $request->validate(['theme' => ['required', Rule::in(array_keys(User::THEMES))]]);

        $request->user()->update($data);

        return back();
    }
}
