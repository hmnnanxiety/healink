<x-ui.card title="Peta 10 penyakit terbanyak">
    @forelse ($diseaseMap['sources'] as $key => $months)
        <p class="text-small">{{ config("healink.facilities.$key") }} · {{ min($months) }} sampai {{ max($months) }} ({{ count($months) }} bulan dengan diagnosis)</p>
    @empty
        <p>Belum ada data diagnosis untuk puskesmas dan periode yang dipilih.</p>
    @endforelse

    @if ($diseaseMap['diseases'])
        <div class="grid gap-3">
            <p>Peringkat berdasarkan jumlah diagnosis ICD-10 non-Z dari data SIMPUS dan laporan diterima sesuai filter. Pilih penyakit untuk melihat sebaran menurut kalurahan pasien.</p>
            <x-ui.select name="map_disease" label="Penyakit" id="map-disease">
                @foreach ($diseaseMap['diseases'] as $code => $row)
                    <option value="{{ $code }}">{{ $loop->iteration }}. {{ $code }} · {{ $row['name'] }} ({{ number_format($row['total'], 0, ',', '.') }} diagnosis)</option>
                @endforeach
            </x-ui.select>
            <div id="disease-geography" class="rounded-xl" style="height:min(480px,65vh);z-index:1;background:var(--color-canvas)" aria-label="Sebaran diagnosis per kalurahan"></div>
            <div id="disease-legend" class="flex flex-wrap gap-4 text-small" aria-live="polite"></div>
            <p class="text-small">Warna semakin tua menunjukkan lebih banyak diagnosis tercatat. Jumlah per kalurahan hanya mencakup bulan dan puskesmas dengan minimal 10 pasien unik untuk penyakit tersebut. Total peringkat juga mencakup diagnosis yang tidak dapat ditampilkan di peta. Batas wilayah dari Peta Nusa.</p>
        </div>
        <script>
        (() => {
            const diseases = @js($diseaseMap['diseases']);
            const select = document.getElementById('map-disease');
            const legend = document.getElementById('disease-legend');
            const canvas = document.getElementById('disease-geography');
            const districts = @js(config('wilayah.kapanewon'));
            const colors = ['var(--color-info-surface)', 'var(--color-brand-accent)', 'var(--color-brand-primary)', 'var(--color-brand-hover)'];
            const missing = 'var(--color-surface-subtle)';
            const missingLabel = 'Data tidak tersedia atau di bawah ambang';
            async function initialize() {
                const response = await fetch(@js(asset('healink/maps/kulon-progo.geojson')));
                if (!response.ok) throw new Error();
                const boundaries = await response.json();
                const map = L.map(canvas, {scrollWheelZoom: false});
                let polygons;
                const names = L.layerGroup();
                function updateNames() {
                    if (map.getZoom() >= 12) names.addTo(map);
                    else names.remove();
                }
                map.on('zoomend', updateNames);
                function draw() {
                    const disease = diseases[select.value];
                    const maximum = Math.max(0, ...Object.values(disease.areas));
                    const valueFor = feature => disease.areas[feature.properties.code];
                    if (polygons) polygons.remove();
                    names.clearLayers();
                    polygons = L.geoJSON(boundaries, {
                        style(feature) {
                            const value = valueFor(feature);
                            return {color: 'var(--color-brand-hover)', weight: 1.2, fillOpacity: 0.85,
                                fillColor: value ? colors[Math.ceil(4 * value / maximum) - 1] : missing};
                        },
                        onEachFeature(feature, layer) {
                            const value = valueFor(feature);
                            const text = feature.properties.name + ' · ' + select.value + ' · ' +
                                (value ? value.toLocaleString('id-ID') + ' diagnosis' : missingLabel);
                            const label = document.createElement('span');
                            label.textContent = text;
                            const village = feature.properties.name;
                            const district = districts[feature.properties.parent_code];
                            const popup = document.createElement('section');
                            function line(tag, classes, content) {
                                const node = document.createElement(tag);
                                node.className = classes;
                                node.textContent = content;
                                popup.append(node);
                                return node;
                            }
                            line('div', 'text-small text-ink-muted', district ? 'Kapanewon ' + district : 'Kulon Progo');
                            line('h3', 'text-h3 text-ink', village);
                            line('div', 'mt-3 border-t border-line pt-3 font-semibold text-ink', select.value + ' · ' + disease.name);
                            line('div', 'mt-2 rounded-lg bg-canvas p-3 text-ink', value
                                ? value.toLocaleString('id-ID') + ' diagnosis tercatat'
                                : missingLabel);
                            layer.bindTooltip(label, {sticky: true}).bindPopup(popup, {minWidth: 180, maxWidth: 270});
                            layer.on('mouseover', () => layer.setStyle({weight: 2.5}));
                            layer.on('mouseout', () => layer.setStyle({weight: 1.2}));
                            const name = document.createElement('span');
                            name.textContent = village;
                            names.addLayer(L.tooltip({
                                permanent: true, direction: 'center', className: 'disease-village-label'
                            }).setContent(name).setLatLng(layer.getBounds().getCenter()));
                        }
                    }).addTo(map);
                    updateNames();
                    legend.replaceChildren();
                    function addKey(color, text) {
                        const item = document.createElement('span');
                        const chip = document.createElement('i');
                        chip.style.cssText = 'display:inline-block;width:1em;height:1em;border:1px solid var(--color-line);margin-right:.4em';
                        chip.style.borderRadius = '4px';
                        chip.style.background = color;
                        item.append(chip, text);
                        legend.append(item);
                    }
                    colors.forEach((color, i) => {
                        const low = Math.floor(maximum * i / 4) + 1;
                        const high = Math.floor(maximum * (i + 1) / 4);
                        if (low <= high) addKey(color, low + '–' + high + ' diagnosis');
                    });
                    addKey(missing, missingLabel);
                }
                draw();
                map.fitBounds(polygons.getBounds(), {padding: [12, 12]});
                select.addEventListener('change', draw);
            }
            initialize().catch(() => { canvas.textContent = 'Peta penyakit gagal dimuat. Muat ulang halaman untuk mencoba kembali.'; });
        })();
        </script>
    @endif
</x-ui.card>
