@props(['href', 'label', 'active' => false])

<a aria-label="{{ $label }}" title="{{ $label }}" href="{{ $href }}"
   @if ($active) aria-current="page" @endif
   {{ $attributes->class([
       'healink-focus flex w-full min-h-11 items-center gap-3 rounded-healink-12 px-3.5 py-2.5 text-body text-ink transition-colors duration-(--healink-hover-duration) motion-reduce:transition-none',
       'bg-brand-accent' => $active,
       'bg-surface hover:bg-surface-subtle' => ! $active,
   ]) }}>
    @isset($icon)
        <span class="grid size-8 shrink-0 place-items-center" aria-hidden="true">{{ $icon }}</span>
    @endisset
    <span class="rail-label">{{ $label }}</span>
</a>
