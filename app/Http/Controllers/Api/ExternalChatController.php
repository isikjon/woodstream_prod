<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ChatConversation;
use App\Models\ChatInviteLink;
use App\Models\ChatMessage;
use App\Services\ChatService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ExternalChatController extends Controller
{
    public function __construct(
        protected ChatService $chatService
    ) {}

    public function start(Request $request): JsonResponse
    {
        $request->validate([
            'invite_token' => 'required|string|max:120',
            'name' => 'nullable|string|max:255',
            'conversation_id' => 'nullable|integer',
        ]);

        $inviteToken = trim((string) $request->input('invite_token'));
        $visitorName = trim((string) $request->input('name', ''));

        $inviteLink = ChatInviteLink::where('token', $inviteToken)->first();
        if (!$inviteLink || !$inviteLink->is_active) {
            return response()->json([
                'success' => false,
                'error' => 'Invite link is invalid',
                'code' => 'invite_invalid',
            ], 403);
        }

        $conversation = null;
        if ($inviteLink->conversation_id) {
            $conversation = ChatConversation::find($inviteLink->conversation_id);
        }

        if (!$conversation) {
            if (!$inviteLink->isUsable()) {
                return response()->json([
                    'success' => false,
                    'error' => 'Invite link is expired',
                    'code' => 'invite_expired',
                ], 403);
            }

            if ($inviteLink->require_name && $visitorName === '') {
                return response()->json([
                    'success' => false,
                    'error' => 'Name is required',
                    'code' => 'invite_name_required',
                ], 422);
            }

            $dutyManager = $this->chatService->getCurrentDutyManager();
            $conversation = ChatConversation::create([
                'session_id' => Str::uuid()->toString(),
                'visitor_name' => $visitorName ?: null,
                'visitor_ip' => $request->ip(),
                'visitor_user_agent' => $request->userAgent(),
                'duty_manager_id' => $dutyManager?->id,
                'chat_type' => 'external_private',
                'access_mode' => 'invite_only',
                'chat_title' => $inviteLink->name,
                'chat_group' => $inviteLink->chat_group,
                'created_by_user_id' => $inviteLink->created_by_user_id,
                'status' => 'waiting',
            ]);

            $inviteLink->update([
                'conversation_id' => $conversation->id,
            ]);
            $inviteLink->increment('uses_count');
        } else {
            $updates = [];
            if ($visitorName !== '' && empty($conversation->visitor_name)) {
                $updates['visitor_name'] = $visitorName;
            }
            if (!empty($updates)) {
                $conversation->update($updates);
            }
            if ($conversation->status === 'closed') {
                $conversation->update([
                    'status' => 'waiting',
                    'closed_at' => null,
                ]);
            }
            $conversation->refresh();
        }

        if ($request->filled('conversation_id') && (int) $request->input('conversation_id') !== (int) $conversation->id) {
            return response()->json([
                'success' => false,
                'error' => 'Conversation mismatch',
                'code' => 'invite_conversation_mismatch',
            ], 403);
        }

        $assignedManager = $conversation->manager;
        $currentManager = $this->chatService->getCurrentDutyManager();
        $displayManager = $assignedManager ?: $currentManager;

        return response()->json([
            'success' => true,
            'conversation_id' => $conversation->id,
            'conversation' => [
                'id' => $conversation->id,
                'status' => $conversation->status,
                'chat_title' => $conversation->chat_title,
                'chat_group' => $conversation->chat_group,
                'visitor_name' => $conversation->visitor_name,
            ],
            'manager' => $displayManager ? [
                'name' => $displayManager->name,
            ] : null,
        ]);
    }

    public function getMessages(Request $request, int $conversationId): JsonResponse
    {
        $request->validate([
            'invite_token' => 'required|string|max:120',
        ]);

        $resolved = $this->resolveConversation($conversationId, $request->input('invite_token'));
        if (!$resolved) {
            return response()->json(['success' => false, 'error' => 'Unauthorized'], 403);
        }

        [$inviteLink, $conversation] = $resolved;
        unset($inviteLink);

        $messages = $conversation->messages()
            ->with(['attachments', 'manager'])
            ->orderBy('created_at', 'asc')
            ->get()
            ->map(fn (ChatMessage $m) => $this->formatMessage($m));

        return response()->json([
            'success' => true,
            'conversation' => [
                'id' => $conversation->id,
                'status' => $conversation->status,
                'chat_title' => $conversation->chat_title,
                'chat_group' => $conversation->chat_group,
                'visitor_name' => $conversation->visitor_name,
            ],
            'messages' => $messages,
        ]);
    }

    public function sendMessage(Request $request): JsonResponse
    {
        $request->validate([
            'invite_token' => 'required|string|max:120',
            'conversation_id' => 'required|integer',
            'message' => 'required_without:attachments|string|max:5000',
            'attachments' => 'nullable|array|max:5',
            'attachments.*' => 'file|max:10240|mimes:jpg,jpeg,png,gif,webp,mp4,mov,pdf,doc,docx,xlsx,xls,txt',
        ]);

        $conversationId = (int) $request->input('conversation_id');
        $resolved = $this->resolveConversation($conversationId, $request->input('invite_token'));
        if (!$resolved) {
            return response()->json(['success' => false, 'error' => 'Unauthorized'], 403);
        }

        [$inviteLink, $conversation] = $resolved;
        unset($inviteLink);

        if ($conversation->status === 'closed') {
            return response()->json([
                'success' => false,
                'error' => 'Chat is closed',
                'closed' => true,
            ], 400);
        }

        $messageText = trim((string) $request->input('message', ''));
        $attachments = $request->file('attachments', []);

        if ($messageText === '' && empty($attachments)) {
            return response()->json([
                'success' => false,
                'error' => 'Message is empty',
            ], 422);
        }

        // Safety net against fast double-clicks/retries from slow networks.
        $lastVisitorMessage = ChatMessage::query()
            ->where('conversation_id', $conversation->id)
            ->where('sender_type', 'visitor')
            ->with('attachments')
            ->latest('id')
            ->first();

        if ($lastVisitorMessage && $lastVisitorMessage->created_at && $lastVisitorMessage->created_at->gt(now()->subSeconds(5))) {
            $sameMessageText = trim((string) $lastVisitorMessage->message) === $messageText;
            $newMessageHasNoFiles = empty($attachments);
            $lastMessageHasNoFiles = $lastVisitorMessage->attachments->isEmpty();

            if ($sameMessageText && $newMessageHasNoFiles && $lastMessageHasNoFiles) {
                return response()->json([
                    'success' => true,
                    'duplicate_ignored' => true,
                    'message' => $this->formatMessage($lastVisitorMessage),
                ]);
            }
        }

        $message = $this->chatService->sendVisitorMessage(
            $conversation,
            $messageText,
            $attachments
        );

        return response()->json([
            'success' => true,
            'message' => $this->formatMessage($message),
        ]);
    }

    protected function resolveConversation(int $conversationId, string $token): ?array
    {
        $token = trim($token);
        if ($token === '') {
            return null;
        }

        $inviteLink = ChatInviteLink::where('token', $token)->first();
        if (!$inviteLink || !$inviteLink->is_active || !$inviteLink->conversation_id) {
            return null;
        }

        $conversation = ChatConversation::find($inviteLink->conversation_id);
        if (!$conversation) {
            return null;
        }

        if ((int) $conversation->id !== $conversationId) {
            return null;
        }

        return [$inviteLink, $conversation];
    }

    protected function formatMessage(ChatMessage $message): array
    {
        return [
            'id' => $message->id,
            'sender_type' => $message->sender_type,
            'message' => $message->message,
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
}
