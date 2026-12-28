    @props([
        'obatEstetika' => [
            'produk_id' => [],
            'jumlah_produk' => [],
            'potongan' => [],
            'diskon' => [],
            'subtotal' => [],
        ],
        'obatEstetikaLabels' => [],
        'layanandanbundling' => [
            'layanan' => [],
            'bundling' => [],
            'treatment' => [],
            'skincare' => [],
        ]
    ])
<div class="bg-base-200 p-4 rounded border border-base-200"
    x-data="obatEstetikaForm(
        @js($obatEstetika['produk_id']     ?? []),
        @js($obatEstetika['jumlah_produk'] ?? []),
        @js($obatEstetika['potongan']      ?? []),
        @js($obatEstetika['diskon']        ?? []),
        @js($obatEstetika['subtotal']      ?? []),
        @js($obatEstetikaLabels            ?? [])
    )"
        x-init="
        $watch('produkItems', () => {
            const total = calcTotal();
            window.dispatchEvent(
                new CustomEvent('total-produk-updated', { detail: total })
            );
        })
    "
>
    <div class="divider">Produk Keperluan Estetika</div>

    <!-- Tombol tambah -->
    <div class="mb-6">
        <button type="button"
            class="btn btn-primary btn-sm"
            @click="addproduk">
            + Tambah Produk
        </button>
    </div>
    <span x-show="obatEstetikaError" style="display: none" class="text-sm font-bold text-red-500">
        MOHON LENGKAPI PRODUK ESTETIKA !!!
    </span>
    <!-- List Produk -->
    <div class="space-y-4">
        <template x-for="(item, index) in produkItems" :key="index">
            <div class="p-4 border rounded-lg bg-base-100 space-y-3">
                
                <!-- Baris 1: Produk + Jumlah -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 items-end">
                    <div x-data="singleSelectProduk(
                        () => item.produk_id,
                        (val) => { 
                            if (!val) {
                                item.produk_id = '';
                                item.nama_produk = '';
                                item.harga = 0;
                                item.potongan = 0;
                                item.diskon = 0;
                                item.search_label = '';
                            } else {
                                item.produk_id = val.id;
                                item.nama_produk = val.text;
                                item.harga = val.harga;
                                item.potongan = val.potongan;
                                item.diskon = val.diskon;
                                item.search_label = val.text;
                            }
                            syncItemProduk(index);
                        },
                        () => item.search_label
                    )" x-init="init()">
                        <label class="block text-sm font-semibold mb-1">Produk</label>
                        <div class="relative">
                            <input type="text"
                                class="input input-bordered w-full"
                                placeholder="Ketik untuk cari produk..."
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
                            x-model.number="item.jumlah_produk"
                            @input="syncItemProduk(index)"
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
                        @click="removeProduk(index)"
                        x-show="produkItems.length > 1">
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
function obatEstetikaForm(
    existingIds      = [],
    existingJumlah   = [],
    existingPotongan = [],
    existingDiskon   = [],
    existingSubtotal = [],
    existingLabels   = []
    ) {
    return {
        obatEstetikaError: false,

        init() {
            window.addEventListener('obat-estetika-error', (e) => {
                this.obatEstetikaError = !!e.detail.adaError;
            });
            window.addEventListener('before-submit', () => {
                this.fullSyncToLivewire();
            });
        },
        produkItems: existingIds.length > 0
            ? existingIds.map((id, i) => ({
                produk_id:    id,
                nama_produk:  existingLabels[i]  ?? '',
                search_label: existingLabels[i]  ?? '',
                harga:        0,
                jumlah_produk:existingJumlah[i]  ?? 1,
                potongan:     existingPotongan[i] ?? 0,
                diskon:       existingDiskon[i]   ?? 0,
                subtotal:     existingSubtotal[i] ?? 0,
            }))
            : [{ produk_id: '', nama_produk: '', harga: 0, search_label: '', jumlah_produk: 1, potongan: 0, diskon: 0, subtotal: 0 }],

        produk: @json($layanandanbundling['skincare']),

        // helpers
        getProduk(id) {
            return this.produk.find(t => t.id == id);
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
            this.produkItems[i].potongan = number;
            this.syncItemProduk(i);
        },

        // update diskon
        updateDiskon(i, val) {
            let number = parseInt(val) || 0;
            if (number < 0) number = 0;
            if (number > 100) number = 100;
            this.produkItems[i].diskon = number;
            this.syncItemProduk(i);
        },

        // kalkulasi
        calcHargaAsli(item) {
            let produk = this.getProduk(item.produk_id);
            let harga = produk ? Number(produk.harga_dasar) : 0;
            let jumlah = Number(item.jumlah_produk) || 1;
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
            return this.produkItems.reduce((total, item) => total + this.calcSubtotal(item), 0);
        },

        // aksi
        addproduk() {
            this.obatEstetikaError = false;
            this.produkItems.push({ produk_id: '', nama_produk: '', harga: 0, search_label: '', jumlah_produk: 1, potongan: 0, diskon: 0, subtotal: 0 });
            this.fullSyncToLivewire();
        },

        removeProduk(index) {
            this.obatEstetikaError = false;
            this.produkItems.splice(index, 1);
            this.reindexProduk();
            this.fullSyncToLivewire();
        },

        reindexProduk() {
            this.produkItems = this.produkItems.map(item => ({ ...item }));
        },

        syncItemProduk(i) {
            this.obatEstetikaError = false;
            let item = this.produkItems[i];
            let subtotal = this.calcSubtotal(item);
            item.subtotal = subtotal;

            @this.set(`obat_estetika.produk_id.${i}`, item.produk_id);
            @this.set(`obat_estetika.jumlah_produk.${i}`, item.jumlah_produk);
            @this.set(`obat_estetika.potongan.${i}`, item.potongan);
            @this.set(`obat_estetika.diskon.${i}`, item.diskon);
            @this.set(`obat_estetika.subtotal.${i}`, item.subtotal);
        },

        fullSyncToLivewire() {
            // Reset dulu semua ke array kosong
            @this.set('obat_estetika.produk_id', []);
            @this.set('obat_estetika.jumlah_produk', []);
            @this.set('obat_estetika.potongan', []);
            @this.set('obat_estetika.diskon', []);
            @this.set('obat_estetika.subtotal', []);

            // Isi ulang hanya dari item yang aktif
            this.produkItems.forEach((item, i) => {
                let subtotal = this.calcSubtotal(item);
                item.subtotal = subtotal;

                @this.set(`obat_estetika.produk_id.${i}`, item.produk_id);
                @this.set(`obat_estetika.jumlah_produk.${i}`, item.jumlah_produk);
                @this.set(`obat_estetika.potongan.${i}`, item.potongan);
                @this.set(`obat_estetika.diskon.${i}`, item.diskon);
                @this.set(`obat_estetika.subtotal.${i}`, item.subtotal);
            });
        },
    }
}

function singleSelectProduk(getModel, setModel, getLabel) {
    return {
        open: false,
        selected: null,
        search: '',
        filteredOptions: [],
        init() {
            const label = getLabel ? getLabel() : '';
            if (label) this.search = label;
        },
        fetchOptions() {
            if (this.search.trim() === '') { this.filteredOptions = []; return; }
            fetch(`/ajax/produk?q=${encodeURIComponent(this.search)}`)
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