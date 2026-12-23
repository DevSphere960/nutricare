<?php

namespace App\Http\Middleware;

use App\Models\Conversation;
use App\Models\Message;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'appName' => config('app.name'),
            'timezone' => config('app.timezone'),
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role,
                    'initials' => $user->initials,
                    'avatar_url' => $user->avatar_url,
                    'title' => $user->isNutritionist() ? $user->nutritionistProfile?->title : null,
                    'restaurant' => $user->isRestaurant() && $user->restaurant ? [
                        'name' => $user->restaurant->name,
                        'logo_url' => $user->restaurant->logoUrl(),
                    ] : null,
                ] : null,
            ],
            'locale' => fn () => app()->getLocale(),
            'unreadMessages' => fn () => $user?->isNutritionist()
                ? Message::whereIn('conversation_id', Conversation::where('nutritionist_id', $user->id)->select('id'))
                    ->where('sender_id', '!=', $user->id)->whereNull('read_at')->count()
                : 0,
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'meal' => fn () => $request->session()->get('meal'),
            ],
            'reverb' => [
                'key' => config('broadcasting.connections.reverb.key'),
                'host' => config('broadcasting.connections.reverb.options.host'),
                'port' => config('broadcasting.connections.reverb.options.port'),
                'scheme' => config('broadcasting.connections.reverb.options.scheme'),
            ],
        ];
    }
}
