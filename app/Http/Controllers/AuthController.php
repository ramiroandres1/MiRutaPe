<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    private const DEMO = [
        'pasajero' => 'pasajero@miruta.pe',
        'chofer' => 'chofer@miruta.pe',
        'propietario' => 'dueno@miruta.pe',
        'admin' => 'admin@miruta.pe',
    ];

    public function login()
    {
        return view('auth.login');
    }

    public function entrar(Request $request)
    {
        $datos = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (! Auth::attempt($datos, $request->boolean('recordar'))) {
            return back()->withErrors(['email' => 'El correo o la contraseña no son correctos.'])->onlyInput('email');
        }
        $request->session()->regenerate();

        return redirect()->intended(Auth::user()->inicioSegunRol());
    }

    public function registro()
    {
        return view('auth.registro');
    }

    public function registrar(Request $request)
    {
        $datos = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'dni' => ['required', 'digits:8', 'unique:users,dni'],
            'telefono' => ['nullable', 'digits:9'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
            'privacidad' => ['accepted'],
        ], [
            'dni.unique' => 'Ya existe una cuenta con ese DNI.',
            'email.unique' => 'Ya existe una cuenta con ese correo.',
            'privacidad.accepted' => 'Debes aceptar la política de privacidad.',
        ]);

        $user = User::create([...$datos, 'rol' => 'pasajero']);
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('pasajero.inicio')->with('ok', '¡Bienvenido a Mi Ruta Pe, '.$user->primerNombre().'!');
    }

    /** Entrada rápida para la demostración (solo con APP_DEMO=true). */
    public function demo(Request $request, string $rol)
    {
        abort_unless(config('app.demo') && isset(self::DEMO[$rol]), 404);
        if (Auth::check()) {
            Auth::logout();
            $request->session()->invalidate();
        }
        Auth::login(User::where('email', self::DEMO[$rol])->firstOrFail());
        $request->session()->regenerate();

        return redirect(Auth::user()->inicioSegunRol());
    }

    public function salir(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
