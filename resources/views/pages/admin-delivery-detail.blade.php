@extends('layouts.app')
@section('title', 'Detail Pesanan - SIFANTAR')
@section('content')

<!-- Header Section -->
<div class="bg-white px-6 pt-12 pb-4 sticky top-0 z-30 border-b border-gray-100 flex items-center justify-between">
    <div class="flex items-center gap-4">
        <a href="{{ route('admin.dashboard') }}" class="p-2 bg-gray-50 rounded-full text-gray-600 active:scale-95 transition-transform">
            <i data-lucide="chevron-left" class="w-6 h-6"></i>
        </a>
        <div>
            <h2 class="text-sm font-black text-gray-800 uppercase tracking-widest">Detail Pesanan</h2>
            <p class="text-[10px] text-gray-400 font-bold">#{{ $delivery->tracking_number }}</p>
        </div>
    </div>
    
    <div>
        @if($delivery->status === 'pending')
            <span class="bg-orange-100 text-primary-orange text-[10px] font-black px-2.5 py-1 rounded-full uppercase tracking-wider">Menunggu</span>
        @elseif($delivery->status === 'preparing')
            <span class="bg-yellow-100 text-yellow-700 text-[10px] font-black px-2.5 py-1 rounded-full uppercase tracking-wider">Disiapkan</span>
        @elseif($delivery->status === 'ready')
            <span class="bg-blue-100 text-blue-600 text-[10px] font-black px-2.5 py-1 rounded-full uppercase tracking-wider">Siap</span>
        @elseif($delivery->status === 'awaiting_courier')
            <span class="bg-purple-100 text-purple-700 text-[10px] font-black px-2.5 py-1 rounded-full uppercase tracking-wider">Cari Kurir</span>
        @elseif($delivery->status === 'delivering')
            <span class="bg-indigo-100 text-indigo-700 text-[10px] font-black px-2.5 py-1 rounded-full uppercase tracking-wider">Diantar</span>
        @elseif($delivery->status === 'completed')
            <span class="bg-green-100 text-green-700 text-[10px] font-black px-2.5 py-1 rounded-full uppercase tracking-wider">Selesai</span>
        @else
            <span class="bg-gray-100 text-gray-600 text-[10px] font-black px-2.5 py-1 rounded-full uppercase tracking-wider">{{ strtoupper($delivery->status) }}</span>
        @endif
    </div>
</div>

