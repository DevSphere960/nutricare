<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Controllers\QrMenuController;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\RestaurantQrCode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Patient sign-in for the web QR menu, with the same credentials as the mobile app.
 * Only patients can sign in here; staff use /login. A patient session only reaches the
 * QR menu routes (every other web area is role-guarded).
 */
class QrMenuLoginController extends Controller
{
    public function create(Request $request): Response|RedirectResponse
    {
        $token = $request->query('menu');
        $token = QrMenuController::tokenIsValid($token) ? $token : null;

        if ($request->user()?->isPatient()) {
            return $token ? redirect()->route('qr-menu.show', $token) : redirect()->route('qr-menu.home');
        }

        $restaurant = $token ? RestaurantQrCode::where('token', $token)->with('restaurant')->first()?->restaurant : null;

        return Inertia::render('QrMenu/Login', [
            'token' => $token,
            'locale' => app()->getLocale(),
            'restaurant' => $restaurant ? ['name' => $restaurant->name, 'logo_url' => $restaurant->logoUrl()] : null,
        ]);
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $credentials = $request->only('email', 'password');
        $credentials['email'] = mb_strtolower($credentials['email']);

        if (! Auth::attempt($credentials + ['role' => 'patient'], $request->boolean('remember'))) {
            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        $user = Auth::user();
        $nutritionist = $user->patientProfile?->nutritionist;
        if (! $user->isActive() || ! $nutritionist?->isActive()) {
            Auth::logout();
            throw ValidationException::withMessages(['email' => __('menu.suspended')]);
        }

        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();

        if ($user->must_change_password) {
            return redirect()->route('password.change');
        }

        $token = $request->input('menu');

        return QrMenuController::tokenIsValid($token)
            ? redirect()->route('qr-menu.show', $token)
            : redirect()->route('qr-menu.home');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $token = $request->input('menu');
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return QrMenuController::tokenIsValid($token)
            ? redirect()->route('qr-menu.show', $token)
            : redirect()->route('qr-menu.login');
    }
}
