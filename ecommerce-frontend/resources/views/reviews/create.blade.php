@extends('layouts.auth')
@section('title', 'MAMI - Penilaian Pesanan')

@section('content')
@php
/**
* Helper URL gambar dari backend Go
*/
$imgUrl = function ($path) {
    // fallback default image
    if (!$path) {
    return asset('pictures/default.png');
    }

    // kalau sudah full URL
    if (str_starts_with($path, 'http')) {
        return $path;
    }

    // ubah \ jadi /
    $path = str_replace('\\', '/', $path);

    //backend
        return 'http://localhost:8084/' . ltrim($path, '/');
};
$aval = function ($arr, $key, $default = null) {
    return (is_array($arr) && array_key_exists($key, $arr)) ? $arr[$key] : $default;
};

// normalisasi order
$orderNo = $order['order_no'] ?? $order['orderNo'] ?? ('ORD-' . ($order['id'] ?? $order['ID'] ?? ''));
$total   = (int)($order['total_harga'] ?? $order['total'] ?? 0);
$method  = $order['payment_method'] ?? '-';
$bank    = $order['bank'] ?? '-';

// toko
$storeName = $order['store_name'] ?? 'Toko';

@endphp

<div class="mx-auto max-w-md md:max-w-4xl">

{{-- Header --}}
<div class="mt-2">
    <div class="text-[26px] md:text-[34px] font-extrabold text-slate-800">
        Penilaian Pesanan
    </div>

    <div class="text-[12px] md:text-[14px] text-black/60 mt-1">
        Kirimkan ulasan dan penilaian Anda untuk pesanan ini.
    </div>

    <div class="mt-3 text-[11px] text-black/60">
        No. Pesanan:
        <span class="font-extrabold text-black/80">{{ $orderNo }}</span>
        • Metode:
        <span class="font-bold">{{ $method }}</span>
        • Bank:
        <span class="font-bold">{{ $bank }}</span>
    </div>

    @if($isEdit ?? false)
        <div class="mt-3 rounded-xl border border-amber-300 bg-amber-50 p-3.5 text-[12px] text-amber-900 flex items-start gap-3">
            <span class="text-base">✏️</span>
            <div>
                <div class="font-extrabold text-[13px]">Mode Ubah Ulasan (Maksimal 1 Kali Edit)</div>
                <div class="mt-0.5 text-black/70">
                    Anda sedang mengubah ulasan Anda sebelumnya. Silakan perbarui rating atau komentar Anda. Setelah disimpan, ulasan pesanan ini tidak dapat diubah lagi.
                </div>
            </div>
        </div>
    @endif
</div>

