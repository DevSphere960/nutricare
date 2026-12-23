<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Requests\Restaurant\SaveMenuItemRequest;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\Nutrient;
use App\Services\MenuItemService;
use App\Services\MenuPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MenuItemController extends RestaurantAreaController
{
    public function __construct(private MenuItemService $items, private MenuPresenter $presenter) {}

    public function create(Request $request): Response
    {
        return $this->editor($request, null);
    }

    public function store(SaveMenuItemRequest $request): RedirectResponse
    {
        $item = $this->items->save($this->restaurant($request), $request->validated(), $request->file('image'));

        return $this->saved($item);
    }

    public function edit(Request $request, int $item): Response
    {
        return $this->editor($request, $this->restaurant($request)->items()->with('nutrients')->findOrFail($item));
    }

    public function update(SaveMenuItemRequest $request, int $item): RedirectResponse
    {
        $restaurant = $this->restaurant($request);
        $model = $this->items->save($restaurant, $request->validated(), $request->file('image'), $restaurant->items()->findOrFail($item));

        return $this->saved($model);
    }

    public function toggleAvailability(Request $request, int $item): RedirectResponse
    {
        $model = $this->restaurant($request)->items()->findOrFail($item);
        $model->update(['is_available' => ! $model->is_available]);

        return back()->with('success', __($model->is_available ? 'menu.item_available' : 'menu.item_hidden'));
    }

    public function destroy(Request $request, int $item): RedirectResponse
    {
        $this->items->delete($this->restaurant($request)->items()->findOrFail($item));

        return redirect()->route('restaurant.menu')->with('success', __('menu.item_deleted'));
    }

    private function saved(MenuItem $item): RedirectResponse
    {
        $message = $item->hasEnergyWarning()
            ? __('menu.item_saved_warning', ['pct' => (int) round($item->energyDeviation() * 100)])
            : __('menu.item_saved');

        return redirect()->route('restaurant.menu')->with($item->hasEnergyWarning() ? 'error' : 'success', $message);
    }

    private function editor(Request $request, ?MenuItem $item): Response
    {
        $restaurant = $this->restaurant($request);
        $locale = app()->getLocale();

        return Inertia::render('Restaurant/ItemEditor', [
            'item' => $item ? [
                'id' => $item->id,
                'menu_category_id' => $item->menu_category_id,
                'name' => MenuItemService::translations($item->getTranslations('name')),
                'description' => MenuItemService::translations($item->getTranslations('description')),
                'contents' => MenuItemService::translations($item->getTranslations('contents')),
                'serving_label' => MenuItemService::translations($item->getTranslations('serving_label')),
                'price' => $item->price,
                'serving_size_g' => $item->serving_size_g,
                'energy_kcal' => $item->energy_kcal,
                'fat_g' => $item->fat_g,
                'saturates_g' => $item->saturates_g,
                'carbs_g' => $item->carbs_g,
                'sugars_g' => $item->sugars_g,
                'fiber_g' => $item->fiber_g,
                'protein_g' => $item->protein_g,
                'salt_g' => round($item->saltG(), 3),
                'nutrients' => $item->nutrients->mapWithKeys(fn (Nutrient $n) => [$n->code => (float) $n->pivot->amount_per_serving]),
                'allergens' => $item->allergens ?? [],
                'allergen_free_confirmed' => $item->allergen_free_confirmed,
                'dietary_tags' => $item->dietary_tags ?? [],
                'nutrition_source' => $item->nutrition_source,
                'nutrition_reference' => $item->nutrition_reference,
                'nutrition_updated_at' => $item->nutrition_updated_at?->toIso8601String(),
                'image_url' => $item->imageUrl(),
                'is_available' => $item->is_available,
                'is_featured' => $item->is_featured,
            ] : null,
            'categories' => $restaurant->categories()->orderBy('parent_id')->orderBy('sort_order')->get()
                ->map(fn (MenuCategory $c) => ['id' => $c->id, 'parent_id' => $c->parent_id, 'name' => $c->getTranslation('name', $locale)]),
            'preselectCategory' => $request->integer('category') ?: null,
            'catalogue' => $this->presenter->catalogue($locale),
            'vocabulary' => $this->presenter->vocabulary($locale),
            'currency' => $restaurant->currency,
            'rules' => [
                'energy_factors' => config('menu.energy_factors'),
                'energy_tolerance' => config('menu.energy_tolerance'),
                'energy_tolerance_kcal' => config('menu.energy_tolerance_kcal'),
                'salt_per_sodium' => config('menu.salt_per_sodium'),
                'significant_nrv_share' => config('menu.significant_nrv_share'),
            ],
        ]);
    }
}
