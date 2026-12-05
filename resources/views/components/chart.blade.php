@props([
    'title' => 'Grafik',
    'type' => 'bar',
    'items' => [],
    'horizontal' => false,
])

@php
    $chartId = 'chart-' . \Illuminate\Support\Str::uuid();
@endphp

<div class="hl-card chart-card">
    <h3 style="margin: 0 0 24px; color: #1E3A43;">
        {{ $title }}
    </h3>

    @if(empty($items))
        <p style="color: #3B5E68; text-align: center;">
            Belum ada data tersedia.
        </p>
    @else
        <div style="position: relative; height: {{ $horizontal ? '420px' : '300px' }};">
            <canvas id="{{ $chartId }}" role="img" aria-label="{{ $title }}"></canvas>
        </div>

        <details class="chart-values">
            <summary>Lihat data {{ $title }}</summary>
            <dl>
                @foreach ($items as $label => $value)
                    <div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>
                @endforeach
            </dl>
        </details>
        <script>
            (() => {
                const canvas = document.getElementById(@json($chartId));
                const type = @json($type);
                const horizontal = @json($horizontal);

                const circular = ['doughnut', 'pie'].includes(type);

                new Chart(canvas, {
                    type: type,

                    data: {
                        labels: @json(array_keys($items)),

                        datasets: [{
                            label: @json($title),
                            data: @json(array_values($items)),

                            backgroundColor: circular
                                ? [
                                    '#0D9499',
                                    '#4ABEC3',
                                    '#B5E9EC',
                                    '#78D9B4',
                                    '#9FB7C2',
                                    '#3B5E68'
                                ]
                                : type === 'line'
                                    ? 'rgba(74,190,195,0.15)'
                                    : '#4ABEC3',

                            borderColor: circular
                                ? '#FFFFFF'
                                : '#0D9499',

                            borderWidth: type === 'line' ? 3 : 1,
                            borderRadius: type === 'bar' ? 6 : 0,
                            tension: 0.35,
                            fill: type === 'line'
                        }]
                    },

                    options: {
                        responsive: true,
                        animation: window.matchMedia("(prefers-reduced-motion: reduce)").matches ? false : undefined,
                        maintainAspectRatio: false,

                        indexAxis: horizontal ? 'y' : 'x',

                        plugins: {
                            legend: {
                                display: circular,
                                position: 'bottom'
                            }
                        },

                        scales: circular ? {} : {
                            x: {
                                beginAtZero: true,
                                grid: {
                                    display: horizontal
                                }
                            },
                            y: {
                                beginAtZero: true,
                                grid: {
                                    color: '#E2EBEF'
                                }
                            }
                        }
                    }
                });
            })();
        </script>
    @endif
</div>