@extends('layouts.app')
@section('title', 'Inbox Chat - SIFANTAR')
@section('content')

<!-- Header Section -->
<div class="bg-white px-6 pt-12 pb-6 sticky top-0 z-30 border-b border-gray-100">
    <div class="flex items-center justify-between mb-2">
        <h2 class="text-xl font-black text-gray-800">Inbox Pesan Pasien</h2>
        <span class="bg-red-500 text-white text-[10px] font-black px-2 py-1 rounded-full">{{ $totalUnread ?? 0 }} Baru</span>
    </div>
    <div class="input-field mt-4 py-2">
        <i data-lucide="search" class="text-gray-400 w-4 h-4"></i>
        <input type="text" id="admin-chat-search" placeholder="Cari nama pasien..." class="flex-1 bg-transparent outline-none text-gray-800 placeholder:text-gray-400 text-sm font-medium">
    </div>
</div>

<!-- Chat List -->
<div class="px-6 py-4 space-y-3 mb-24" id="admin-chat-list">
    @forelse($chats as $chat)
    @php
        $partner = $chat->partner;
        $latest = $chat->latest_message;
        $hasUnread = $chat->unread_count > 0;
        $nameParts = explode(' ', trim($partner->name));
        $initials = strtoupper(substr($nameParts[0] ?? 'P', 0, 1) . substr($nameParts[1] ?? '', 0, 1));
    @endphp
    <a href="{{ route('chat', ['user_id' => $partner->id]) }}" data-patient-name="{{ strtolower($partner->name) }}" class="admin-chat-item block {{ $hasUnread ? 'bg-orange-50 border-orange-100' : 'bg-white border-gray-100' }} rounded-2xl border shadow-sm p-4 relative">
        @if($hasUnread)
        <div class="absolute top-3.5 right-3.5 min-w-[20px] h-5 px-1.5 bg-red-500 text-white text-[10px] font-black rounded-full flex items-center justify-center">
            {{ $chat->unread_count }}
        </div>
        @endif
        <div class="flex gap-4 items-center">
            <div class="w-12 h-12 rounded-full {{ $hasUnread ? 'bg-orange-200' : 'bg-gray-100' }} flex items-center justify-center shrink-0">
                <span class="font-black {{ $hasUnread ? 'text-primary-orange' : 'text-gray-400' }} text-lg">
                    {{ $initials }}
                </span>
            </div>
            <div class="flex-1 min-w-0">
                <div class="flex justify-between items-baseline mb-1 {{ $hasUnread ? 'pr-7' : '' }}">
                    <h3 class="font-black text-gray-800 text-sm truncate pr-3">{{ $partner->name }}</h3>
                    <span class="text-[10px] text-gray-500 font-bold shrink-0">
                        {{ $latest->created_at->timezone('Asia/Jakarta')->isToday() ? $latest->created_at->timezone('Asia/Jakarta')->format('H:i') : $latest->created_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB
                    </span>
                </div>
                <p class="text-xs text-gray-600 font-medium truncate">
                    @if((int) $latest->sender_id === (int) auth()->id())
                        <span class="text-gray-400 font-bold">Anda:</span>
                    @endif
                    @if($latest->message)
                        {{ $latest->message }}
                    @elseif($latest->image_path)
                        <i data-lucide="image" class="w-3 h-3 inline-block mr-1"></i> Mengirim gambar
                    @endif
                </p>
            </div>
        </div>
    </a>
    @empty
    <div class="text-center py-12">
        <p class="text-gray-400 font-bold">Inbox kosong</p>
    </div>
    @endforelse
</div>

@push('scripts')
<script>
    const searchInput = document.getElementById('admin-chat-search');
    if (searchInput) {
        searchInput.addEventListener('input', function () {
            const keyword = this.value.trim().toLowerCase();
            document.querySelectorAll('.admin-chat-item').forEach(function (item) {
                const name = item.getAttribute('data-patient-name') || '';
                item.classList.toggle('hidden', keyword !== '' && !name.includes(keyword));
            });
        });
    }
</script>
@endpush

@endsection