<div class="px-6 py-6 pb-28 space-y-6">
    <!-- Flash Messages -->
    @if(session('success'))
    <div class="p-4 bg-green-50 border border-green-200 rounded-2xl flex items-center gap-3 text-green-700 text-xs font-semibold animate-in fade-in duration-300">
        <i data-lucide="check-circle" class="w-5 h-5 shrink-0 text-primary-green"></i>
        <span>{{ session('success') }}</span>
    </div>
    @endif

    @if(session('error'))
    <div class="p-4 bg-red-50 border border-red-200 rounded-2xl flex items-center gap-3 text-red-700 text-xs font-semibold animate-in fade-in duration-300">
        <i data-lucide="alert-circle" class="w-5 h-5 shrink-0 text-red-500"></i>
        <span>{{ session('error') }}</span>
    </div>
    @endif

    <!-- Patient Info -->
    <div class="card-sifantar">
        <div class="flex items-center gap-4 mb-4">
            <div class="w-12 h-12 bg-primary-green/10 rounded-2xl flex items-center justify-center text-primary-green shrink-0">
                <i data-lucide="user" class="w-6 h-6"></i>
            </div>
            <div class="flex-1">
                <p class="text-[10px] text-gray-400 font-black uppercase tracking-widest">Informasi Pasien</p>
                <h3 class="font-black text-gray-800 text-base">{{ $delivery->patient->name }}</h3>
                <p class="text-xs text-gray-500 font-medium">{{ $delivery->patient->email }} {{ $delivery->patient->phone ? '• ' . $delivery->patient->phone : '' }}</p>
            </div>
        </div>
        <div class="grid grid-cols-2 gap-3 pt-3 border-t border-gray-50 text-[11px]">
            <div>
                <span class="text-gray-400 font-bold block uppercase text-[9px] tracking-wider">Waktu Pemesanan</span>
                <span class="font-bold text-gray-700">{{ $delivery->created_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB</span>
            </div>
            <div>
                <span class="text-gray-400 font-bold block uppercase text-[9px] tracking-wider">Kurir Ditugaskan</span>
                <span class="font-bold text-gray-700">{{ $delivery->courier->name ?? 'Belum ada kurir' }}</span>
            </div>
        </div>
    </div>

    <!-- Address -->
    <div class="card-sifantar">
        <div class="flex justify-between items-center mb-3">
            <h3 class="text-xs font-black text-gray-400 uppercase tracking-widest">Alamat Pengiriman</h3>
            @if($delivery->latitude && $delivery->longitude)
            <span class="text-[9px] bg-green-100 text-green-700 font-bold px-2 py-0.5 rounded-full flex items-center gap-1">
                <i data-lucide="map-pin" class="w-3 h-3"></i> GPS Terdeteksi
            </span>
            @endif
        </div>
        <div class="flex gap-3 text-gray-700 bg-gray-50 p-4 rounded-2xl mb-3">
            <i data-lucide="map-pin" class="w-5 h-5 text-red-500 shrink-0 mt-0.5"></i>
            <p class="text-xs font-medium leading-relaxed">{{ $delivery->delivery_address }}</p>
        </div>
        @if($delivery->latitude && $delivery->longitude)
        <a href="https://www.google.com/maps?q={{ $delivery->latitude }},{{ $delivery->longitude }}" target="_blank" class="text-[11px] text-blue-600 font-bold flex items-center gap-1 hover:underline">
            <i data-lucide="external-link" class="w-3.5 h-3.5"></i> Buka Titik GPS di Google Maps
        </a>
        @endif
    </div>

    <!-- Status Actions -->
    <div class="space-y-3">
        @if($delivery->status === 'pending')
            <form action="{{ route('admin.delivery.status', $delivery->id) }}" method="POST">
                @csrf
                <input type="hidden" name="status" value="preparing">
                <button type="submit" class="w-full bg-primary-orange text-white py-4 rounded-2xl font-black uppercase text-xs tracking-widest shadow-lg shadow-orange-100 active:scale-95 transition-all flex items-center justify-center gap-3">
                    <i data-lucide="package-check" class="w-5 h-5"></i>
                    Terima & Siapkan Obat
                </button>
            </form>
        @elseif($delivery->status === 'preparing')
            <form action="{{ route('admin.delivery.status', $delivery->id) }}" method="POST">
                @csrf
                <input type="hidden" name="status" value="ready">
                <button type="submit" class="w-full bg-primary-green text-white py-4 rounded-2xl font-black uppercase text-xs tracking-widest shadow-lg shadow-green-100 active:scale-95 transition-all flex items-center justify-center gap-3">
                    <i data-lucide="check-circle" class="w-5 h-5"></i>
                    Selesai Disiapkan
                </button>
            </form>
        @elseif($delivery->status === 'ready')
            <form action="{{ route('admin.delivery.status', $delivery->id) }}" method="POST">
                @csrf
                <input type="hidden" name="status" value="awaiting_courier">
                <button type="submit" class="w-full bg-blue-500 text-white py-4 rounded-2xl font-black uppercase text-xs tracking-widest shadow-lg shadow-blue-100 active:scale-95 transition-all flex items-center justify-center gap-3">
                    <i data-lucide="truck" class="w-5 h-5"></i>
                    Panggil Kurir
                </button>
            </form>
        @elseif($delivery->status === 'awaiting_courier')
            <div class="p-4 bg-purple-50 border border-purple-200 rounded-2xl flex items-center gap-3 text-purple-700">
                <i data-lucide="clock" class="w-5 h-5 shrink-0"></i>
                <p class="text-xs font-semibold">Pesanan siap. Sedang menunggu kurir mengambil pesanan ini di dashboard kurir.</p>
            </div>
        @elseif($delivery->status === 'delivering')
            <div class="p-4 bg-indigo-50 border border-indigo-200 rounded-2xl flex items-center gap-3 text-indigo-700">
                <i data-lucide="truck" class="w-5 h-5 shrink-0"></i>
                <p class="text-xs font-semibold">Sedang diantar oleh Kurir: <span class="font-black">{{ $delivery->courier->name ?? 'Kurir' }}</span>.</p>
            </div>
        @elseif($delivery->status === 'completed')
            <div class="p-4 bg-green-50 border border-green-200 rounded-2xl flex items-center gap-3 text-green-700">
                <i data-lucide="check-check" class="w-5 h-5 shrink-0"></i>
                <p class="text-xs font-semibold">Pesanan telah selesai dan berhasil diterima oleh pasien.</p>
            </div>
        @endif

        <a href="{{ route('tracking.show', $delivery->id) }}" class="w-full bg-blue-50 text-blue-600 py-3.5 rounded-2xl font-black uppercase text-xs tracking-wider border border-blue-200 flex items-center justify-center gap-2 hover:bg-blue-100 active:scale-95 transition-all">
            <i data-lucide="map" class="w-4 h-4"></i>
            Lihat Live Tracking di Peta
        </a>
    </div>
</div>

@endsection