{{-- Error Validation --}}
@if($errors->any())
    <div class="mt-3 rounded-xl border border-red-200 bg-red-50 p-3 text-[12px] text-red-700">
        <div class="font-extrabold mb-1">Gagal submit:</div>

        <ul class="list-disc ml-5 space-y-1">
            @foreach($errors->all() as $e)
                <li>{{ $e }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form class="mt-4" method="POST" action="{{ route('reviews.store', $order['id'] ?? $order['ID'] ?? 0) }}">
    @csrf

    {{-- Penilaian Produk --}}
    <div class="mt-4 rounded-2xl bg-white border border-black/10 overflow-hidden">

        <div class="px-4 py-3 border-b border-black/10">
            <div class="text-[16px] font-extrabold text-slate-800">
                Penilaian Produk
            </div>
        </div>

        <div class="p-4 space-y-4">

            @if(empty($items))
                <div class="text-[12px] text-black/60">
                    Item order belum dikirim dari backend.
                </div>
            @endif

            @foreach(($items ?? []) as $idx => $it)

                @php
                    $productId = $it['product_id'] ?? $it['ProductID'] ?? $it['id'] ?? 0;
                    $pname = $it['product_name'] ?? $it['nama'] ?? $it['name'] ?? 'Produk';
                    $qty   = (int)($it['jumlah'] ?? $it['qty'] ?? 1);
                    $harga = (int)($it['harga'] ?? $it['price'] ?? 0);

                    // ambil gambar seperti halaman Pesanan Saya
                    $imgPath = $it['product']['foto_produk'] ?? null;

                    //dd($order);
                @endphp

                <div class="rounded-2xl border border-black/10 p-4">

                    {{-- Produk Header --}}
                    <div class="flex items-center gap-3">

                        {{-- Gambar Produk --}}
                        <div class="h-14 w-14 rounded-xl bg-slate-100 border border-black/10 overflow-hidden flex items-center justify-center">
                            <img
                                src="{{ $imgUrl($imgPath) }}"
                                alt="{{ $pname }}"
                                class="w-full h-full object-contain"
                            >
                        </div>

                        {{-- Info Produk --}}
                        <div class="flex-1">
                            <div class="text-[14px] font-extrabold">
                                {{ $pname }}
                            </div>

                            <div class="text-[12px] text-black/60">
                                x{{ $qty }}
                            </div>
                        </div>

                        {{-- Harga --}}
                        <div class="text-right">
                            <div class="text-[12px] text-black/60">
                                Harga
                            </div>

                            <div class="text-[14px] font-extrabold">
                                Rp. {{ number_format($harga,0,',','.') }}
                            </div>
                        </div>
                    </div>

                    {{-- Hidden Fields --}}
                    <input
                        type="hidden"
                        name="items[{{ $idx }}][product_id]"
                        value="{{ (int)$productId }}"
                    >

                    @php
                        $prevReview = ($existingReviews ?? collect())[$productId] ?? null;
                        $prevRating = (int)($prevReview->rating ?? 5);
                        $prevComment = $prevReview->komentar ?? $prevReview->comment ?? '';
                    @endphp

                    <input
                        type="hidden"
                        name="items[{{ $idx }}][rating]"
                        id="rating_{{ $idx }}"
                        value="{{ old('items.'.$idx.'.rating', $prevRating) }}"
                    >

                    {{-- Rating Stars --}}
                    <div class="mt-3 flex items-center gap-1 text-[26px]" data-stars="item-{{ $idx }}">
                        @for($i=1;$i<=5;$i++)
                            <button
                                type="button"
                                class="star-btn"
                                data-target="rating_{{ $idx }}"
                                data-value="{{ $i }}"
                            >
                                ⭐
                            </button>
                        @endfor
                    </div>

                    {{-- Review Textarea --}}
                    <div class="mt-2">
                        <textarea
                            name="items[{{ $idx }}][comment]"
                            class="w-full min-h-[80px] rounded-xl bg-white border border-black/10 p-3 text-[12px] outline-none"
                            placeholder="Tulis ulasan produk Anda..."
                        >{{ old('items.'.$idx.'.comment', $prevComment) }}</textarea>
                    </div>

                    {{-- Cek Kualitas --}}
                    <div class="mt-8">
                        <div class="text-sm font-extrabold flex items-center gap-2">
                            ✅ Cek Kualitas
                        </div>

                        @php
                            $radio = "h-4 w-4";
                            $label = "flex items-center gap-2 text-[12px] text-black/80";
                            $groupTitle = "text-[12px] font-extrabold mb-2";
                            $card = "bg-white/70 border border-black/10 rounded-2xl p-4";
                        @endphp

                        <div class="mt-4 grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">

                            <div class="{{ $card }}">
                                <div class="{{ $groupTitle }}">Warna</div>
                                @foreach (['pekat','cukup pekat','agak pudar','sedikit pucat','pucat','sangat pucat'] as $v)
                                    <label class="{{ $label }}">
                                        <input class="{{ $radio }}" type="radio" name="items[{{ $idx }}][warna]" value="{{ $v }}">
                                        <span>{{ ucwords($v) }}</span>
                                    </label>
                                @endforeach
                            </div>

                            <div class="{{ $card }}">
                                <div class="{{ $groupTitle }}">Tekstur</div>
                                @foreach (['padat','cukup padat','kurang padat','agak lembek','lembek','hancur'] as $v)
                                    <label class="{{ $label }}">
                                        <input class="{{ $radio }}" type="radio" name="items[{{ $idx }}][tekstur]" value="{{ $v }}">
                                        <span>{{ ucwords($v) }}</span>
                                    </label>
                                @endforeach
                            </div>

                            <div class="{{ $card }}">
                                <div class="{{ $groupTitle }}">Aroma</div>
                                @foreach (['segar','cukup segar','aroma kurang','sedikit bau asing','bau menyengat','bau busuk'] as $v)
                                    <label class="{{ $label }}">
                                        <input class="{{ $radio }}" type="radio" name="items[{{ $idx }}][aroma]" value="{{ $v }}">
                                        <span>{{ ucwords($v) }}</span>
                                    </label>
                                @endforeach
                            </div>

                            <div class="{{ $card }}">
                                <div class="{{ $groupTitle }}">Ukuran</div>
                                @foreach (['besar','cukup besar','ukuran normal','campuran besar kecil','dominan kecil','kecil'] as $v)
                                    <label class="{{ $label }}">
                                        <input class="{{ $radio }}" type="radio" name="items[{{ $idx }}][ukuran]" value="{{ $v }}">
                                        <span>{{ ucwords($v) }}</span>
                                    </label>
                                @endforeach
                            </div>

                            <div class="{{ $card }}">
                                <div class="{{ $groupTitle }}">Tingkat Kerusakan</div>
                                @foreach (['utuh','sedikit tersayat','ada tersayat ringan','banyak tersayat','tersayat setengah','busuk'] as $v)
                                    <label class="{{ $label }}">
                                        <input class="{{ $radio }}" type="radio" name="items[{{ $idx }}][kerusakan]" value="{{ $v }}">
                                        <span>{{ ucwords($v) }}</span>
                                    </label>
                                @endforeach
                            </div>

                            <div class="{{ $card }}">
                                <div class="{{ $groupTitle }}">Umur Simpan</div>
                                @foreach (['kering tahan lama','cukup kering','kering standar','agak lembab','lembab','basah'] as $v)
                                    <label class="{{ $label }}">
                                        <input class="{{ $radio }}" type="radio" name="items[{{ $idx }}][umur_simpan]" value="{{ $v }}">
                                        <span>{{ ucwords($v) }}</span>
                                    </label>
                                @endforeach
                            </div>

                        </div>
                    </div>

                </div>
            @endforeach

        </div>
    </div>

    {{-- Footer Buttons --}}
    <div class="mt-6 flex items-center justify-end gap-3">

        <a
            href="{{ route('orders') }}"
            class="h-11 px-8 rounded-xl bg-white border border-black/10 text-[12px] font-extrabold grid place-items-center"
        >
            Batal
        </a>

        <button
            type="submit"
            class="h-11 px-10 rounded-xl bg-red-600 text-white text-[12px] font-extrabold"
        >
            {{ ($isEdit ?? false) ? 'Perbarui Ulasan (1x)' : 'Kirimkan Ulasan' }}
        </button>
    </div>

</form>

</div>

{{-- Simple Star Picker --}}

<script>
    document.querySelectorAll('.star-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            const targetId = btn.dataset.target;
            const val = parseInt(btn.dataset.value || '5', 10);

            // set hidden input
            const input = document.getElementById(targetId);
            if (input) {
                input.value = val;
            }

            // update star UI
            const wrap = btn.parentElement;
            const stars = wrap.querySelectorAll('.star-btn');

            stars.forEach(s => {
                const v = parseInt(s.dataset.value || '0', 10);
                s.style.filter = (v <= val)
                    ? 'none'
                    : 'grayscale(1) opacity(0.4)';
            });
        });
    });

    // init stars based on initial input value
    document.querySelectorAll('[data-stars]').forEach(wrap => {
        const firstBtn = wrap.querySelector('.star-btn');
        if (!firstBtn) return;
        const targetId = firstBtn.dataset.target;
        const input = document.getElementById(targetId);
        const currentVal = input ? parseInt(input.value || '5', 10) : 5;

        wrap.querySelectorAll('.star-btn').forEach(s => {
            const v = parseInt(s.dataset.value || '0', 10);
            s.style.filter = (v <= currentVal) ? 'none' : 'grayscale(1) opacity(0.4)';
        });
    });
</script>

@endsection
