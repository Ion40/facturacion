<?php
namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function index(): View
    {
        //dd("llegue al controlador");
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $this->validateLogin($request);

        // Llave para el Rate Limit (basada en el login_user)
        $key = Str::lower($request->input('username')) . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);
            return back()->withErrors([
                'username' => "Demasiados intentos. Inténtalo de nuevo en $seconds segundos."
            ])->withInput();
        }

        // 1. CORRECCIÓN: Buscamos por 'login_user', no por 'nombre'
        $user = User::with(['estado'])
            ->where('login_user', $request->username)
            ->first();

        if (!$user) {
            RateLimiter::hit($key, 60);
            return back()->withErrors([
                'username' => 'Las credenciales proporcionadas no son correctas.',
            ])->withInput($request->only('username'));
        }

        // 3. CORRECCIÓN: Comparación de estado (Coincidir con el Seeder 'ACTIVO')
        if ($user->estado && strtoupper($user->estado->nombre_estado) !== 'ACTIVO') {
            return back()->withErrors([
                'username' => 'Tu cuenta se encuentra ' . $user->estado->nombre_estado . '. Contacta al administrador.'
            ])->withInput();
        }

        // Verificar password
        if (!Hash::check($request->password, $user->password)) {
            RateLimiter::hit($key, 60);
            return back()->withErrors([
                'password' => 'Contraseña incorrecta.'
            ])->withInput();
        }

        RateLimiter::clear($key);

        // Iniciar sesión
        Auth::login($user);

        $request->session()->regenerate();

        return redirect()->route('users.profile');
    }

    public function validateLogin(Request $request)
    {
        $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);
    }

    public function logout(Request $request)
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
