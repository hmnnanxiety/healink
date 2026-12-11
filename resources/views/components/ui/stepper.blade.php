@props(['steps', 'current' => 1, 'label' => 'Tahapan pelaporan'])
<ol aria-label="{{ $label }}" {{ $attributes->class('flex flex-wrap gap-2 text-small text-ink') }}>
    @foreach ($steps as $step)
        <li @if ($loop->iteration === (int) $current) aria-current="step" @endif
            class="flex min-h-12 flex-1 items-center justify-center rounded-healink-12 border border-line bg-surface px-4 py-2 text-center aria-[current=step]:bg-brand-accent aria-[current=step]:font-semibold">
            {{ $loop->iteration }} · {{ $step }}
        </li>
    @endforeach
</ol>
