@props(['title', 'trigger', 'confirm' => 'Konfirmasi', 'form' => null, 'id' => null, 'dismiss' => 'Batal'])
@php($id ??= 'confirm-'.\Illuminate\Support\Str::uuid())

<div x-data {{ $attributes }}>
    <x-ui.button variant="outline" aria-haspopup="dialog" aria-controls="{{ $id }}" commandfor="{{ $id }}" command="show-modal" x-on:click.prevent="$refs.dialog.showModal()">{{ $trigger }}</x-ui.button>
    <dialog id="{{ $id }}" x-ref="dialog" aria-labelledby="{{ $id }}-title" class="healink-drawer m-auto w-full max-w-md rounded-healink-20 border border-line bg-surface p-panel text-ink shadow-healink-card">
        <h2 id="{{ $id }}-title" class="text-h3">{{ $title }}</h2>
        <div class="my-4 text-body text-ink-muted">{{ $slot }}</div>
        <div class="flex flex-wrap justify-end gap-3">
            <x-ui.button variant="ghost" autofocus commandfor="{{ $id }}" command="close" x-on:click.prevent="$refs.dialog.close()">{{ $dismiss }}</x-ui.button>
            @isset($actions)
                {{ $actions }}
            @elseif ($form)
                <x-ui.button type="submit" form="{{ $form }}">{{ $confirm }}</x-ui.button>
            @endif
        </div>
    </dialog>
</div>
