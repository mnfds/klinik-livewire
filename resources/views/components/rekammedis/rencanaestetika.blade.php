    @props([
        'rencanaEstetika' => [
            'treatments_id'    => [],
            'jumlah_treatment' => [],
            'potongan'         => [],
            'diskon'           => [],
            'subtotal'         => [],
        ],
        'rencanaEstetikaLabels' => [],
        'layanandanbundling' => [
            'layanan'   => [],
            'bundling'  => [],
            'treatment' => [],
        ]
    ])
<div class="bg-base-200 p-4 rounded border border-base-200"
    x-data="treatmentForm(
        @js($rencanaEstetika['treatments_id']    ?? []),
        @js($rencanaEstetika['jumlah_treatment'] ?? []),
        @js($rencanaEstetika['potongan']         ?? []),
        @js($rencanaEstetika['diskon']           ?? []),
        @js($rencanaEstetika['subtotal']         ?? []),
        @js($rencanaEstetikaLabels               ?? [])
    )"
    x-init="
        $watch('treatmentItems', () => {
            const total = calcTotal();
            window.dispatchEvent(
                new CustomEvent('total-treatment-updated', { detail: total })
            );
        })
    "
>
    <div class="divider">Rencana Tindakan Estetika</div>

    <!-- Tombol tambah -->
    <div class="mb-6">
        <button type="button"
            class="btn btn-primary btn-sm"
            @click="addTreatment">
            + Tambah Treatment
        </button>
    </div>
    <span x-show="estetikaError" style="display: none" class="text-sm font-bold text-red-500">
        MOHON LENGKAPI RENCANA TINDAKAN ESTETIKA !!!
    </span>

    <!-- List Treatment -->
    <div class="space-y-4">
        <template x-for="(item, index) in treatmentItems" :key="index">
            <div class="p-4 border rounded-lg bg-base-100 space-y-3">
                
                <!-- Baris 1: Treatment + Jumlah -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 items-end">
                    <div x-data="singleSelectTreatment(
                        () => item.treatments_id,
                        (val) => { 
                            if (!val) {
                                item.treatments_id = '';
                                item.nama_treatment = '';
                                item.harga = 0;
                                item.potongan = 0;
                                item.diskon = 0;
                                item.search_label = '';
                            } else {
                                item.treatments_id = val.id; 
                                item.nama_treatment = val.text; 
                                item.harga = val.harga; 
                                item.potongan = val.potongan; 
                                item.diskon = val.diskon;
                                item.search_label = val.text;
                            }
                            syncItemTreatment(index); 
                        }
                    )" x-init="init()">
                        <label class="block text-sm font-semibold mb-1">Treatment</label>
                        <div class="relative">
                            <input type="text"
                                class="input input-bordered w-full"
                                placeholder="Ketik untuk cari treatment..."
                                :value="item.search_label || search"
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
                            x-model.number="item.jumlah_treatment"
                            @input="syncItemTreatment(index)"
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

                <!-- Tombol Hapus -->
                <div class="flex justify-end">
                    <button type="button"
                        class="btn btn-error btn-sm"
                        @click="removeTreatment(index)"
                        x-show="treatmentItems.length > 1">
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
    function treatmentForm(
        existingIds      = [],
        existingJumlah   = [],
        existingPotongan = [],
        existingDiskon   = [],
        existingSubtotal = [],
        existingLabels   = []
    ) {
        return {
            estetikaError: false,

            init() {
                window.addEventListener('estetika-error', (e) => {
                    this.estetikaError = !!e.detail.adaError;
                });
                window.addEventListener('before-submit', () => {
                    this.fullSyncToLivewire();
                });
            },
            treatmentItems: existingIds.length > 0
                ? existingIds.map((id, i) => ({
                    treatments_id:    id,
                    nama_treatment:   existingLabels[i]   ?? '',
                    search_label:     existingLabels[i]   ?? '',
                    harga:            0,
                    jumlah_treatment: existingJumlah[i]   ?? 1,
                    potongan:         existingPotongan[i]  ?? 0,
                    diskon:           existingDiskon[i]    ?? 0,
                    subtotal:         existingSubtotal[i]  ?? 0,
                }))
                : [{ 
                    treatments_id: '', nama_treatment: '', harga: 0,
                    search_label: '', jumlah_treatment: 1, potongan: 0, diskon: 0, subtotal: 0 
                }],

            treatments: @json($layanandanbundling['treatment']),

            // helpers
            getTreatment(id) {
                return this.treatments.find(t => t.id == id);
            },

            formatCurrency(value) {
                if (!value) return 'Rp 0';
                return new Intl.NumberFormat('id-ID', {
                    style: 'currency',
                    currency: 'IDR',
                    minimumFractionDigits: 0
                }).format(value);
            },

            // update potongan
            updatePotongan(i, val) {
                let number = parseInt(val.replace(/[^\d]/g, '')) || 0;
                this.treatmentItems[i].potongan = number;
                this.syncItemTreatment(i);
            },

            // update diskon
            updateDiskon(i, val) {
                let number = parseInt(val) || 0;
                if (number < 0) number = 0;
                if (number > 100) number = 100;
                this.treatmentItems[i].diskon = number;
                this.syncItemTreatment(i);
            },

            // kalkulasi
            calcHargaAsli(item) {
                let treatment = this.getTreatment(item.treatments_id);
                let harga = treatment ? Number(treatment.harga_treatment) : 0;
                let jumlah = Number(item.jumlah_treatment) || 1;
                return harga * jumlah;
            },

            calcSubtotal(item) {
                let hargaAsli = this.calcHargaAsli(item);
                let diskon = Number(item.diskon) || 0;
                let potongan = Number(item.potongan) || 0;
                let afterDiskon = hargaAsli - (hargaAsli * (diskon / 100));
                let subtotal = afterDiskon - potongan;
                return subtotal < 0 ? 0 : subtotal;
            },

            calcTotal() {
                return this.treatmentItems.reduce((total, item) => total + this.calcSubtotal(item), 0);
            },

            // aksi
            addTreatment() {
                this.estetikaError = false;
                this.treatmentItems.push({ 
                    treatments_id: '', 
                    nama_treatment: '',
                    harga: 0,
                    search_label: '',
                    jumlah_treatment: 1, 
                    potongan: 0, 
                    diskon: 0, 
                    subtotal: 0 
                });
                this.fullSyncToLivewire();
            },

            removeTreatment(index) {
                this.estetikaError = false;
                this.treatmentItems.splice(index, 1);
                this.reindexTreatment();
                this.fullSyncToLivewire();
            },

            reindexTreatment() {
                this.treatmentItems = this.treatmentItems.map(item => ({ ...item }));
            },

            syncItemTreatment(i) {
                this.estetikaError = false;
                let item = this.treatmentItems[i];
                let subtotal = this.calcSubtotal(item);
                item.subtotal = subtotal;

                @this.set(`rencana_estetika.treatments_id.${i}`, item.treatments_id);
                @this.set(`rencana_estetika.jumlah_treatment.${i}`, item.jumlah_treatment);
                @this.set(`rencana_estetika.potongan.${i}`, item.potongan);
                @this.set(`rencana_estetika.diskon.${i}`, item.diskon);
                @this.set(`rencana_estetika.subtotal.${i}`, item.subtotal);
            },

            fullSyncToLivewire() {
                // Reset dulu semua ke array kosong
                @this.set('rencana_estetika.treatments_id', []);
                @this.set('rencana_estetika.jumlah_treatment', []);
                @this.set('rencana_estetika.potongan', []);
                @this.set('rencana_estetika.diskon', []);
                @this.set('rencana_estetika.subtotal', []);

                // Isi ulang hanya dari item yang aktif
                this.treatmentItems.forEach((item, i) => {
                    let subtotal = this.calcSubtotal(item);
                    item.subtotal = subtotal;

                    @this.set(`rencana_estetika.treatments_id.${i}`, item.treatments_id);
                    @this.set(`rencana_estetika.jumlah_treatment.${i}`, item.jumlah_treatment);
                    @this.set(`rencana_estetika.potongan.${i}`, item.potongan);
                    @this.set(`rencana_estetika.diskon.${i}`, item.diskon);
                    @this.set(`rencana_estetika.subtotal.${i}`, item.subtotal);
                });
            },
        }
    }
    
    function singleSelectTreatment(getModel, setModel) {
        return {
            open: false,
            selected: null,
            search: '',
            filteredOptions: [],
            fetchOptions() {
                if (this.search.trim() === '') { 
                    this.filteredOptions = []; 
                    return; 
                }
                fetch(`/ajax/treatment?q=${encodeURIComponent(this.search)}`)
                    .then(r => r.json())
                    .then(data => { this.filteredOptions = data; });
            },
            choose(item) {
                this.selected = item;
                setModel(item);
                this.search = item.text; // langsung tampil nama treatment terpilih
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