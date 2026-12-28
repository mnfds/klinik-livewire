<?php

namespace App\Livewire\Transaksi;

use App\Models\Barang;
use App\Models\Bundling;
use App\Models\ObatFinal;
use App\Models\ObatNonRacikanFinal;
use App\Models\ObatRacikanFinal;
use App\Models\PasienTerdaftar;
use App\Models\ProdukBundlingUsage;
use App\Models\ProdukDanObat;
use App\Models\RekamMedis;
use App\Models\RencanaLayananRM;
use App\Models\RencananaBundlingRM;
use App\Models\RencanaProdukRM;
use App\Models\RencanaTreatmentRM;
use App\Models\RiwayatTransaksiKlinik;
use App\Models\SuratKeterangan;
use App\Models\TransaksiKlinik;
use App\Services\PutInFinishedEncounter;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Livewire\Component;
use Mike42\Escpos\CapabilityProfile;
use Mike42\Escpos\PrintConnectors\WindowsPrintConnector;
use Mike42\Escpos\Printer;

class Detail extends Component
{
    public ?int $pasien_terdaftar_id = null;
    public ?PasienTerdaftar $pasienTerdaftar = null;

    public $pasien;
    public $rekammedis_id;
    public $obatapoteker;
    public $obatracik;
    public $obatnonracik;
    public $pelayanan;
    public $treatment;
    public $produk;
    public $bundling;
    public $bundlingUsages;

    // Obat yang di centang
    public $selectedObat = []; // untuk non racikan
    public $selectedRacikan = [];

    public bool $showPaymentForm = false;
    public bool $showTambahanItem = false;
    public bool $showTambahanBarang = false;
    public bool $showSurat = false;

    public $produksearch;
    public $produktambahan = [];

    public $barangsearch;
    public $barangtambahan = [];
    
    public $suratKeterangan;
    public $harga_surat = 0;
    public $masa_berlaku_surat = 0;
    public $jenis_surat;
    public $tipe_ttd;
    public $sakit;
    public $perihal_alasan;

    public $diskon = 0;
    public $potongan = 0;
    public $note;
    public $metode_pembayaran;

    public function mount($id)
    {
        $this->pasien_terdaftar_id = $id;

        // Ambil semua relasi penting dalam satu query
        $this->pasienTerdaftar = PasienTerdaftar::with([
            'pasien',
            'suratKeterangan',
            'rekamMedis.rencanaLayananRM.pelayanan',
            'rekamMedis.obatFinal',
            'rekamMedis.obatNonRacikanRM',
            'rekamMedis.obatRacikanRM.bahanRacikan',
            'rekamMedis.rencanaTreatmentRM.treatment',
            'rekamMedis.rencanaProdukRM.produk',
            'rekamMedis.rencanaBundlingRM.bundling.treatmentBundlings',
            'rekamMedis.rencanaBundlingRM.bundling.pelayananBundlings',
            'rekamMedis.rencanaBundlingRM.bundling.produkObatBundlings',
            'rekamMedis.produkBundlingUsages.produk',
            'rekamMedis.produkBundlingUsages.bundling',
        ])->findOrFail($this->pasien_terdaftar_id);

        // Simpan data pasien
        $this->pasien = $this->pasienTerdaftar->pasien;
        // Simpan Data Surat Keterangan
        $this->suratKeterangan = $this->pasienTerdaftar->suratKeterangan;
        if($this->pasienTerdaftar->suratKeterangan()->exists()){
            $this->showSurat = true;
            $this->harga_surat = $this->suratKeterangan->harga_surat ?? 0;
            $this->jenis_surat = $this->suratKeterangan->jenis_surat;
            $this->tipe_ttd = $this->suratKeterangan->tipe_ttd;
            $this->sakit = $this->suratKeterangan->sakit;
            $this->perihal_alasan = $this->suratKeterangan->perihal_alasan;
            $mulaiBerlaku = Carbon::parse($this->suratKeterangan->mulai_berlaku);
            $selesaiBerlaku = Carbon::parse($this->suratKeterangan->selesai_berlaku);
            $this->masa_berlaku_surat = $mulaiBerlaku->diffInDays($selesaiBerlaku);
        }
        // Ambil rekam medis (jika ada)
        $rekamMedis = $this->pasienTerdaftar->rekamMedis;
        $this->rekammedis_id = $rekamMedis->id ?? null;

        // Jika ada rekam medis, ambil semua rencana dari relasi yang sudah di-eager load
        if ($rekamMedis) {
            $this->obatapoteker     = $rekamMedis->obatFinal ?? collect();
            $this->obatnonracik     = $rekamMedis->obatNonRacikanRM ?? collect();
            $this->obatracik        = $rekamMedis->obatRacikanRM ?? collect();
            $this->pelayanan        = $rekamMedis->rencanaLayananRM ?? collect();
            $this->treatment        = $rekamMedis->rencanaTreatmentRM ?? collect();
            $this->produk           = $rekamMedis->rencanaProdukRM ?? collect();
            $this->bundling         = $rekamMedis->rencanaBundlingRM ?? collect();
        } else {
            $this->pelayanan        = $this->treatment = $this->produk = $this->bundling = collect();
        }

        // Auto-check semua obat non-racik
        $this->selectedObat = $this->obatapoteker
            ->flatMap(fn($final) => $final->obatNonRacikanFinals->pluck('id'))
            ->toArray();

        // Auto-check semua obat racik
        $this->selectedRacikan = $this->obatapoteker
            ->flatMap(fn($final) => $final->obatRacikanFinals->pluck('id'))
            ->toArray();

        $this->bundlingUsages = collect();

        if ($rekamMedis) {
            $this->bundlingUsages = collect()
                ->merge($rekamMedis->produkBundlingUsages ?? [])
                ->merge($rekamMedis->treatmentBundlingUsages ?? [])
                ->merge($rekamMedis->pelayananBundlingUsages ?? []);
        }

        // DINAMIS PRODUK/OBAT TAMBAHAN
        $this->produksearch = ProdukDanObat::all();
        $uuid = (string) Str::uuid();
        $this->produktambahan[$uuid] = $this->emptyRowWithUuid($uuid);

        // DINAMIS BARANG TAMBAHAN
        $this->barangsearch = Barang::all();
        $uuidBarang = (string) Str::uuid();
        $this->barangtambahan[$uuidBarang] = $this->emptyRowBarangWithUuid($uuidBarang);
    
    }
    public function render()
    {
        if (! Gate::allows('akses', 'Transaksi Klinik Detail')) {
            session()->flash('toast', [
                'type' => 'error',
                'message' => 'Anda tidak memiliki akses.',
            ]);
            $this->redirectRoute('dashboard');
        }

        // Reload semua data yang tidak ter-hydrate dengan benar
        if ($this->rekammedis_id) {
            $rekamMedis = RekamMedis::with([
                'obatFinal.obatNonRacikanFinals.produk',
                'obatFinal.obatRacikanFinals',
                'rencanaLayananRM.pelayanan',
                'rencanaTreatmentRM.treatment',
                'rencanaProdukRM.produk',
                'rencanaBundlingRM.bundling', // hanya load bundling-nya saja
            ])->find($this->rekammedis_id);

            $rencanaBundling = $rekamMedis?->rencanaBundlingRM ?? collect();

            foreach ($rencanaBundling as $rencana) {
                $groupBundling = $rencana->group_bundling;
                $pasienId      = $this->pasien->id;

                $rencana->bundling->load([
                    'treatmentBundlingRM' => fn($q) => $q
                        ->where('pasien_id', $pasienId)
                        ->where('group_bundling', $groupBundling),
                    'treatmentBundlingRM.treatment',
                    'pelayananBundlingRM' => fn($q) => $q
                        ->where('pasien_id', $pasienId)
                        ->where('group_bundling', $groupBundling),
                    'pelayananBundlingRM.pelayanan',
                    'produkObatBundlingRM' => fn($q) => $q
                        ->where('pasien_id', $pasienId)
                        ->where('group_bundling', $groupBundling),
                    'produkObatBundlingRM.produk',
                ]);
            }

            $this->obatapoteker  = $rekamMedis?->obatFinal ?? collect();
            $this->pelayanan     = $rekamMedis?->rencanaLayananRM ?? collect();
            $this->treatment     = $rekamMedis?->rencanaTreatmentRM ?? collect();
            $this->produk        = $rekamMedis?->rencanaProdukRM ?? collect();
            $this->bundling      = $rencanaBundling;
        }

        $this->produksearch = ProdukDanObat::all();
        $this->barangsearch = Barang::all();

        return view('livewire.transaksi.detail');
    }

