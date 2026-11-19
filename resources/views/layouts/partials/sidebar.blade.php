@php
    $user = auth()->user();

    // Tabtidak punya kolom nama, jadi tampilkan email (atau no HP bila email kosong)
    $identitas = $user->email ?: $user->no_hp;
    $inisial = strtoupper(substr($identitas ?? '?', 0, 1));

    // Ikon (path Heroicons outline, inline SVG). Tambah ikon baru cukup menambah satu baris.
    $ikon = [
        'home' => 'M2.25 12l8.954-8.955a1.126 1.126 0 011.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25',
        'plus' => 'M12 4.5v15m7.5-7.5h-15',
        'clock' => 'M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z',
        'inbox' => 'M2.25 13.5h3.86a2.25 2.25 0 012.012 1.244l.256.512a2.25 2.25 0 002.013 1.244h3.218a2.25 2.25 0 002.013-1.244l.256-.512a2.25 2.25 0 012.013-1.244h3.859m-19.5.338V18a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18v-4.162c0-.224-.034-.447-.1-.661L19.24 5.338a2.25 2.25 0 00-2.15-1.588H6.911a2.25 2.25 0 00-2.15 1.588L2.35 13.177a2.25 2.25 0 00-.1.661z',
        'fire' => 'M15.362 5.214A8.252 8.252 0 0112 21 8.25 8.25 0 016.038 7.048 8.287 8.287 0 009 9.6a8.983 8.983 0 013.361-6.867 8.21 8.21 0 003 2.48z',
        'check' => 'M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
        'key' => 'M15.75 5.25a3 3 0 013 3m3 0a6 6 0 01-7.029 5.912c-.563-.097-1.159.026-1.563.43L10.5 17.25H8.25v2.25H6v2.25H2.25v-2.818c0-.597.237-1.17.659-1.591l6.499-6.499c.404-.404.527-1 .43-1.563A6 6 0 1121.75 8.25z',
        'cube' => 'M21 7.5l-9-5.25L3 7.5m18 0l-9 5.25m9-5.25v9l-9 5.25M3 7.5l9 5.25M3 7.5v9l9 5.25m0-9v9',
        'stack' => 'M3.75 12h16.5m-16.5 3.75h16.5M3.75 19.5h16.5M5.625 4.5h12.75a1.875 1.875 0 010 3.75H5.625a1.875 1.875 0 010-3.75z',
        'book' => 'M12 6.042A8.967 8.967 0 006 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 016 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 016-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0018 18a8.967 8.967 0 00-6 2.292m0-14.25v14.25',
        'cup' => 'M15 11.25l-3-3m0 0l-3 3m3-3v7.5M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
    ];

    // Format item: [label, nama route, parameter route atau null, ikon]
    $menuPerPeran = [
        'kasir' => [
            ['judul' => null, 'item' => [
                ['Dashboard', 'kasir-dashboard', null, 'home'],
            ]],
            ['judul' => 'Transaksi', 'item' => [
                ['Buat Pesanan', 'kasir-buat-pesanan', null, 'plus'],
                ['Riwayat Pesanan', 'kasir-riwayat', null, 'clock'],
            ]],
            ['judul' => 'Pesanan', 'item' => [
                ['Pesanan Baru', 'kasir-pesanan', 'baru', 'inbox'],
            ]],
            ['judul' => 'Pelanggan', 'item' => [
                ['Reset Password', 'kasir-reset-password', null, 'key'],
            ]],
        ],

        'manager' => [
            ['judul' => null, 'item' => [
                ['Dashboard', 'dashboard', null, 'home'],
            ]],
            ['judul' => null, 'item' => [
                ['Laporan', 'laporan', null, 'home'],
            ]],
            ['judul' => 'Data Master', 'item' => [
                ['Kelola Bahan', 'kelola-bahan', null, 'cube'],
                ['Kelola Stok', 'kelola-stok', null, 'stack'],
                ['Kelola Resep', 'kelola-resep', null, 'book'],
                ['Kelola Menu', 'kelola-menu', null, 'cup'],
            ]],
        ],
    ];

    // Buang item yang route-nya belum ada (supaya sidebar tidak error), lalu buang grup yang kosong.
    $grupMenu = collect($menuPerPeran[$user->role] ?? [])
        ->map(fn ($grup) => [
            'judul' => $grup['judul'],
            'item' => collect($grup['item'])->filter(fn ($item) => Route::has($item[1]))->values()->all(),
        ])
        ->filter(fn ($grup) => $grup['item'] !== []);

    // Ganti password ada di footer, bersama logout. Ganti nama route sesuai route Anda.
    $routeGantiPassword = 'ganti-password';
