<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\SendMessageRequest;
use App\Http\Resources\MessageResource;
use App\Http\Resources\NutritionistResource;
use App\Models\Conversation;
use App\Services\ChatService;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

#[Group('Chat', 'Messages between the patient and their nutritionist. New messages arrive in real time over Reverb (Pusher protocol).', weight: 7)]
class ChatController extends Controller
{
    public function __construct(private ChatService $chat) {}

    /**
     * Get Messages.
     *
     * The conversation with the patient's nutritionist.
     *
     * Cursor-paginated, newest first. Pass `before` (a message id) to load older messages.
     * Subscribe to the private channel `conversation.{conversation_id}` for live updates.
     */
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'before' => ['nullable', 'integer'],
            'limit' => ['nullable', 'integer', 'between:10,100'],
        ]);
        $user = $request->user()->load('patientProfile.nutritionist.nutritionistProfile');
        $conversation = Conversation::forPatient($user);

        $messages = $conversation->messages()
            ->with('sender')
            ->when($request->integer('before'), fn ($q, $id) => $q->where('id', '<', $id))
            ->orderByDesc('id')
            ->limit($request->integer('limit', 40) + 1)
            ->get();

        $limit = $request->integer('limit', 40);
        $hasMore = $messages->count() > $limit;

        return response()->json([
            'conversation_id' => $conversation->id,
            'channel' => "private-conversation.{$conversation->id}",
            'nutritionist' => new NutritionistResource($user->patientProfile->nutritionist),
            'unread_count' => $this->chat->unreadCount($conversation, $user),
            'has_more' => $hasMore,
            'data' => MessageResource::collection($messages->take($limit)),
        ]);
    }

    /**
     * Send a Message.
     *
     * Use multipart/form-data when sending an attachment.
     */
    public function store(SendMessageRequest $request): JsonResponse
    {
        $user = $request->user()->load('patientProfile');
        $conversation = Conversation::forPatient($user);
        $message = $this->chat->send($conversation, $user, $request->input('body'), $request->file('attachment'));

        return (new MessageResource($message))->response()->setStatusCode(201);
    }

    /**
     * Mark Messages as Read.
     *
     * Marks the nutritionist's messages as read and sends a read receipt.
     */
    public function markRead(Request $request): JsonResponse
    {
        $user = $request->user()->load('patientProfile');
        $count = $this->chat->markRead(Conversation::forPatient($user), $user);

        return response()->json(['marked' => $count]);
    }
}
