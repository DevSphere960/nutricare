<?php

namespace App\Services;

use App\Jobs\SendPushNotification;
use App\Models\PushNotification;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Stores every notification (in-app inbox) and queues delivery through FCM.
 */
class PushNotificationService
{
    public function send(User $patient, string $title, string $body, string $route = 'general', ?User $sender = null, array $data = [], ?string $batchId = null): PushNotification
    {
        $n = PushNotification::create([
            'patient_id' => $patient->id,
            'sender_id' => $sender?->id,
            'batch_id' => $batchId,
            'title' => $title,
            'body' => $body,
            'action_route' => $route,
            'data' => $data ?: null,
            'status' => 'queued',
        ]);

        SendPushNotification::dispatch($n->id)->afterCommit();

        return $n;
    }

    /** @param Collection<int, User> $patients */
    public function broadcast(Collection $patients, string $title, string $body, string $route, User $sender, array $data = []): string
    {
        $batch = (string) Str::uuid();
        foreach ($patients as $p) {
            $this->send($p, $title, $body, $route, $sender, $data, $batch);
        }

        return $batch;
    }
}