    public function create()
    {
        $this->validate([
            'metode_pembayaran' => 'required',
        ], [
            'metode_pembayaran.required' => 'Mohon memilih metode pembayaran.',
        ]);
        if (! Gate::allows('akses', 'Transaksi Klinik Selesai')) {
            $this->dispatch('toast', [
                'type' => 'error',
                'message' => 'Anda tidak memiliki akses.',
            ]);
            return;
        }

        $this->potongan = (int) str_replace('.', '', $this->potongan);

        DB::beginTransaction();

        // dd([
            // 'potongan' => $this->potongan,
            // 'diskon' => $this->diskon,
            // 'potongan_harga' => $this->produktambahan,
        // ]);
        try {
            $nonRacikanIds = $this->selectedObat;
            $racikanIds = $this->selectedRacikan;

            $adaObat = !empty($nonRacikanIds) || !empty($racikanIds);

            // Update konfirmasi obat
            if (!empty($nonRacikanIds)) {
                ObatNonRacikanFinal::whereIn('id', $nonRacikanIds)
                    ->update(['konfirmasi' => 'terkonfirmasi']);
            }

            if (!empty($racikanIds)) {
                ObatRacikanFinal::whereIn('id', $racikanIds)
                    ->update(['konfirmasi' => 'terkonfirmasi']);
            }

            // ✅ 1. Buat Transaksi Klinik
            $rekamMedis = RekamMedis::findOrFail($this->rekammedis_id);

            $pt = $this->pasienTerdaftar;

            // Jika tidak ada waktu_pulang, update dengan Carbon::now
            if (!$pt->waktu_pulang) {
                $pt->update([
                    'waktu_pulang' => Carbon::now('Asia/Makassar')->setTimezone('UTC')->toIso8601String()
                ]);
            }

            // Setelah itu ambil ulang nilai waktu_pulang yang sudah pasti ada
            $waktu_pulang = $pt->waktu_pulang;
            //put encounter
            $kirimsatusehat = $pt->encounter_id;
            if ($kirimsatusehat) {

                // Encounter ID yang sudah dibuat saat POST Encounter
                $encounterId = $pt->encounter_id;
                $diagnosis = $pt->rekamMedis->icdRM ?? [];
                // perulangan diagnosis jika ada lebih dari 1 kode ICD
                $diagnosisData = []; //init diagnosis untuk simpan data dengan struktur FHIR
                $rank = 1;
                foreach ($diagnosis as $icd) {
                    if (!$icd || !$icd->code) {
                        continue; // Lewati jika tidak ada
                    }
                    if (!$icd->condition_id) {
                        continue; // aman
                    }

                    $diagnosisData[] = [
                        "condition" => [
                            "reference" => "Condition/" . $icd->condition_id,
                            "display" => $icd->name_id
                        ],
                        "use" => [
                            "coding" => [
                                [
                                    "system" => "http://terminology.hl7.org/CodeSystem/diagnosis-role",
                                    "code" => "DD",
                                    "display" => "Discharge diagnosis"
                                ]
                            ]
                        ],
                        "rank" => $rank++   // auto increment
                    ];
                }

                // Panggil PUT Encounter
                $putEncounter = app(PutInFinishedEncounter::class);
                $putEncounter->handle(
                    encounterId: $encounterId,
                    waktuTiba: $pt->waktu_tiba,
                    WaktuDiperiksa: $pt->waktu_diperiksa,
                    WaktuPulang: $waktu_pulang,
                    pasienNama: $pt->pasien->nama,
                    pasienIhs: $pt->pasien->no_ihs,
                    dokterNama: $pt->dokter->nama_dokter,
                    dokterIhs: $pt->dokter->ihs,
                    location: $pt->poliklinik->location,
                    diagnosisData: $diagnosisData,
                );
            }

            $transaksi = TransaksiKlinik::create([
                'rekam_medis_id' => $rekamMedis->id,
                'no_transaksi' => 'TRX-' . now()->format('YmdHis'),
                'tanggal_transaksi' => now(),
                'total_tagihan' => 0, // akan di-update setelah item disimpan
                'status' => 'belum_bayar',
                'note' => $this->note,
                'metode_pembayaran' => $this->metode_pembayaran,
            ]);

            $totalTagihan = 0;

            // ✅ 2. Simpan semua item ke riwayat transaksi

            // --- Pelayanan ---
            foreach ($this->pelayanan as $item) {
                $harga = (int) ($item->pelayanan->harga_bersih ?? 0);
                RiwayatTransaksiKlinik::create([
                    'transaksi_klinik_id' => $transaksi->id,
                    'jenis_item' => 'pelayanan',
                    'nama_item' => $item->pelayanan->nama_pelayanan ?? '-',
                    'qty' => $item->jumlah_pelayanan,
                    'harga' => $harga,
                    'subtotal' => $harga,
                ]);
                $totalTagihan += $harga;
            }

            // --- Treatment ---
            foreach ($this->treatment as $item) {
                $subtotaltreatment = (int) ($item->subtotal ?? 0);
                RiwayatTransaksiKlinik::create([
                    'transaksi_klinik_id' => $transaksi->id,
                    'jenis_item' => 'treatment',
                    'nama_item' => $item->treatment->nama_treatment ?? '-',
                    'qty' => $item->jumlah_treatment,
                    'harga' => $item->treatment->harga_bersih,
                    'subtotal' => $item->subtotal,
                ]);
                $totalTagihan += $subtotaltreatment;
            }

            // --- Produk ---
            foreach ($this->produk as $item) {
                $subtotalproduk = (int) ($item->subtotal ?? 0);
                RiwayatTransaksiKlinik::create([
                    'transaksi_klinik_id' => $transaksi->id,
                    'jenis_item' => 'produk',
                    'nama_item' => $item->produk->nama_dagang ?? '-',
                    'qty' => $item->jumlah_produk,
                    'harga' => $item->produk->harga_bersih,
                    'subtotal' => $subtotalproduk,
                ]);
                $totalTagihan += $subtotalproduk;
            }

            // --- Produk Tambahan ---
            $adaProdukTambahan = false;
            if($this->showTambahanItem === true){
                foreach ($this->produktambahan ?? [] as $item) {
                    // SKIP JIKA TIDAK ADA PRODUK / DIBATALKAN
                    if (
                        !isset($item['produk_id']) ||
                        ($item['subtotal'] ?? 0) <= 0
                    ) {
                        continue;
                    }
                    $adaProdukTambahan = true;
                    $produkDitambah = $this->produksearch->firstWhere('id', $item['produk_id']);
                    $subtotalProdukDiTambah = (int) $item['subtotal'];
                    RiwayatTransaksiKlinik::create([
                        'transaksi_klinik_id' => $transaksi->id,
                        'jenis_item' => 'produk_tambahan',
                        'nama_item' => $produkDitambah?->nama_dagang ?? '-',
                        'qty' => $item['jumlah_produk'],
                        'harga' => $item['harga_satuan'],
                        'diskon' => $item['diskon'] ?? 0,
                        'potongan' => $item['potongan_harga'] ?? 0,
                        'subtotal' => $subtotalProdukDiTambah,
                    ]);
                    $totalTagihan += $subtotalProdukDiTambah;
                }
            }

            // --- Barang Tambahan ---
            if($this->showTambahanBarang === true){
                foreach ($this->barangtambahan ?? [] as $item) {
                    // SKIP JIKA TIDAK ADA BARANG / DIBATALKAN
                    if (
                        !isset($item['barang_id']) ||
                        ($item['subtotal'] ?? 0) <= 0
                    ) {
                        continue;
                    }
                    $barangDitambah = $this->barangsearch->firstWhere('id', $item['barang_id']);
                    $subtotalBarangDiTambah = (int) $item['subtotal'];
                    RiwayatTransaksiKlinik::create([
                        'transaksi_klinik_id' => $transaksi->id,
                        'jenis_item' => 'barang_tambahan',
                        'nama_item' => $barangDitambah?->nama ?? '-',
                        'qty' => $item['jumlah_produk'],
                        'harga' => $item['harga_satuan'],
                        'diskon' => $item['diskon'] ?? 0,
                        'potongan' => $item['potongan_harga'] ?? 0,
                        'subtotal' => $subtotalBarangDiTambah,
                    ]);
                    $totalTagihan += $subtotalBarangDiTambah;
                }
            }

            // --- Surat Keterangan ---
            if($this->showSurat === true){
                if (!$this->pasienTerdaftar->suratKeterangan()->exists()) {
                    // Generate nomor surat & create baru
                    $lastNoSurat = SuratKeterangan::max('no_surat');
                    $increment   = $lastNoSurat ? ((int) explode('/', $lastNoSurat)[0]) + 1 : 1;
                    $nomor       = str_pad($increment, 3, '0', STR_PAD_LEFT);
                    $tanggal     = \Carbon\Carbon::parse($this->pasienTerdaftar->tanggal_kunjungan);
                    $bulan       = $this->getRomanMonth($tanggal->month);
                    $tahun       = $tanggal->year;
                    $noSurat     = $nomor . '/KL-DRL/' . $bulan . '/' . $tahun;
    
                    $mulaiBerlaku   = $this->suratKeterangan->mulai_berlaku
                        ?? $tanggal->copy()->toDateString();
    
                    $selesaiBerlaku = $this->suratKeterangan->selesai_berlaku
                        ?? $tanggal->copy()->addDays((int) $this->masa_berlaku_surat)->toDateString();
    
                    $sakit = $this->sakit ?? null;
                    $perihal_alasan = $this->perihal_alasan ?? null;
    
                    $suratKeterangan = SuratKeterangan::create([
                        'pasien_terdaftar_id' => $this->pasienTerdaftar->id,
                        'no_surat'            => $noSurat,
                        'mulai_berlaku'       => $mulaiBerlaku,
                        'selesai_berlaku'     => $selesaiBerlaku,
                        'tipe_ttd'            => $this->tipe_ttd,
                        'harga_surat'         => $this->harga_surat,
                        'jenis_surat'         => $this->jenis_surat,
                        'sakit'               => $sakit,
                        'perihal_alasan'      => $perihal_alasan,
                    ]);
                } else {
                    // Ambil surat yang sudah ada
                    $suratKeterangan = $this->pasienTerdaftar->suratKeterangan()->first();
                }
    
                // Create riwayat transaksi (berlaku untuk surat baru maupun yang sudah ada)
                if ($suratKeterangan) {
                    RiwayatTransaksiKlinik::create([
                        'transaksi_klinik_id' => $transaksi->id,
                        'jenis_item'          => 'surat_keterangan',
                        'nama_item'           => $suratKeterangan->jenis_surat === 'sakit' ? 'Surat Keterangan Sakit' : 'Surat Keterangan Sehat',
                        'qty'                 => 1,
                        'harga'               => $suratKeterangan->harga_surat,
                        'diskon'              => 0,
                        'potongan'            => 0,
                        'subtotal'            => $suratKeterangan->harga_surat,
                    ]);
                    $totalTagihan += $suratKeterangan->harga_surat;
                }
            }

            // --- Bundling ---
            foreach ($this->bundling as $item) {
                $subtotalbundling = (int) ($item->subtotal ?? 0);
                RiwayatTransaksiKlinik::create([
                    'transaksi_klinik_id' => $transaksi->id,
                    'jenis_item' => 'bundling',
                    'nama_item' => $item->bundling->nama ?? '-',
                    'qty' => $item->jumlah_bundling,
                    'harga' => $item->bundling->harga_bersih,
                    'subtotal' => $subtotalbundling,
                ]);
                $totalTagihan += $subtotalbundling;
            }

            foreach ($this->selectedObat as $id) {
                $item = ObatNonRacikanFinal::with('produk')->find($id);
                if (!$item) continue;

                $subtotalnonracik = (int) ($item->total_obat ?? 0);

                RiwayatTransaksiKlinik::create([
                    'transaksi_klinik_id' => $transaksi->id,
                    'jenis_item' => 'obat_non_racik',
                    'nama_item' => $item->produk->nama_dagang ?? '-',
                    'qty' => $item->jumlah_obat,
                    'harga' => $item->harga_obat,
                    'subtotal' => $subtotalnonracik,
                ]);

                $totalTagihan += $subtotalnonracik;
            }

            $obatFinalSudahDihitung = []; // tracking agar tidak double count
            foreach ($this->selectedRacikan as $id) {
                $item = ObatRacikanFinal::with('bahanRacikanFinals.produk', 'obatFinal')->find($id);
                if (!$item) continue;

                $subtotalracik = (int) ($item->total_racikan ?? 0);

                RiwayatTransaksiKlinik::create([
                    'transaksi_klinik_id' => $transaksi->id,
                    'jenis_item'          => 'obat_racik',
                    'nama_item'           => $item->nama_racikan ?? '-',
                    'qty'                 => $item->jumlah_racikan,
                    'harga'               => $subtotalracik,
                    'subtotal'            => $subtotalracik,
                ]);

                $totalTagihan += $subtotalracik;

                // Embalase & tuslah hanya dihitung per ObatFinal
                $obatFinalId = $item->obatFinal?->id;
                if ($obatFinalId && !in_array($obatFinalId, $obatFinalSudahDihitung)) {
                    $totalTagihan += (int) ($item->obatFinal->embalase ?? 0);
                    $totalTagihan += (int) ($item->obatFinal->tuslah ?? 0);
                    $obatFinalSudahDihitung[] = $obatFinalId; // ✅ tandai sudah dihitung
                }
            }

            $diskonNominal = 0;

            // Diskon persen
            if ($this->diskon > 0) {
                $diskonNominal = ($totalTagihan * $this->diskon) / 100;
            }

            // Total setelah diskon
            $totalSetelahDiskon = $totalTagihan - $diskonNominal;

            // Potongan nominal
            $totalAkhir = $totalSetelahDiskon - ($this->potongan ?? 0);

            // Proteksi agar tidak minus
            if ($totalAkhir < 0) {
                $totalAkhir = 0;
            }

            // ✅ 3. Update total tagihan transaksi
            $transaksi->update([
                'total_tagihan' => $totalTagihan,
                'total_tagihan_bersih' => $totalAkhir,
                'diskon' => $this->diskon,
                'potongan' => $this->potongan,
                'status' => 'lunas',
            ]);

            // ✅ 4. Update status pasien + kurangi stok
            $adaProdukDariBundling = ProdukBundlingUsage::where('rekam_medis_id', $this->rekammedis_id)
                ->where('jumlah_dipakai', '>', 0)
                ->exists();
            // KALAU TIDAK SKIP APOTEKER MAKA STATUSNYA HARUS MENJADI LUNAS AGAR MUNCUL DIBAGIAN APOTEKER UNTUK TEBUS OBAT.
            // $statusTerdaftar = ($this->produk->isNotEmpty() || $adaProdukTambahan || $adaProdukDariBundling || $adaObat) ? 'lunas' : 'selesai';
            $statusTerdaftar = ($this->produk->isNotEmpty() || $adaProdukTambahan || $adaProdukDariBundling || $adaObat) ? 'selesai' : 'selesai';
            PasienTerdaftar::findOrFail($this->pasien_terdaftar_id)->update(['status_terdaftar' => $statusTerdaftar]);
            $this->kurangiStokProduk($transaksi->no_transaksi);
            // $this->kurangiStokBahanBaku();
            $this->invoice($transaksi->id);

            DB::commit();
            if ($kirimsatusehat) {
                $this->dispatch('toast', [
                    'type' => 'success',
                    'message' => 'Transaksi berhasil disimpan Dan Kirim Satu Sehat'
                ]);
            } else {
                $this->dispatch('toast', [
                    'type' => 'success',
                    'message' => 'Transaksi berhasil disimpan'
                ]);
            }

            $this->reset();
            return redirect()->route('transaksi.kasir');
        } catch (\Throwable $th) {
            DB::rollBack();
            $this->dispatch('toast', [
                'type' => 'error',
                'message' => 'Terjadi kesalahan: ' . $th->getMessage()
            ]);
        }
    }

