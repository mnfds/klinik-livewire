<div class="bg-base-200 p-4 rounded border border-base-200"
    x-data="bundlingForm()"
        x-init="
        $watch('bundlingItems', () => {
            const total = calcTotal();
            window.dispatchEvent(
                new CustomEvent('total-bundling-updated', { detail: total })
            );
        })
    "
>
    @props([
        'rencanaBundling' => [
            'bundling_id'    => [],
            'jumlah_bundling'=> [],
            'potongan'       => [],
            'diskon'         => [],
            'subtotal'       => [],
            'details'        => [
                'treatments' => [],
                'pelayanans' => [],
                'produks'    => [],
            ],
        ],
        'layanandanbundling' => [
            'treatment' => [],
            'bundling'  => [],
        ],
        'rencanaBundlingLabels' => [],
    ])

    <div class="divider">Paket Bundling</div>

    <!-- Tombol tambah -->
    <div class="mb-6">
        <button type="button"
            class="btn btn-primary btn-sm"
            @click="addBundling">
            + Tambah Bundling
        </button>
    </div>
    <span x-show="bundlingError" style="display: none" class="text-sm font-bold text-red-500">
        MOHON LENGKAPI BUNDLING !!!
    </span>
    <!-- List Bundling -->
    <div class="space-y-4">
        <template x-for="(item, index) in bundlingItems" :key="index">
            <div class="p-4 border rounded-lg bg-base-100 space-y-3">

                <!-- Baris 1: Bundling + Jumlah -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 items-end">
                    <div x-data="singleSelectBundling(
                            () => item.bundling_id,
                            (val) => { 
                                if (!val) {
                                    item.bundling_id = '';
                                    item.nama_bundling = '';
                                    item.potongan = 0;
                                    item.diskon = 0;
                                    item.search_label = '';
                                } else {
                                    item.bundling_id = val.id;
                                    item.nama_bundling = val.text;
                                    item.potongan = val.potongan;
                                    item.diskon = val.diskon;
                                    item.search_label = val.text;
                                }
                                onChangeBundling(index);
                            }
                            )" 
                        x-init="init(item.search_label)">

                        <label class="block text-sm font-semibold mb-1">Bundling</label>
                        <div class="relative">
                            <input type="text"
                                class="input input-bordered w-full"
                                placeholder="Ketik untuk cari bundling..."
                                :value="search"
                                @input.debounce.300ms="item.search_label = ''; search = $event.target.value; fetchOptions(); open = true"
                                @focus="open = true"
                            >
                            <div x-show="open" @click.outside="open = false" class="absolute z-10 bg-white border w-full max-h-40 overflow-y-auto">
                                <template x-for="opt in filteredOptions" :key="opt.id">
                                    <div @click="choose(opt)" class="p-2 hover:bg-primary/20 cursor-pointer">
                                        <span x-text="opt.text"></span>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-semibold mb-1">Jumlah</label>
                        <input type="number" min="1"
                            class="input input-bordered w-full"
                            x-model.number="item.jumlah_bundling"
                            @input="onChangeJumlahBundling(index)"
                        >
                    </div>
                </div>

                <!-- Baris 2: Harga Asli + Potongan + Diskon + Subtotal -->
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end">

                    <!-- Harga Asli -->
                    <div>
                        <label class="block text-sm font-semibold mb-1">Harga Asli</label>
                        <input type="text"
                            class="input input-bordered w-full bg-base-200"
                            :value="formatCurrency(calcHargaAsli(item))"
                            readonly
                        >
                    </div>
                    
                    <!-- Diskon -->
                    <div>
                        <label class="block text-sm font-semibold mb-1">Diskon</label>
                        <div class="flex items-center">
                            <input type="number" min="0" max="100"
                                class="input input-bordered w-full"
                                x-model.number="item.diskon"
                                @input="updateDiskon(index, item.diskon)"
                            >
                            <span class="ml-2">%</span>
                        </div>
                    </div>

                    <!-- Potongan Harga -->
                    <div>
                        <label class="block text-sm font-semibold mb-1">Potongan (Rp)</label>
                        <input type="text"
                            class="input input-bordered w-full"
                            :value="formatCurrency(item.potongan)"
                            @input="e => updatePotongan(index, e.target.value)"
                        >
                    </div>

                    <!-- Subtotal -->
                    <div>
                        <label class="block text-sm font-semibold mb-1">Subtotal</label>
                        <input type="text"
                            class="input input-bordered w-full bg-base-200"
                            :value="formatCurrency(calcSubtotal(item))"
                            readonly
                        >
                    </div>
                </div>

                {{-- Detail isi bundling --}}
                <template x-if="item.bundling_id">
                    <div class="ml-4 mb-4 p-3 border rounded bg-base-200">
                        @foreach($layanandanbundling['bundling'] as $bundle)
                            <template x-if="item.bundling_id == '{{ $bundle['id'] }}'">
                                <div>
                                    <p class="font-semibold">{{ $bundle['nama'] }}</p>

                                    {{-- ======================== --}}
                                    {{-- TREATMENT --}}
                                    {{-- ======================== --}}
                                    <p class="mt-2 text-sm font-medium">Treatments:</p>
                                    @if(!empty($bundle['treatmentBundlings']))
                                        <ul class="space-y-2">
                                            @foreach($bundle['treatmentBundlings'] as $tb)
                                                <li 
                                                    class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-start border rounded p-2"
                                                    x-init="
                                                        initDetailIfMissing(item, 'treatments', '{{ $tb['treatment']['id'] }}', {
                                                            idKey: 'treatments_id',
                                                            idValue: {{ $tb['treatment']['id'] }},
                                                            perBundle: {{ $tb->jumlah ?? 0 }}
                                                        });
                                                    "
                                                >
                                                    <span class="text-sm">{{ $tb['treatment']['nama_treatment'] ?? '-' }}</span>

                                                    <!-- Jumlah Awal -->
                                                    <div>
                                                        <label class="block text-xs mb-1">Jumlah Tersedia</label>
                                                        <input type="number"
                                                            class="input input-bordered w-full bg-base-200"
                                                            :value="(item.jumlah_bundling * {{ $tb->jumlah ?? 0 }})"
                                                            readonly>
                                                    </div>

                                                    <!-- Dipakai -->
                                                    <div>
                                                        <label class="block text-xs mb-1">Dipakai</label>
                                                        <div class="flex items-center gap-2">
                                                            <button type="button" class="btn btn-xs btn-error"
                                                                @click="
                                                                    decrementDetail(item, 'treatments', '{{ $tb['treatment']['id'] }}', index);
                                                                ">
                                                                -
                                                            </button>

                                                            <input type="number"
                                                                class="input input-bordered w-16 text-center"
                                                                :value="item.details.treatments['{{ $tb['treatment']['id'] }}']
                                                                    ? item.details.treatments['{{ $tb['treatment']['id'] }}'].jumlah_terpakai
                                                                    : 0"
                                                                readonly>

                                                            <button type="button" class="btn btn-xs btn-success"
                                                                @click="
                                                                    incrementDetail(item, 'treatments', '{{ $tb['treatment']['id'] }}', index);
                                                                ">
                                                                +
                                                            </button>
                                                        </div>
                                                    </div>

                                                    <!-- Sisa -->
                                                    <div>
                                                        <label class="block text-xs mb-1">Sisa</label>
                                                        <input type="number"
                                                            class="input input-bordered w-full bg-base-200"
                                                            :value="(item.jumlah_bundling * {{ $tb->jumlah ?? 0 }}) - 
                                                                (item.details.treatments['{{ $tb['treatment']['id'] }}']
                                                                    ? item.details.treatments['{{ $tb['treatment']['id'] }}'].jumlah_terpakai
                                                                    : 0)"
                                                            readonly>
                                                    </div>
                                                </li>
                                            @endforeach
                                        </ul>
                                    @else
                                        <p class="text-sm">Tidak Tersedia</p>
                                    @endif


                                    {{-- ======================== --}}
                                    {{-- PELAYANAN --}}
                                    {{-- ======================== --}}
                                    <p class="mt-2 text-sm font-medium">Pelayanan:</p>
                                    @if(!empty($bundle['pelayananBundlings']))
                                        <ul class="space-y-2">
                                            @foreach($bundle['pelayananBundlings'] as $pb)
                                                <li 
                                                    class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-start border rounded p-2"
                                                    x-init="
                                                        initDetailIfMissing(item, 'pelayanans', '{{ $pb['pelayanan']['id'] }}', {
                                                            idKey: 'pelayanan_id',
                                                            idValue: {{ $pb['pelayanan_id'] }},
                                                            perBundle: {{ $pb->jumlah ?? 0 }}
                                                        });
                                                    "
                                                >
                                                    <span class="text-sm">{{ $pb['pelayanan']['nama_pelayanan'] ?? '-' }}</span>

                                                    <!-- Jumlah Awal -->
                                                    <div>
                                                        <label class="block text-xs mb-1">Jumlah Tersedia</label>
                                                        <input type="number"
                                                            class="input input-bordered w-full bg-base-200"
                                                            :value="(item.jumlah_bundling * {{ $pb->jumlah ?? 0 }})"
                                                            readonly>
                                                    </div>

                                                    <!-- Dipakai -->
                                                    <div>
                                                        <label class="block text-xs mb-1">Dipakai</label>
                                                        <div class="flex items-center gap-2">
                                                            <button type="button" class="btn btn-xs btn-error"
                                                                @click="decrementDetail(item, 'pelayanans', '{{ $pb['pelayanan']['id'] }}', index)">
                                                                -
                                                            </button>

                                                            <input type="number"
                                                                class="input input-bordered w-16 text-center"
                                                                :value="item.details.pelayanans['{{ $pb['pelayanan']['id'] }}']
                                                                    ? item.details.pelayanans['{{ $pb['pelayanan']['id'] }}'].jumlah_terpakai
                                                                    : 0"
                                                                readonly>

                                                            <button type="button" class="btn btn-xs btn-success"
                                                                @click="incrementDetail(item, 'pelayanans', '{{ $pb['pelayanan']['id'] }}', index)">
                                                                +
                                                            </button>
                                                        </div>
                                                    </div>

                                                    <!-- Sisa -->
                                                    <div>
                                                        <label class="block text-xs mb-1">Sisa</label>
                                                        <input type="number"
                                                            class="input input-bordered w-full bg-base-200"
                                                            :value="(item.jumlah_bundling * {{ $pb->jumlah ?? 0 }}) - 
                                                                (item.details.pelayanans['{{ $pb['pelayanan']['id'] }}']
                                                                    ? item.details.pelayanans['{{ $pb['pelayanan']['id'] }}'].jumlah_terpakai
                                                                    : 0)"
                                                            readonly>
                                                    </div>
                                                </li>
                                            @endforeach
                                        </ul>
                                    @else
                                        <p class="text-sm">Tidak Tersedia</p>
                                    @endif


                                    {{-- ======================== --}}
                                    {{-- PRODUK / OBAT --}}
                                    {{-- ======================== --}}
                                    <p class="mt-2 text-sm font-medium">Produk / Obat:</p>
                                    @if(!empty($bundle['produkObatBundlings']))
                                        <ul class="space-y-2">
                                            @foreach($bundle['produkObatBundlings'] as $prb)
                                                <li 
                                                    class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-start border rounded p-2"
                                                    x-init="
                                                        initDetailIfMissing(item, 'produks', '{{ $prb['produk']['id'] }}', {
                                                            idKey: 'produk_obat_id',
                                                            idValue: {{ $prb['produk_id'] }},
                                                            perBundle: {{ $prb->jumlah ?? 0 }}
                                                        });
                                                    "
                                                >
                                                    <span class="text-sm">{{ $prb['produk']['nama_dagang'] ?? '-' }}</span>

                                                    <!-- Jumlah Awal -->
                                                    <div>
                                                        <label class="block text-xs mb-1">Jumlah Tersedia</label>
                                                        <input type="number"
                                                            class="input input-bordered w-full bg-base-200"
                                                            :value="(item.jumlah_bundling * {{ $prb->jumlah ?? 0 }})"
                                                            readonly>
                                                    </div>

                                                    <!-- Dipakai -->
                                                    <div>
                                                        <label class="block text-xs mb-1">Dipakai</label>
                                                        <div class="flex items-center gap-2">
                                                            <button type="button" class="btn btn-xs btn-error"
                                                                @click="decrementDetail(item, 'produks', '{{ $prb['produk']['id'] }}', index)">
                                                                -
                                                            </button>

                                                            <input type="number"
                                                                class="input input-bordered w-16 text-center"
                                                                :value="item.details.produks['{{ $prb['produk']['id'] }}']
                                                                    ? item.details.produks['{{ $prb['produk']['id'] }}'].jumlah_terpakai
                                                                    : 0"
                                                                readonly>

                                                            <button type="button" class="btn btn-xs btn-success"
                                                                @click="incrementDetail(item, 'produks', '{{ $prb['produk']['id'] }}', index)">
                                                                +
                                                            </button>
                                                        </div>
                                                    </div>

                                                    <!-- Sisa -->
                                                    <div>
                                                        <label class="block text-xs mb-1">Sisa</label>
                                                        <input type="number"
                                                            class="input input-bordered w-full bg-base-200"
                                                            :value="(item.jumlah_bundling * {{ $prb->jumlah ?? 0 }}) - 
                                                                (item.details.produks['{{ $prb['produk']['id'] }}']
                                                                    ? item.details.produks['{{ $prb['produk']['id'] }}'].jumlah_terpakai
                                                                    : 0)"
                                                            readonly>
                                                    </div>
                                                </li>
                                            @endforeach
                                        </ul>
                                    @else
                                        <p class="text-sm">Tidak Tersedia</p>
                                    @endif
                                </div>
                            </template>
                        @endforeach
                    </div>
                </template>

                <!-- Tombol Hapus -->
                <div class="flex justify-end">
                    <button type="button"
                        class="btn btn-error btn-sm"
                        @click="removeBundling(index)"
                        x-show="bundlingItems.length > 1">
                        Hapus
                    </button>
                </div>
            </div>
        </template>

        <!-- Footer Total -->
        <div class="flex justify-end mt-4 font-bold text-lg">
            <div class="mr-4">Total:</div>
            <div x-text="formatCurrency(calcTotal())"></div>
        </div>
    </div>
