<?php

namespace App\Http\Controllers;

use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class InternalChatController extends Controller
{
    public function bootstrap(Request $request): JsonResponse
    {
        $this->ensureEnabled();

        return response()->json([
            'users' => User::query()
                ->where('active', true)
                ->whereKeyNot($request->user()->id)
                ->orderBy('name')
                ->get(['id', 'name', 'role'])
                ->map(fn (User $user) => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'role' => $user->roleLabel(),
                ]),
            'conversations' => $this->conversationList($request->user()),
            'unread' => $this->unreadCount($request->user()),
        ]);
    }

    public function conversation(Request $request): JsonResponse
    {
        $this->ensureEnabled();
        $data = $request->validate(['user_id' => ['required', 'exists:users,id']]);
        abort_if((int) $data['user_id'] === $request->user()->id, 422);

        $conversation = DB::transaction(function () use ($request, $data): ChatConversation {
            $userIds = [$request->user()->id, (int) $data['user_id']];
            sort($userIds);

            $conversation = ChatConversation::query()
                ->where('type', 'direct')
                ->whereHas('participants', fn ($query) => $query->where('users.id', $userIds[0]))
                ->whereHas('participants', fn ($query) => $query->where('users.id', $userIds[1]))
                ->first();

            if ($conversation) {
                return $conversation;
            }

            $conversation = ChatConversation::query()->create([
                'created_by' => $request->user()->id,
                'type' => 'direct',
            ]);
            $conversation->participants()->attach($userIds, ['created_at' => now(), 'updated_at' => now()]);

            return $conversation;
        });

        return response()->json([
            'conversation' => $this->conversationPayload($conversation->fresh(), $request->user()),
        ]);
    }

    public function messages(Request $request, ChatConversation $conversation): JsonResponse
    {
        $this->ensureEnabled();
        $this->authorizeParticipant($conversation, $request->user());

        $afterId = max(0, (int) $request->query('after_id', 0));
        $messages = $conversation->messages()
            ->with('sender:id,name')
            ->when($afterId > 0, fn ($query) => $query->where('id', '>', $afterId))
            ->orderBy('id')
            ->limit(80)
            ->get()
            ->map(fn (ChatMessage $message) => $this->messagePayload($message, $request->user()));

        $this->markRead($conversation, $request->user());

        return response()->json([
            'messages' => $messages,
            'unread' => $this->unreadCount($request->user()),
        ]);
    }

    public function send(Request $request, ChatConversation $conversation): JsonResponse
    {
        $this->ensureEnabled();
        $this->authorizeParticipant($conversation, $request->user());
        $data = $request->validate(['body' => ['required', 'string', 'max:2000']]);
        $body = trim($data['body']);
        abort_if($body === '', 422);

        $message = DB::transaction(function () use ($conversation, $request, $body): ChatMessage {
            $message = $conversation->messages()->create([
                'sender_id' => $request->user()->id,
                'body_encrypted' => Crypt::encryptString($body),
            ]);
            $conversation->update(['last_message_at' => now()]);
            DB::table('chat_participants')
                ->where('conversation_id', $conversation->id)
                ->where('user_id', $request->user()->id)
                ->update(['last_read_at' => now(), 'updated_at' => now()]);

            return $message;
        });

        return response()->json([
            'message' => $this->messagePayload($message->load('sender:id,name'), $request->user()),
            'conversations' => $this->conversationList($request->user()),
        ], 201);
    }

    public function read(Request $request, ChatConversation $conversation): JsonResponse
    {
        $this->ensureEnabled();
        $this->authorizeParticipant($conversation, $request->user());
        $this->markRead($conversation, $request->user());

        return response()->json(['unread' => $this->unreadCount($request->user())]);
    }

    private function ensureEnabled(): void
    {
        $enabled = config('inventory.internal_chat_enabled');
        if (Schema::hasTable('settings')) {
            $enabled = DB::table('settings')->where('key', 'internal_chat_enabled')->value('value') === '1';
        }

        abort_unless($enabled, 404);
        abort_unless(
            Schema::hasTable('chat_conversations') && Schema::hasTable('chat_participants') && Schema::hasTable('chat_messages'),
            503,
            'Chat nội bộ chưa có bảng dữ liệu. Vui lòng chạy cập nhật database hoặc apply lại patch sửa chữa chat.'
        );
    }

    private function authorizeParticipant(ChatConversation $conversation, User $user): void
    {
        abort_unless(
            DB::table('chat_participants')->where('conversation_id', $conversation->id)->where('user_id', $user->id)->exists(),
            403
        );
    }

    private function markRead(ChatConversation $conversation, User $user): void
    {
        DB::table('chat_participants')
            ->where('conversation_id', $conversation->id)
            ->where('user_id', $user->id)
            ->update(['last_read_at' => now(), 'updated_at' => now()]);
    }

    private function unreadCount(User $user): int
    {
        return (int) DB::table('chat_messages')
            ->join('chat_participants', 'chat_participants.conversation_id', '=', 'chat_messages.conversation_id')
            ->where('chat_participants.user_id', $user->id)
            ->where('chat_messages.sender_id', '<>', $user->id)
            ->where(function ($query): void {
                $query->whereNull('chat_participants.last_read_at')
                    ->orWhereColumn('chat_messages.created_at', '>', 'chat_participants.last_read_at');
            })
            ->count();
    }

    private function conversationList(User $user)
    {
        return ChatConversation::query()
            ->whereHas('participants', fn ($query) => $query->where('users.id', $user->id))
            ->with(['participants:id,name,role'])
            ->withMax('messages', 'id')
            ->orderByDesc('last_message_at')
            ->orderByDesc('id')
            ->limit(25)
            ->get()
            ->map(fn (ChatConversation $conversation) => $this->conversationPayload($conversation, $user));
    }

    private function conversationPayload(ChatConversation $conversation, User $user): array
    {
        $other = $conversation->participants->first(fn (User $participant) => (int) $participant->id !== (int) $user->id);
        $lastRead = DB::table('chat_participants')
            ->where('conversation_id', $conversation->id)
            ->where('user_id', $user->id)
            ->value('last_read_at');
        $unread = $conversation->messages()
            ->where('sender_id', '<>', $user->id)
            ->when($lastRead, fn ($query) => $query->where('created_at', '>', $lastRead))
            ->count();

        return [
            'id' => $conversation->id,
            'user_id' => $other?->id,
            'name' => $other?->name ?? 'Cuộc trò chuyện',
            'role' => $other?->roleLabel() ?? '',
            'unread' => $unread,
            'last_message_id' => (int) ($conversation->messages_max_id ?? 0),
            'last_message_at' => $conversation->last_message_at?->format('d/m/Y H:i'),
        ];
    }

    private function messagePayload(ChatMessage $message, User $user): array
    {
        try {
            $body = Crypt::decryptString($message->body_encrypted);
        } catch (\Throwable) {
            $body = '[Không thể giải mã tin nhắn]';
        }

        return [
            'id' => $message->id,
            'mine' => (int) $message->sender_id === (int) $user->id,
            'sender' => $message->sender?->name ?? 'Tài khoản đã xóa',
            'body' => $body,
            'created_at' => $message->created_at?->format('H:i d/m'),
        ];
    }
}
