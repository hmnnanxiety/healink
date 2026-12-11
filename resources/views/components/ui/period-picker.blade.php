@props(['name' => 'period', 'label' => 'Periode laporan', 'value' => null, 'years' => null])
@if ($years !== null)
    <x-ui.select name="year" label="Tahun" id="filter-year" placeholder="Semua Tahun"
        :options="collect($years)->mapWithKeys(fn ($year) => [$year => $year])" :value="request('year')" />
    <x-ui.select name="month" label="Bulan" id="filter-month" placeholder="Semua Bulan"
        :options="config('healink.months')" :value="request('month')" />
@else
    <x-ui.input type="month" :$name :$label :$value {{ $attributes }} />
@endif
