<?php

namespace App\Http\Controllers;

use App\Http\Requests\Api\SendMessageRequest;
use App\Http\Resources\MessageResource;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use App\Services\ChatService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ChatController extends Controller
{
    public function __construct(private ChatService $chat) {}

    public function index(Request $request, ?Conversation $conversation = null): Response
    {
        $me = $request->user();
        if ($conversation) {
            abort_unless($conversation->nutritionist_id === $me->id, 404);
        }

        // Make sure every assigned patient has a thread.
        User::patientsOf($me->id)->with('patientProfile')->get()->each(fn ($p) => Conversation::forPatient($p));

        $threads = Conversation::where('nutritionist_id', $me->id)
            ->whereHas('patient')
            ->with(['patient:id,name,avatar_path,status', 'latestMessage'])
            ->withCount(['messages as unread' => fn ($q) => $q->where('sender_id', '!=', $me->id)->whereNull('read_at')])
            ->orderByRaw('last_message_at IS NULL, last_message_at DESC')
            ->get()
            ->map(fn (Conversation $c) => [
                'id' => $c->id,
                'patient' => ['id' => $c->patient->id, 'name' => $c->patient->name, 'initials' => $c->patient->initials, 'avatar_url' => $c->patient->avatar_url, 'status' => $c->patient->status],
                'last' => $c->latestMessage ? [
                    'body' => $c->latestMessage->body ?? ('📎 '.$c->latestMessage->attachment_name),
                    'mine' => $c->latestMessage->sender_id === $me->id,
                    'created_at' => $c->latestMessage->created_at->toIso8601String(),
                ] : null,
                'unread' => $c->unread,
            ]);

        $active = $conversation ?? ($threads->first() ? Conversation::find($threads->first()['id']) : null);
        $messages = [];
        if ($active) {
            $this->chat->markRead($active, $me);
            $messages = MessageResource::collection(
                $active->messages()->with('sender')->orderByDesc('id')->limit(60)->get()->reverse()->values()
            )->resolve();
        }

        return Inertia::render('Chat/Index', [
            'threads' => $threads,
            'activeId' => $active?->id,
            'messages' => $messages,
            'hasMore' => $active ? $active->messages()->count() > 60 : false,
        ]);
    }

    /** Older messages (JSON, used for infinite scroll). */
    public function history(Request $request, Conversation $conversation): JsonResponse
    {
        abort_unless($conversation->nutritionist_id === $request->user()->id, 404);
        $before = $request->integer('before');
        $rows = $conversation->messages()->with('sender')->where('id', '<', $before)->orderByDesc('id')->limit(41)->get();

        return response()->json([
            'data' => MessageResource::collection($rows->take(40)->reverse()->values())->resolve(),
            'has_more' => $rows->count() > 40,
        ]);
    }

    public function store(SendMessageRequest $request, Conversation $conversation): JsonResponse
    {
        $me = $request->user();
        abort_unless($conversation->nutritionist_id === $me->id, 404);
        abort_unless($conversation->patient && $conversation->patient->isActive(), 422, 'This patient is suspended.');

        $message = $this->chat->send($conversation, $me, $request->input('body'), $request->file('attachment'));

        return response()->json(['data' => (new MessageResource($message))->resolve()], 201);
    }

    public function read(Request $request, Conversation $conversation): JsonResponse
    {
        abort_unless($conversation->nutritionist_id === $request->user()->id, 404);

        return response()->json(['marked' => $this->chat->markRead($conversation, $request->user())]);
    }
}