    public function openPayment()
    {
        $this->diskon = 0;
        $this->potongan = 0;
        $this->showPaymentForm = true;
    }

    public function tambahItem()
    {
        $this->showTambahanItem = true;
    }
    public function tambahItemBarang()
    {
        $this->showTambahanBarang = true;
    }
    public function tambahSurat()
    {
        $this->showSurat = true;
    }

    public function getTotalKotorProperty()
    {
        $total = 0;

        // === Koleksi Eloquent (bukan array) ===
        foreach ([$this->pelayanan, $this->treatment, $this->produk, $this->bundling] as $collection) {
            foreach ($collection ?? [] as $item) {
                $total += (int) (
                    $item->subtotal
                    ?? $item->pelayanan->harga_bersih
                    ?? $item->treatment->harga_treatment
                    ?? $item->produk->harga_jual
                    ?? $item->bundling->harga_bundling
                    ?? 0
                );
            }
        }

        // === Produk Tambahan ===
        if ($this->showTambahanItem === true) {
            foreach ($this->produktambahan ?? [] as $item) {
                $total += (int) ($item['subtotal'] ?? 0);
            }
        }

        // === Barang Tambahan ===
        if ($this->showTambahanBarang === true) {
            foreach ($this->barangtambahan ?? [] as $item) {
                $total += (int) ($item['subtotal'] ?? 0);
            }
        }

        // === Surat Keterangan ===
        if ($this->showSurat === true) {
            $total += (int) ($this->harga_surat ?? 0);
        }

        foreach ($this->obatapoteker ?? [] as $obat) {
            $total +=
                ($obat->obatNonRacikanFinals?->whereIn('id', $this->selectedObat ?? [])->sum('total_obat') ?? 0) +
                ($obat->obatRacikanFinals?->whereIn('id', $this->selectedRacikan ?? [])->sum('total_racikan') ?? 0);

            $adaRacikan = $obat->obatRacikanFinals
                ?->whereIn('id', $this->selectedRacikan ?? [])
                ->isNotEmpty();

            if ($adaRacikan) {
                $total += ($obat->tuslah ?? 0) + ($obat->embalase ?? 0);
            }
        }

        return $total;
    }

