<?php
namespace App\Http\Controllers\Auth;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\ViewUsuario;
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
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $this->validateLogin($request);
        $key = Str::lower($request->input('username')) . '|' . $request->ip();

        // Verificar si el usuario ha excedido los intentos de inicio de sesión
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);
            return back()->withErrors([
                'username' => "Demasiados intentos de inicio de sesión. Inténtalo de nuevo en $seconds segundos."
            ])->withInput();
        }

        //Consultar a vista view_usuarios

        $user = User::with(['area', 'estado'])
                ->where('nombre', $request->username)->first();
        if (!$user) {
            RateLimiter::hit($key, 60); // incrementar el contador de fallos
            return back()->withErrors([
                'username' => 'Las credenciales proporcionadas no son correctas.',
            ])->withInput($request->only('username'));
        }

        // Verificar si el usuario está activo antes de dejarlo entrar
        if ($user->estado && $user->estado->nombre !== 'Activo') {
            return back()->withErrors([
                'username' => 'Tu cuenta se encuentra ' . $user->estado->nombre . '. Contacta al administrador.'
            ])->withInput();
        }

        // Verificar password con bcrypt
        if (!Hash::check($request->password, $user->password)) {
            RateLimiter::hit($key, 60); // incrementar el contador de fallos
            return back()->withErrors([
                'password' => 'Contraseña incorrecta.'
            ])->withInput();
        }

        // Login exitoso: reiniciar contador de intentos
        RateLimiter::clear($key);

        // Guardar el nombre del área en la sesión para acceso rápido si lo deseas
        session(['user_area' => $user->area->nombre ?? 'Sin Área']);


        // Iniciar sesión
        Auth::login($user);

        // Regenerar sesión por seguridad
        $request->session()->regenerate();

        // Redirigir a la ruta deseada después del login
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
