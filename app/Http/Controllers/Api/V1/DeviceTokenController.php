<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\FcmTokenRequest;
use App\Models\DeviceToken;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

#[Group('Notifications', weight: 8)]
class DeviceTokenController extends Controller
{
    /**
     * Register Device Token.
     *
     * Call after login and from FirebaseMessaging.onTokenRefresh. A token moves to the
     * current user if it was registered by someone else on the same device.
     */
    public function store(FcmTokenRequest $request): JsonResponse
    {
        $token = $request->input('token');
        DeviceToken::updateOrCreate(
            ['token_hash' => hash('sha256', $token)],
            ['user_id' => $request->user()->id, 'token' => $token, 'platform' => $request->input('platform'), 'last_used_at' => now()],
        );

        return response()->json(['message' => 'Device registered.']);
    }

    /**
     * Remove Device Token.
     *
     * Call this when the patient logs out.
     */
    public function destroy(Request $request): JsonResponse
    {
        $request->validate(['token' => ['required', 'string']]);
        DeviceToken::where('user_id', $request->user()->id)->where('token_hash', hash('sha256', $request->input('token')))->delete();

        return response()->json(['message' => 'Device removed.']);
    }
}