    public function getTotalBayarProperty()
    {
        $total = $this->totalKotor;

        // diskon persen
        if ($this->diskon > 0) {
            $total -= ($total * $this->diskon / 100);
        }

        // potongan rupiah
        if ($this->potongan > 0) {
            $total -= (int) $this->potongan;
        }

        return max(0, (int) $total);
    }

    protected function kurangiStokProduk(string $notransaksi = null)
    {
        // --- Pengurangan Stok Produk Dari Pembelian Produk ---
        foreach ($this->produk as $item) {
            if ($item->produk) {
                $produk = $item->produk; // relasi ke ProdukDanObat
                $jumlah = $item->jumlah_produk ?? 0;
                $this->kurangiStokDanCatatMutasi(
                    $produk,
                    $jumlah,
                    $notransaksi,
                    'Transaksi Klinik'
                );
            }
        }

        // --- Pengurangan Stok Produk Dari Produk Tambahan ---
        if ($this->showTambahanItem === true) {
            foreach ($this->produktambahan ?? [] as $item) {
                // skip jika tidak item tambahan / dibatalkan
                if (!isset($item['produk_id']) || ($item['jumlah_produk'] ?? 0) <= 0) {
                    continue;
                }

                $produk = ProdukDanObat::lockForUpdate()->find($item['produk_id']);
                if (! $produk) continue;

                $jumlah = (int) $item['jumlah_produk'];

                $this->kurangiStokDanCatatMutasi(
                    $produk,
                    $jumlah,
                    $notransaksi,
                    'Transaksi Klinik'
                );
            }
        }

        // --- Pengurangan Stok Barang Dari Barang Tambahan ---
        if ($this->showTambahanBarang === true) {
            foreach ($this->barangtambahan ?? [] as $item) {
                // skip jika tidak item tambahan / dibatalkan
                if (!isset($item['barang_id']) || ($item['jumlah_produk'] ?? 0) <= 0) {
                    continue;
                }

                $barang = Barang::lockForUpdate()->find($item['barang_id']);
                if (! $barang) continue;

                $jumlah = (int) $item['jumlah_produk'];

                $this->kurangiStokDanCatatMutasiBarang(
                    $barang,
                    $jumlah,
                    $notransaksi,
                    'Transaksi Klinik'
                );
            }
        }

        // --- Pengurangan Stok Produk Dari Obat Non Racik ---
        foreach ($this->selectedObat as $obatId) {
            $nonracik = ObatNonRacikanFinal::with('produk')->find($obatId);
            if (! $nonracik) continue;

            $produk = $nonracik->produk;
            $jumlah = (int) ($nonracik->jumlah_obat ?? 0);

            $this->kurangiStokDanCatatMutasi(
                $produk,
                $jumlah,
                $notransaksi,
                'Transaksi Klinik'
            );
        }

        // --- Pengurangan Stok Produk Dari Obat Racikan ---
        foreach ($this->selectedRacikan as $racikId) {
            // Ambil racikan beserta bahan-bahan yang digunakan
            $racik = ObatRacikanFinal::with('bahanRacikanFinals.produk')->find($racikId);
            if (! $racik) continue;

            foreach ($racik->bahanRacikanFinals as $bahan) {
                $produk = ProdukDanObat::lockForUpdate()->find($bahan->produk_id);
                if (! $produk) continue;

                $jumlah = (int) ($bahan->jumlah_obat ?? 0);
                $this->kurangiStokDanCatatMutasi(
                    $produk,
                    $jumlah,
                    $notransaksi,
                    'Transaksi Klinik'
                );
            }
        }

        // --- Pengurangan Stok Produk Dari Produk Bundling ---
        foreach ($this->bundling as $rencanaBundling) {
            $rencana = RencananaBundlingRM::with('bundling.produkObatBundlings.produk')->find($rencanaBundling->id);
            if (! $rencana || ! $rencana->bundling) continue;

            foreach ($rencana->bundling->produkObatBundlings as $item) {
                $produk = ProdukDanObat::lockForUpdate()->find($item->produk_id);
                if (! $produk) continue;

                $jumlah = (int) ($item->jumlah ?? 0); // ← ini sudah benar
                $this->kurangiStokDanCatatMutasi(
                    $produk,
                    $jumlah,
                    $notransaksi,
                    'Transaksi Klinik'
                );
            }
        }
    }

