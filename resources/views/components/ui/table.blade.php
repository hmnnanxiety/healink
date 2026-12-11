@props(['columns' => [], 'items' => null, 'caption' => null, 'emptyMessage' => 'Belum ada data.'])

<div {{ $attributes->class('min-w-0') }}>
    <table class="healink-table w-full table-fixed border-separate border-spacing-0 text-left text-small text-ink">
        @if ($caption)
            <caption class="sr-only">{{ $caption }}</caption>
        @endif
        <thead>
            <tr>
                @foreach ($columns as $column)
                    <th scope="col" class="sticky top-0 z-10 bg-surface-subtle px-3 py-3 text-table-header break-words first:rounded-l-healink-8 last:rounded-r-healink-8">{{ $column }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @if (($items !== null && count($items) === 0) || $slot->isEmpty())
                <tr>
                    <td colspan="{{ max(1, count($columns)) }}" class="px-3 py-6 text-center text-ink-muted">{{ $empty ?? $emptyMessage }}</td>
                </tr>
            @else
                {{ $slot }}
            @endif
        </tbody>
    </table>
    @if (isset($pagination) || $items instanceof \Illuminate\Contracts\Pagination\Paginator)
        <div class="mt-4">{{ $pagination ?? $items->links() }}</div>
    @endif
</div>