@endphp

<aside class="flex h-screen w-64 shrink-0 flex-col border-r border-gray-200 bg-white">

    {{-- Logo --}}
    <div class="flex h-16 shrink-0 items-center gap-3 border-b border-gray-200 px-5">
        <span class="grid size-9 place-content-center rounded-lg bg-amber-700 text-white">
            <svg xmlns="http://www.w3.org/2000/svg" class="size-5" fill="none" viewBox="0 0 24 24"
                stroke="currentColor" stroke-width="1.8">
                <path stroke-linecap="round" stroke-linejoin="round"
                    d="M3 8h14v5a5 5 0 01-5 5H8a5 5 0 01-5-5V8zm14 1h1.5a2.5 2.5 0 010 5H17M7 3v2m4-2v2" />
            </svg>
        </span>
        <div class="leading-tight">
            <p class="text-sm font-bold text-gray-900">Kopi Senja</p>
            <p class="text-xs capitalize text-gray-500">{{ $user->role }}</p>
        </div>
    </div>

    {{-- Menu --}}
    <nav class="flex-1 overflow-y-auto px-3 py-4">
        @foreach ($grupMenu as $grup)
            @if ($grup['judul'])
                <p class="px-3 pb-1.5 pt-5 text-[11px] font-semibold uppercase tracking-wider text-gray-400">
                    {{ $grup['judul'] }}
                </p>
            @endif

            <ul class="space-y-0.5">
                @foreach ($grup['item'] as $item)
                    @php
                        $url = route($item[1], $item[2] ?? []);
                        $aktif = url()->current() === $url;
                    @endphp

                    <li>
                        <a href="{{ $url }}" wire:navigate @class([
                            'flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition-colors',
                            'bg-amber-50 text-amber-800' => $aktif,
                            'text-gray-600 hover:bg-gray-50 hover:text-gray-900' => ! $aktif,
                        ])>
                            <svg xmlns="http://www.w3.org/2000/svg" @class(['size-5 shrink-0', 'text-amber-700' => $aktif, 'text-gray-400' => ! $aktif])
                                fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7">
                                <path stroke-linecap="round" stroke-linejoin="round" d="{{ $ikon[$item[3]] }}" />
                            </svg>
                            {{ $item[0] }}
                        </a>
                    </li>
                @endforeach
            </ul>
        @endforeach
    </nav>

    {{-- Akun: identitas, ganti password, logout --}}
    <div class="shrink-0 border-t border-gray-200 p-3">
        <div class="flex items-center gap-3 rounded-lg px-2 py-2">
            <span class="grid size-9 shrink-0 place-content-center rounded-full bg-amber-100 text-sm font-bold text-amber-800">
                {{ $inisial }}
            </span>

            <div class="min-w-0 flex-1">
                <p class="truncate text-sm font-medium text-gray-900" title="{{ $identitas }}">{{ $identitas }}</p>
                <p class="text-xs capitalize text-gray-500">{{ $user->role }}</p>
            </div>

            @if (Route::has($routeGantiPassword))
                <a href="{{ route($routeGantiPassword) }}" wire:navigate title="Ganti Password"
                    class="rounded-lg p-2 text-gray-400 transition-colors hover:bg-gray-100 hover:text-amber-700">
                    <svg xmlns="http://www.w3.org/2000/svg" class="size-5" fill="none" viewBox="0 0 24 24"
                        stroke="currentColor" stroke-width="1.7">
                        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $ikon['key'] }}" />
                    </svg>
                </a>
            @endif

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" title="Logout"
                    class="rounded-lg p-2 text-gray-400 transition-colors hover:bg-rose-50 hover:text-rose-600">
                    <svg xmlns="http://www.w3.org/2000/svg" class="size-5" fill="none" viewBox="0 0 24 24"
                        stroke="currentColor" stroke-width="1.7">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9" />
                    </svg>
                </button>
            </form>
        </div>
    </div>
</aside>