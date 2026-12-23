<?php

namespace App\Http\Controllers\Restaurant;

use App\Models\MenuItem;
use App\Services\RestaurantInsights;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends RestaurantAreaController
{
    public function __invoke(Request $request, RestaurantInsights $insights): Response
    {
        $restaurant = $this->restaurant($request);
        $locale = app()->getLocale();

        $issues = $restaurant->items()->orderBy('sort_order')->get()
            ->map(fn (MenuItem $i) => [
                'id' => $i->id,
                'name' => $i->getTranslation('name', $locale),
                'energy_deviation' => $i->hasEnergyWarning() ? $i->energyDeviation() : null,
                'missing_english' => ! $i->getTranslationWithoutFallback('name', 'en'),
            ])
            ->filter(fn (array $row) => $row['energy_deviation'] !== null || $row['missing_english'])
            ->values();

        return Inertia::render('Restaurant/Dashboard', [
            'restaurant' => [
                'name' => $restaurant->name,
                'logo_url' => $restaurant->logoUrl(),
                'published' => $restaurant->isPublished(),
                'declared' => $restaurant->data_declaration_accepted_at !== null,
                'plan' => $restaurant->plan,
                'plan_ends_at' => $restaurant->plan_ends_at?->toDateString(),
                'plan_expired' => $restaurant->planExpired(),
                'menu_url' => $restaurant->qrCodes()->where('is_active', true)->first()?->url(),
            ],
            'stats' => $insights->summary($restaurant),
            'scansPerDay' => $insights->scansPerDay($restaurant),
            'topDishes' => $insights->topDishes($restaurant, $locale),
            'issues' => $issues->take(8),
            'issuesCount' => $issues->count(),
        ]);
    }
}
