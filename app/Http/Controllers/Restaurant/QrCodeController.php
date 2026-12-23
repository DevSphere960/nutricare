<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Requests\Restaurant\SaveQrCodeRequest;
use App\Models\RestaurantQrCode;
use App\Services\QrCodeRenderer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

/** QR codes of the restaurant: one per table, entrance or takeaway counter. */
class QrCodeController extends RestaurantAreaController
{
    public function __construct(private QrCodeRenderer $renderer) {}

    public function index(Request $request): Response
    {
        $restaurant = $this->restaurant($request);

        return Inertia::render('Restaurant/QrCodes', [
            'restaurant' => ['name' => $restaurant->name, 'logo_url' => $restaurant->logoUrl(), 'published' => $restaurant->isPublished()],
            'codes' => $restaurant->qrCodes()->orderBy('id')->get()->map(fn (RestaurantQrCode $c) => [
                'id' => $c->id,
                'label' => $c->label,
                'url' => $c->url(),
                'svg' => $this->renderer->svg($c->url(), 480),
                'is_active' => $c->is_active,
                'scans_count' => $c->scans_count,
                'last_scanned_at' => $c->last_scanned_at?->toIso8601String(),
            ]),
        ]);
    }

    public function store(SaveQrCodeRequest $request): RedirectResponse
    {
        $this->restaurant($request)->qrCodes()->create($request->validated() + ['is_active' => true]);

        return back()->with('success', __('menu.qr_saved'));
    }

    public function update(SaveQrCodeRequest $request, int $code): RedirectResponse
    {
        $this->restaurant($request)->qrCodes()->findOrFail($code)->update($request->validated());

        return back()->with('success', __('menu.qr_saved'));
    }

    /** Issues a new token: the printed code stops working (e.g. a misprinted or misused card). */
    public function rotate(Request $request, int $code): RedirectResponse
    {
        $this->restaurant($request)->qrCodes()->findOrFail($code)->update(['token' => RestaurantQrCode::newToken()]);

        return back()->with('success', __('menu.qr_rotated'));
    }

    public function destroy(Request $request, int $code): RedirectResponse
    {
        $restaurant = $this->restaurant($request);
        if ($restaurant->qrCodes()->count() <= 1) {
            throw ValidationException::withMessages(['code' => __('menu.qr_last')]);
        }
        $restaurant->qrCodes()->findOrFail($code)->delete();

        return back()->with('success', __('menu.qr_deleted'));
    }

    public function download(Request $request, int $code, string $format): HttpResponse
    {
        $qr = $this->restaurant($request)->qrCodes()->findOrFail($code);
        $name = Str::slug($this->restaurant($request)->name.'-'.$qr->label).'-qr.'.$format;

        return $format === 'svg'
            ? response($this->renderer->svg($qr->url(), 1200), 200, ['Content-Type' => 'image/svg+xml', 'Content-Disposition' => "attachment; filename=\"{$name}\""])
            : response($this->renderer->png($qr->url()), 200, ['Content-Type' => 'image/png', 'Content-Disposition' => "attachment; filename=\"{$name}\""]);
    }
}
