@props(['user' => null, 'versions' => null])

<div {{ $attributes->class('flex shrink-0 items-center gap-2 sm:gap-3.5') }}>
    @if ($user && $versions !== null)
        <x-report-notifications :$user :$versions />
    @elseif ($user)
        <details class="report-notifications">
            <summary>
                <img src="{{ asset('design/imgNotifikasi.svg') }}" alt="">
                <span class="sr-only">Notifikasi laporan</span>
            </summary>
            <div class="notification-panel">
                <p>Ringkasan notifikasi tersedia di halaman laporan.</p>
                <a href="{{ url('/?page=laporan') }}">Buka laporan</a>
            </div>
        </details>
    @endif
    @if ($user)
        <a href="{{ url('/?page=akun') }}" aria-label="Buka pengaturan akun {{ $user->name }}"
           class="healink-focus flex min-h-12 items-center gap-4 rounded-healink-8 px-1 text-h3">
            <span class="hidden max-w-36 truncate text-button sm:inline">{{ $user->name }}</span>
            <img src="{{ asset('design/imgAvatarNoProfile.svg') }}" alt="">
        </a>
    @else
        <x-ui.button variant="ghost" :href="route('login')">Masuk</x-ui.button>
    @endif
</div>
