<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>{{ $title ?? config('app.name') }}</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @livewireStyles
</head>

<body class="flex h-screen overflow-hidden bg-gray-50 font-sans antialiased dark:bg-gray-900">

    <div
        class="hidden md:flex h-screen w-64 shrink-0 flex-col justify-between border-e border-gray-100 bg-white dark:border-gray-800 dark:bg-gray-900">
        <div class="p-4">

            <span
                class="grid h-12 w-full place-content-center rounded-lg bg-gray-100 font-bold text-gray-700 dark:bg-gray-800 dark:text-gray-200">
                KOPI SENJA
            </span>

            <ul class="mt-4 space-y-1">

                <li>
                    <a href="/pesanan" wire:navigate
                        class="block rounded-lg bg-gray-100 px-4 py-2 text-sm font-medium text-gray-900 dark:bg-gray-800 dark:text-white">
                        Kelola Bahan
                    </a>
                </li>

                <li>
                    <a href="/status-pesanan" wire:navigate
                        class="block rounded-lg px-4 py-2 text-sm font-medium text-gray-700 transition-colors hover:bg-gray-100 hover:text-gray-900 dark:text-gray-200 dark:hover:bg-gray-800 dark:hover:text-white">
                        Status Pesanan
                    </a>
                </li>

                <li>
                    <details class="group [&_summary::-webkit-details-marker]:hidden">
                        <summary
                            class="flex cursor-pointer items-center justify-between rounded-lg px-4 py-2 text-sm font-medium text-gray-700 transition-colors hover:bg-gray-100 hover:text-gray-900 dark:text-gray-200 dark:hover:bg-gray-800 dark:hover:text-white">
                            Pengaturan
                            <span class="shrink-0 transition duration-300 group-open:-rotate-180">
                                <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" class="size-5"
                                    viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd"
                                        d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z"
                                        clip-rule="evenodd" />
                                </svg>
                            </span>
                        </summary>

                        <ul class="mt-2 space-y-1 px-4">
                            <li>
                                <a href="/reset-pelanggan" wire:navigate
                                    class="block rounded-lg px-4 py-2 text-sm font-medium text-gray-700 transition-colors hover:bg-gray-100 hover:text-gray-900 dark:text-gray-200 dark:hover:bg-gray-800 dark:hover:text-white">
                                    Reset Akun Pelanggan
                                </a>
                            </li>
                        </ul>
                    </details>
                </li>
            </ul>
        </div>

        <div class="sticky inset-x-0 bottom-0 border-t border-gray-100 dark:border-gray-800">
            <div class="flex items-center gap-2 bg-white p-4 dark:bg-gray-900">
                <img alt="Avatar"
                    src="https://ui-avatars.com/api/?name={{ urlencode(auth()->user()->nama ?? 'Kasir') }}&background=random"
                    class="size-10 rounded-full object-cover" />

                <div class="flex-1">
                    <p class="text-xs text-gray-900 dark:text-white">
                        <strong class="block font-medium">{{ auth()->user()->nama ?? 'Nama Kasir' }}</strong>
                        <span class="uppercase text-gray-500">{{ auth()->user()->role ?? 'KASIR' }}</span>
                    </p>
                </div>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="text-gray-500 hover:text-red-600 transition-colors">
                        <svg xmlns="http://www.w3.org/2000/svg" class="size-5" fill="none" viewBox="0 0 24 24"
                            stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                        </svg>
                    </button>
                </form>
            </div>
        </div>
    </div>

    <main class="flex-1 overflow-y-auto p-6 md:p-8">
        {{ $slot }}
    </main>

    @livewireScripts
</body>

</html>