    protected function kurangiStokDanCatatMutasi($produk, int $jumlah, ?string $noTransaksi = null, string $keterangan = null)
    {
        if (! $produk || $jumlah <= 0) return;

        $stokSebelum = $produk->stok;
        $stokBaru = max($stokSebelum - $jumlah, 0);

        $produk->update([
            'stok' => $stokBaru,
        ]);

        $produk->mutasiproduk()->create([
            'tipe' => 'keluar',
            'jumlah' => $jumlah,
            'diajukan_oleh' => Auth::user()->biodata?->nama_lengkap ?? Auth::user()->name,
            'catatan' => trim(($keterangan ?? 'Transaksi') . 
                        ($noTransaksi ? ' - No: ' . $noTransaksi : '')),
        ]);
    }

    protected function kurangiStokDanCatatMutasiBarang($barang, int $jumlah, ?string $noTransaksi = null, string $keterangan = null)
    {
        if (! $barang || $jumlah <= 0) return;

        $stokSebelum = $barang->stok;
        $stokBaru = max($stokSebelum - $jumlah, 0);

        $barang->update([
            'stok' => $stokBaru,
        ]);

        $barang->mutasi()->create([
            'tipe' => 'keluar',
            'jumlah' => $jumlah,
            'diajukan_oleh' => Auth::user()->biodata?->nama_lengkap ?? Auth::user()->name,
            'catatan' => trim(($keterangan ?? 'Transaksi') . 
                        ($noTransaksi ? ' - No: ' . $noTransaksi : '')),
        ]);
    }


