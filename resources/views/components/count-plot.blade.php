@props(['items', 'category', 'unit'])
@php($maximum = max(1, ...array_values($items ?: [0])))
<table class="count-plot">
    <thead><tr><th scope="col">{{ $category }}</th><th scope="col">{{ ucfirst($unit) }}</th></tr></thead>
    <tbody>
        @foreach ($items as $label => $count)
            <tr>
                <th scope="row">{{ $label }}</th>
                <td><div class="count-cell">
                    <button type="button" class="count-track chart-point" data-chart-detail="{{ $label }} · {{ number_format($count, 0, ',', '.') }} {{ $unit }}" aria-label="{{ $label }} · {{ number_format($count, 0, ',', '.') }} {{ $unit }}"><i aria-hidden="true" style="width: {{ 100 * $count / $maximum }}%"></i></button>
                    <span>{{ number_format($count, 0, ',', '.') }}</span>
                </div></td>
            </tr>
        @endforeach
    </tbody>
</table>
