<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ChatConversation;
use App\Models\ChatInviteLink;
use App\Models\ChatMessage;
use App\Services\ChatService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class ChatController extends Controller
{
    public function __construct(
        protected ChatService $chatService
    ) {}

    public function start(Request $request): JsonResponse
    {
        $request->validate([
            'name' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:50',
            'product_id' => 'nullable|integer',
            'product_name' => 'nullable|string|max:255',
            'conversation_id' => 'nullable|integer',
            'invite_token' => 'nullable|string|max:120',
        ]);

        $inviteToken = trim((string) $request->input('invite_token', ''));
        $inviteLink = null;
        if ($inviteToken !== '') {
            $inviteLink = ChatInviteLink::where('token', $inviteToken)->first();
            if (!$inviteLink || !$inviteLink->isUsable()) {
                return response()->json([
                    'success' => false,
                    'error' => 'Invite link is invalid or expired',
                    'code' => 'invite_invalid',
                ], 403);
            }
        }

        $existingConversationId = $request->input('conversation_id');
        
        if ($existingConversationId) {
            $existingConversation = ChatConversation::find($existingConversationId);
            if ($existingConversation && $existingConversation->status !== 'closed') {
                if ($inviteLink && (int) ($inviteLink->conversation_id ?? 0) !== (int) $existingConversation->id) {
                    return response()->json([
                        'success' => false,
                        'error' => 'Conversation does not belong to this invite link',
                        'code' => 'invite_conversation_mismatch',
                    ], 403);
                }

                if ($request->input('product_id') && !$existingConversation->product_id) {
                    $existingConversation->update([
                        'product_id' => $request->input('product_id'),
                        'product_name' => $request->input('product_name'),
                    ]);
                }

                if ($inviteLink && empty($existingConversation->visitor_name) && !empty(trim((string) $request->input('name', '')))) {
                    $existingConversation->update(['visitor_name' => $request->input('name')]);
                }
                $assignedManager = $existingConversation->manager;
                $currentManager = $this->chatService->getCurrentDutyManager();
                $displayManager = $assignedManager ?: $currentManager;
                
                return response()->json([
                    'success' => true,
                    'conversation_id' => $existingConversation->id,
                    'status' => $existingConversation->status,
                    'manager' => $displayManager ? ['name' => $displayManager->name, 'avatar' => null] : null,
                    'conversation' => [
                        'visitor_name' => $existingConversation->visitor_name,
                        'visitor_phone' => $existingConversation->visitor_phone,
                    ],
                ]);
            }
        }

        if ($inviteLink && $inviteLink->conversation_id) {
            $conversation = ChatConversation::find($inviteLink->conversation_id);
            if ($conversation) {
                if ($conversation->status === 'closed') {
                    $conversation->update([
                        'status' => 'waiting',
                        'closed_at' => null,
                    ]);
                }

                $updateData = [];
                if (empty($conversation->visitor_name) && !empty(trim((string) $request->input('name', '')))) {
                    $updateData['visitor_name'] = $request->input('name');
                }
                if (empty($conversation->visitor_email) && !empty(trim((string) $request->input('email', '')))) {
                    $updateData['visitor_email'] = $request->input('email');
                }
                if (empty($conversation->visitor_phone) && !empty(trim((string) $request->input('phone', '')))) {
                    $updateData['visitor_phone'] = $request->input('phone');
                }
                if (!empty($updateData)) {
                    $conversation->update($updateData);
                    $conversation->refresh();
                }

                $assignedManager = $conversation->manager;
                $currentManager = $this->chatService->getCurrentDutyManager();
                $displayManager = $assignedManager ?: $currentManager;

                return response()->json([
                    'success' => true,
                    'conversation_id' => $conversation->id,
                    'status' => $conversation->status,
                    'manager' => $displayManager ? ['name' => $displayManager->name, 'avatar' => null] : null,
                    'conversation' => [
                        'visitor_name' => $conversation->visitor_name,
                        'visitor_phone' => $conversation->visitor_phone,
                    ],
                ]);
            }
        }

        if ($inviteLink && $inviteLink->require_name && empty(trim((string) $request->input('name', '')))) {
            return response()->json([
                'success' => false,
                'error' => 'Name is required for this invite link',
                'code' => 'invite_name_required',
            ], 422);
        }

        $sessionId = Str::uuid()->toString();

        $conversation = ChatConversation::create([
            'session_id' => $sessionId,
            'visitor_name' => $request->input('name'),
            'visitor_email' => $request->input('email'),
            'visitor_phone' => $request->input('phone'),
            'visitor_ip' => $request->ip(),
            'visitor_user_agent' => $request->userAgent(),
            'product_id' => $request->input('product_id'),
            'product_name' => $request->input('product_name'),
            'chat_type' => $inviteLink ? 'external_private' : 'website_open',
            'access_mode' => $inviteLink ? 'invite_only' : 'open',
            'chat_title' => $inviteLink?->name,
            'chat_group' => $inviteLink?->chat_group,
            'status' => 'waiting',
        ]);

        if ($inviteLink) {
            $inviteLink->update([
                'conversation_id' => $conversation->id,
            ]);
            $inviteLink->increment('uses_count');
        }

        $manager = $this->chatService->getCurrentDutyManager();

        return response()->json([
            'success' => true,
            'conversation_id' => $conversation->id,
            'status' => $conversation->status,
            'manager' => $manager ? ['name' => $manager->name, 'avatar' => null] : null,
            'conversation' => [
                'visitor_name' => $conversation->visitor_name,
                'visitor_phone' => $conversation->visitor_phone,
            ],
        ]);
    }
    
    public function getCurrentManager(): JsonResponse
    {
        $manager = $this->chatService->getCurrentDutyManager();
        
        return response()->json([
            'success' => true,
            'manager' => $manager ? ['name' => $manager->name, 'avatar' => null] : null,
        ]);
    }

    public function sendMessage(Request $request): JsonResponse
    {
        $request->validate([
            'conversation_id' => 'required|integer|exists:chat_conversations,id',
            'message' => 'required_without:attachments|string|max:5000',
            'attachments' => 'nullable|array|max:5',
            'attachments.*' => 'file|max:10240|mimes:jpg,jpeg,png,gif,webp,mp4,mov,pdf,doc,docx',
            'product_id' => 'nullable|integer',
            'product_name' => 'nullable|string|max:255',
            'invite_token' => 'nullable|string|max:120',
        ]);

        $conversation = ChatConversation::findOrFail($request->input('conversation_id'));
        if (!$this->authorizeInviteAccess($conversation, $request)) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        if ($conversation->status === 'closed') {
            return response()->json(['error' => 'Chat is closed', 'closed' => true], 400);
        }

        if ($request->input('product_id')) {
            $conversation->update([
                'product_id' => $request->input('product_id'),
                'product_name' => $request->input('product_name') ?: $conversation->product_name,
            ]);
        }

        $message = $this->chatService->sendVisitorMessage(
            $conversation,
            $request->input('message', ''),
            $request->file('attachments', [])
        );

        broadcast(new \App\Events\ChatMessageSent($message))->toOthers();

        $conversation->refresh();
        $assignedManager = $conversation->manager;
        $currentManager = $this->chatService->getCurrentDutyManager();
        $displayManager = $assignedManager ?: $currentManager;

        return response()->json([
            'success' => true,
            'message' => $this->formatMessage($message),
            'conversation' => [
                'visitor_name' => $conversation->visitor_name,
                'visitor_phone' => $conversation->visitor_phone,
                'manager' => $displayManager ? [
                    'name' => $displayManager->name,
                ] : null,
            ],
        ]);
    }

    public function getMessages(Request $request, int $conversationId): JsonResponse
    {
        $conversation = ChatConversation::findOrFail($conversationId);
        if (!$this->authorizeInviteAccess($conversation, $request)) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        if ($request->boolean('mark_read')) {
            $newlyReadMessages = $conversation->messages()
                ->with('conversation')
                ->where('sender_type', 'manager')
                ->where('is_read', false)
                ->get();

            if ($newlyReadMessages->isNotEmpty()) {
                $readAt = now();

                $conversation->messages()
                    ->whereKey($newlyReadMessages->pluck('id'))
                    ->update(['is_read' => true, 'read_at' => $readAt]);

                $newlyReadMessages->each(function (ChatMessage $message) use ($readAt) {
                    $message->forceFill([
                        'is_read' => true,
                        'read_at' => $readAt,
                    ]);
                });

                $this->chatService->syncTelegramReadStatuses($newlyReadMessages);
            }
        }

        $messages = $conversation->messages()
            ->with(['attachments', 'manager'])
            ->orderBy('created_at', 'asc')
            ->get()
            ->map(fn ($m) => $this->formatMessage($m));

        $assignedManager = $conversation->manager;
        $currentManager = $this->chatService->getCurrentDutyManager();
        $displayManager = $assignedManager ?: $currentManager;

        $isAiTyping = Cache::get("chat_{$conversation->id}_ai_typing", false);
        $managerTyping = Cache::get("chat_{$conversation->id}_manager_typing");
        
        if ($isAiTyping) {
            \Illuminate\Support\Facades\Log::info("[CHAT] Polling: is_ai_typing is TRUE for conv {$conversation->id}");
        }

        return response()->json([
            'success' => true,
            'messages' => $messages,
            'is_ai_typing' => $isAiTyping,
            'manager_typing' => (bool) $managerTyping,
            'typing_manager' => is_array($managerTyping) ? [
                'name' => $managerTyping['name'] ?? null,
            ] : null,
            'conversation' => [
                'id' => $conversation->id,
                'status' => $conversation->status,
                'visitor_name' => $conversation->visitor_name,
                'visitor_phone' => $conversation->visitor_phone,
                'manager' => $displayManager ? [
                    'name' => $displayManager->name,
                ] : null,
            ],
        ]);
    }

    public function updateVisitorInfo(Request $request): JsonResponse
    {
        $request->validate([
            'conversation_id' => 'required|integer|exists:chat_conversations,id',
            'name' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:50',
            'invite_token' => 'nullable|string|max:120',
        ]);

        $conversation = ChatConversation::findOrFail($request->input('conversation_id'));
        if (!$this->authorizeInviteAccess($conversation, $request)) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $finalName = trim((string) ($request->input('name') ?? $conversation->visitor_name ?? ''));
        $finalPhone = trim((string) ($request->input('phone') ?? $conversation->visitor_phone ?? ''));

        if (($conversation->access_mode ?? 'open') === 'invite_only') {
            if ($finalName === '') {
                return response()->json([
                    'success' => false,
                    'error' => 'Name is required',
                ], 422);
            }
        } else {
            if ($finalName === '' || $finalPhone === '') {
                return response()->json([
                    'success' => false,
                    'error' => 'Name and phone are required',
                ], 422);
            }
        }

        $beforeName = $conversation->visitor_name;
        $beforePhone = $conversation->visitor_phone;
        $beforeEmail = $conversation->visitor_email;

        $conversation->update([
            'visitor_name' => $request->input('name') ?? $conversation->visitor_name,
            'visitor_email' => $request->input('email') ?? $conversation->visitor_email,
            'visitor_phone' => $request->input('phone') ?? $conversation->visitor_phone,
        ]);
        $conversation->refresh();

        if (
            $beforeName !== $conversation->visitor_name
            || $beforePhone !== $conversation->visitor_phone
            || $beforeEmail !== $conversation->visitor_email
        ) {
            $this->chatService->notifyManagerContactInfo($conversation);
        }

        broadcast(new \App\Events\ChatConversationUpdated($conversation))->toOthers();

        return response()->json([
            'success' => true,
            'conversation' => [
                'visitor_name' => $conversation->visitor_name,
                'visitor_phone' => $conversation->visitor_phone,
            ],
        ]);
    }

    public function close(Request $request): JsonResponse
    {
        $request->validate([
            'conversation_id' => 'required|integer|exists:chat_conversations,id',
            'invite_token' => 'nullable|string|max:120',
        ]);

        $conversation = ChatConversation::findOrFail($request->input('conversation_id'));

        if (($conversation->access_mode ?? 'open') === 'invite_only') {
            if (!$this->authorizeInviteAccess($conversation, $request)) {
                return response()->json(['error' => 'Unauthorized'], 403);
            }
        } else {
            $sessionId = $request->cookie('chat_session');
            if ($conversation->session_id !== $sessionId) {
                return response()->json(['error' => 'Unauthorized'], 403);
            }
        }

        $conversation->close();

        return response()->json(['success' => true]);
    }

    protected function formatMessage(ChatMessage $message): array
    {
        $text = $message->message ?? '';
        $recommendedProducts = [];
        $statusTime = $message->is_read
            ? ($message->read_at ?: $message->created_at)
            : $message->created_at;

        // Парсим теги [PRODUCT_ID:123]
        if (preg_match_all('/\[PRODUCT_ID:(\d+)\]/', $text, $matches)) {
            $productIds = $matches[1];
            
            $products = \App\Models\OldProduct::whereIn('id', $productIds)
                ->where('online', 1)
                ->get();

            foreach ($products as $p) {
                $recommendedProducts[] = [
                    'id' => $p->id,
                    'name' => $p->name,
                    'price' => number_format($p->price, 0, '.', ' ') . ' ₽',
                    'url' => url("/shop/{$p->id}/" . \Illuminate\Support\Str::slug($p->name)),
                    'image' => $p->main_image, // Используем правильный аксессор для фото
                ];
            }

            // Очищаем текст сообщения от тегов
            $text = preg_replace('/\[PRODUCT_ID:\d+\]/', '', $text);
            $text = trim($text);
        }

        return [
            'id' => $message->id,
            'sender_type' => $message->sender_type,
            'is_ai' => $message->is_ai,
            'message' => $text,
            'recommended_products' => $recommendedProducts,
            'is_read' => $message->is_read,
            'read_at' => $message->read_at?->format('H:i'),
            'status_label' => $message->is_read ? 'Прочитано' : 'Доставлено',
            'status_time' => $statusTime?->format('H:i'),
            'created_at' => $message->created_at->format('H:i'),
            'created_at_full' => $message->created_at->format('d.m.Y H:i'),
            'manager' => $message->manager ? [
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

    protected function authorizeInviteAccess(ChatConversation $conversation, Request $request): bool
    {
        if (($conversation->access_mode ?? 'open') !== 'invite_only') {
            return true;
        }

        $token = trim((string) $request->input('invite_token', ''));
        if ($token === '') {
            return false;
        }

        $link = ChatInviteLink::where('token', $token)->first();
        if (!$link || !$link->isUsable()) {
            return false;
        }

        return (int) $link->conversation_id === (int) $conversation->id;
    }
}
