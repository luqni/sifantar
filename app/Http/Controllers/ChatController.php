<?php

namespace App\Http\Controllers;

use App\Models\Chat;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ChatController extends Controller
{
    public const WELCOME_MESSAGE = 'selamat datang di sifantar, ada yang bisa kami bantu?';

    public static function isLegacyWelcomeMessage(Chat $chat): bool
    {
        return strtolower(trim((string) $chat->message)) === self::WELCOME_MESSAGE;
    }

    public function index(Request $request)
    {
        $admin = User::where('role', 'admin')->first();

        if (! $admin) {
            abort(404, 'Admin tidak ditemukan');
        }

        $partner_id = Auth::id();

        if (Auth::user()->role === 'admin') {
            $partner_id = $request->query('user_id');
            if (! $partner_id) {
                return redirect()->route('admin.chat')->with('error', 'Pilih pasien terlebih dahulu.');
            }
        }

        $partner = User::find($partner_id);
        if (! $partner) {
            abort(404, 'Pengguna tidak ditemukan');
        }

        $messages = Chat::where(function ($query) use ($admin, $partner_id) {
            $query->where('sender_id', $partner_id)
                ->where('receiver_id', $admin->id);
        })->orWhere(function ($query) use ($admin, $partner_id) {
            $query->where('sender_id', $admin->id)
                ->where('receiver_id', $partner_id);
        })
            ->orderBy('created_at', 'asc')
            ->orderBy('id', 'asc')
            ->get()
            ->reject(fn (Chat $msg) => self::isLegacyWelcomeMessage($msg))
            ->values();

        // Mark incoming messages as read
        Chat::where('sender_id', Auth::user()->role === 'admin' ? $partner_id : $admin->id)
            ->where('receiver_id', Auth::id())
            ->where('is_read', false)
            ->update(['is_read' => true]);

        return view('pages.chat', compact('messages', 'admin', 'partner'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'message' => 'nullable|string',
            'image' => 'nullable|image|max:5120',
            'receiver_id' => 'required|exists:users,id',
        ]);

        if (! $request->filled('message') && ! $request->hasFile('image')) {
            return back();
        }

        $sender_id = Auth::id();
        $receiver_id = $request->receiver_id;

        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('chat_images', 'public');
        }

        Chat::create([
            'sender_id' => $sender_id,
            'receiver_id' => $receiver_id,
            'message' => $request->filled('message') ? trim($request->message) : null,
            'image_path' => $imagePath,
            'is_read' => false,
        ]);

        return back();
    }
}
