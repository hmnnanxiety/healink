@php
    $value = is_string($value) ? $value : '';
    $year = now('Asia/Jakarta')->year;
    $months = config('healink.months');
@endphp
@if ($readonly)
    <input {{ $attributes->class("healink-field") }} type="month" name="period" value="{{ $value }}" readonly required>
@else
    <select {{ $attributes->class("healink-field") }} name="period" required>
        <option value="">Pilih periode</option>
        @foreach (range(max(2026, $year), 2016) as $optionYear)
            <optgroup label="{{ $optionYear }}">
                @foreach ($months as $month => $label)
                    @php($period = sprintf('%04d-%02d', $optionYear, $month))
                    <option value="{{ $period }}" @selected($value === $period)>{{ $label }} {{ $optionYear }}</option>
                @endforeach
            </optgroup>
        @endforeach
    </select>
@endif
