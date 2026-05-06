<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Models\DutyManager;
use App\Services\ChatService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ChatManagerController extends Controller
{
    public function __construct(
        protected ChatService $chatService
    ) {}

    public function conversations(Request $request): JsonResponse
    {
        $managerId = $request->input('manager_id');
        $status = $request->input('status', 'all');

        $query = ChatConversation::with(['manager', 'messages' => function ($q) {
            $q->latest()->limit(1);
        }])
        ->orderByDesc('last_message_at');

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        if ($managerId) {
            $query->where(function ($q) use ($managerId) {
                $q->where('duty_manager_id', $managerId)
                    ->orWhereNull('duty_manager_id');
            });
        }

        $conversations = $query->paginate(20);

        return response()->json([
            'success' => true,
            'data' => $conversations->items(),
            'meta' => [
                'current_page' => $conversations->currentPage(),
                'last_page' => $conversations->lastPage(),
                'total' => $conversations->total(),
            ],
        ]);
    }

    public function conversation(int $id): JsonResponse
    {
        $conversation = ChatConversation::with(['manager', 'product'])->findOrFail($id);

        $messages = $conversation->messages()
            ->with(['attachments', 'manager'])
            ->orderBy('created_at', 'asc')
            ->get()
            ->map(fn ($m) => $this->formatMessage($m));

        return response()->json([
            'success' => true,
            'conversation' => [
                'id' => $conversation->id,
                'visitor_name' => $conversation->visitor_name,
                'visitor_email' => $conversation->visitor_email,
                'visitor_phone' => $conversation->visitor_phone,
                'product_id' => $conversation->product_id,
                'product_name' => $conversation->product_name,
                'status' => $conversation->status,
                'manager' => $conversation->manager ? [
                    'id' => $conversation->manager->id,
                    'name' => $conversation->manager->name,
                ] : null,
                'created_at' => $conversation->created_at->format('d.m.Y H:i'),
                'messages_count' => $conversation->messages_count,
                'unread_count' => $conversation->unread_count,
            ],
            'messages' => $messages,
        ]);
    }

    public function sendMessage(Request $request, int $conversationId): JsonResponse
    {
        $request->validate([
            'manager_id' => 'required|integer|exists:duty_managers,id',
            'message' => 'required_without:attachments|string|max:5000',
            'attachments' => 'nullable|array|max:5',
            'attachments.*' => 'file|max:10240|mimes:jpg,jpeg,png,gif,webp,mp4,mov,pdf,doc,docx',
        ]);

        $conversation = ChatConversation::findOrFail($conversationId);
        $manager = DutyManager::findOrFail($request->input('manager_id'));

        $message = $this->chatService->sendManagerMessage(
            $conversation,
            $manager,
            $request->input('message', ''),
            $request->file('attachments', [])
        );

        broadcast(new \App\Events\ChatMessageSent($message))->toOthers();

        return response()->json([
            'success' => true,
            'message' => $this->formatMessage($message),
        ]);
    }

    public function assignManager(Request $request, int $conversationId): JsonResponse
    {
        $request->validate([
            'manager_id' => 'required|integer|exists:duty_managers,id',
        ]);

        $conversation = ChatConversation::findOrFail($conversationId);
        $manager = DutyManager::findOrFail($request->input('manager_id'));

        $conversation->assignManager($manager);

        $this->chatService->sendSystemMessage(
            $conversation,
            "Менеджер {$manager->name} присоединился к чату"
        );

        return response()->json(['success' => true]);
    }

    public function markAsRead(int $conversationId): JsonResponse
    {
        $conversation = ChatConversation::findOrFail($conversationId);
        $conversation->markAsRead();

        return response()->json(['success' => true]);
    }

    public function close(int $conversationId): JsonResponse
    {
        $conversation = ChatConversation::findOrFail($conversationId);
        $conversation->close();

        $this->chatService->sendSystemMessage(
            $conversation,
            'Чат завершён'
        );

        return response()->json(['success' => true]);
    }

    public function stats(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'stats' => $this->chatService->getConversationStats(),
        ]);
    }

    public function managerStats(int $managerId): JsonResponse
    {
        $manager = DutyManager::findOrFail($managerId);

        return response()->json([
            'success' => true,
            'stats' => $this->chatService->getManagerStats($manager),
        ]);
    }

    protected function formatMessage(ChatMessage $message): array
    {
        return [
            'id' => $message->id,
            'sender_type' => $message->sender_type,
            'message' => $message->message,
            'is_read' => $message->is_read,
            'created_at' => $message->created_at->format('H:i'),
            'created_at_full' => $message->created_at->format('d.m.Y H:i'),
            'manager' => $message->manager ? [
                'id' => $message->manager->id,
                'name' => $message->manager->name,
            ] : null,
            'attachments' => $message->attachments->map(fn ($a) => [
                'id' => $a->id,
                'type' => $a->type,
                'original_name' => $a->original_name,
                'size' => $a->human_size,
                'url' => $a->url,
                'thumbnail_url' => $a->thumbnail_url,
            ]),
        ];
    }
}