    // protected function kurangiStokBahanBaku()
    // {
    //     DB::transaction(function () {
    //         foreach ($this->treatment as $item) {
    //             $jumlahTreatment = $item->jumlah_treatment ?? 1;
    //             // ambil semua bahan baku dari treatment
    //             $treatmentBahans = $item->treatment
    //                 ->treatmentbahan()
    //                 ->with('bahanbaku')
    //                 ->get();
    //             foreach ($treatmentBahans as $tb) {
    //                 $bahan = $tb->bahanbaku;
    //                 if (! $bahan) {
    //                     continue;
    //                 }
    //                 // total bahan baku yang dipakai
    //                 $jumlahKeluar = ($tb->jumlah ?? 1) * $jumlahTreatment;
    //                 // hitung stok baru (aman)
    //                 $stokAwal = $bahan->stok;
    //                 $stokAkhir = max($stokAwal - $jumlahKeluar, 0);
    //                 // update stok bahan baku
    //                 $bahan->update([
    //                     'stok' => $stokAkhir,
    //                 ]);
    //                 // catat mutasi keluar
    //                 $bahan->mutasibahan()->create([
    //                     'tipe'          => 'keluar',
    //                     'jumlah'        => $jumlahKeluar,
    //                     'diajukan_oleh' => Auth::user()->biodata?->nama_lengkap ?? 'System',
    //                     'catatan'       => 'Pemakaian bahan baku dari treatment',
    //                 ]);
    //             }
    //         }

    //         foreach ($this->bundling as $rb) {
    //             $jumlahBundling = $rb->jumlah_bundling ?? 1;
    //             $treatmentBundlings = $rb->bundling
    //                 ->treatmentBundlings()
    //                 ->with('treatment.treatmentbahan.bahanbaku')
    //                 ->get();
    //             foreach ($treatmentBundlings as $tb) {
    //                 $jumlahTreatmentDalamBundling = $tb->jumlah ?? 1;
    //                 foreach ($tb->treatment->treatmentbahan as $treatmentBahan) {
    //                     $bahan = $treatmentBahan->bahanbaku;
    //                     if (! $bahan) continue;
    //                     $jumlahKeluar =
    //                         ($treatmentBahan->jumlah ?? 1)
    //                         * $jumlahTreatmentDalamBundling
    //                         * $jumlahBundling;
    //                     if ($bahan->stok < $jumlahKeluar) {
    //                         throw new \Exception("Stok {$bahan->nama} tidak mencukupi");
    //                     }
    //                     $bahan->decrement('stok', $jumlahKeluar);
    //                     $bahan->mutasibahan()->create([
    //                         'tipe'          => 'keluar',
    //                         'jumlah'        => $jumlahKeluar,
    //                         'diajukan_oleh' => Auth::user()->biodata?->nama_lengkap ?? 'System',
    //                         'catatan'       => 'Pemakaian bahan baku dari bundling',
    //                     ]);
    //                 }
    //             }
    //         }
    //     });
    // }

