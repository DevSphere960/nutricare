<?php

namespace App\Jobs;

use App\Models\DeviceToken;
use App\Models\PushNotification;
use App\Services\FcmNotificationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class SendPushNotification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public array $backoff = [10, 60, 300];

    public function __construct(public int $notificationId) {}

    public function handle(FcmNotificationService $fcm): void
    {
        $n = PushNotification::find($this->notificationId);
        if (! $n || $n->status === 'sent') {
            return;
        }

        $tokens = DeviceToken::where('user_id', $n->patient_id)->get();

        if (! $fcm->isConfigured() || $tokens->isEmpty()) {
            $n->update([
                'status' => 'stored',
                'error' => $tokens->isEmpty() ? 'No registered device token.' : 'FCM is not configured; kept in the in-app inbox.',
            ]);

            return;
        }

        $data = array_merge($n->data ?? [], [
            'notification_id' => $n->id,
            'action_route' => $n->action_route,
        ]);

        $ok = false;
        $errors = [];
        foreach ($tokens as $t) {
            $res = $fcm->sendToToken($t->token, $n->title, $n->body, $data);
            if ($res['ok']) {
                $ok = true;
                $t->update(['last_used_at' => now()]);
            } else {
                $errors[] = $res['error'];
                if ($res['unregistered']) {
                    $t->delete();
                }
            }
        }

        $n->update([
            'status' => $ok ? 'sent' : 'failed',
            'sent_at' => $ok ? now() : null,
            'error' => $errors ? implode('; ', array_unique($errors)) : null,
        ]);
    }

    public function failed(Throwable $e): void
    {
        PushNotification::whereKey($this->notificationId)->update([
            'status' => 'failed',
            'error' => mb_substr($e->getMessage(), 0, 250),
        ]);
    }
}
