@extends('layouts.auth')
@section('title', 'Detail Pesanan')

@php
    // order dari controller: $order (array)
    $buyer = is_array($order['buyer'] ?? null) ? $order['buyer'] : [];
    $items = is_array($order['items'] ?? null) ? $order['items'] : [];

    // ID order (paling penting untuk route)
    $orderId = $order['id'] ?? $order['ID'] ?? null;

    // kode pesanan dari backend Go: order_no
    $orderCode = $order['order_no'] ?? ('ORD-' . ($orderId ?? '-'));

    // status
    $status = strtolower((string)($order['status'] ?? 'pending'));
    $paymentStatus = strtoupper((string)($order['payment_status'] ?? ''));

    // total dari backend Go: total_harga
    $totalHarga = (int)($order['total_harga'] ?? 0);
    $subtotalHarga = (int)($order['subtotal_harga'] ?? 0);
    $ongkir = (int)($order['ongkir'] ?? 0);

    // fallback alamat: buyer.alamat -> order.alamat_kirim
    $buyerAlamat = $buyer['alamat'] ?? ($order['alamat_kirim'] ?? '-');

    // jumlah produk total (sum qty)
    $totalQty = 0;
    foreach ($items as $it) {
        $totalQty += (int)($it['qty'] ?? 0);
    }

    // helper gambar
    $imgUrl = function ($path) {
        if (!$path) return asset('pictures/default.png');
        $p = (string)$path;
        if (str_starts_with($p, 'http://') || str_starts_with($p, 'https://')) return $p;
        // kalau backend kirim path lokal tapi tidak bisa diakses dari Laravel, fallback default
        return asset('pictures/default.png');
    };

    // tombol proses: aktif kalau status = paid
    $canProcess = ($status === 'paid');
@endphp

@section('content')
<div class="max-w-4xl mx-auto mt-6">

    <div class="bg-white rounded-xl shadow p-6">

        <div class="mb-4">
            <a href="{{ route('petani.orders') }}"
            class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-gray-100 border border-gray-300 text-sm font-semibold hover:bg-gray-200 transition">
                ← Kembali ke Pesanan
            </a>
        </div>
        {{-- Header Order --}}
        <div class="flex justify-between items-start gap-4">
            <div>
                <h2 class="text-lg font-bold">Kode: {{ $orderCode }}</h2>

                <div class="mt-3 text-sm space-y-1">
                    <div>👤 {{ $buyer['nama_lengkap'] ?? 'Pembeli' }}</div>
                    <div>📞 {{ $buyer['no_telepon'] ?? '-' }}</div>
                    <div>📍 {{ $buyerAlamat }}</div>
                </div>
            </div>

            @php
                $shipment = is_array($order['shipment'] ?? null) ? $order['shipment'] : null;
            @endphp

            @if($shipment)
                <div class="mt-2 text-sm space-y-1">
                    <div>🚚 Kurir: <span class="font-semibold">{{ $shipment['kurir'] ?? '-' }}</span></div>
                    <div>🧾 Resi: <span class="font-semibold">{{ $shipment['resi'] ?? '-' }}</span></div>
                    <div>📦 Status Kirim: <span class="font-semibold">{{ strtoupper($shipment['status'] ?? '-') }}</span></div>
                </div>
            @else
            <div class="mt-2 text-sm text-gray-500">
                🚚 Resi belum tersedia (shipment belum dibuat).
            </div>
            @endif


            <div class="text-right">
                <div class="text-sm font-semibold text-orange-600">
                    {{ strtoupper($status) }}
                </div>
                @if($paymentStatus)
                    <div class="text-xs text-gray-500 mt-1">{{ $paymentStatus }}</div>
                @endif
            </div>
        </div>

        {{-- Produk --}}
        <div class="mt-6 border-t pt-4">
            <h3 class="font-semibold mb-3">Produk</h3>

            @forelse($items as $it)
                @php
                    $p = is_array($it['product'] ?? null) ? $it['product'] : [];
                    $img = $imgUrl($p['foto_produk'] ?? null);
                    $harga = (int)($it['price'] ?? 0);
                    $qty = (int)($it['qty'] ?? 0);
                @endphp

                <div class="flex items-center justify-between border rounded-lg p-3 mb-2">
                    <div class="flex items-center gap-3">
                        <img src="{{ $img }}" class="w-12 h-12 rounded object-cover" alt="Produk"
                             onerror="this.onerror=null;this.src='{{ asset('pictures/default.png') }}';">

                        <div>
                            <div class="font-semibold">
                                {{ $p['nama'] ?? '-' }}
                            </div>
                            <div class="text-xs text-gray-500">
                                Rp {{ number_format($harga,0,',','.') }}
                            </div>
                        </div>
                    </div>

                    <div class="text-sm font-semibold">
                        x{{ $qty }}
                    </div>
                </div>
            @empty
                <div class="text-sm text-gray-500">Tidak ada produk.</div>
            @endforelse
        </div>

        {{-- Total --}}
        <div class="mt-6 bg-gray-50 rounded-lg p-4 text-right">
            <div class="text-sm">
                Jumlah: {{ $totalQty }} Produk
            </div>

            <div class="text-sm mt-1">
                Subtotal:
                <span class="font-semibold">
                    Rp {{ number_format($subtotalHarga,0,',','.') }}
                </span>
            </div>

            <div class="text-sm mt-1">
                Ongkir:
                <span class="font-semibold">
                    Rp {{ number_format($ongkir,0,',','.') }}
                </span>
            </div>

            <div class="text-2xl font-bold mt-2">
                Rp {{ number_format($totalHarga,0,',','.') }}
            </div>

            <div class="mt-4 flex justify-end gap-3">
                {{-- Refresh --}}
                @if($orderId)
                    <a href="{{ route('petani.orders.show', $orderId) }}"
                       class="px-4 py-2 border rounded-lg">
                        Refresh
                    </a>
                @else
                    <button type="button" disabled class="px-4 py-2 border rounded-lg text-gray-400">
                        Refresh
                    </button>
                @endif

                {{-- Proses Pesanan --}}
                @if($orderId)
                    <form method="POST" action="{{ route('petani.orders.process', $orderId) }}">
                        @csrf
                        <button type="submit"
                            class="px-4 py-2 rounded-lg text-white {{ $canProcess ? 'bg-green-700 hover:opacity-90' : 'bg-gray-400 cursor-not-allowed' }}"
                            {{ $canProcess ? '' : 'disabled' }}>
                            Proses Pesanan
                        </button>
                    </form>
                @endif
            </div>
        </div>

    </div>
</div>
@endsection
