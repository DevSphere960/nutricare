<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Requests\Restaurant\SaveCategoryRequest;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Services\MenuItemService;
use App\Services\MenuPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Menu overview: the two-level category tree and the dishes in it. */
class MenuController extends RestaurantAreaController
{
    public function index(Request $request, MenuPresenter $presenter): Response
    {
        $restaurant = $this->restaurant($request);
        $locale = app()->getLocale();

        return Inertia::render('Restaurant/Menu', [
            'categories' => $restaurant->categories()->orderBy('sort_order')->get()->map(fn (MenuCategory $c) => [
                'id' => $c->id,
                'parent_id' => $c->parent_id,
                'name' => $c->getTranslation('name', $locale),
                'translations' => [
                    'name' => MenuItemService::translations($c->getTranslations('name')),
                    'description' => MenuItemService::translations($c->getTranslations('description')),
                ],
                'is_active' => $c->is_active,
            ]),
            'items' => $restaurant->items()->orderBy('sort_order')->get()->map(fn (MenuItem $i) => [
                'id' => $i->id,
                'category_id' => $i->menu_category_id,
                'name' => $i->getTranslation('name', $locale),
                'has_english' => (bool) $i->getTranslationWithoutFallback('name', 'en'),
                'price' => $i->price,
                'energy_kcal' => $i->energy_kcal,
                'serving_size_g' => $i->serving_size_g,
                'image_url' => $i->imageUrl(),
                'is_available' => $i->is_available,
                'is_featured' => $i->is_featured,
                'energy_warning' => $i->hasEnergyWarning(),
                'allergens' => $i->allergens ?? [],
            ]),
            'currency' => $restaurant->currency,
            'vocabulary' => $presenter->vocabulary($locale),
        ]);
    }

    public function storeCategory(SaveCategoryRequest $request): RedirectResponse
    {
        $restaurant = $this->restaurant($request);
        $data = $request->validated();

        $restaurant->categories()->create([
            'parent_id' => $data['parent_id'] ?? null,
            'name' => MenuItemService::translations($data['name']),
            'description' => MenuItemService::translations($data['description'] ?? []),
            'is_active' => $data['is_active'] ?? true,
            'sort_order' => (int) $restaurant->categories()->where('parent_id', $data['parent_id'] ?? null)->max('sort_order') + 1,
        ]);

        return back()->with('success', __('menu.category_saved'));
    }

    public function updateCategory(SaveCategoryRequest $request, int $category): RedirectResponse
    {
        $model = $this->restaurant($request)->categories()->findOrFail($category);
        $data = $request->validated();

        $model->update([
            'parent_id' => $data['parent_id'] ?? null,
            'name' => MenuItemService::translations($data['name']),
            'description' => MenuItemService::translations($data['description'] ?? []),
            'is_active' => $data['is_active'] ?? $model->is_active,
        ]);

        return back()->with('success', __('menu.category_saved'));
    }

    public function destroyCategory(Request $request, int $category): RedirectResponse
    {
        $model = $this->restaurant($request)->categories()->withCount(['children', 'items'])->findOrFail($category);

        if ($model->children_count || $model->items_count) {
            throw ValidationException::withMessages(['category' => __('menu.category_not_empty')]);
        }
        $model->delete();

        return back()->with('success', __('menu.category_deleted'));
    }

    /** Saves the order of categories or dishes: ids in their new order. */
    public function reorder(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', 'in:categories,items'],
            'ids' => ['required', 'array', 'max:500'],
            'ids.*' => ['integer'],
        ]);
        $restaurant = $this->restaurant($request);
        $query = $data['type'] === 'categories' ? $restaurant->categories() : $restaurant->items();
        $owned = (clone $query)->whereIn('id', $data['ids'])->pluck('id')->all();

        foreach (array_values(array_intersect($data['ids'], $owned)) as $position => $id) {
            (clone $query)->whereKey($id)->update(['sort_order' => $position]);
        }

        return back()->with('success', __('menu.order_saved'));
    }
}
