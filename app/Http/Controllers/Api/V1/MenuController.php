<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\MealLog;
use App\Models\MenuItem;
use App\Services\MenuPresenter;
use App\Services\QrMenuService;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

#[Group('QR Menu', 'Restaurant menus opened from a QR code. The QR code encodes `https://<host>/m/{token}`: take the last path segment as `token`. Values are per serving, as declared by the restaurant; format them with the EU/TGK rounding rules.', weight: 5)]
class MenuController extends Controller
{
    public function __construct(private QrMenuService $menus) {}

    /**
     * Get a Menu (public).
     *
     * The menu without personal zones. No token needed.
     *
     * @unauthenticated
     */
    public function show(Request $request, string $token): JsonResponse
    {
        $locale = $this->locale($request);

        return response()->json(['data' => $this->menus->menu($this->menus->resolve($token)->restaurant, $locale)]);
    }

    /**
     * Get My Menu.
     *
     * The menu with every dish scored for the signed-in patient: `zone` (as it would be for
     * `meal_type`) and `allergy_alert` (allergen codes that match the patient's allergy notes).
     */
    public function personal(Request $request, string $token): JsonResponse
    {
        $data = $request->validate([
            /** Meal to score dishes against. Defaults to the meal for the current time of day. */
            'meal_type' => ['nullable', Rule::in(MealLog::TYPES)],
        ]);
        $locale = $this->locale($request);
        $code = $this->menus->resolve($token);
        $this->menus->recordScan($code, 'app', $request->user(), $locale, $request->ip());

        return response()->json(['data' => $this->menus->menu($code->restaurant, $locale, $request->user(), $data['meal_type'] ?? null)]);
    }

    /**
     * Get a Dish.
     *
     * One dish with its full nutrient panel, by id.
     */
    public function item(Request $request, int $item, MenuPresenter $presenter): JsonResponse
    {
        $dish = MenuItem::with(['nutrients', 'restaurant.user'])->where('is_available', true)->findOrFail($item);
        abort_unless($dish->restaurant->isPublished() && $dish->restaurant->user?->isActive(), 404);
        $locale = $this->locale($request);

        return response()->json(['data' => $presenter->item($dish, $locale, $dish->restaurant->show_prices) + [
            'restaurant' => ['id' => $dish->restaurant->id, 'name' => $dish->restaurant->name],
        ]]);
    }

    /** `?locale=tr|en`, otherwise the Accept-Language header; Turkish by default. */
    private function locale(Request $request): string
    {
        $locale = $request->query('locale');

        return in_array($locale, config('menu.locales'), true) ? $locale : ($request->getPreferredLanguage(config('menu.locales')) ?? 'tr');
    }
}
