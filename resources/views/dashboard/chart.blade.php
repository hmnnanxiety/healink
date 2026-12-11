@php
    [$category, $unit] = match ($metric) {
        'daily' => ['Tanggal', 'kunjungan'],
        'groupvisits' => ['Kategori kunjungan', 'kunjungan'],
        'sexes' => ['Jenis kelamin', 'kunjungan'],
        'groupages' => ['Kelompok umur', 'kunjungan'],
        'typepatients' => ['Kepesertaan', 'kunjungan'],
        'villages' => ['Kalurahan', 'pasien (jumlah per laporan)'],
        'diseases' => ['Diagnosis', 'catatan diagnosis'],
        'icd9' => ['Tindakan', 'catatan tindakan'],
        'units' => ['Klaster', 'kunjungan'],
    };
    if ($metric === 'daily') {
        ksort($items);
    } elseif ($metric !== 'groupages') {
        arsort($items);
    }

    $axisLabels = $detailLabels = array_keys($items);
    if (in_array($metric, ['diseases', 'icd9'], true)) {
        $reference = $metric === 'diseases' ? ($diagnosisNames ?? []) : json_decode(
            file_get_contents(resource_path('data/icd9-names.json')), true, flags: JSON_THROW_ON_ERROR,
        );
        $codesByName = [];
        foreach ($reference as $code => $name) {
            $codesByName[mb_strtolower(trim($name))][] = (string) $code;
        }

        $pattern = $metric === 'diseases'
            ? '/^([A-Z][0-9]{2}(?:\.[0-9A-Z]{1,2})?)(?=\s|$)/i'
            : '/^(\d{2}(?:\.\d{1,2})?)(?=\s|$)/';

        foreach ($detailLabels as $index => $label) {
            $label = trim((string) $label);
            if (preg_match($pattern, $label, $match)) {
                $code = strtoupper($match[1]);
                $name = trim(substr($label, strlen($match[1])), " \t-");
                $name = ltrim($name, "–— ");
            } else {
                $matches = $codesByName[mb_strtolower($label)] ?? [];
                $code = count($matches) === 1 ? $matches[0] : null;
                $name = $label;
            }

            $axisLabels[$index] = $code ?? '#'.($index + 1);
            $detailLabels[$index] = $axisLabels[$index].' · '.($name ?: ($reference[$code] ?? 'Nama belum tersedia'));
        }
    }

    $composition = in_array($metric, ['sexes', 'groupvisits', 'typepatients'], true) && array_sum($items) > 0;
    $type = $composition ? 'donut' : ($metric === 'daily' ? 'line' : 'bar');
    $series = $composition ? array_values($items) : ($items ? [['name' => $unit, 'data' => array_values($items)]] : []);
@endphp
<x-ui.chart-card :title="$title" :type="$type" :categories="$axisLabels" :detail-labels="$detailLabels" :series="$series"
    :source="'Laporan diterima · '.$category.' · '.$unit" />
