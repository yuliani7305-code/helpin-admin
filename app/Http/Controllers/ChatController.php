<?php

namespace App\Http\Controllers;

use App\Models\Chat;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ChatController extends Controller
{
    public function index(Request $request)
    {
        // Group chats by order, show latest message per order
        $latestChatIds = DB::table('chats')
            ->selectRaw('MAX(id) as last_id')
            ->groupBy('order_id');

        $chats = Chat::with(['order.customer', 'order.worker.user', 'sender', 'receiver'])
            ->whereIn('id', $latestChatIds)
            ->orderByDesc('id')
            ->paginate(20);

        $totalUnread = Chat::where('is_read', false)->count();

        return view('chats.index', compact('chats', 'totalUnread'));
    }

    public function show(Order $order)
    {
        $order->load(['customer', 'worker.user', 'category']);
        $messages = Chat::where('order_id', $order->id)
            ->with(['sender', 'receiver'])
            ->orderBy('created_at')
            ->get();

        // Mark as read
        Chat::where('order_id', $order->id)->update(['is_read' => true]);

        return view('chats.show', compact('order', 'messages'));
    }

    public function store(Request $request, Order $order)
    {
        $request->validate([
            'message' => 'required|string|max:1000',
            'type'    => 'in:text,image,file,system',
        ]);

        $admin = auth('admin')->user();

        $chat = Chat::create([
            'order_id'    => $order->id,
            'sender_id'   => $order->customer_id,   // admin sends as system
            'receiver_id' => $order->customer_id,
            'message'     => $request->message,
            'type'        => $request->type ?? 'system',
            'is_read'     => false,
        ]);

        return response()->json(['success' => true, 'chat' => $chat]);
    }

    // API: get messages for a specific order (mobile app)
    public function apiIndex(Request $request, Order $order)
    {
        $user = $request->user();

        // Only customer or worker of this order can read messages
        if ($order->customer_id !== $user->id && $order->worker?->user_id !== $user->id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized.'], 403);
        }

        $request->validate([
            'after_id' => 'nullable|integer|min:1',
        ]);

        $messages = Chat::where('order_id', $order->id)
            ->when($request->filled('after_id'), fn ($query) => $query->where('id', '>', $request->integer('after_id')))
            ->with('sender:id,name,avatar')
            ->orderBy('created_at')
            ->get();

        // Mark messages sent to this user as read
        Chat::where('order_id', $order->id)
            ->where('receiver_id', $user->id)
            ->update(['is_read' => true]);

        return response()->json([
            'success' => true,
            'messages' => $messages,
            'poll_interval_seconds' => config('mobile.chat_poll_seconds'),
            'push_enabled' => (bool) config('mobile.push.enabled'),
        ]);
    }

    // API: send message (mobile app)
    public function apiStore(Request $request, Order $order)
    {
        $user = $request->user();

        if ($order->customer_id !== $user->id && $order->worker?->user_id !== $user->id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized.'], 403);
        }

        $request->validate([
            'message' => 'nullable|required_without:attachment|string|max:1000',
            'type' => 'nullable|in:text,image,file,system',
            'attachment' => 'nullable|file|max:10240|mimes:jpg,jpeg,png,webp,pdf,doc,docx,xls,xlsx,txt',
        ]);

        // Determine receiver
        $receiverId = ($order->customer_id === $user->id)
            ? $order->worker?->user_id
            : $order->customer_id;

        if (! $receiverId) {
            return response()->json(['success' => false, 'message' => 'Penerima tidak ditemukan.'], 422);
        }

        $attachment = $this->storeAttachment($request);
        $messageType = $request->input('type', 'text');

        if ($attachment !== null && $messageType === 'text') {
            $messageType = str_starts_with($attachment['mime'], 'image/') ? 'image' : 'file';
        }

        $messageText = trim((string) $request->input('message', ''));
        if (! $messageText && $attachment !== null) {
            $messageText = $messageType === 'image' ? '' : 'File: '.$attachment['name'];
        }

        $chat = Chat::create([
            'order_id'    => $order->id,
            'sender_id'   => $user->id,
            'receiver_id' => $receiverId,
            'message'     => $messageText,
            'attachment_url' => $attachment['url'] ?? null,
            'attachment_name' => $attachment['name'] ?? null,
            'attachment_mime' => $attachment['mime'] ?? null,
            'attachment_size' => $attachment['size'] ?? null,
            'type'        => $messageType,
            'is_read'     => false,
        ]);

        $chat->load('sender:id,name,avatar');

        return response()->json(['success' => true, 'message' => $chat], 201);
    }

    private function storeAttachment(Request $request): ?array
    {
        if (! $request->hasFile('attachment')) {
            return null;
        }

        $file = $request->file('attachment');
        $disk = config('mobile.attachment_disk', 'public');
        $path = $file->store('chat-attachments/'.now()->format('Y/m'), $disk);

        return [
            'url' => Storage::disk($disk)->url($path),
            'name' => $file->getClientOriginalName(),
            'mime' => $file->getClientMimeType() ?: 'application/octet-stream',
            'size' => $file->getSize(),
        ];
    }
}
