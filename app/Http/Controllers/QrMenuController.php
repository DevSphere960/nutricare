<?php

namespace App\Http\Controllers;

use App\Http\Requests\QrMenu\BasketRequest;
use App\Models\MealLog;
use App\Models\RestaurantQrCode;
use App\Services\MealLogService;
use App\Services\QrMenuService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Customer-facing web QR menu (/m/{token}). Anyone can browse it; a NutriCare patient who
 * signs in with their app credentials also sees personal zones and can log the meal.
 */
class QrMenuController extends Controller
{
    public function __construct(private QrMenuService $menus) {}

    public function show(Request $request, string $token): Response
    {
        $code = $this->menus->resolve($token);
        $user = $request->user();
        $patient = $user?->isPatient() && ! $user->must_change_password ? $user : null;
        $mealType = $request->validate(['meal' => ['nullable', Rule::in(MealLog::TYPES)]])['meal'] ?? null;
        $locale = app()->getLocale();

        $this->menus->recordScan($code, 'web', $patient, $locale, $request->ip());

        return Inertia::render('QrMenu/Show', [
            'token' => $token,
            'locale' => $locale,
            'menu' => $this->menus->menu($code->restaurant, $locale, $patient, $mealType),
            'patient' => $patient ? ['name' => $patient->name, 'first_name' => explode(' ', $patient->name)[0]] : null,
            'staffSignedIn' => $user && ! $user->isPatient(),
            'appLinks' => collect(config('services.mobile_app'))->filter(fn ($url) => $url && $url !== '#')->all(),
            'rules' => [
                'salt_per_sodium' => config('menu.salt_per_sodium'),
                'significant_nrv_share' => config('menu.significant_nrv_share'),
                'filters' => config('menu.filters'),
            ],
        ]);
    }

    /** Signed-in patient's landing page: the restaurants they recently logged meals from. */
    public function home(Request $request): Response
    {
        $patient = $request->user();
        $meals = $patient->meals()->whereNotNull('restaurant_id')->with('restaurant.qrCodes')->latest('logged_at')->limit(20)->get();

        return Inertia::render('QrMenu/Home', [
            'locale' => app()->getLocale(),
            'patient' => ['name' => $patient->name],
            'meals' => $meals->map(fn (MealLog $m) => [
                'id' => $m->id,
                'title' => $m->title,
                'meal_type' => $m->meal_type,
                'logged_at' => $m->logged_at->toIso8601String(),
                'calories' => $m->calories,
                'zone' => $m->zone,
                'restaurant' => $m->restaurant?->name,
            ]),
            'restaurants' => $meals->pluck('restaurant')->filter(fn ($r) => $r?->isPublished())->unique('id')->values()
                ->map(fn ($r) => [
                    'name' => $r->name,
                    'logo_url' => $r->logoUrl(),
                    'city' => $r->city,
                    'token' => $r->qrCodes->firstWhere('is_active', true)?->token,
                ])
                ->filter(fn (array $r) => $r['token'])
                ->values(),
        ]);
    }

    /** Totals and zone of the current plate; nothing is saved. */
    public function preview(BasketRequest $request, string $token): JsonResponse
    {
        $restaurant = $this->menus->resolve($token)->restaurant;
        $data = $request->validated();
        $basket = $this->menus->basket($restaurant, $data['items'], app()->getLocale());
        $zone = $this->menus->evaluateBasket($request->user(), $basket, $data['meal_type'], app()->getLocale());

        return response()->json(['data' => [
            'totals' => collect($basket)->only(['calories', 'protein_g', 'carbs_g', 'fat_g', 'fiber_g', 'sodium_mg', 'micronutrients'])->all(),
            'zone' => $zone,
        ]]);
    }

    public function storeMeal(BasketRequest $request, string $token, MealLogService $meals): RedirectResponse
    {
        $restaurant = $this->menus->resolve($token)->restaurant;
        $data = $request->validated();
        $basket = $this->menus->basket($restaurant, $data['items'], app()->getLocale());

        $meal = $meals->log($request->user(), $basket + ['meal_type' => $data['meal_type'], 'notes' => $data['notes'] ?? null]);

        return back()
            ->with('success', __('menu.meal_logged'))
            ->with('meal', ['zone' => $meal->zone, 'reasons' => $meal->zone_reasons, 'title' => $meal->title, 'calories' => $meal->calories]);
    }

    /** Used by the patient sign-in to bring them back to the menu they came from. */
    public static function tokenIsValid(?string $token): bool
    {
        return is_string($token) && RestaurantQrCode::where('token', $token)->where('is_active', true)->exists();
    }
}
