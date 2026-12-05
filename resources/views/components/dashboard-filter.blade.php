
@props([
    'page' => 'ringkasan',
    'facilities' => [],
    'years' => [],
])

<style>
    .hl-dashboard-filter {
        display: grid;
        grid-template-columns: 2fr 1fr 1fr auto;
        gap: 16px;
        align-items: end;
    }

    @media (max-width: 1000px) {
        .hl-dashboard-filter {
            grid-template-columns: 1fr 1fr;
        }
    }

    @media (max-width: 600px) {
        .hl-dashboard-filter {
            grid-template-columns: 1fr;
        }
    }
</style>

<div class="hl-card" style="margin-bottom:24px;">

    <form method="GET" action="{{ url('/') }}">

        <input type="hidden"
               name="page"
               value="{{ $page }}">

        <div class="hl-dashboard-filter">

            <div>
                <label for="filter-facility" class="hl-label">
                    Puskesmas
                </label>

                <select class="hl-input" id="filter-facility" name="facility">

                    @if(auth()->user()->role !== 'petugas')
                        <option value="">
                            Semua Puskesmas
                        </option>
                    @endif

                    @foreach($facilities as $f)

                        <option value="{{ $f }}"
                            @selected(request('facility') === $f)>

                            {{ config('healink.facilities')[$f] ?? $f }}

                        </option>

                    @endforeach

                </select>
            </div>

            <div>
                <label for="filter-year" class="hl-label">Tahun</label>

                <select class="hl-input" id="filter-year" name="year">

                    <option value="">Semua Tahun</option>

                    @foreach($years as $year)

                        <option value="{{ $year }}"
                            @selected(request('year') == $year)>

                            {{ $year }}

                        </option>

                    @endforeach

                </select>
            </div>

            <div>
                <label for="filter-month" class="hl-label">Bulan</label>

                <select class="hl-input" id="filter-month" name="month">

                    <option value="">Semua Bulan</option>

                    @foreach(config('healink.months') as $key => $month)

                        <option value="{{ $key }}"
                            @selected(request('month') === (string) $key)>

                            {{ $month }}

                        </option>

                    @endforeach

                </select>
            </div>

            <button class="hl-button" type="submit">
                Terapkan Filter
            </button>

        </div>

    </form>

</div>
