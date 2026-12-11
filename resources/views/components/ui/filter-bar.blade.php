@props(['page', 'label' => 'Filter tampilan', 'action' => null])
<form method="get" action="{{ $action ?? url('/') }}" role="search" aria-label="{{ $label }}"
      {{ $attributes->class('flex flex-col gap-4 rounded-healink-16 bg-surface p-panel text-ink md:flex-row md:flex-wrap md:items-end') }}>
    <input type="hidden" name="page" value="{{ $page }}">
    {{ $slot }}
    <x-ui.button type="submit" variant="secondary">Terapkan filter</x-ui.button>
</form>
