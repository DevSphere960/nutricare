<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ChangePasswordRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Resources\PatientProfileResource;
use App\Models\User;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

#[Group('Authentication', 'Sign in, keep the session alive and change the password. Every other endpoint needs the bearer token returned by **Log in**.', weight: 1)]
class AuthController extends Controller
{
    private const TOKEN_ABILITIES = ['role:patient'];

    /**
     * Log In.
     *
     * Patients only. Nutritionist and admin accounts are refused.
     *
     * Returns a Sanctum bearer token. When `must_change_password` is true the app must
     * show the change-password screen; every other endpoint answers 423 until then.
     *
     * @unauthenticated
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $request->validate(['device_name' => ['required', 'string', 'max:120']]);

        $user = User::where('email', $request->string('email')->lower())->first();

        if (! $user || ! Hash::check($request->input('password'), $user->password) || ! $user->isPatient()) {
            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        if (! $user->isActive() || ! $user->patientProfile?->nutritionist?->isActive()) {
            throw ValidationException::withMessages(['email' => 'Your account is suspended. Please contact your clinic.']);
        }

        $user->forceFill(['last_login_at' => now()])->save();
        $token = $user->createToken($request->input('device_name'), self::TOKEN_ABILITIES, now()->addMinutes((int) config('sanctum.expiration', 43200)));

        return response()->json([
            'token' => $token->plainTextToken,
            'token_type' => 'Bearer',
            'expires_at' => $token->accessToken->expires_at?->toIso8601String(),
            'must_change_password' => (bool) $user->must_change_password,
            'user' => new PatientProfileResource($user->load('patientProfile.nutritionist.nutritionistProfile')),
        ]);
    }

    /**
     * Refresh Token.
     *
     * Issues a fresh token with a new expiry and revokes the one used for this call.
     */
    public function refresh(Request $request): JsonResponse
    {
        $user = $request->user();
        $old = $user->currentAccessToken();
        $token = $user->createToken($old->name, self::TOKEN_ABILITIES, now()->addMinutes((int) config('sanctum.expiration', 43200)));
        $old->delete();

        return response()->json([
            'token' => $token->plainTextToken,
            'token_type' => 'Bearer',
            'expires_at' => $token->accessToken->expires_at?->toIso8601String(),
        ]);
    }

    /**
     * Log Out.
     *
     * Revokes the token used for this call.
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logged out.']);
    }

    /**
     * Change Password.
     *
     * Required on first login. Revokes all other tokens and returns a new one.
     */
    public function changePassword(ChangePasswordRequest $request): JsonResponse
    {
        $user = $request->user();
        $user->forceFill([
            'password' => $request->input('password'),
            'must_change_password' => false,
            'password_changed_at' => now(),
        ])->save();

        $name = $user->currentAccessToken()->name;
        $user->tokens()->delete();
        $token = $user->createToken($name, self::TOKEN_ABILITIES, now()->addMinutes((int) config('sanctum.expiration', 43200)));

        return response()->json([
            'message' => 'Password updated.',
            'token' => $token->plainTextToken,
            'token_type' => 'Bearer',
            'expires_at' => $token->accessToken->expires_at?->toIso8601String(),
        ]);
    }
}
