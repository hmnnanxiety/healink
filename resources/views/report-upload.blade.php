<form id="uploadForm" class="grid gap-5" method="post" action="{{ url('/upload') }}" enctype="multipart/form-data"
      aria-label="Unggah backup bulanan" tabindex="-1">
    @csrf
    <x-ui.stepper :steps="['Pilih periode', 'Unggah .sql.gz', 'Proses ETL', 'Kirim']" :current="$retry ? 2 : 1" />
    <x-ui.card title="Identitas laporan">
        <div class="grid gap-4 sm:grid-cols-2">
            <x-ui.input name="display_facility" label="Puskesmas sesuai akun"
                :value="config('healink.facilities.'.auth()->user()->facility, auth()->user()->facility)" disabled />
            <div>
                <label for="upload-period" class="mb-2 block text-button">Periode laporan</label>
                <x-report-period id="upload-period" :value="$retry?->period ?? old('period')" :readonly="$retry !== null" />
            </div>
        </div>
    </x-ui.card>
    <x-ui.card :title="$retry ? 'Unggah ulang backup' : 'Unggah backup bulanan'">
        @if ($retry)
            @if ($retry->note)<x-ui.revision-note :note="$retry->note" />@endif
            <x-ui.button variant="ghost" :href="url('/?page=laporan#uploadForm')">Batalkan unggah ulang</x-ui.button>
        @endif
        <div id="backup-drop-zone" class="rounded-healink-12 border border-line bg-surface-subtle p-4">
            <x-ui.file-picker id="report-backup" name="backup" label="Pilih atau letakkan file backup di sini" required />
        </div>
        <div id="uploadProgress" class="mt-4" tabindex="-1" hidden>
            <strong id="uploadStatus" role="status"></strong> <span id="uploadPercent"></span>
            <progress id="uploadProgressFill" class="block w-full" max="100" value="0" aria-label="Progres unggah backup"></progress>
            <small id="uploadDetail"></small>
        </div>
        <x-ui.button type="submit" class="mt-4" id="uploadButton">Unggah dan Proses Backup</x-ui.button>
    </x-ui.card>
</form>
@push('scripts')
<script>
(() => {

    const form = document.getElementById('uploadForm');

    if (!form) return;

    const button = document.getElementById('uploadButton');
    const panel = document.getElementById('uploadProgress');
    const fill = document.getElementById('uploadProgressFill');
    const percent = document.getElementById('uploadPercent');
    const status = document.getElementById('uploadStatus');
    const detail = document.getElementById('uploadDetail');

    const steps = form.querySelectorAll('ol[aria-label] li');
    const period = form.elements.period;
    const backup = form.elements.backup;
    function markStep(current) {
        steps.forEach((step, index) => {
            if (index + 1 === current) step.setAttribute('aria-current', 'step');
            else step.removeAttribute('aria-current');
        });
    }
    const dropZone = document.getElementById('backup-drop-zone');
    dropZone.addEventListener('dragover', event => event.preventDefault());
    dropZone.addEventListener('drop', event => {
        event.preventDefault();
        if (uploading || event.dataTransfer.files.length !== 1) return;
        backup.files = event.dataTransfer.files;
        backup.dispatchEvent(new Event('change', { bubbles: true }));
    });
    period.addEventListener('change', () => markStep(period.value ? 2 : 1));
    if (period.value) markStep(2);
    let uploading = false;

    const formatMB = bytes =>
        (bytes / 1024 / 1024).toFixed(1) + ' MiB';

    form.addEventListener('submit', function(event) {

        event.preventDefault();

        if (uploading) return;

        if (!form.reportValidity()) return;

        const formData = new FormData(form);
        const xhr = new XMLHttpRequest();

        uploading = true;
        button.disabled = true;
        button.textContent = 'Sedang Mengunggah...';

        panel.hidden = false;
        panel.classList.add('is-uploading');
        fill.value = 0;
        percent.textContent = '0%';
        status.textContent = 'Mengunggah file...';
        detail.textContent = 'Mempersiapkan pengunggahan...';

        xhr.open('POST', form.action, true);

        xhr.setRequestHeader('Accept', 'application/json');
        xhr.setRequestHeader(
            'X-Requested-With',
            'XMLHttpRequest'
        );

        xhr.upload.addEventListener('progress', function(e) {

            if (!e.lengthComputable) {
                fill.removeAttribute('value');
                percent.textContent = '';
                detail.textContent = 'Mengirim file ke server...';
                return;
            }

            const progress = Math.round(
                (e.loaded / e.total) * 100
            );

            fill.value = progress;
            percent.textContent = progress + '%';

            detail.textContent =
                formatMB(e.loaded) + ' dari ' +
                formatMB(e.total);

        });

        xhr.upload.addEventListener('load', function() {

            fill.value = 100;
            percent.textContent = '100%';

            status.textContent = 'Memvalidasi unggahan...';

            detail.textContent =
                'File terkirim. Menunggu konfirmasi server.';

            button.textContent = 'Mohon Tunggu...';

        });

        function showError(message) {

            uploading = false;
            panel.classList.remove('is-uploading');
            button.disabled = false;
            button.textContent = 'Unggah dan Proses Backup';

            status.textContent = 'Unggahan belum terkonfirmasi';
            detail.textContent = message;
            panel.focus();

        }

        xhr.onload = function() {

            let response = {};

            try {
                response = JSON.parse(xhr.responseText);
            } catch (error) {}

            if (
                xhr.status >= 200 &&
                xhr.status < 300 &&
                response.success === true
            ) {

                status.textContent = 'Unggahan berhasil';

                detail.textContent =
                    'Membuka riwayat pemrosesan laporan...';

                window.location.assign(@json(url('/?page=laporan&uploaded=1#riwayat')));

                return;

            }

            const validationErrors = response.errors
                ? Object.values(response.errors).flat().join(' ')
                : '';

            showError(
                validationErrors ||
                response.message ||
                'Periksa riwayat laporan sebelum mencoba kembali.'
            );

        };

        xhr.onerror = function() {

            showError(
                'Koneksi terputus. Periksa riwayat laporan sebelum mengunggah ulang.'
            );

        };

        xhr.send(formData);

    });

})();
</script>
@endpush
