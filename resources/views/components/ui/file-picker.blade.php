@props(['name' => 'backup', 'label' => 'Backup bulanan', 'error' => null])
<x-ui.input type="file" :$name :$label :$error accept=".sql.gz,.gz" description="Pilih file .sql.gz hingga 256 MB." {{ $attributes }} />
