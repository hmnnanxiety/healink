
@props([
    'title' => 'Peta Distribusi Pasien',
    'items' => [],
    'diagnoses' => [],
])

@php
    $mapId = 'map-' . \Illuminate\Support\Str::uuid();
    $visibleDiagnoses = collect($diagnoses)
        ->filter(fn ($rows, $name) =>
            collect($items)->contains(
                fn ($count, $key) =>
                    strtoupper(trim($key)) === strtoupper(trim($name))
                    && $count >= 10
            )
        )
        ->all();
@endphp
<style>
    #{{ $mapId }} path.leaflet-interactive:focus:not(:focus-visible) {
        outline: none;
    }
    .village-map-label {
        background: transparent;
        border: none;
        box-shadow: none;
        color: var(--color-ink);
        font-size: 10px;
        font-weight: 600;
        text-shadow:
            1px 1px 2px white,
            -1px -1px 2px white;
        padding: 0;
        pointer-events: none;
    }

    .village-map-label::before {
        display: none;
    }
</style>

<x-ui.card>

    <h2 class="text-h3" style="margin:0 0 8px;color:var(--color-ink);">
        {{ $title }}
    </h2>

    <p style="color:var(--color-ink-muted);font-size:14px;">
        Jumlah pasien unik dijumlahkan dari tiap laporan yang sesuai filter, berdasarkan kalurahan
        di Kabupaten Kulon Progo. Pasien yang tercatat pada beberapa laporan dapat terhitung lebih dari sekali.
    </p>

    <div id="{{ $mapId }}"
         style="height:480px;
                width:100%;
                border-radius:12px;
                background:var(--color-canvas);
                z-index:1;">
    </div>

    <div style="display:flex;flex-wrap:wrap;
                gap:16px;margin-top:20px;font-size:12px;">

        @foreach([
            'var(--color-surface-subtle)' => 'Data tidak tersedia',
            'var(--color-info-surface)' => 'Rendah',
            'var(--color-brand-accent)' => 'Sedang',
            'var(--color-brand-primary)' => 'Tinggi',
            'var(--color-brand-hover)' => 'Sangat tinggi',
        ] as $color => $label)

            <div style="display:flex;align-items:center;gap:6px;">
                <span style="width:16px;height:16px;
                             border-radius:4px;
                             background:{{ $color }};
                             border:1px solid var(--color-line);">
                </span>

                {{ $label }}
            </div>

        @endforeach

    </div>

    <p style="font-size:12px;color:var(--color-ink-muted);margin-top:12px;">
        Warna menunjukkan jumlah pasien relatif terhadap
        wilayah dengan jumlah pasien tertinggi.
        Sumber batas wilayah: Peta Nusa.
    </p>

</x-ui.card>

