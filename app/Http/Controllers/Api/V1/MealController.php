<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreMealRequest;
use App\Http\Resources\MealResource;
use App\Models\MealLog;
use App\Services\MealLogService;
use App\Services\QrMenuService;
use App\Services\ZoneEngine;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

#[Group('Meals', 'Log meals, preview a plate\'s zone before saving, and browse meal history. Each meal is scored **green**, **yellow** or **red**.', weight: 4)]
class MealController extends Controller
{
    /**
     * List Meals.
     *
     * Paginated, newest first. All filters are optional.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            /** @example 2026-11-01 */
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            /** breakfast, lunch, dinner or snack. */
            'meal_type' => ['nullable', Rule::in(MealLog::TYPES)],
            /** green, yellow or red. */
            'zone' => ['nullable', Rule::in(MealLog::ZONES)],
            'min_calories' => ['nullable', 'integer', 'min:0'],
            'max_calories' => ['nullable', 'integer', 'min:0'],
            'search' => ['nullable', 'string', 'max:80'],
            'per_page' => ['nullable', 'integer', 'between:5,100'],
        ]);

        $meals = $request->user()->meals()
            ->filter($filters)
            ->latest('logged_at')
            ->paginate($filters['per_page'] ?? 20)
            ->withQueryString();

        return MealResource::collection($meals);
    }

    /**
     * Log a Meal.
     *
     * Send as multipart/form-data when attaching a photo; `items` may then be a JSON string.
     * The response includes the computed zone and the reasons behind it.
     *
     * For dishes from a restaurant QR menu, send `menu_token` and `items: [{menu_item_id, quantity}]`
     * only: the server fills in the title and the nutrient values declared by the restaurant.
     */
    public function store(StoreMealRequest $request, MealLogService $service, QrMenuService $menus): JsonResponse
    {
        $data = $request->validated();
        if (! empty($data['menu_token'])) {
            $data = $this->withMenuValues($menus, $data);
        }

        $meal = $service->log($request->user(), $data, $request->file('photo'));

        return (new MealResource($meal))->additional([
            'zone_detail' => $meal->zoneDetail,
        ])->response()->setStatusCode(201);
    }

    /**
     * Preview a Plate.
     *
     * Scores a plate without saving it.
     *
     * Used by the plate builder: nothing is stored.
     *
     * For a restaurant QR menu basket send `meal_type`, `menu_token` and `items: [{menu_item_id, quantity}]`;
     * the response then also has `totals` computed from the restaurant's declared values.
     */
    public function preview(Request $request, ZoneEngine $zones, QrMenuService $menus): JsonResponse
    {
        if ($request->filled('menu_token')) {
            return $this->previewMenuPlate($request, $menus);
        }

        $data = $request->validate([
            'meal_type' => ['required', Rule::in(MealLog::TYPES)],
            'calories' => ['required', 'integer', 'min:0'],
            'protein_g' => ['required', 'numeric', 'min:0'],
            'carbs_g' => ['required', 'numeric', 'min:0'],
            'fat_g' => ['required', 'numeric', 'min:0'],
            'title' => ['nullable', 'string', 'max:160'],
            'items' => ['nullable', 'array'],
        ]);
        $user = $request->user()->loadMissing(['activeGoal', 'patientProfile']);

        return response()->json(['data' => $zones->evaluate($data, $data['meal_type'], $user->activeGoal, $user->patientProfile->allergyKeywords(), $data['items'] ?? null, $data['title'] ?? '')]);
    }

    /**
     * Get a Meal.
     */
    public function show(Request $request, int $meal): MealResource
    {
        return new MealResource($request->user()->meals()->findOrFail($meal));
    }

    /**
     * Delete a Meal.
     *
     * Only allowed within 24 hours of logging the meal.
     */
    public function destroy(Request $request, int $meal): JsonResponse
    {
        $m = $request->user()->meals()->findOrFail($meal);
        abort_if($m->created_at->lt(now()->subDay()), 422, 'Meals can only be deleted within 24 hours.');
        if ($m->photo_path) {
            Storage::disk('public')->delete($m->photo_path);
        }
        $m->delete();

        return response()->json(['message' => 'Meal deleted.']);
    }

    /** Totals and zone of a QR menu basket, with the inputs the saved meal will use. */
    private function previewMenuPlate(Request $request, QrMenuService $menus): JsonResponse
    {
        $data = $request->validate([
            'meal_type' => ['required', Rule::in(MealLog::TYPES)],
            'menu_token' => ['required', 'string', 'max:40'],
            'items' => ['required', 'array', 'min:1', 'max:30'],
            'items.*.menu_item_id' => ['required', 'integer'],
            'items.*.quantity' => ['nullable', 'numeric', 'between:0.25,10'],
        ]);
        $basket = $menus->basket($menus->resolve($data['menu_token'])->restaurant, $data['items'], $this->menuLocale($request));

        return response()->json(['data' => $menus->evaluateBasket($request->user(), $basket, $data['meal_type'], $this->menuLocale($request)) + [
            'totals' => collect($basket)->only(['calories', 'protein_g', 'carbs_g', 'fat_g', 'fiber_g', 'sodium_mg', 'micronutrients'])->all(),
        ]]);
    }

    /**
     * Replaces client-sent nutrient values with the restaurant's declared ones.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function withMenuValues(QrMenuService $menus, array $data): array
    {
        $basket = $menus->basket($menus->resolve($data['menu_token'])->restaurant, $data['items'], $this->menuLocale(request()));
        unset($data['menu_token'], $data['fiber_g'], $data['sodium_mg']);

        return array_merge($data, $basket, ['title' => $data['title'] ?? $basket['title']]);
    }

    private function menuLocale(Request $request): string
    {
        $locale = $request->input('locale');

        return in_array($locale, config('menu.locales'), true) ? $locale : 'tr';
    }
}
