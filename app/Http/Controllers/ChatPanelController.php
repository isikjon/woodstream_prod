<?php

namespace App\Http\Controllers;

use App\Models\ChatConversation;
use App\Models\ChatConversationEvent;
use App\Models\ChatInviteLink;
use App\Models\ChatMessage;
use App\Models\DutyManager;
use App\Models\User;
use App\Services\ChatService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ChatPanelController extends Controller
{
    protected const SESSION_KEY = 'chat_panel_authed';
    protected const SESSION_USER_ID = 'chat_panel_user_id';
    protected const SESSION_IS_ADMIN = 'chat_panel_is_admin';
    protected const SESSION_MANAGER_ID = 'chat_panel_manager_id';

    protected const PINNED_NEWS_TITLE = 'Вудстрим новости';
    protected const PINNED_NEWS_GROUP = 'Новости';

    public function __construct(
        protected ChatService $chatService
    ) {}

    protected function isAuthed(): bool
    {
        return session(self::SESSION_KEY) === true && !empty(session(self::SESSION_USER_ID));
    }

    protected function currentUserId(): ?int
    {
        $id = session(self::SESSION_USER_ID);
        return $id ? (int) $id : null;
    }

    protected function currentIsAdmin(): bool
    {
        return session(self::SESSION_IS_ADMIN) === true;
    }

    protected function currentManagerId(): ?int
    {
        $id = session(self::SESSION_MANAGER_ID);
        return $id ? (int) $id : null;
    }

    protected function currentManager(): ?DutyManager
    {
        $managerId = $this->currentManagerId();
        return $managerId ? DutyManager::find($managerId) : null;
    }

    protected function currentUser(): ?User
    {
        $userId = $this->currentUserId();
        return $userId ? User::find($userId) : null;
    }

    public function index(Request $request)
    {
        if (!$this->isAuthed()) {
            return view('chat-panel.login');
        }

        $managersQuery = DutyManager::active()->ordered();
        if (!$this->currentIsAdmin() && $this->currentManagerId()) {
            $managersQuery->where('id', $this->currentManagerId());
        }

        $managers = $managersQuery->get();

        return view('chat-panel.index', [
            'managers' => $managers,
            'isAdmin' => $this->currentIsAdmin(),
            'currentUser' => $this->currentUser(),
            'currentManagerId' => $this->currentManagerId(),
        ]);
    }

    public function login(Request $request)
    {
        $validated = $request->validate([
            'login' => 'required|string|max:255',
            'password' => 'required|string|min:4|max:255',
        ]);

        $login = trim((string) $validated['login']);
        $password = (string) $validated['password'];
        $normalizedLogin = mb_strtolower($login);

        $user = User::query()
            ->where('email', $normalizedLogin)
            ->orWhereRaw('LOWER(name) = ?', [$normalizedLogin])
            ->first();

        if (!$user) {
            $displayName = $this->buildDisplayNameFromLogin($login);
            $email = $this->buildEmailFromLogin($login);

            $user = User::create([
                'name' => $displayName,
                'email' => $email,
                'password' => Hash::make($password),
                'is_admin' => false,
            ]);
        } elseif (!Hash::check($password, (string) $user->password)) {
            return view('chat-panel.login', ['error' => 'Неверный логин или пароль']);
        }

        $manager = $this->resolveOrCreateManagerForUser($user);

        $request->session()->regenerate();

        session([
            self::SESSION_KEY => true,
            self::SESSION_USER_ID => $user->id,
            self::SESSION_IS_ADMIN => (bool) $user->is_admin,
            self::SESSION_MANAGER_ID => $manager?->id,
        ]);

        Auth::login($user, true);

        return redirect()->route('chat-panel.index');
    }

    protected function buildDisplayNameFromLogin(string $login): string
    {
        if (filter_var($login, FILTER_VALIDATE_EMAIL)) {
            $name = explode('@', $login)[0] ?? $login;
            return trim($name) !== '' ? trim($name) : 'User';
        }

        return trim($login) !== '' ? trim($login) : 'User';
    }

    protected function buildEmailFromLogin(string $login): string
    {
        if (filter_var($login, FILTER_VALIDATE_EMAIL)) {
            return mb_strtolower($login);
        }

        $base = Str::slug($login, '.');
        if ($base === '') {
            $base = 'user';
        }

        $email = mb_strtolower("{$base}@chat.local");
        $suffix = 1;
        while (User::where('email', $email)->exists()) {
            $email = mb_strtolower("{$base}.{$suffix}@chat.local");
            $suffix++;
        }

        return $email;
    }

    protected function resolveOrCreateManagerForUser(User $user): ?DutyManager
    {
        $normalizedName = mb_strtolower(trim((string) $user->name));

        $manager = DutyManager::query()
            ->whereRaw('LOWER(name) = ?', [$normalizedName])
            ->first();

        if ($manager) {
            return $manager;
        }

        return DutyManager::create([
            'name' => $user->name,
            'is_active' => true,
            'order' => ((int) DutyManager::max('order')) + 1,
        ]);
    }

    protected function requireAuth(): void
    {
        if (!$this->isAuthed()) {
            abort(403, 'Требуется авторизация');
        }
    }

    protected function requireAdmin(): void
    {
        if (!$this->currentIsAdmin()) {
            abort(403, 'Только администратор может выполнить это действие');
        }
    }

    protected function canAccessConversation(ChatConversation $conversation): bool
    {
        if ($this->currentIsAdmin()) {
            return true;
        }

        $managerId = $this->currentManagerId();
        if (!$managerId) {
            return false;
        }

        if ((int) $conversation->duty_manager_id === $managerId) {
            return true;
        }

        return $conversation->participants()->where('duty_managers.id', $managerId)->exists();
    }

    public function getConversations(Request $request)
    {
        $this->requireAuth();
        $status = $request->input('status', 'all');
        $managerId = $request->input('manager_id');
        $scope = $request->input('scope', 'work');

        if ($scope === 'work') {
            $this->ensurePinnedNewsConversation();
        }

        $query = ChatConversation::with([
            'manager',
            'participants:id,name',
            'inviteLinks' => fn ($q) => $q->where('is_active', true)->orderByDesc('id'),
        ])
            ->orderByRaw(
                "CASE WHEN chat_type = 'broadcast' AND (chat_title = ? OR chat_title = ?) THEN 0 ELSE 1 END",
                [self::PINNED_NEWS_TITLE, 'WoodStream новости']
            )
            ->orderByDesc('last_message_at')
            ->orderByDesc('id');

        if ($scope === 'work') {
            $query->whereIn('chat_type', ['external_private', 'internal_group', 'internal_dm', 'broadcast']);
        }

        if ($status === 'active') {
            $query->whereIn('status', ['active', 'waiting']);
        } elseif ($status === 'unread') {
            $query->where('unread_count', '>', 0);
        } elseif ($status !== 'all') {
            $query->where('status', $status);
        }

        if ($this->currentIsAdmin()) {
            if ($managerId) {
                $query->where(function ($q) use ($managerId) {
                    $q->where('duty_manager_id', $managerId)
                        ->orWhereHas('participants', function ($participantQuery) use ($managerId) {
                            $participantQuery->where('duty_managers.id', $managerId);
                        });
                });
            }
        } else {
            $currentManagerId = $this->currentManagerId();
            if ($currentManagerId) {
                $query->where(function ($q) use ($currentManagerId) {
                    $q->where('duty_manager_id', $currentManagerId)
                        ->orWhereHas('participants', function ($participantQuery) use ($currentManagerId) {
                            $participantQuery->where('duty_managers.id', $currentManagerId);
                        });
                });
            }
        }

        $conversations = $query->limit(100)->get()->map(function ($c) {
            $lastMessage = $c->messages()->latest()->first();
            $inviteLink = $c->inviteLinks->first();

            return [
                'id' => $c->id,
                'visitor_name' => $c->visitor_name ?: 'Гость',
                'visitor_phone' => $c->visitor_phone,
                'product_name' => $c->product_name,
                'chat_title' => $c->chat_title,
                'chat_group' => $c->chat_group,
                'chat_type' => $c->chat_type,
                'access_mode' => $c->access_mode,
                'is_pinned' => $this->isPinnedConversation($c),
                'status' => $c->status,
                'unread_count' => $c->unread_count,
                'messages_count' => $c->messages_count,
                'manager' => $c->manager ? $c->manager->name : null,
                'manager_avatar' => $c->manager?->avatar_url,
                'participants' => $c->participants->pluck('name')->values(),
                'last_message' => $lastMessage ? mb_substr((string) $lastMessage->message, 0, 120) : null,
                'last_message_at' => $c->last_message_at?->format('H:i'),
                'last_message_date' => $c->last_message_at?->format('d.m'),
                'invite_url' => $inviteLink?->public_url,
            ];
        });

        return response()->json([
            'success' => true,
            'is_admin' => $this->currentIsAdmin(),
            'current_manager_id' => $this->currentManagerId(),
            'conversations' => $conversations,
        ]);
    }

    protected function isPinnedConversation(ChatConversation $conversation): bool
    {
        if ($conversation->chat_type !== 'broadcast') {
            return false;
        }

        $title = trim((string) $conversation->chat_title);
        return in_array($title, [self::PINNED_NEWS_TITLE, 'WoodStream новости'], true);
    }

    protected function ensurePinnedNewsConversation(): void
    {
        $conversation = ChatConversation::query()
            ->where('chat_type', 'broadcast')
            ->where(function ($q) {
                $q->where('chat_title', self::PINNED_NEWS_TITLE)
                    ->orWhere('chat_title', 'WoodStream новости');
            })
            ->first();

        $owner = DutyManager::active()->ordered()->first();

        if (!$conversation) {
            $conversation = ChatConversation::create([
                'session_id' => Str::uuid()->toString(),
                'visitor_name' => 'Внутренний чат',
                'chat_title' => self::PINNED_NEWS_TITLE,
                'chat_group' => self::PINNED_NEWS_GROUP,
                'chat_type' => 'broadcast',
                'access_mode' => 'internal',
                'created_by_user_id' => $this->currentUserId(),
                'duty_manager_id' => $owner?->id,
                'status' => 'active',
                'is_ai_enabled' => false,
                'last_message_at' => now(),
            ]);

            ChatMessage::create([
                'conversation_id' => $conversation->id,
                'sender_type' => 'system',
                'message' => 'Канал новостей создан',
                'is_read' => true,
            ]);

            $this->logEvent($conversation, 'group_created', 'Создан системный канал новостей');
        }

        $activeManagerIds = DutyManager::active()->ordered()->pluck('id');
        if ($activeManagerIds->isEmpty()) {
            return;
        }

        $ownerId = (int) ($conversation->duty_manager_id ?: ($owner?->id ?? 0));
        $syncData = [];
        foreach ($activeManagerIds as $managerId) {
            $syncData[(int) $managerId] = [
                'role' => ((int) $managerId === $ownerId) ? 'owner' : 'member',
            ];
        }

        $conversation->participants()->syncWithoutDetaching($syncData);
    }

    public function getMessages(int $conversationId)
    {
        $this->requireAuth();
        $conversation = ChatConversation::with(['manager', 'participants', 'inviteLinks'])->findOrFail($conversationId);

        if (!$this->canAccessConversation($conversation)) {
            abort(403, 'Нет доступа к этому чату');
        }

        $conversation->markAsRead();

        if (in_array((string) $conversation->chat_type, ['internal_group', 'internal_dm', 'broadcast'], true)) {
            $this->logOpenEvent($conversation);
        }

        $messages = $conversation->messages()
            ->with(['manager', 'attachments'])
            ->orderBy('created_at', 'asc')
            ->get()
            ->map(function ($m) {
                $statusTime = $m->is_read
                    ? ($m->read_at ?: $m->created_at)
                    : $m->created_at;

                return [
                    'id' => $m->id,
                    'sender_type' => $m->sender_type,
                    'message' => $m->message,
                    'manager_name' => $m->manager?->name,
                    'manager_avatar' => $m->manager?->avatar_url,
                    'created_at' => $m->created_at->format('H:i'),
                    'date' => $m->created_at->format('d.m.Y'),
                    'is_read' => (bool) $m->is_read,
                    'read_at' => $m->read_at?->format('H:i'),
                    'status_label' => $m->is_read ? 'Прочитано' : 'Доставлено',
                    'status_time' => $statusTime?->format('H:i'),
                    'attachments' => $m->attachments->map(fn ($a) => [
                        'type' => $a->type,
                        'url' => $a->url,
                        'name' => $a->original_name,
                    ]),
                ];
            });

        $events = collect();
        if (Schema::connection('production')->hasTable('chat_conversation_events')) {
            $events = $conversation->events()
                ->with(['actorUser:id,name,email', 'actorManager:id,name'])
                ->orderBy('created_at', 'desc')
                ->limit(50)
                ->get()
                ->reverse()
                ->values()
                ->map(fn (ChatConversationEvent $event) => [
                    'id' => $event->id,
                    'type' => $event->event_type,
                    'description' => $event->description,
                    'actor_name' => $event->actorManager?->name ?: $event->actorUser?->name,
                    'created_at' => $event->created_at?->format('d.m.Y H:i'),
                ]);
        }

        $product = null;
        if ($conversation->product_id) {
            $productModel = \App\Models\OldProduct::find($conversation->product_id);
            if ($productModel) {
                $product = [
                    'id' => $productModel->id,
                    'name' => $productModel->name,
                    'model' => $productModel->model,
                    'price' => $productModel->display_price,
                    'image' => $productModel->main_image,
                    'url' => route('product.show', ['id' => $productModel->id, 'slug' => $productModel->slug ?: Str::slug($productModel->name)]),
                ];
            }
        }

        $inviteLink = $conversation->inviteLinks->first();

        return response()->json([
            'success' => true,
            'conversation' => [
                'id' => $conversation->id,
                'visitor_name' => $conversation->visitor_name ?: 'Гость',
                'visitor_phone' => $conversation->visitor_phone,
                'visitor_email' => $conversation->visitor_email,
                'product_name' => $conversation->product_name,
                'product_id' => $conversation->product_id,
                'chat_title' => $conversation->chat_title,
                'chat_group' => $conversation->chat_group,
                'chat_type' => $conversation->chat_type,
                'access_mode' => $conversation->access_mode,
                'invite_url' => $inviteLink?->public_url,
                'product' => $product,
                'status' => $conversation->status,
                'manager_id' => $conversation->duty_manager_id,
                'manager_name' => $conversation->manager?->name,
                'manager_avatar' => $conversation->manager?->avatar_url,
                'participants' => $conversation->participants->map(fn (DutyManager $m) => [
                    'id' => $m->id,
                    'name' => $m->name,
                    'avatar_url' => $m->avatar_url,
                ])->values(),
                'events' => $events,
            ],
            'messages' => $messages,
        ]);
    }

    public function typing(Request $request, int $conversationId)
    {
        $this->requireAuth();

        $conversation = ChatConversation::findOrFail($conversationId);
        if (!$this->canAccessConversation($conversation)) {
            abort(403, 'Нет доступа к этому чату');
        }

        $manager = $this->currentManager();
        if (!$manager && $request->filled('manager_id')) {
            $manager = DutyManager::find((int) $request->input('manager_id'));
        }

        Cache::put("chat_{$conversation->id}_manager_typing", [
            'manager_id' => $manager?->id,
            'name' => $manager?->name ?: $this->currentUser()?->name ?: 'Менеджер',
        ], now()->addSeconds(5));

        return response()->json(['success' => true]);
    }

    public function createInternalChat(Request $request)
    {
        $this->requireAuth();
        $this->requireAdmin();

        $request->validate([
            'chat_title' => 'required|string|max:255',
            'chat_group' => 'nullable|string|max:100',
            'manager_id' => 'nullable|integer|exists:duty_managers,id',
            'manager_ids' => 'nullable|array|max:50',
            'manager_ids.*' => 'integer|exists:duty_managers,id',
        ]);

        $participantIds = collect($request->input('manager_ids', []))
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->unique();

        if ($request->filled('manager_id')) {
            $participantIds->push((int) $request->input('manager_id'));
        }

        $participantIds = $participantIds->unique()->values();
        $assignedManagerId = $request->filled('manager_id')
            ? (int) $request->input('manager_id')
            : (int) ($participantIds->first() ?: 0);

        if ($assignedManagerId <= 0) {
            $assignedManagerId = (int) (DutyManager::active()->ordered()->value('id') ?: 0);
        }

        $conversation = ChatConversation::create([
            'session_id' => Str::uuid()->toString(),
            'visitor_name' => 'Внутренняя группа',
            'chat_title' => trim((string) $request->input('chat_title')),
            'chat_group' => $request->input('chat_group'),
            'chat_type' => 'internal_group',
            'access_mode' => 'internal',
            'created_by_user_id' => $this->currentUserId(),
            'duty_manager_id' => $assignedManagerId > 0 ? $assignedManagerId : null,
            'status' => 'active',
            'is_ai_enabled' => false,
            'last_message_at' => now(),
        ]);

        if ($participantIds->isEmpty() && $assignedManagerId > 0) {
            $participantIds = collect([$assignedManagerId]);
        }

        if ($participantIds->isNotEmpty()) {
            $syncData = [];
            foreach ($participantIds as $managerId) {
                $syncData[$managerId] = [
                    'role' => ((int) $managerId === (int) $assignedManagerId) ? 'owner' : 'member',
                ];
            }
            $conversation->participants()->sync($syncData);
        }

        ChatMessage::create([
            'conversation_id' => $conversation->id,
            'sender_type' => 'system',
            'message' => 'Внутренняя группа создана',
            'is_read' => true,
        ]);

        $creatorName = $this->currentUser()?->name ?: 'Админ';
        $this->logEvent($conversation, 'group_created', "Группа создана: {$creatorName}");

        foreach ($participantIds as $participantId) {
            $participant = DutyManager::find((int) $participantId);
            if ($participant) {
                $this->logEvent(
                    $conversation,
                    'member_joined',
                    "Участник добавлен: {$participant->name}",
                    null,
                    $participant->id
                );
            }
        }

        $inviteLink = $this->ensureGroupInviteLink($conversation);

        return response()->json([
            'success' => true,
            'conversation' => [
                'id' => $conversation->id,
                'chat_title' => $conversation->chat_title,
                'chat_type' => $conversation->chat_type,
                'chat_group' => $conversation->chat_group,
                'invite_url' => $inviteLink?->public_url,
                'participant_ids' => $participantIds->values()->all(),
            ],
        ]);
    }

    public function updateParticipants(Request $request, int $conversationId)
    {
        $this->requireAuth();
        $this->requireAdmin();

        $request->validate([
            'manager_ids' => 'required|array|max:50',
            'manager_ids.*' => 'integer|exists:duty_managers,id',
        ]);

        $conversation = ChatConversation::with('participants')->findOrFail($conversationId);
        $beforeIds = $conversation->participants->pluck('id')->map(fn ($id) => (int) $id)->values();

        $participantIds = collect($request->input('manager_ids', []))
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->unique()
            ->values();

        $ownerId = (int) ($conversation->duty_manager_id ?: 0);
        if ($ownerId > 0 && !$participantIds->contains($ownerId)) {
            $participantIds->prepend($ownerId);
        }

        $syncData = [];
        foreach ($participantIds as $managerId) {
            $syncData[$managerId] = [
                'role' => ((int) $managerId === $ownerId) ? 'owner' : 'member',
            ];
        }
        $conversation->participants()->sync($syncData);

        $added = $participantIds->diff($beforeIds)->values();
        $removed = $beforeIds->diff($participantIds)->values();

        foreach ($added as $managerId) {
            $manager = DutyManager::find((int) $managerId);
            if ($manager) {
                $this->logEvent(
                    $conversation,
                    'member_joined',
                    "Участник добавлен: {$manager->name}",
                    null,
                    $manager->id
                );
            }
        }

        foreach ($removed as $managerId) {
            $manager = DutyManager::find((int) $managerId);
            if ($manager) {
                $this->logEvent(
                    $conversation,
                    'member_removed',
                    "Участник удалён: {$manager->name}",
                    null,
                    $manager->id
                );
            }
        }

        $conversation->load('participants');

        return response()->json([
            'success' => true,
            'participants' => $conversation->participants->map(fn (DutyManager $m) => [
                'id' => $m->id,
                'name' => $m->name,
                'avatar_url' => $m->avatar_url,
            ])->values(),
        ]);
    }

    public function sendMessage(Request $request, int $conversationId)
    {
        $this->requireAuth();

        $request->validate([
            'message' => 'required_without:attachments|string|max:5000',
            'manager_id' => 'nullable|integer|exists:duty_managers,id',
            'attachments' => 'nullable|array|max:5',
            'attachments.*' => 'file|max:10240|mimes:jpg,jpeg,png,gif,webp,mp4,mov,pdf,doc,docx,xlsx,xls,txt',
        ]);

        $conversation = ChatConversation::findOrFail($conversationId);
        if (!$this->canAccessConversation($conversation)) {
            abort(403, 'Нет доступа к этому чату');
        }

        $managerId = null;
        if ($this->currentIsAdmin()) {
            $managerId = (int) ($request->input('manager_id') ?: $conversation->duty_manager_id ?: 0);
        } else {
            $managerId = (int) ($this->currentManagerId() ?: 0);
        }

        if ($managerId <= 0) {
            return response()->json([
                'success' => false,
                'error' => 'Не выбран менеджер для отправки',
            ], 422);
        }

        $manager = DutyManager::findOrFail($managerId);

        $conversation->update(['duty_manager_id' => $manager->id]);

        if (in_array((string) $conversation->chat_type, ['internal_group', 'internal_dm', 'broadcast'], true)) {
            $conversation->participants()->syncWithoutDetaching([
                $manager->id => ['role' => 'member'],
            ]);
        }

        $message = $this->chatService->sendManagerMessage(
            $conversation,
            $manager,
            trim((string) $request->input('message', '')),
            $request->file('attachments', [])
        );
        Cache::forget("chat_{$conversation->id}_manager_typing");
        $message->load(['attachments', 'manager']);

        return response()->json([
            'success' => true,
            'message' => [
                'id' => $message->id,
                'sender_type' => 'manager',
                'message' => $message->message,
                'manager_name' => $manager->name,
                'manager_avatar' => $manager->avatar_url,
                'created_at' => $message->created_at->format('H:i'),
                'date' => $message->created_at->format('d.m.Y'),
                'is_read' => (bool) $message->is_read,
                'read_at' => $message->read_at?->format('H:i'),
                'status_label' => $message->is_read ? 'Прочитано' : 'Доставлено',
                'status_time' => $message->created_at->format('H:i'),
                'attachments' => $message->attachments->map(fn ($a) => [
                    'type' => $a->type,
                    'url' => $a->url,
                    'name' => $a->original_name,
                ]),
            ],
        ]);
    }

    public function closeChat(int $conversationId)
    {
        $this->requireAuth();
        $conversation = ChatConversation::findOrFail($conversationId);

        if (!$this->canAccessConversation($conversation)) {
            abort(403, 'Нет доступа к этому чату');
        }

        $conversation->close();

        ChatMessage::create([
            'conversation_id' => $conversation->id,
            'sender_type' => 'system',
            'message' => 'Чат завершён',
            'is_read' => true,
        ]);

        $this->logEvent($conversation, 'group_closed', 'Группа закрыта');

        return response()->json(['success' => true]);
    }

    public function assignManager(Request $request, int $conversationId)
    {
        $this->requireAuth();
        $this->requireAdmin();

        $request->validate([
            'manager_id' => 'required|integer|exists:duty_managers,id',
        ]);

        $conversation = ChatConversation::findOrFail($conversationId);
        $manager = DutyManager::findOrFail($request->input('manager_id'));

        $conversation->update(['duty_manager_id' => $manager->id]);
        $this->logEvent($conversation, 'manager_assigned', "Назначен менеджер: {$manager->name}", null, $manager->id);

        return response()->json(['success' => true]);
    }

    public function getStats()
    {
        $this->requireAuth();

        $scope = request()->input('scope', 'work');
        $baseQuery = ChatConversation::query();
        if ($scope === 'work') {
            $baseQuery->whereIn('chat_type', ['external_private', 'internal_group', 'internal_dm', 'broadcast']);
        }

        if (!$this->currentIsAdmin() && $this->currentManagerId()) {
            $managerId = $this->currentManagerId();
            $baseQuery->where(function ($q) use ($managerId) {
                $q->where('duty_manager_id', $managerId)
                    ->orWhereHas('participants', function ($participantQuery) use ($managerId) {
                        $participantQuery->where('duty_managers.id', $managerId);
                    });
            });
        }

        return response()->json([
            'total' => (clone $baseQuery)->whereIn('status', ['active', 'waiting'])->count(),
            'unread' => (clone $baseQuery)->where('unread_count', '>', 0)->count(),
            'today' => (clone $baseQuery)->whereDate('created_at', today())->count(),
        ]);
    }

    protected function ensureGroupInviteLink(ChatConversation $conversation): ?ChatInviteLink
    {
        if ($conversation->chat_type !== 'internal_group') {
            return null;
        }

        $link = ChatInviteLink::query()
            ->where('conversation_id', $conversation->id)
            ->where('is_active', true)
            ->orderByDesc('id')
            ->first();

        if (!$link) {
            $link = ChatInviteLink::create([
                'name' => $conversation->chat_title ?: 'Группа',
                'chat_group' => $conversation->chat_group,
                'description' => 'Ссылка группы для подключения участников',
                'conversation_id' => $conversation->id,
                'created_by_user_id' => $this->currentUserId(),
                'require_name' => true,
                'is_active' => true,
            ]);
        } else {
            $link->update([
                'name' => $conversation->chat_title ?: $link->name,
                'chat_group' => $conversation->chat_group,
            ]);
        }

        return $link;
    }

    protected function logOpenEvent(ChatConversation $conversation): void
    {
        $userId = $this->currentUserId();
        if (!$userId) {
            return;
        }

        $cacheKey = "chat_panel:open_event:{$conversation->id}:{$userId}";
        if (Cache::has($cacheKey)) {
            return;
        }

        Cache::put($cacheKey, true, now()->addMinutes(10));

        $actorName = $this->currentUser()?->name ?: 'Пользователь';
        $this->logEvent($conversation, 'group_opened', "Вход в группу: {$actorName}");
    }

    protected function logEvent(
        ChatConversation $conversation,
        string $eventType,
        string $description,
        ?int $actorUserId = null,
        ?int $actorManagerId = null,
        array $payload = []
    ): void {
        if (!Schema::connection('production')->hasTable('chat_conversation_events')) {
            return;
        }

        ChatConversationEvent::create([
            'conversation_id' => $conversation->id,
            'event_type' => $eventType,
            'description' => $description,
            'actor_user_id' => $actorUserId ?? $this->currentUserId(),
            'actor_manager_id' => $actorManagerId ?? $this->currentManagerId(),
            'payload' => empty($payload) ? null : $payload,
        ]);
    }
}