<script>
(() => {

    const villageData = @json($items);
    const villageDiagnosisData = @json($visibleDiagnoses);
const districtNames = @js(config('wilayah.kapanewon', []));
const facilityMapping = @js(config('wilayah.wilayah_kerja', []));
const facilityNames = @js(config('healink.facilities', []));
@php
    $accreditations = config('wilayah.akreditasi', []);
    foreach (DB::table('facility_accreditations')->get() as $entry) {
        $accreditations[$entry->facility] = "$entry->rating · $entry->valid_from – $entry->valid_until";
    }
@endphp
const accreditationData = {{ Illuminate\Support\Js::from($accreditations) }};

    const normalize = name =>
        String(name ?? '').trim().toUpperCase();
        const normalizedDiagnoses = Object.fromEntries(
    Object.entries(villageDiagnosisData).map(
        ([name, values]) => [normalize(name), values]
    )
);

    const normalizedData = Object.fromEntries(
        Object.entries(villageData).map(
            ([name, value]) => [normalize(name), Number(value)]
        )
    );

    const map = L.map(@json($mapId), {
        scrollWheelZoom: false
    }).setView([-7.8132, 110.1479], 11);

    fetch(@json(asset('healink/maps/kulon-progo.geojson')))
        .then(response => {
            if (!response.ok) {
                throw new Error('GeoJSON gagal dimuat');
            }
            return response.json();
        })
        .then(data => {

            const matchedValues = data.features
                .map(feature =>
                    normalizedData[
                        normalize(feature.properties.name)
                    ]
                )
                .filter(value => Number.isFinite(value));

            const maxValue = Math.max(1, ...matchedValues);

            function getCount(feature) {
                const key = normalize(feature.properties.name);

                return Object.prototype.hasOwnProperty.call(
                    normalizedData, key
                ) ? normalizedData[key] : null;
            }

            function getColor(value) {

                if (value === null) return 'var(--color-surface-subtle)';

                const ratio = value / maxValue;

                if (ratio > 0.75) return 'var(--color-brand-hover)';
                if (ratio > 0.50) return 'var(--color-brand-primary)';
                if (ratio > 0.25) return 'var(--color-brand-accent)';

                return 'var(--color-info-surface)';
            }

            function getStyle(feature) {
                return {
                    color: 'var(--color-brand-hover)',
                    weight: 1.2,
                    fillColor: getColor(getCount(feature)),
                    fillOpacity: 0.85
                };
            }

            const layer = L.geoJSON(data, {

                style: getStyle,

                onEachFeature: function(feature, polygon) {

                    const name = feature.properties.name;
                    const count = getCount(feature);
const villageCode = feature.properties.code;
const districtCode = feature.properties.parent_code;

const districtName =
    districtNames[districtCode] ?? 'Belum terpetakan';

const facilityKey =
    facilityMapping[villageCode] ?? null;

const facilityName =
    facilityNames[facilityKey] ?? 'Belum diverifikasi';

const accreditationStatus =
    accreditationData[facilityKey] ?? 'Belum tersedia';
                    const countText = count === null
                        ? 'Data belum tersedia'
                        : count.toLocaleString('id-ID') +
                          ' pasien (jumlah per laporan)';

                    const tooltip = document.createElement('span');

                    tooltip.textContent = name + ' | ' + countText;

                    polygon.bindTooltip(tooltip, {
                        sticky: true
                    });

                   const popup = document.createElement('div');

popup.style.minWidth = '240px';
popup.style.color = 'var(--color-ink)';

const heading = document.createElement('h3');
heading.textContent = name;
heading.style.color = 'var(--color-ink)';
heading.style.margin = '0 0 4px';
heading.style.fontSize = '20px';
popup.appendChild(heading);

const district = document.createElement('p');
district.textContent = 'Kapanewon ' + districtName;
district.style.margin = '0 0 12px';
district.style.color = 'var(--color-ink-muted)';
popup.appendChild(district);

function addInfo(label, value) {
    const container = document.createElement('div');
    container.style.marginBottom = '10px';

    const caption = document.createElement('div');
    caption.textContent = label;
    caption.style.fontSize = '11px';
    caption.style.color = 'var(--color-ink-muted)';

    const content = document.createElement('div');
    content.textContent = value;
    content.style.fontSize = '13px';
    content.style.fontWeight = '600';

    container.appendChild(caption);
    container.appendChild(content);
    popup.appendChild(container);
}

addInfo('Kode wilayah', villageCode);
addInfo('Wilayah kerja puskesmas', facilityName);

addInfo(
    'Status mapping',
    facilityKey
        ? 'Mapping awal — perlu verifikasi'
        : 'Belum terpetakan'
);

addInfo('Status akreditasi', accreditationStatus);

const divider = document.createElement('hr');
divider.style.border = 'none';
divider.style.borderTop = '1px solid var(--color-surface-subtle)';
divider.style.margin = '12px 0';
popup.appendChild(divider);

addInfo('Jumlah pasien per laporan', countText);

const diagnosisTitle = document.createElement('h4');

diagnosisTitle.textContent = 'Top 10 Diagnosis Penyakit';
diagnosisTitle.style.margin = '16px 0 4px';
diagnosisTitle.style.color = 'var(--color-ink)';
diagnosisTitle.style.fontSize = '14px';

popup.appendChild(diagnosisTitle);

const diagnosisSubtitle = document.createElement('div');

diagnosisSubtitle.textContent =
    'Jumlah kemunculan diagnosis';

diagnosisSubtitle.style.fontSize = '11px';
diagnosisSubtitle.style.color = 'var(--color-ink-muted)';
diagnosisSubtitle.style.marginBottom = '12px';

popup.appendChild(diagnosisSubtitle);

const diagnosisItems = Object.entries(
    normalizedDiagnoses[normalize(name)] ?? {}
)
.filter(([label, value]) =>
    Number.isFinite(Number(value)) && Number(value) > 0
)
.sort((a, b) => Number(b[1]) - Number(a[1]))
.slice(0, 10);

if (diagnosisItems.length === 0) {

    const empty = document.createElement('p');

    empty.textContent =
        'Data belum tersedia atau tidak memenuhi ambang privasi.';

    empty.style.fontSize = '12px';
    empty.style.color = 'var(--color-ink-muted)';

    popup.appendChild(empty);

} else {

    const maxDiagnosis = Math.max(
        1,
        ...diagnosisItems.map(item => Number(item[1]))
    );

    const chartContainer = document.createElement('div');

    
    chartContainer.style.paddingRight = '6px';

    diagnosisItems.forEach(([label, value], index) => {

        const item = document.createElement('div');
        item.style.marginBottom = '12px';

        const row = document.createElement('div');

        row.style.display = 'flex';
        row.style.justifyContent = 'space-between';
        row.style.alignItems = 'flex-start';
        row.style.gap = '8px';
        row.style.marginBottom = '5px';

        const diagnosisName = document.createElement('span');

        diagnosisName.textContent =
            (index + 1) + '. ' + label;

        diagnosisName.style.fontSize = '11px';
        diagnosisName.style.fontWeight = '500';

        const diagnosisValue = document.createElement('strong');

        diagnosisValue.textContent =
            Number(value).toLocaleString('id-ID');

        diagnosisValue.style.fontSize = '11px';
        diagnosisValue.style.color = 'var(--color-ink)';

        row.appendChild(diagnosisName);
        row.appendChild(diagnosisValue);

        const track = document.createElement('div');

        track.style.height = '8px';
        track.style.background = 'var(--color-surface-subtle)';
        track.style.borderRadius = '5px';
        track.style.overflow = 'hidden';

        const bar = document.createElement('div');

        bar.style.height = '100%';
        bar.style.width =
            (Number(value) / maxDiagnosis * 100) + '%';

        bar.style.background = 'var(--color-brand-primary)';
        bar.style.borderRadius = '5px';

        track.appendChild(bar);

        item.appendChild(row);
        item.appendChild(track);

        chartContainer.appendChild(item);

    });

    popup.appendChild(chartContainer);

    const privacyNote = document.createElement('p');

    privacyNote.textContent =
        'Diagnosis dengan kurang dari 10 pasien unik tidak ditampilkan.';

    privacyNote.style.fontSize = '10px';
    privacyNote.style.color = 'var(--color-ink-muted)';
    privacyNote.style.marginTop = '10px';

    popup.appendChild(privacyNote);
}

polygon.bindPopup(popup, {
    minWidth: 300,
    maxWidth: 380,
    maxHeight: 340,
    autoPan: true,
    autoPanPaddingTopLeft: [65, 20],
    autoPanPaddingBottomRight: [20, 20]
});
map.on('popupopen', function() {
    polygon.closeTooltip();
    polygon.unbindTooltip();
});

map.on('popupclose', function() {
    polygon.bindTooltip(tooltip, {
        sticky: true
    });
});
                    const villageLabel = document.createElement('span');
villageLabel.textContent = name;

const label = L.tooltip({
    permanent: true,
    direction: 'center',
    className: 'village-map-label',
    interactive: false
})
.setContent(villageLabel)
.setLatLng(polygon.getBounds().getCenter());

function updateLabel() {
    if (map.getZoom() >= 12) {
        label.addTo(map);
    } else {
        map.removeLayer(label);
    }
}

map.on('zoomend', updateLabel);
updateLabel();

                    polygon.on({
                        mouseover: function(e) {
                            e.target.setStyle({
                                weight: 3,
                                fillOpacity: 1
                            });
                        },

                        mouseout: function(e) {
                            e.target.setStyle(getStyle(feature));
                        }
                    });
                }

            }).addTo(map);

            map.fitBounds(layer.getBounds(), {
                padding: [20, 20]
            });

        })
        .catch(error => {
            console.error(error);
            document.getElementById(@json($mapId)).textContent =
                'Peta belum berhasil dimuat.';
        });

})();
</script>
