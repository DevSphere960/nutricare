<?php

namespace App\Http\Controllers;

use App\Http\Requests\Nutritionist\SendNotificationRequest;
use App\Models\PushNotification;
use App\Models\User;
use App\Services\PushNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class NotificationController extends Controller
{
    public function index(Request $request): Response
    {
        $me = $request->user();

        // One row per dispatch: broadcasts are grouped by batch id.
        $history = PushNotification::where('sender_id', $me->id)
            ->select([
                DB::raw('COALESCE(batch_id, CONCAT(\'single-\', id)) as grp'),
                DB::raw('MIN(id) as id'),
                DB::raw('MAX(title) as title'),
                DB::raw('MAX(body) as body'),
                DB::raw('MAX(action_route) as action_route'),
                DB::raw('MAX(batch_id) as batch_id'),
                DB::raw('MIN(patient_id) as patient_id'),
                DB::raw('COUNT(*) as recipients'),
                DB::raw("SUM(CASE WHEN status = 'sent' THEN 1 ELSE 0 END) as sent_count"),
                DB::raw("SUM(CASE WHEN status = 'stored' THEN 1 ELSE 0 END) as stored_count"),
                DB::raw("SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed_count"),
                DB::raw('SUM(CASE WHEN read_at IS NOT NULL THEN 1 ELSE 0 END) as opened_count'),
                DB::raw('MAX(created_at) as created_at'),
            ])
            ->groupBy('grp')
            ->orderByDesc(DB::raw('MAX(created_at)'))
            ->paginate(15);

        $names = User::whereIn('id', collect($history->items())->pluck('patient_id'))->pluck('name', 'id');
        $history->through(fn ($r) => [
            'id' => $r->id,
            'title' => $r->title,
            'body' => $r->body,
            'action_route' => $r->action_route,
            'broadcast' => (bool) $r->batch_id,
            'patient' => $r->batch_id ? null : ($names[$r->patient_id] ?? null),
            'recipients' => (int) $r->recipients,
            'sent' => (int) $r->sent_count,
            'stored' => (int) $r->stored_count,
            'failed' => (int) $r->failed_count,
            'opened' => (int) $r->opened_count,
            'created_at' => \Carbon\Carbon::parse($r->created_at)->toIso8601String(),
        ]);

        return Inertia::render('Notifications/Index', [
            'history' => $history,
            'patients' => User::patientsOf($me->id)->where('status', 'active')->orderBy('name')->get(['id', 'name'])->map(fn ($p) => ['id' => $p->id, 'name' => $p->name, 'initials' => $p->initials]),
            'routes' => PushNotification::ROUTES,
            'templates' => [
                ['title' => 'Time to log lunch', 'body' => 'Scan the menu QR or add your plate so we can check it against your lunch target.', 'action_route' => 'meal_log'],
                ['title' => 'New goals are ready', 'body' => 'I have updated your daily and weekly goals. Take a look before your next meal.', 'action_route' => 'goal_update'],
                ['title' => 'Great week!', 'body' => 'Most of your plates were green this week. Keep it up!', 'action_route' => 'progress'],
                ['title' => 'Hydration reminder', 'body' => 'You are behind on water today. A glass now helps.', 'action_route' => 'general'],
            ],
        ]);
    }

    public function store(SendNotificationRequest $request, PushNotificationService $push): RedirectResponse
    {
        $me = $request->user();
        $d = $request->validated();

        if ($d['audience'] === 'single') {
            $patient = User::patientsOf($me->id)->where('status', 'active')->findOrFail($d['patient_id']);
            $push->send($patient, $d['title'], $d['body'], $d['action_route'], $me);

            return back()->with('success', "Notification sent to {$patient->name}.");
        }

        $patients = User::patientsOf($me->id)->where('status', 'active')->get();
        abort_if($patients->isEmpty(), 422, 'You have no active patients.');
        $push->broadcast($patients, $d['title'], $d['body'], $d['action_route'], $me);

        return back()->with('success', "Notification broadcast to {$patients->count()} patients.");
    }
}
