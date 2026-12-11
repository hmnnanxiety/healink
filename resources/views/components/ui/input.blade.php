@props(['name', 'label', 'id' => null, 'type' => 'text', 'value' => null, 'description' => null, 'error' => null])

@php
    $id ??= 'input-'.\Illuminate\Support\Str::uuid();
    $error ??= ($errors ?? null)?->first($name);
    $help = trim(implode(' ', array_filter([$attributes->get('aria-describedby'), $description ? $id.'-hint' : null, $error ? $id.'-error' : null])));
@endphp

<x-ui.field :$id :$label :$description :$error>
    <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}"
           @unless (in_array($type, ['password', 'file'], true)) value="{{ old($name, $value) }}" @endunless
           @if ($error) aria-invalid="true" @endif
           @if ($help) aria-describedby="{{ $help }}" @endif
           {{ $attributes->except(['aria-describedby', ...($error ? ['aria-invalid'] : [])])->class(['healink-field', 'healink-field-invalid' => $error]) }}>
</x-ui.field>
