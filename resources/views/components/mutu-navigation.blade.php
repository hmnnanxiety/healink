@props(['active' => 'mutu'])

@php
    $tabs = [
        'mutu' => 'Ringkasan Program dan Mutu',
        'audit' => 'Audit Rekam Medis',
        'quality' => 'Kualitas Data',
    ];

    $filters = request()->only([
        'facility',
        'year',
        'month',
        'period',
    ]);
@endphp

<style>
    .mutu-navigation {
        display: flex;
        flex-wrap: wrap;
        gap: 12px;
        margin-bottom: 24px;
        padding-bottom: 14px;
        border-bottom: 1px solid #E2EBEF;
    }

    .mutu-tab {
        display: inline-flex;
        align-items: center;
        padding: 12px 20px;
        border: 1px solid #9FB7C2;
        border-radius: 8px;
        background: #FFFFFF;
        color: #1E3A43;
        font-weight: 500;
        text-decoration: none;
        transition: background 0.2s ease;
    }

    .mutu-tab:hover {
        background: #B5E9EC;
    }

    .mutu-tab.active {
        background: #4ABEC3;
        border-color: #4ABEC3;
        color: #1E3A43;
        font-weight: 600;
    }
</style>

<div class="mutu-navigation">

    @foreach($tabs as $key => $label)

        <a
            href="{{ url('/') . '?' . http_build_query(array_merge($filters, ['page' => $key])) }}"
            class="mutu-tab {{ $active === $key ? 'active' : '' }}"
            @if($active === $key) aria-current="page" @endif
        >
            {{ $label }}
        </a>

    @endforeach

</div>