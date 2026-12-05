@props(['label'])
<div {{ $attributes->class('table-scroll') }} tabindex="0" role="region" aria-label="{{ $label }}">
    {{ $slot }}
</div>