    // ===== DINAMIS PRODUK/OBAT TAMBAHAN ===== //
    private function emptyRowWithUuid($uuid)
    {
        return [
            'produk_id' => null,
            'jumlah_produk' => 1,
            'harga_satuan' => 0,
            'potongan_harga' => 0,
            'diskon' => 0,
            // 'harga_asli' => 0,
            'subtotal' => 0,
            'uuid' => $uuid,
        ];
    }

    public function addRow()
    {
        $uuid = (string) Str::uuid();
        $this->produktambahan[$uuid] = $this->emptyRowWithUuid($uuid);
    }

    public function removeRow($uuid)
    {
        unset($this->produktambahan[$uuid]);
    }
    // ===== DINAMIS PRODUK/OBAT TAMBAHAN ===== //

    // ===== DINAMIS BARANG TAMBAHAN ===== //
    private function emptyRowBarangWithUuid($uuidBarang)
    {
        return [
            'barang_id' => null,
            'jumlah_produk' => 1,
            'harga_satuan' => 0,
            'potongan_harga' => 0,
            'diskon' => 0,
            'subtotal' => 0,
            'uuid' => $uuidBarang,
        ];
    }

    public function addRowBarang()
    {
        $uuidBarang = (string) Str::uuid();
        $this->barangtambahan[$uuidBarang] = $this->emptyRowBarangWithUuid($uuidBarang);
    }

    public function removeRowBarang($uuidBarang)
    {
        unset($this->barangtambahan[$uuidBarang]);
    }
    // ===== DINAMIS BARANG TAMBAHAN ===== //

