@props(['title', 'trigger'])
<x-ui.confirm-dialog :$title :$trigger dismiss="Tutup">
    {{ $slot }}
</x-ui.confirm-dialog>