</div>


<script>
    function bundlingForm() {
        return {
            bundlingError: false,

            init() {
                window.addEventListener('bundling-error', (e) => {
                    this.bundlingError = !!e.detail.adaError;
                });
                window.addEventListener('before-submit', () => {
                    this.fullSyncToLivewire();
                });
            },
            // state — GANTI BAGIAN INI
            bundlingItems: (function() {
                const rb     = @json($rencanaBundling);
                const ids    = rb.bundling_id || [];
                const labels = @json($rencanaBundlingLabels);

                // Mode create — semua kosong
                if (!ids.length || ids.every(id => !id)) {
                    return [{
                        bundling_id: '', nama_bundling: '', search_label: '',
                        jumlah_bundling: 1, potongan: 0, diskon: 0, subtotal: 0,
                        details: { treatments: {}, pelayanans: {}, produks: {} }
                    }];
                }

                // Mode keep/edit — rebuild dari prop
                return ids.map((bundling_id, i) => ({
                    bundling_id:     String(bundling_id || ''),
                    nama_bundling:   labels[i] || '',
                    search_label:    labels[i] || '',
                    jumlah_bundling: rb.jumlah_bundling?.[i] ?? 1,
                    potongan:        rb.potongan?.[i] ?? 0,
                    diskon:          rb.diskon?.[i] ?? 0,
                    subtotal:        rb.subtotal?.[i] ?? 0,
                    details: {
                        treatments: rb.details?.treatments?.[i] ?? {},
                        pelayanans: rb.details?.pelayanans?.[i] ?? {},
                        produks:    rb.details?.produks?.[i]    ?? {},
                    }
                }));
            })(),

            bundlings: @json($layanandanbundling['bundling']),

            getBundling(id) {
                return this.bundlings.find(b => String(b.id) === String(id));
            },

            formatCurrency(value) {
                if (value === null || value === undefined) return 'Rp 0';
                return new Intl.NumberFormat('id-ID', {
                    style: 'currency',
                    currency: 'IDR',
                    minimumFractionDigits: 0
                }).format(Number(value));
            },

            updatePotongan(i, val) {
                let number = parseInt((val||'').toString().replace(/[^\d]/g, '')) || 0;
                this.bundlingItems[i].potongan = number;
                this.syncItemBundling(i);
            },

            updateDiskon(i, val) {
                let number = parseInt(val) || 0;
                if (number < 0) number = 0;
                if (number > 100) number = 100;
                this.bundlingItems[i].diskon = number;
                this.syncItemBundling(i);
            },

            calcHargaAsli(item) {
                let bundling = this.getBundling(item.bundling_id);
                let harga = bundling ? Number(bundling.harga || 0) : 0;
                let jumlah = Number(item.jumlah_bundling) || 1;
                return harga * jumlah;
            },

            calcSubtotal(item) {
                let hargaAsli = this.calcHargaAsli(item);
                let potongan = Number(item.potongan) || 0;
                let diskon = Number(item.diskon) || 0;
                let afterDiskon = hargaAsli - (hargaAsli * (diskon / 100));
                let subtotal = afterDiskon - potongan;
                return subtotal < 0 ? 0 : subtotal;
            },

            calcTotal() {
                return this.bundlingItems.reduce((total, item) => total + this.calcSubtotal(item), 0);
            },

            initDetailIfMissing(item, type, key, opts) {
                if (!item.details[type] || Array.isArray(item.details[type])) item.details[type] = {};

                if (!item.details[type][key]) {
                    item.details[type][key] = {
                        [opts.idKey]: opts.idValue,
                        jumlah_per_bundle: Number(opts.perBundle || 0),
                        jumlah_awal: (Number(item.jumlah_bundling) || 0) * Number(opts.perBundle || 0),
                        jumlah_terpakai: 0
                    };
                } else {
                    item.details[type][key].jumlah_per_bundle = Number(opts.perBundle || 0);
                    item.details[type][key].jumlah_awal = (Number(item.jumlah_bundling) || 0) * Number(opts.perBundle || 0);
                    if (!('jumlah_terpakai' in item.details[type][key])) item.details[type][key].jumlah_terpakai = 0;
                }
            },

            incrementDetail(item, type, key, index) {
                let detail = item.details[type][key];
                if (!detail) return;
                let maxVal = (Number(item.jumlah_bundling) || 0) * (Number(detail.jumlah_per_bundle) || 0);
                detail.jumlah_terpakai = Math.min((detail.jumlah_terpakai || 0) + 1, maxVal);
                this.syncItemBundling(index);
            },

            decrementDetail(item, type, key, index) {
                let detail = item.details[type][key];
                if (!detail) return;
                detail.jumlah_terpakai = Math.max((detail.jumlah_terpakai || 0) - 1, 0);
                this.syncItemBundling(index);
            },

            onChangeBundling(index) {
                let item = this.bundlingItems[index];
                item.details = { treatments: {}, pelayanans: {}, produks: {} };
                this.syncItemBundling(index);
            },

            onChangeJumlahBundling(index) {
                let item = this.bundlingItems[index];
                ['treatments', 'pelayanans', 'produks'].forEach(type => {
                    Object.keys(item.details[type] || {}).forEach(k => {
                        let d = item.details[type][k];
                        if (d && 'jumlah_per_bundle' in d) {
                            d.jumlah_awal = (Number(item.jumlah_bundling) || 0) * Number(d.jumlah_per_bundle || 0);
                            if ((d.jumlah_terpakai || 0) > d.jumlah_awal) d.jumlah_terpakai = d.jumlah_awal;
                        }
                    });
                });
                this.syncItemBundling(index);
            },

            addBundling() {
                this.bundlingError = false;
                this.bundlingItems.push({
                    bundling_id: '',
                    nama_bundling: '',
                    search_label: '',
                    jumlah_bundling: 1,
                    potongan: 0,
                    diskon: 0,
                    subtotal: 0,
                    details: {
                        treatments: {},
                        pelayanans: {},
                        produks: {}
                    }
                });
                this.fullSyncToLivewire();
            },

            removeBundling(index) {
                this.bundlingError = false;
                this.bundlingItems.splice(index, 1);
                this.reindexBundling();
                this.fullSyncToLivewire();
            },

            reindexBundling() {
                this.bundlingItems = this.bundlingItems.map(item => ({ ...item }));
            },

            syncItemBundling(i) {
                this.bundlingError = false;
                let item = this.bundlingItems[i];
                let subtotal = this.calcSubtotal(item);
                item.subtotal = subtotal;

                ['treatments', 'pelayanans', 'produks'].forEach(type => {
                    Object.keys(item.details[type] || {}).forEach(k => {
                        let d = item.details[type][k];
                        if (d) {
                            d.jumlah_awal = (Number(item.jumlah_bundling) || 0) * (Number(d.jumlah_per_bundle) || 0);
                            if ((d.jumlah_terpakai || 0) > d.jumlah_awal) d.jumlah_terpakai = d.jumlah_awal;
                        }
                    });
                });

                @this.set(`rencana_bundling.bundling_id.${i}`, item.bundling_id);
                @this.set(`rencana_bundling.jumlah_bundling.${i}`, item.jumlah_bundling);
                @this.set(`rencana_bundling.potongan.${i}`, item.potongan);
                @this.set(`rencana_bundling.diskon.${i}`, item.diskon);
                @this.set(`rencana_bundling.subtotal.${i}`, item.subtotal);
                @this.set(`rencana_bundling.details.treatments.${i}`, item.details.treatments);
                @this.set(`rencana_bundling.details.pelayanans.${i}`, item.details.pelayanans);
                @this.set(`rencana_bundling.details.produks.${i}`, item.details.produks);
            },

            fullSyncToLivewire() {
                // Reset dulu semua ke array kosong
                @this.set('rencana_bundling.bundling_id', []);
                @this.set('rencana_bundling.jumlah_bundling', []);
                @this.set('rencana_bundling.potongan', []);
                @this.set('rencana_bundling.diskon', []);
                @this.set('rencana_bundling.subtotal', []);
                @this.set('rencana_bundling.details.treatments', []);
                @this.set('rencana_bundling.details.pelayanans', []);
                @this.set('rencana_bundling.details.produks', []);

                // Isi ulang hanya dari item yang aktif
                this.bundlingItems.forEach((item, i) => this.syncItemBundling(i));
            },
        }
    }

    function singleSelectBundling(getModel, setModel) {
        return {
            open: false,
            selected: null,
            search: '',
            filteredOptions: [],
            init(initialLabel = '') {
                if (initialLabel) {
                    this.search = initialLabel;
                }
            },
            fetchOptions() {
                if (this.search.trim() === '') {
                    this.filteredOptions = [];
                    return;
                }
                fetch(`/ajax/bundling?q=${encodeURIComponent(this.search)}`)
                    .then(r => r.json())
                    .then(data => { this.filteredOptions = data; });
            },
            choose(item) {
                this.selected = item;
                setModel(item);
                this.search = item.text;
                this.filteredOptions = [];
                this.open = false;
            },
            remove() {
                this.selected = null;
                setModel(null);
                this.search = '';
            }
        }
    }
</script>