    protected function invoice(int $transaksiId)
    {
        try {
            /* ================= DATA ================= */
            $data_transaksi = TransaksiKlinik::with([
                'rekammedis.pasienTerdaftar.pasien',
                'rekammedis.pasienTerdaftar.suratKeterangan',
                'rekammedis.pasienTerdaftar.poliklinik',
                'rekammedis.rencanaLayananRM.pelayanan',
                'rekammedis.rencanaTreatmentRM.treatment',
                'rekammedis.rencanaProdukRM.produk',
                'rekammedis.rencanaBundlingRM.bundling',
                'rekammedis.rencanaBundlingRM.bundling.treatmentBundlingRM',
                'rekammedis.rencanaBundlingRM.bundling.treatmentBundlingRM.treatment',
                'rekammedis.rencanaBundlingRM.bundling.pelayananBundlingRM',
                'rekammedis.rencanaBundlingRM.bundling.pelayananBundlingRM.pelayanan',
                'rekammedis.rencanaBundlingRM.bundling.produkObatBundlingRM',
                'rekammedis.rencanaBundlingRM.bundling.produkObatBundlingRM.produk',
                'riwayatTransaksi' => function ($query) {
                    $query->whereIn('jenis_item', ['produk_tambahan', 'barang_tambahan', 'surat_keterangan']);
                },
            ])->findOrFail($transaksiId);

            $rm     = $data_transaksi->rekammedis;
            $pasien = $rm?->pasienTerdaftar?->pasien;
            $poli   = $rm?->pasienTerdaftar?->poliklinik;

            $layanans   = $rm?->rencanaLayananRM ?? collect();
            $treatments = $rm?->rencanaTreatmentRM ?? collect();
            $produks    = $rm?->rencanaProdukRM ?? collect();
            $bundlings    = $rm?->rencanaBundlingRM ?? collect();
            $itemTambahan = $data_transaksi->relationLoaded('riwayatTransaksi')
            ? $data_transaksi->getRelation('riwayatTransaksi')
            : collect();
            // dd($produks);

            /* ================= PRINTER ================= */
            $LINE_WIDTH = 32;

            $connector = new WindowsPrintConnector("b21");
            $profile   = CapabilityProfile::load("simple");
            $printer   = new Printer($connector, $profile);

            /* ================= HELPERS ================= */
            $line = function () use ($printer, $LINE_WIDTH) {
                $printer->text(str_repeat('-', $LINE_WIDTH) . "\n");
            };

            $printLR = function ($left, $right = '') use ($printer, $LINE_WIDTH) {
                $left  = substr($left, 0, $LINE_WIDTH);
                $right = substr((string) $right, 0, $LINE_WIDTH);

                $space = $LINE_WIDTH - strlen($left) - strlen($right);
                $printer->text($left . str_repeat(' ', max(0, $space)) . $right . "\n");
            };

            $printItem = function ($nama, $harga, $qty, $diskon, $potongan, $subtotal)
                use ($printLR, $line) {

                $printLR($nama, " {$qty}x " . number_format($harga));

                if ($diskon > 0) {
                    $printLR("Disc", "{$diskon}%");
                }

                if ($potongan > 0) {
                    $printLR("Pot", number_format($potongan));
                }

                $printLR('', "= " . number_format($subtotal));
                // $line();
            };
            $printBundling = function ($item) use ($printer, $printLR, $line) {

                $bundling = $item->bundling;

                $nama     = $bundling->nama ?? 'Bundling';
                $harga    = $bundling->harga ?? 0;
                $qty      = $item->jumlah_bundling ?? 1;
                $diskon   = $item->diskon ?? 0;
                $potongan = $item->potongan ?? 0;
                $subtotal = $item->subtotal ?? 0;

                // Header bundling
                $printLR($nama, "{$qty}x " . number_format($harga));

                // Isi bundling (indent)
                foreach ($bundling->treatmentBundlingRM ?? [] as $t) {
                    $printer->text("  - " . ($t->treatment->nama_treatment ?? '') . " " . $t->jumlah_awal . "x" . "\n");
                }

                foreach ($bundling->pelayananBundlingRM ?? [] as $l) {
                    $printer->text("  - " . ($l->pelayanan->nama_pelayanan ?? '') . " " . $l->jumlah_awal . "x" . "\n");
                }

                foreach ($bundling->produkObatBundlingRM ?? [] as $p) {
                    $printer->text("  - " . ($p->produk->nama_dagang ?? '') . " " . $p->jumlah_awal . "x" . "\n");
                }

                if ($diskon > 0) {
                    $printLR("Disc", "{$diskon}%");
                }

                if ($potongan > 0) {
                    $printLR("Pot", number_format($potongan));
                }

                $printLR('', "= " . number_format($subtotal));
                // $line();

                return $subtotal;
            };

            /* ================= HEADER ================= */
            $printer->setJustification(Printer::JUSTIFY_CENTER);
            $printer->setTextSize(2, 1);
            $printer->text("KLINIK DOKTER L\n");
            $printer->setTextSize(1, 1);
            $printer->text("Jl. Gatot Subroto No.88\n");
            $printer->text("Banjarmasin\n");
            $line();

            /* ================= INFO ================= */
            $printer->setJustification(Printer::JUSTIFY_LEFT);
            $printer->text("No Invoice : {$data_transaksi->no_transaksi}\n");
            $printer->text(
                "Tanggal    : " .
                Carbon::parse($data_transaksi->tanggal_transaksi)
                    ->timezone('Asia/Makassar')
                    ->format('d/m/Y H:i') . " WITA\n"
            );
            $printer->text("Pasien     : " . ($pasien->nama ?? '-') . "\n");
            $printer->text("Poliklinik : " . ($poli->nama_poli ?? '-') . "\n");
            $line();

            /* ================= ITEMS ================= */
            $printer->text("ITEM PEMBELIAN\n");
            $line();

            $grandTotal = 0;

            /* ===== TREATMENT ===== */
            if ($treatments->isNotEmpty()) {
                $printer->text("TREATMENT\n");
                $line();

                foreach ($treatments as $item) {
                    $subtotal = $item->subtotal ?? 0;
                    $grandTotal += $subtotal;

                    $printItem(
                        $item->treatment->nama_treatment ?? 'Treatment',
                        $item->treatment->harga_treatment ?? 0,
                        $item->jumlah_treatment ?? 1,
                        $item->diskon ?? 0,
                        $item->potongan ?? 0,
                        $subtotal
                    );
                }
            }

            /* ===== LAYANAN ===== */
            if ($layanans->isNotEmpty()) {
                $line();
                $printer->text("LAYANAN\n");
                $line();

                foreach ($layanans as $item) {
                    $harga    = $item->pelayanan->harga_bersih ?? 0;
                    $qty      = $item->jumlah_pelayanan ?? 1;
                    $diskon   = $item->diskon ?? 0;
                    $potongan = $item->potongan ?? 0;

                    $subtotal = $harga * $qty;
                    $subtotal -= $subtotal * $diskon / 100;
                    $subtotal -= $potongan;
                    $subtotal = max(0, $subtotal);

                    $grandTotal += $subtotal;

                    $printItem(
                        $item->pelayanan->nama_pelayanan ?? 'Layanan',
                        $harga,
                        $qty,
                        $diskon,
                        $potongan,
                        $subtotal
                    );
                }
            }

            /* ===== PRODUK ===== */
            if ($produks->isNotEmpty()) {
                $line();
                $printer->text("PRODUK\n");
                $line();

                foreach ($produks as $item) {
                    $subtotal = $item->subtotal ?? 0;
                    $grandTotal += $subtotal;

                    $printItem(
                        $item->produk->nama_dagang ?? 'Produk',
                        $item->produk->harga_dasar ?? 0,
                        $item->jumlah_produk ?? 1,
                        $item->diskon ?? 0,
                        $item->potongan ?? 0,
                        $subtotal
                    );
                }
            }

            /* ===== ITEM TAMBAHAN (Produk/Barang Tambahan & Surat Keterangan) ===== */
            if ($itemTambahan->isNotEmpty()) {
                foreach ($itemTambahan as $item) {
                    $subtotal = $item->subtotal ?? 0;
                    $grandTotal += $subtotal;

                    $printItem(
                        $item->nama_item,
                        $item->harga,
                        $item->qty,
                        $item->diskon ?? 0,
                        $item->potongan ?? 0,
                        $subtotal
                    );
                }
            }

            /* ===== BUNDLING ===== */
            if ($bundlings->isNotEmpty()) {
                $line();
                $printer->text("BUNDLING\n");
                $line();

                foreach ($bundlings as $item) {
                    $grandTotal += $printBundling($item);
                }
            }
            $line();
            /* ================= TOTAL ================= */
            $grandTotalBersih = $grandTotal;
            if ($data_transaksi->diskon > 0) {
            $grandTotalBersih -= ($grandTotalBersih * $data_transaksi->diskon / 100);
            }

            // potongan rupiah
            if ($data_transaksi->potongan > 0) {
                $grandTotalBersih -= (int) $data_transaksi->potongan;
            }
            $printer->setEmphasis(true);
            $printLR("SUBTOTAL", "Rp " . number_format($grandTotal));
            $printLR("Disc", number_format($data_transaksi->diskon) . " %");
            $printLR("Pot", "Rp " . number_format($data_transaksi->potongan));
            $printLR("TOTAL", "Rp " . number_format($grandTotalBersih));
            $printLR(" ", " " .$data_transaksi->metode_pembayaran);
            $printer->setEmphasis(false);

            /* ================= FOOTER ================= */
            $line();
            $printer->setJustification(Printer::JUSTIFY_CENTER);
            $printer->text("Terima kasih\n");
            $printer->text("Semoga Lekas Sembuh\n\n");

            $printer->cut();
            $printer->close();

        } catch (\Throwable $e) {
            $this->dispatch('toast', [
                'type' => 'error',
                'message' => $e->getMessage(),
            ]);
        }
    }

    private function getRomanMonth(int $month): string
    {
        return match($month) {
            1  => 'I',
            2  => 'II',
            3  => 'III',
            4  => 'IV',
            5  => 'V',
            6  => 'VI',
            7  => 'VII',
            8  => 'VIII',
            9  => 'IX',
            10 => 'X',
            11 => 'XI',
            12 => 'XII',
        };
    }
}
