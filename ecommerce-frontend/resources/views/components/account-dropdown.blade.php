@php
    $user = session('backend_user');
    $token = session('backend_token');
    $isLoggedIn = !empty($token) && !empty($user);
    $role = $user['jenis_pengguna'] ?? null;
    $nama = $user['nama_lengkap'] ?? ($user['username'] ?? 'Pengguna');
    $username = $user['username'] ?? '';
    $initial = strtoupper(substr($nama ?: 'U', 0, 1));

    if ($role === 'Petani') {
        $profileUrl = route('petani.profile');
    } else {
        $profileUrl = route('profile.account');
    }
@endphp

<div class="relative inline-block text-left" id="accountDropdownWrap">
    {{-- Trigger Button --}}
    <button
        type="button"
        id="accountDropdownBtn"
        onclick="toggleAccountMenu(event)"
        class="h-10 w-10 md:h-11 md:w-11 rounded-md bg-white/25 hover:bg-white/40 border border-black/10 flex items-center justify-center transition focus:outline-none focus:ring-2 focus:ring-emerald-500/50"
        aria-expanded="false"
        aria-haspopup="true"
        title="{{ $isLoggedIn ? $nama . ' (' . $role . ')' : 'Akun' }}"
    >
        @if($isLoggedIn)
            <div class="h-7 w-7 rounded-full bg-emerald-600 text-white font-extrabold text-xs flex items-center justify-center shadow-sm">
                {{ $initial }}
            </div>
        @else
            <span class="text-base select-none">👤</span>
        @endif
    </button>

    {{-- Dropdown Menu --}}
    <div
        id="accountDropdownMenu"
        class="hidden absolute right-0 mt-2 w-64 rounded-2xl bg-white border border-slate-200/80 shadow-2xl z-50 overflow-hidden transform transition-all duration-150 origin-top-right text-slate-800"
    >
        @if($isLoggedIn)
            {{-- Header Profil --}}
            <div class="p-4 bg-gradient-to-br from-slate-50 to-emerald-50/40 border-b border-slate-100">
                <div class="flex items-center gap-3">
                    <div class="h-11 w-11 rounded-full bg-emerald-600 text-white font-black text-base flex items-center justify-center shadow-md shrink-0">
                        {{ $initial }}
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="font-extrabold text-xs md:text-sm text-slate-800 truncate" title="{{ $nama }}">
                            {{ $nama }}
                        </div>
                        <div class="text-[11px] text-slate-500 truncate">
                            {{ '@' . $username }}
                        </div>
                        <div class="mt-1">
                            @if($role === 'Petani')
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                    🌱 Petani
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-blue-100 text-blue-800 border border-blue-200">
                                    🛒 Pelanggan
                                </span>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            {{-- Navigasi Menu (Hanya Profil) --}}
            <div class="py-1.5 px-1.5 text-xs font-semibold">
                {{-- Tombol Lihat Profil --}}
                <a
                    href="{{ $profileUrl }}"
                    class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-slate-700 hover:bg-slate-100 hover:text-slate-900 transition"
                >
                    <span class="text-sm">👤</span>
                    <span>Tampilan Profil / Akun</span>
                </a>
            </div>

            {{-- Divider --}}
            <div class="h-px bg-slate-100 my-0.5"></div>

            {{-- Tombol Logout --}}
            <div class="p-2">
                <form action="{{ route('logout') }}" method="POST" class="m-0">
                    @csrf
                    <button
                        type="submit"
                        class="w-full flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-bold text-red-600 hover:bg-red-50 hover:text-red-700 transition cursor-pointer"
                    >
                        <span class="text-sm">🚪</span>
                        <span>Log Out (Keluar)</span>
                    </button>
                </form>
            </div>
        @else
            {{-- Kondisi Tamu / Belum Login --}}
            <div class="p-4 bg-slate-50 border-b border-slate-100 text-center">
                <div class="text-xs font-extrabold text-slate-700">Selamat Datang di MAMI</div>
                <div class="text-[11px] text-slate-500 mt-0.5">Silakan masuk atau buat akun baru</div>
            </div>

            <div class="p-3 space-y-2">
                <a
                    href="{{ route('login') }}"
                    class="w-full flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm transition"
                >
                    <span>Masuk (Login)</span>
                </a>
                <a
                    href="{{ route('register') }}"
                    class="w-full flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 text-xs font-bold transition"
                >
                    <span>Daftar Akun Baru</span>
                </a>
            </div>
        @endif
    </div>
</div>

<script>
    if (typeof window.toggleAccountMenu === 'undefined') {
        window.toggleAccountMenu = function(e) {
            e.stopPropagation();
            const btn = e.currentTarget;
            const wrap = btn.closest('#accountDropdownWrap') || btn.parentElement;
            const menu = wrap.querySelector('#accountDropdownMenu');
            if (!menu) return;

            const isHidden = menu.classList.contains('hidden');
            // Tutup dropdown lain jika ada
            document.querySelectorAll('#accountDropdownMenu').forEach(m => m.classList.add('hidden'));

            if (isHidden) {
                menu.classList.remove('hidden');
            } else {
                menu.classList.add('hidden');
            }
        };

        // Tutup saat klik di luar
        window.addEventListener('click', function(e) {
            if (!e.target.closest('#accountDropdownWrap')) {
                document.querySelectorAll('#accountDropdownMenu').forEach(m => m.classList.add('hidden'));
            }
        });

        // Tutup saat tekan ESC
        window.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                document.querySelectorAll('#accountDropdownMenu').forEach(m => m.classList.add('hidden'));
            }
        });
    }
</script>
