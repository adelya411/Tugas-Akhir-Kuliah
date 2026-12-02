@props([
  'name' => 'Bawang Merah Jumbo',
  'price' => 25000,
  'oldPrice' => 30000,
  'discount' => 15,
  'img' => null,
])

<div class="rounded-lg bg-white/20 border border-black/10 shadow-sm overflow-hidden">
  <div class="p-2">
    <div class="aspect-[4/3] rounded-md bg-white/30 border border-black/10 overflow-hidden grid place-items-center">
      @if($img)
        <img src="{{ $img }}" alt="{{ $name }}" class="w-full h-full object-cover">
      @else
        <div class="h-12 w-16 rounded bg-white/60 border border-black/10"></div>
      @endif
    </div>

    <div class="mt-2">
      <div class="text-[11px] font-bold leading-snug line-clamp-2 min-h-[28px]">
        {{ $name }}
      </div>

      <div class="mt-1 text-[12px] font-extrabold">
        Rp {{ number_format($price, 0, ',', '.') }}
      </div>

      <div class="mt-0.5 flex items-center gap-2 text-[10px]">
        <span class="line-through text-black/60">
          Rp {{ number_format($oldPrice, 0, ',', '.') }}
        </span>
        <span class="font-extrabold text-red-700">{{ $discount }}%</span>
      </div>

      <div class="mt-2 flex items-center justify-between gap-2">
        <button class="h-8 w-8 rounded-md bg-white/40 border border-black/10 grid place-items-center" type="button" aria-label="Wishlist">
          ♡
        </button>

        <button class="h-8 flex-1 rounded-md bg-black/80 text-white text-[11px] font-bold hover:bg-black transition" type="button">
          + Keranjang
        </button>
      </div>
    </div>
  </div>
</div>
