@php
    $isRevision = !empty($v->revision_requested_at) || ($firstRevisionByReport->has($v->report_id) && $firstRevisionByReport[$v->report_id] < $v->id);
    $actions = match (true) {
        $officer && $v->status === 'ready' => ['submit' => $isRevision ? 'Kirim revisi ke Dinkes' : 'Kirim ke Dinkes'],
        $user->role === 'dinkes' && $v->status === 'review' => ['accept' => $isRevision ? 'Terima revisi' : 'Terima laporan', 'revise' => 'Minta revisi'],
        default => [],
    };
@endphp
@if ($officer && $retryable->has($v->id))
    <x-ui.button variant="outline" :href="url('/?page=laporan&retry='.$v->id.'#uploadForm')">Unggah ulang</x-ui.button>
@endif
@foreach ($actions as $action => $label)
    @php($formId = $action.'-'.$v->id)
    <x-ui.confirm-dialog :title="$label" :trigger="$label" :confirm="$action === 'revise' ? 'Kirim catatan' : $label" :form="$formId">
        <p>{{ config('healink.facilities.'.$v->facility, $v->facility) }} · {{ $v->period }} · Versi #{{ $v->id }}</p>
        <form id="{{ $formId }}" method="post" action="{{ url('/versions/'.$v->id.'/'.$action) }}">
            @csrf
            @if ($action === 'revise')
                <label for="note-{{ $v->id }}" class="mt-4 block text-button">Catatan revisi</label>
                <textarea id="note-{{ $v->id }}" class="healink-field" name="note" maxlength="2000" required></textarea>
            @endif
        </form>
    </x-ui.confirm-dialog>
@endforeach
