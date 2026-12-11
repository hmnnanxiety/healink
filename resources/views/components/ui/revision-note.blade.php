@props(['note', 'title' => 'Catatan perbaikan'])
<x-ui.banner variant="warning" :$title {{ $attributes }}>
    <p class="whitespace-pre-line">{{ $note }}</p>
</x-ui.banner>
