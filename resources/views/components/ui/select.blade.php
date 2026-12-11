@props(['name', 'label', 'id' => null, 'options' => [], 'value' => null, 'description' => null, 'error' => null, 'placeholder' => null])

@php
    $id ??= 'select-'.\Illuminate\Support\Str::uuid();
    $error ??= ($errors ?? null)?->first($name);
    $help = trim(implode(' ', array_filter([$attributes->get('aria-describedby'), $description ? $id.'-hint' : null, $error ? $id.'-error' : null])));
    $selected = array_map('strval', (array) old($name, $value));
    $multiple = $attributes->get('multiple', false);
@endphp

<x-ui.field :$id :$label :$description :$error>
    <div class="relative">
        <select id="{{ $id }}" name="{{ $name }}{{ $multiple && ! str_ends_with($name, '[]') ? '[]' : '' }}"
                @if ($error) aria-invalid="true" @endif
                @if ($help) aria-describedby="{{ $help }}" @endif
                {{ $attributes->except(['aria-describedby', ...($error ? ['aria-invalid'] : [])])->class(['healink-field', 'healink-field-invalid' => $error, 'appearance-none pr-10' => ! $multiple]) }}>
            @if ($placeholder !== null && ! $multiple)
                <option value="" @selected($selected === [] || in_array('', $selected, true))>{{ $placeholder }}</option>
            @endif
            @foreach ($options as $optionValue => $optionLabel)
                <option value="{{ $optionValue }}" @selected(in_array((string) $optionValue, $selected, true))>{{ $optionLabel }}</option>
            @endforeach
            {{ $slot }}
        </select>
        @unless ($multiple)
            <img src="{{ asset('design/imgDown.svg') }}" alt="" class="pointer-events-none absolute right-4 top-1/2 -translate-y-1/2">
        @endunless
    </div>
</x-ui.field>
