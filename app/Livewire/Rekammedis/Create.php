<?php

namespace App\Livewire\Rekammedis;

use App\Models\BahanRacikanFinal;
use App\Models\Bundling;
use App\Models\DataEstetikaRM;
use App\Models\DataKesehatan;
use App\Models\DataKesehatanRM;
use App\Models\DiagnosaRM;
use App\Models\Icd;
use App\Models\IcdRM;
use App\Models\KajianAwal;
use App\Models\KfaObat;
use App\Models\Kolestrol;
use App\Models\KolestrolRM;
use App\Models\ObatFinal;
use App\Models\ObatNonRacikanRM;
use App\Models\ObatRacikanRM;
use App\Models\PasienTerdaftar;
use App\Models\Pelayanan;
use App\Models\PelayananBundlingRM;
use App\Models\PelayananBundlingUsage;
use App\Models\PemeriksaanFisik;
use App\Models\PemeriksaanFisikRM;
use App\Models\PemeriksaanKulitRM;
use App\Models\ProdukBundlingUsage;
use App\Models\ProdukDanObat;
use App\Models\ProdukObatBundlingRM;
use App\Models\RekamMedis;
use App\Models\RencanaLayananRM;
use App\Models\RencananaBundlingRM;
use App\Models\RencanaProdukRM;
use App\Models\RencanaTreatmentRM;
use App\Models\TandaVital;
use App\Models\TandaVitalRM;
use App\Models\Treatment;
use App\Models\TreatmentBundlingRM;
use App\Models\TreatmentBundlingUsage;
use App\Services\PutInProgressEncounter;
use App\Services\StoreAlergiObat;
use App\Services\StoreCondition;
use App\Services\StoreIntruksiObatNonRacik;
use App\Services\StoreIntruksiObatRacik;
use App\Services\StoreKeluhanUtama;
use App\Services\StoreKonselingProcedure;
use App\Services\StoreKonselingService;
use App\Services\StoreObatDikonsumsi;
use App\Services\StoreObatNonRacik;
use App\Services\StoreObatRacik;
use App\Services\StorePemeriksaanFisik;
use App\Services\StoreRiwayatPenyakit;
use App\Services\StoreTingkatKesadaran;
use App\Services\StoreVitalSign;
use App\View\Components\rekammedis\rencanalayanan;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\Volt\Compilers\Mount;
use RuntimeException;

class Create extends Component
{    
    // DATA YANG AKAN DI STORE PADA RekamMedis::model //
    public $rekammedis;
    public $nama_dokter;
    public $keluhan_utama;
    public $tingkat_kesadaran;

    public ?int $pasien_terdaftar_id = null;
    public ?PasienTerdaftar $pasienTerdaftar = null;
    public $kajian;

    public $encounter_id;
    
    // berisikan data bundling beserta isinya yang pernah dibeli oleh pasien
    public $bundlingPasien = [
        'treatments' => [],
        'pelayanans' => [],
        'produks' => [],
    ];

    // berisikan data yang akan menampung penggunaan layanan tersisa
    public $layananTerpilih = []; 

    public ?int $pasien_id = null;
    
    // berisikan data yang akan dimunculkan pada select layanan/tindakan
    public $layanan;
    public $bundling;
    public $treatment;
    public $skincare;

    // FORM DATA YANG PILIH //
    public array $selected_forms_subjective = [];
    public array $selected_forms_objective = [];
    public array $selected_forms_assessment = [];
    public array $selected_forms_plan = [];

    //SUBJECTIVE
        public $data_kesehatan = [
            'status_perokok' => null,
            'riwayat_penyakit' => null,
            'riwayat_alergi_obat' => null,
            'obat_sedang_dikonsumsi' => null,
            'riwayat_alergi_lainnya' => null,
        ];

        public $data_estetika = [
            'problem_dihadapi' => [],
            'lama_problem' => null,
            'tindakan_sebelumnya' => [],
            'penyakit_dialami' => null,
            'alergi_kosmetik' => null,
            'sedang_hamil' => null,
            'usia_kehamilan' => null,
            'metode_kb' => null,
            'pengobatan_saat_ini' => null,
            'produk_kosmetik' => null,
        ];
    //SUBJECTIVE
    
    //OBJECTIVE
        public $pemeriksaan_fisik = [
            'tinggi_badan' => null,
            'berat_badan' => null,
            'imt' => null,
        ];
        public $pemeriksaan_estetika = [
            'warna_kulit' => null,
            'ketebalan_kulit' => null,
            'kadar_minyak' => null,
            'kerapuhan_kulit' => null,
            'kekencangan_kulit' => null,
            'melasma' => null,
            'acne' => [],
            'lesions' => [],
        ];
        public $tanda_vital = [
            'suhu_tubuh' => null,
            'nadi' => null,
            'sistole' => null,
            'diastole' => null,
            'frekuensi_pernapasan' => null,
            'saturasi_oksigen' => null,
        ];
        public $kolestrol = [
            'kolestrol_hdl' => null,
            'kolestrol_ldl' => null,
            'trigliserida' => null,
            'kolestrol_total' => null,
        ];
    //OBJECTIVE

    //ASSESSMENT
        public $diagnosa;
        public $icd10 = [];
    //ASSESSMENT

    //PLAN
        public $rencana_layanan = [
            'pelayanan_id' => [],
            'jumlah_pelayanan' => [],
        ];

        public $rencana_estetika = [
            'treatments_id' => [],
            'jumlah_treatment' => [],
            'potongan' => [],
            'diskon' => [],
            'subtotal' => [],
        ];

        public $obat_estetika = [
            'produk_id' => [],
            'jumlah_produk' => [],
            'potongan' => [],
            'diskon' => [],
            'subtotal' => [],
        ];

        public $rencana_bundling = [
            'bundling_id' => [],
            'jumlah_bundling' => [],
            'potongan' => [],
            'diskon' => [],
            'subtotal' => [],
            'details' => [
                'treatments' => [],
                'pelayanans' => [],
                'produks' => [],
            ]
        ];

        public $layanandanbundling = [
            'layanan' => [],
            'treatment' => [],
            'bundling' => [],
            'skincare' => [],
        ];

        public $obat_non_racikan = [
            'nama_obat_non_racikan' => [],
            'jumlah_obat_non_racikan'=> [],
            'satuan_obat_non_racikan'=> [],
            'dosis_obat_non_racikan'=> [],
            'hari_obat_non_racikan'=> [],
            'aturan_pakai_obat_non_racikan'=> [],
        ];

        public $racikanItems = [
            [
                'nama_racikan' => '',
                'jumlah_racikan' => '',
                'satuan_racikan' => '',
                'dosis_obat_racikan' => '',
                'hari_obat_racikan' => '',
                'aturan_pakai_racikan' => '',
                'metode_racikan' => '',
                'bahan' => [
                    [
                        'nama_obat_racikan' => '',
                        'jumlah_obat_racikan' => '',
                        'satuan_obat_racikan' => '',
                    ]
                ],
            ],
        ];
    //PLAN

    public function tambahLayananBundling($id, $tipe, $nama, $sisa, $bundlingName, $group_bundling_lama)
    {
        // pastikan bundling sudah ada di array
        if (!isset($this->layananTerpilih[$bundlingName])) {
            $this->layananTerpilih[$bundlingName] = [];
        }

        // cari apakah item ini sudah dipilih sebelumnya
        $existingIndex = collect($this->layananTerpilih[$bundlingName])
            ->search(fn($item) => $item['id'] == $id && $item['tipe'] == $tipe);

        if ($existingIndex !== false) {
            // sudah ada → tambahkan jumlah dipakai (tapi tidak boleh melebihi sisa)
            $current = $this->layananTerpilih[$bundlingName][$existingIndex]['dipakai'];
            $new = min($current + 1, $sisa);

            $this->layananTerpilih[$bundlingName][$existingIndex]['dipakai'] = $new;
        } else {
            // belum ada → tambahkan baru dengan dipakai = 1
            $this->layananTerpilih[$bundlingName][] = [
                'id' => $id,
                'tipe' => $tipe,
                'nama' => $nama,
                'sisa' => $sisa,
                'dipakai' => 1,
                'group_bundling_lama' => $group_bundling_lama,
            ];
        }
    }

    public function hapusLayanan($bundlingName, $index)
    {
        if (isset($this->layananTerpilih[$bundlingName][$index])) {
            unset($this->layananTerpilih[$bundlingName][$index]);
        }

        // Re-index agar array tetap rapi (opsional tapi sering membantu)
        if (isset($this->layananTerpilih[$bundlingName])) {
            $this->layananTerpilih[$bundlingName] = array_values($this->layananTerpilih[$bundlingName]);
        }

        // Hapus grup jika kosong
        if (empty($this->layananTerpilih[$bundlingName])) {
            unset($this->layananTerpilih[$bundlingName]);
        }
    }

    public function tambahLayanan($bundlingName, $index)
    {
        $item = &$this->layananTerpilih[$bundlingName][$index];
        if ($item['dipakai'] < $item['sisa']) {
            $item['dipakai']++;
        }
    }

    public function kurangiLayanan($bundlingName, $index)
    {
        $item = &$this->layananTerpilih[$bundlingName][$index];
        if ($item['dipakai'] > 1) {
            $item['dipakai']--;
        }
    }

    /**
     * Sanitasi setiap kali properti layananTerpilih berubah (Livewire hook).
     * key contoh: layananTerpilih.Paket%20Whitening.0.dipakai
     */
    public function updatedLayananTerpilih($value, $key)
    {
        // Pastikan kita sedang update field dipakai
        if (Str::endsWith($key, '.dipakai')) {
            // parse key menjadi parts
            $parts = explode('.', $key); // ["layananTerpilih", "<bundlingName>", "<index>", "dipakai"]
            if (count($parts) >= 4) {
                $bundlingName = $parts[1];
                $index = (int) $parts[2];

                if (!isset($this->layananTerpilih[$bundlingName][$index])) return;

                // normalize angka
                $dipakai = (int) $this->layananTerpilih[$bundlingName][$index]['dipakai'];
                $sisa = (int) $this->layananTerpilih[$bundlingName][$index]['sisa'];

                if ($dipakai < 1) $dipakai = 1;
                if ($dipakai > $sisa) $dipakai = $sisa;

                $this->layananTerpilih[$bundlingName][$index]['dipakai'] = $dipakai;
            }
        }
    }

    protected function resetPlanErrors(): void
    {
        foreach (['layanan', 'estetika', 'obat-estetika', 'bundling', 'obat-non-racikan', 'racikan'] as $name) {
            $this->dispatch($name . '-error', adaError: false, keys: []);
        }
    }

    public function mount($pasien_terdaftar_id = null)
    {
        $this->nama_dokter = Auth::user()->dokter->nama_dokter ?? '-';
        $this->pasien_terdaftar_id = $pasien_terdaftar_id;
        if ($pasien_terdaftar_id) {
            $this->pasienTerdaftar = PasienTerdaftar::with('pasien')->find($pasien_terdaftar_id);
            $this->pasien_id = $this->pasienTerdaftar?->pasien_id;
        }

        $this->layanan = Pelayanan::all();
        $this->bundling = Bundling::with([
            'treatmentBundlings.treatment',
            'pelayananBundlings.pelayanan',
            'produkObatBundlings.produk',
        ])->get();
        $this->treatment = Treatment::all();
        $this->skincare = ProdukDanObat::all();

        $this->layanandanbundling['layanan'] = $this->layanan;
        $this->layanandanbundling['bundling'] = $this->bundling;
        $this->layanandanbundling['treatment'] = $this->treatment;
        $this->layanandanbundling['skincare'] = $this->skincare;

        if ($this->pasien_id) {
            // Ambil treatment bundling pasien
            $this->bundlingPasien['treatments'] = TreatmentBundlingRM::with('bundling', 'treatment')
                ->where('pasien_id', $this->pasien_id)
                ->get();

            // Ambil pelayanan bundling pasien
            $this->bundlingPasien['pelayanans'] = PelayananBundlingRM::with('bundling', 'pelayanan')
                ->where('pasien_id', $this->pasien_id)
                ->get();

            // Ambil produk/obat bundling pasien
            $this->bundlingPasien['produks'] = ProdukObatBundlingRM::with('bundling', 'produk',)
                ->where('pasien_id', $this->pasien_id)
                ->get();
        }

        if ($this->pasien_terdaftar_id) {
            $this->pasienTerdaftar = PasienTerdaftar::findOrFail($this->pasien_terdaftar_id);
            $this->kajian = KajianAwal::with('pemeriksaanFisik')
                ->where('pasien_terdaftar_id', $this->pasien_terdaftar_id)
                ->first();

            if ($this->kajian && $this->kajian->pemeriksaanFisik) {
                $this->pemeriksaan_fisik = [
                    'tinggi_badan' => $this->kajian->pemeriksaanFisik->tinggi_badan,
                    'berat_badan' => $this->kajian->pemeriksaanFisik->berat_badan,
                    'imt' => $this->kajian->pemeriksaanFisik->imt,
                ];
            }
            if ($this->kajian && $this->kajian->tandaVital) {
                $this->tanda_vital = [
                    'suhu_tubuh' => $this->kajian->tandaVital->suhu_tubuh,
                    'nadi' => $this->kajian->tandaVital->nadi,
                    'sistole' => $this->kajian->tandaVital->sistole,
                    'diastole' => $this->kajian->tandaVital->diastole,
                    'frekuensi_pernapasan' => $this->kajian->tandaVital->frekuensi_pernapasan,
                    'saturasi_oksigen' => $this->kajian->tandaVital->saturasi_oksigen,
                ];
            }
            if ($this->kajian && $this->kajian->kolestrol) {
                $this->kolestrol = [
                    'kolestrol_hdl' => $this->kajian->kolestrol->kolestrol_hdl,
                    'kolestrol_ldl' => $this->kajian->kolestrol->kolestrol_ldl,
                    'trigliserida' => $this->kajian->kolestrol->trigliserida,
                    'kolestrol_total' => $this->kajian->kolestrol->kolestrol_total,
                ];
            }
            if ($this->kajian && $this->kajian->dataKesehatan) {
                $this->data_kesehatan = [
                    'keluhan_utama' => $this->kajian->dataKesehatan->keluhan_utama,
                    'status_perokok' => $this->kajian->dataKesehatan->status_perokok,
                    'riwayat_penyakit' => json_decode($this->kajian->dataKesehatan->riwayat_penyakit ?? '[]', true),
                    'riwayat_alergi_obat' => json_decode($this->kajian->dataKesehatan->riwayat_alergi_obat ?? '[]', true),
                    'obat_sedang_dikonsumsi' => json_decode($this->kajian->dataKesehatan->obat_sedang_dikonsumsi ?? '[]', true),
                    'riwayat_alergi_lainnya' => json_decode($this->kajian->dataKesehatan->riwayat_alergi_lainnya ?? '[]', true),
                ];
            }
            if ($this->kajian && $this->kajian->dataEstetika) {
                $this->data_estetika = [
                    'problem_dihadapi' => json_decode($this->kajian->dataEstetika->problem_dihadapi ?? '[]', true),
                    'lama_problem' => $this->kajian->dataEstetika->lama_problem,
                    'tindakan_sebelumnya' => json_decode($this->kajian->dataEstetika->tindakan_sebelumnya ?? '[]', true),
                    'penyakit_dialami' => $this->kajian->dataEstetika->penyakit_dialami,
                    'alergi_kosmetik' => $this->kajian->dataEstetika->alergi_kosmetik,
                    'sedang_hamil' => $this->kajian->dataEstetika->sedang_hamil,
                    'usia_kehamilan' => $this->kajian->dataEstetika->usia_kehamilan,
                    'metode_kb' => json_decode($this->kajian->dataEstetika->metode_kb ?? '[]', true),
                    'pengobatan_saat_ini' => $this->kajian->dataEstetika->pengobatan_saat_ini,
                    'produk_kosmetik' => $this->kajian->dataEstetika->produk_kosmetik,
                ];
            }
        }
    }

    public function create()
    {
        $this->storeData(keepStatus: false);
    }

    public function createAndKeep()
    {
        $this->storeData(keepStatus: true);
    }

    public function storeData(bool $keepStatus = false)
    {
        $rules = [
            'nama_dokter' => 'required|string|max:255',
            'pasien_terdaftar_id' => 'required|exists:pasien_terdaftars,id',
            'keluhan_utama' => 'required|string',
            'tingkat_kesadaran' => 'required|string',
        ];
        if (collect($this->icd10)->flatten(1)->count() === 0) {
            $rules['icd10'] = 'required';
        }
        // if (in_array('data_kesehatan', $this->selected_forms_subjective)) {
        //     $rules['data_kesehatan.status_perokok'] = 'required';
        //     $rules['data_kesehatan.riwayat_penyakit'] = 'required|string|max:1000';
        //     $rules['data_kesehatan.riwayat_alergi_obat'] = 'required|string|max:1000';
        //     $rules['data_kesehatan.obat_dikonsumsi'] = 'required|string|max:1000';
        //     $rules['data_kesehatan.riwayat_alergi_lainnya'] = 'nullable|string|max:1000';
        // }
        // if (in_array('pemeriksaan-fisik', $this->selected_forms_objective)) {
        //     $rules['pemeriksaan_fisik.tinggi_badan'] = 'required';
        //     $rules['pemeriksaan_fisik.berat_badan'] = 'required';
        // }
        // Rencana layanan
        if (in_array('rencana-layanan', $this->selected_forms_plan)) {
            $rules['rencana_layanan.pelayanan_id'] = 'required|array|min:1';
            $rules['rencana_layanan.pelayanan_id.*'] = 'required';
        }
        // Rencana estetika (treatment)
        if (in_array('rencana-estetika', $this->selected_forms_plan)) {
            $rules['rencana_estetika.treatments_id'] = 'required|array|min:1';
            $rules['rencana_estetika.treatments_id.*'] = 'required';
            $rules['rencana_estetika.jumlah_treatment.*'] = 'required|integer|min:1';
            $rules['rencana_estetika.potongan.*'] = 'nullable|numeric|min:0';
            $rules['rencana_estetika.diskon.*'] = 'nullable|numeric|min:0|max:100';
        }
        // Obat / produk estetika
        if (in_array('obat-estetika', $this->selected_forms_plan)) {
            $rules['obat_estetika.produk_id'] = 'required|array|min:1';
            $rules['obat_estetika.produk_id.*'] = 'required';
            $rules['obat_estetika.jumlah_produk.*'] = 'required|integer|min:1';
            $rules['obat_estetika.potongan.*'] = 'nullable|numeric|min:0';
            $rules['obat_estetika.diskon.*'] = 'nullable|numeric|min:0|max:100';
        }
        // Bundling
        if (in_array('rencana-bundling', $this->selected_forms_plan)) {
            $rules['rencana_bundling.bundling_id'] = 'required|array|min:1';
            $rules['rencana_bundling.bundling_id.*'] = 'required';
            $rules['rencana_bundling.jumlah_bundling.*'] = 'required|integer|min:1';
            $rules['rencana_bundling.potongan.*'] = 'nullable|numeric|min:0';
            $rules['rencana_bundling.diskon.*'] = 'nullable|numeric|min:0|max:100';
        }
        // Obat non racikan
        if (in_array('obat-non-racikan', $this->selected_forms_plan)) {
            $rules['obat_non_racikan.nama_obat_non_racikan'] = 'required|array|min:1';
            $rules['obat_non_racikan.nama_obat_non_racikan.*'] = 'required';
            $rules['obat_non_racikan.jumlah_obat_non_racikan.*'] = 'required|numeric|min:1';
            $rules['obat_non_racikan.satuan_obat_non_racikan.*'] = 'required';
            $rules['obat_non_racikan.dosis_obat_non_racikan.*'] = 'required';
            $rules['obat_non_racikan.hari_obat_non_racikan.*'] = 'required|integer|min:1';
            $rules['obat_non_racikan.aturan_pakai_obat_non_racikan.*'] = 'required';
        }
        // Racikan
        if (in_array('obat-racikan', $this->selected_forms_plan)) {
            $rules['racikanItems'] = 'required|array|min:1';
            $rules['racikanItems.*.nama_racikan'] = 'required|string';
            $rules['racikanItems.*.jumlah_racikan'] = 'required|numeric|min:1';
            $rules['racikanItems.*.satuan_racikan'] = 'required';
            $rules['racikanItems.*.dosis_obat_racikan'] = 'required';
            $rules['racikanItems.*.hari_obat_racikan'] = 'required|integer|min:1';
            $rules['racikanItems.*.aturan_pakai_racikan'] = 'required';
            $rules['racikanItems.*.metode_racikan'] = 'required';

            $rules['racikanItems.*.bahan'] = 'required|array|min:1';
            $rules['racikanItems.*.bahan.*.nama_obat_racikan'] = 'required';
            $rules['racikanItems.*.bahan.*.jumlah_obat_racikan'] = 'required|numeric|min:1';
            $rules['racikanItems.*.bahan.*.satuan_obat_racikan'] = 'required';
        }
        try {
            $this->validate($rules);
        } catch (ValidationException $e) {
            $keys = array_keys($e->validator->errors()->toArray());

            // petakan field yang error ke nama tab
            $tabMap = [
                'Subjective' => ['keluhan_utama', 'data_kesehatan', 'data_estetika'],
                'Objective'  => ['tingkat_kesadaran', 'tanda_vital', 'kolestrol', 'pemeriksaan_fisik', 'pemeriksaan_estetika'],
                'Assessment' => ['icd10', 'diagnosa'],
                'Plan'       => ['rencana_layanan', 'rencana_estetika', 'rencana_bundling', 'obat_estetika', 'obat_non_racikan', 'racikanItems', 'layananTerpilih'],
            ];

            $tabError = [];
            foreach ($tabMap as $tab => $prefixes) {
                foreach ($keys as $key) {
                    if (Str::startsWith($key, $prefixes)) {
                        $tabError[] = $tab;
                        break;
                    }
                }
            }

            $this->dispatch('toast', [
                'type' => 'error',
                'message' => $tabError
                    ? 'Mohon lengkapi data yang wajib diisi pada tab: ' . implode(', ', $tabError) . '.'
                    : 'Mohon lengkapi data yang wajib diisi.',
            ]);

            // event => prefix field di error bag
            $planErrorMap = [
                'layanan-error'          => 'rencana_layanan',
                'estetika-error'         => 'rencana_estetika',
                'obat-estetika-error'    => 'obat_estetika',
                'bundling-error'         => 'rencana_bundling',
                'obat-non-racikan-error' => 'obat_non_racikan',
                'racikan-error'          => 'racikanItems',
            ];

            foreach ($planErrorMap as $event => $prefix) {
                $planKeys = collect($keys)
                    ->filter(fn ($k) => Str::startsWith($k, $prefix))
                    ->values()
                    ->all();

                // selalu dispatch (true/false) supaya error lama ikut ter-reset
                $this->dispatch($event, adaError: count($planKeys) > 0, keys: $planKeys);
            }

            throw $e; // wajib, supaya error bag Livewire tetap terisi
        }
        // dd([
            // $this->keluhan_utama,
            // $this->selected_forms_subjective,
            // $this->selected_forms_objective,
            // $this->selected_forms_assessment,
            // $this->selected_forms_plan,
            // $this->pemeriksaan_fisik,
            // $this->tanda_vital,
            // $this->kolestrol,
            // $this->data_kesehatan,
            // $this->tingkat_kesadaran,
            // $this->diagnosa,
            // $this->icd10,
            // $this->data_estetika,
            // $this->pemeriksaan_estetika,
            // $this->rencana_layanan,
            // $this->rencana_estetika,
            // $this->rencana_bundling,
            // $this->obat_estetika,
            // $this->obat_non_racikan,
            // $this->obat_racikan,
            // $this->bahan_racikan,
            // $this->layananTerpilih,
        // ]);

        DB::beginTransaction();

            try {
                $rekammedis = RekamMedis::create([
                    'nama_dokter' => $this->nama_dokter,
                    'pasien_terdaftar_id' => $this->pasien_terdaftar_id,
                    'keluhan_utama' => $this->keluhan_utama,
                    'tingkat_kesadaran' => $this->tingkat_kesadaran,
                ]);
                
                $pt = PasienTerdaftar::with(['pasien', 'dokter'])->find($this->pasien_terdaftar_id);
                // ambil waktu diperiksa
                $waktu_diperiksa = $pt->waktu_diperiksa ?? Carbon::now('Asia/Makassar')->setTimezone('UTC')->toIso8601String();
                
                //put encounter
                $kirimsatusehat = $pt->encounter_id;
                if($kirimsatusehat){               
                    
                    // Encounter ID yang sudah dibuat saat POST Encounter
                    $encounterId = $pt->encounter_id;
                    // Panggil PUT Encounter
                    $putEncounter = app(PutInProgressEncounter::class);
                    $putEncounter->handle(
                        encounterId: $encounterId,
                        waktuTiba: $pt->waktu_tiba,
                        WaktuDiperiksa: $waktu_diperiksa,
                        pasienNama: $pt->pasien->nama,
                        pasienIhs: $pt->pasien->no_ihs,
                        dokterNama: $pt->dokter->nama_dokter,
                        dokterIhs: $pt->dokter->ihs,
                        location: $pt->poliklinik->location,
                    );
                    
                    if($rekammedis->keluhan_utama){
                        $PostKeluhanUtama = app(StoreKeluhanUtama::class);
                        $PostKeluhanUtama->handle(
                            encounterId: $encounterId,
                            WaktuDiperiksa: $waktu_diperiksa,
                            pasienNama: $pt->pasien->nama,
                            pasienIhs: $pt->pasien->no_ihs,
                            dokterNama: $pt->dokter->nama_dokter,
                            dokterIhs: $pt->dokter->ihs,
                            keluhanUtama: $rekammedis->keluhan_utama,
                        );
                    }

                    if($rekammedis->tingkat_kesadaran){
                        $PostTingkatKesadaran = app(StoreTingkatKesadaran::class);
                        $PostTingkatKesadaran->handle(
                            encounterId: $encounterId,
                            WaktuDiperiksa: $waktu_diperiksa,
                            pasienNama: $pt->pasien->nama,
                            pasienIhs: $pt->pasien->no_ihs,
                            dokterNama: $pt->dokter->nama_dokter,
                            dokterIhs: $pt->dokter->ihs,
                            tingkatKesadaran: $rekammedis->tingkat_kesadaran,
                        );
                    }
                }

                if ($keepStatus) {
                    $status = 'keep';
                } else {
                    $status = 'pembayaran';
                    if (in_array('obat-non-racikan', $this->selected_forms_plan)) {
                        // $status = 'peresepan';
                        $status = 'pembayaran'; // hapus status pembayaran kalau kalau nanti melalui apotik lagi
                    }
                    if (in_array('obat-racikan', $this->selected_forms_plan)) {
                        // $status = 'peresepan';
                        $status = 'pembayaran'; // hapus status pembayaran kalau kalau nanti melalui apotik lagi
                    }
                    if (in_array('rencana-bundling', $this->selected_forms_plan)) {
                        $adaObat = \App\Models\ProdukBundlingUsage::where('rekam_medis_id', $rekammedis->id)
                                    ->with('produk')
                                    ->get();

                        $golonganObat = [
                            'Obat Bebas', 'Obat Bebas Terbatas', 'Obat Keras',
                            'Obat Narkotika', 'Obat Psikotropika',
                            'Obat fitofarmaka', 'OHT (Obat Herbal Terstandar)',
                            'Jamu', 'Lain - Lain',
                        ];

                        $adaObatDenganGolongan = $adaObat->contains(function ($item) use ($golonganObat) {
                            return in_array($item->produk?->golongan, $golonganObat);
                        });

                        if ($adaObatDenganGolongan) {
                            // $status = 'peresepan';
                            $status = 'pembayaran'; // hapus status pembayaran kalau kalau nanti melalui apotik lagi
                        }
                    }
                    if (!empty($this->layananTerpilih)) {
                        $golonganObat = [
                            'Obat Bebas', 'Obat Bebas Terbatas', 'Obat Keras',
                            'Obat Narkotika', 'Obat Psikotropika', 'Obat fitofarmaka',
                            'OHT (Obat Herbal Terstandar)', 'Jamu', 'Lain - Lain',
                        ];
                        $pasien_Id = $this->pasien_id ?? null;

                        $adaObatSisa = collect($this->layananTerpilih)
                            ->flatten(1)
                            ->filter(fn($item) => 
                                $item['tipe'] === 'produk' && 
                                (int)($item['dipakai'] ?? 0) > 0
                            )
                            ->contains(function ($item) use ($golonganObat, $pasien_Id) {
                                $record = \App\Models\ProdukObatBundlingRM::where('id', $item['id'])
                                    ->where('pasien_id', $pasien_Id)
                                    ->with('produk')
                                    ->first();

                                return $record && in_array($record->produk?->golongan, $golonganObat);
                            });

                        if ($adaObatSisa) {
                            // $status = 'peresepan';
                            $status = 'pembayaran'; // hapus status pembayaran kalau kalau nanti melalui apotik lagi
                        }
                    }
                }
                PasienTerdaftar::findOrFail($this->pasien_terdaftar_id)
                    ->update([
                        'status_terdaftar' => $status,
                        'waktu_diperiksa' => $waktu_diperiksa
                    ]);

                // PasienTerdaftar::findOrFail($this->pasien_terdaftar_id)
                //     ->update(['status_terdaftar' => 'peresepan']);

            // ----- SUBJECTIVE ----- //

                // SIMPAN DATA KESEHATAN REKAM MEDIS
                if (in_array('data-kesehatan', $this->selected_forms_subjective)) {
                    $datakesehatans = DataKesehatanRM::create([
                        'rekam_medis_id' => $rekammedis->id,
                        'status_perokok' => $this->data_kesehatan['status_perokok'],
                        'riwayat_penyakit' => json_encode($this->data_kesehatan['riwayat_penyakit']),
                        'riwayat_alergi_obat' => json_encode($this->data_kesehatan['riwayat_alergi_obat']),
                        'riwayat_alergi_lainnya' => json_encode($this->data_kesehatan['riwayat_alergi_lainnya']),
                        'obat_sedang_dikonsumsi' => json_encode($this->data_kesehatan['obat_sedang_dikonsumsi']),
                    ]);
                    // CREATE KAJIAN KARENA KITA SKIP BAGIAN ANAMNESA
                    // JADI ANAMNESA COPY DATA DISINI
                    if ($datakesehatans) {
                        $kajianawal = $this->kajianAwalDariRekamMedis($rekammedis);

                        DataKesehatan::updateOrCreate(
                            ['kajian_awal_id' => $kajianawal->id],
                            [
                                'keluhan_utama' => $rekammedis->keluhan_utama,
                                'status_perokok' => $this->data_kesehatan['status_perokok'],
                                'riwayat_penyakit' => json_encode($this->data_kesehatan['riwayat_penyakit']),
                                'riwayat_alergi_obat' => json_encode($this->data_kesehatan['riwayat_alergi_obat']),
                                'riwayat_alergi_lainnya' => json_encode($this->data_kesehatan['riwayat_alergi_lainnya']),
                                'obat_sedang_dikonsumsi' => json_encode($this->data_kesehatan['obat_sedang_dikonsumsi']),
                            ]
                        );
                    }

                    if ($kirimsatusehat) {

                        $encounterId = $pt->encounter_id;

                        // AMBIL LANGSUNG DARI DATA KESEHATAN RM
                        $icds = json_decode($datakesehatans->riwayat_penyakit, true);
                        $obatdikonsumsi = json_decode($datakesehatans->obat_sedang_dikonsumsi, true);
                        $alergi = json_decode($datakesehatans->riwayat_alergi_obat, true);

                        // ---- Riwayat Penyakit ----
                        if ($icds) {
                            $riwayatPenyakits = Icd::whereIn('name_id', $icds)->get(['code', 'name_en', 'name_id']);

                            if ($riwayatPenyakits->isNotEmpty()) {
                                $payloadICD = $riwayatPenyakits->map(fn($i) => [
                                    'code' => $i->code,
                                    'name_en' => $i->name_en,
                                    'name_id' => $i->name_id,
                                ])->toArray();

                                app(StoreRiwayatPenyakit::class)->handle(
                                    encounterId: $encounterId,
                                    pasienNama: $pt->pasien->nama,
                                    pasienIhs: $pt->pasien->no_ihs,
                                    dokterNama: $pt->dokter->nama_dokter,
                                    dokterIhs: $pt->dokter->ihs,
                                    WaktuDiperiksa: $waktu_diperiksa,
                                    icdList: $payloadICD
                                );
                            }
                        }

                        // ---- Obat Dikonsumsi ----
                        if ($obatdikonsumsi) {
                            $obatdikonsumsis = KfaObat::whereIn('nama_obat_aktual', $obatdikonsumsi)
                                ->select('kode_kfa_aktual', 'nama_obat_aktual')->distinct()->get();

                            if ($obatdikonsumsis->isNotEmpty()) {
                                $payloadObatDikonsumsi = $obatdikonsumsis->map(fn($o) => [
                                    'kode_kfa_aktual' => $o->kode_kfa_aktual,
                                    'nama_obat_aktual' => $o->nama_obat_aktual,
                                ])->toArray();

                                app(StoreObatDikonsumsi::class)->handle(
                                    encounterId: $encounterId,
                                    pasienNama: $pt->pasien->nama,
                                    pasienIhs: $pt->pasien->no_ihs,
                                    obatKonsumsiList: $payloadObatDikonsumsi
                                );
                            }
                        }

                        // ---- Alergi Obat ----
                        if ($alergi) {
                            $alergiobat = KfaObat::whereIn('nama_obat_aktual', $alergi)
                                ->select('kode_kfa_aktual', 'nama_obat_aktual')->distinct()->get();

                            if ($alergiobat->isNotEmpty()) {
                                $payloadAlergi = $alergiobat->map(fn($o) => [
                                    'kode_kfa_aktual' => $o->kode_kfa_aktual,
                                    'nama_obat_aktual' => $o->nama_obat_aktual,
                                ])->toArray();

                                app(StoreAlergiObat::class)->handle(
                                    encounterId: $encounterId,
                                    pasienNama: $pt->pasien->nama,
                                    pasienIhs: $pt->pasien->no_ihs,
                                    dokterNama: $pt->dokter->nama_dokter,
                                    dokterIhs: $pt->dokter->ihs,
                                    obatAlergiList: $payloadAlergi
                                );
                            }
                        }
                    }
                }
                // SIMPAN DATA ESTETIKA REKAM MEDIS
                if (in_array('data-estetika', $this->selected_forms_subjective)) {
                    DataEstetikaRM::create([
                        'rekam_medis_id' => $rekammedis->id,
                        'problem_dihadapi' => json_encode($this->data_estetika['problem_dihadapi']),
                        'lama_problem' => $this->data_estetika['lama_problem'],
                        'tindakan_sebelumnya' => json_encode($this->data_estetika['tindakan_sebelumnya']),
                        'penyakit_dialami' => $this->data_estetika['penyakit_dialami'],
                        'alergi_kosmetik' => $this->data_estetika['alergi_kosmetik'],
                        'sedang_hamil' => $this->data_estetika['sedang_hamil'],
                        'usia_kehamilan' => $this->data_estetika['usia_kehamilan'],
                        'metode_kb' => json_encode($this->data_estetika['metode_kb']),
                        'pengobatan_saat_ini' => $this->data_estetika['pengobatan_saat_ini'],
                        'produk_kosmetik' => $this->data_estetika['produk_kosmetik'],
                    ]);
                }

            // ----- SUBJECTIVE ----- //

            // ----- OBJECTIVE ----- //

                // SIMPAN DATA TANDA VITAL REKAM MEDIS
                if (in_array('tanda-vital', $this->selected_forms_objective)) {
                    $tandavitals = TandaVitalRM::create([
                        'rekam_medis_id' => $rekammedis->id,
                        'suhu_tubuh' => $this->tanda_vital['suhu_tubuh'],
                        'nadi' => $this->tanda_vital['nadi'],
                        'sistole' => $this->tanda_vital['sistole'],
                        'diastole' => $this->tanda_vital['diastole'],
                        'frekuensi_pernapasan' => $this->tanda_vital['frekuensi_pernapasan'],
                        'saturasi_oksigen' => $this->tanda_vital['saturasi_oksigen'],
                    ]);

                    // COPY DATA KE KAJIAN
                    if ($tandavitals) {
                        $kajianawal = $this->kajianAwalDariRekamMedis($rekammedis);

                        TandaVital::updateOrCreate(
                            ['kajian_awal_id' => $kajianawal->id],
                            [
                                'suhu_tubuh' => $tandavitals->suhu_tubuh,
                                'nadi' => $tandavitals->nadi,
                                'sistole' => $tandavitals->sistole,
                                'diastole' => $tandavitals->diastole,
                                'frekuensi_pernapasan' => $tandavitals->frekuensi_pernapasan,
                                'saturasi_oksigen' => $tandavitals->saturasi_oksigen,
                            ]
                        );
                    }

                    if($kirimsatusehat){
                        $encounterId = $pt->encounter_id; // Encounter ID yang sudah dibuat saat POST Encounter
                        $PostVitalSign = app(StoreVitalSign::class);
                        if($tandavitals){
                            $observation = $PostVitalSign->handle(
                                encounterId: $encounterId,
                                pasienNama: $pt->pasien->nama,
                                pasienIhs: $pt->pasien->no_ihs,
                                dokterNama: $pt->dokter->nama_dokter,
                                dokterIhs: $pt->dokter->ihs,
                                WaktuDiperiksa: $waktu_diperiksa,
                                sistole: $tandavitals->sistole,
                                diastole: $tandavitals->diastole,
                                suhu_tubuh: $tandavitals->suhu_tubuh,
                                nadi: $tandavitals->nadi,
                                pernapasan: $tandavitals->frekuensi_pernapasan,
                            );
                        }
                    }
                }

                // SIMPAN DATA KOLESTEROL REKAM MEDIS
                if (in_array('kolestrol', $this->selected_forms_objective)) {
                    $kolestrol = KolestrolRM::create([
                        'rekam_medis_id' => $rekammedis->id,
                        'kolestrol_hdl' => $this->kolestrol['kolestrol_hdl'],
                        'kolestrol_ldl' => $this->kolestrol['kolestrol_ldl'],
                        'trigliserida' => $this->kolestrol['trigliserida'],
                        'kolestrol_total' => $this->kolestrol['kolestrol_total'],
                    ]);

                    // COPY KE KAJIAN AWAL
                    if ($kolestrol) {
                        $kajianawal = $this->kajianAwalDariRekamMedis($rekammedis);

                        Kolestrol::updateOrCreate(
                            ['kajian_awal_id' => $kajianawal->id],
                            [
                                'kolestrol_hdl' => $kolestrol->kolestrol_hdl,
                                'kolestrol_ldl' => $kolestrol->kolestrol_ldl,
                                'trigliserida' => $kolestrol->trigliserida,
                                'kolestrol_total' => $kolestrol->kolestrol_total,
                            ]
                        );
                    }

                }

                // SIMPAN DATA PEMERIKSAAN FISIK REKAM MEDIS
                if (in_array('pemeriksaan-fisik', $this->selected_forms_objective)) {
                    $dataFisik = PemeriksaanFisikRM::create([
                        'rekam_medis_id' => $rekammedis->id,
                        'tinggi_badan' => $this->pemeriksaan_fisik['tinggi_badan'],
                        'berat_badan' => $this->pemeriksaan_fisik['berat_badan'],
                        'imt' => $this->pemeriksaan_fisik['imt'],
                    ]);

                    //COPY DATA KE KAJIAN
                    if ($dataFisik) {
                        $kajianawal = $this->kajianAwalDariRekamMedis($rekammedis);

                        PemeriksaanFisik::updateOrCreate(
                            ['kajian_awal_id' => $kajianawal->id],
                            [
                                'tinggi_badan' => $dataFisik->tinggi_badan,
                                'berat_badan' => $dataFisik->berat_badan,
                                'imt' => $dataFisik->imt,
                            ]
                        );
                    }

                    if($kirimsatusehat){
                        // Encounter ID yang sudah dibuat saat POST Encounter
                        $encounterId = $pt->encounter_id;
                        $PostPemeriksaanFisik = app(StorePemeriksaanFisik::class);
                        if($dataFisik){
                            $observationFisik = $PostPemeriksaanFisik->handle(
                                encounterId: $encounterId,
                                pasienNama: $pt->pasien->nama,
                                pasienIhs: $pt->pasien->no_ihs,
                                dokterNama: $pt->dokter->nama_dokter,
                                dokterIhs: $pt->dokter->ihs,
                                WaktuDiperiksa: $waktu_diperiksa,
                                tinggiBadan: $dataFisik->tinggi_badan,
                                beratBadan: $dataFisik->berat_badan,
                            );
                        }
                    }
                }

                // SIMPAN DATA PEMERIKSAAN KULIT REKAM MEDIS
                if (in_array('pemeriksaan-estetika', $this->selected_forms_objective)) {
                    PemeriksaanKulitRM::create([
                        'rekam_medis_id' => $rekammedis->id,
                        'warna_kulit' => $this->pemeriksaan_estetika['warna_kulit'],
                        'ketebalan_kulit' => $this->pemeriksaan_estetika['ketebalan_kulit'],
                        'kadar_minyak' => $this->pemeriksaan_estetika['kadar_minyak'],
                        'kerapuhan_kulit' => $this->pemeriksaan_estetika['kerapuhan_kulit'],
                        'kekencangan_kulit' => $this->pemeriksaan_estetika['kekencangan_kulit'],
                        'melasma' => $this->pemeriksaan_estetika['melasma'],
                        'acne' => json_encode($this->pemeriksaan_estetika['acne']),
                        'lesions' => json_encode($this->pemeriksaan_estetika['lesions']),
                    ]);
                }
                
            // ----- OBJECTIVE ----- //

            // ----- ASSESSMENT ----- //

                // SIMPAN DATA DIAGNOSA REKAM MEDIS
                // if (in_array('diagnosa', $this->selected_forms_assessment)) {
                    DiagnosaRM::create([
                        'rekam_medis_id' => $rekammedis->id,
                        'diagnosa' => $this->diagnosa,
                    ]);
                // }
                // if (in_array('icd_10', $this->selected_forms_assessment)) {
                    $condition_id = null;
                    foreach ($this->icd10 as $item) {
                        if (empty($item['code'])) {
                            continue;
                        }
                        $icd10s = IcdRM::create([
                            'rekam_medis_id' => $rekammedis->id,
                            'code'           => $item['code'],
                            'name_id'        => $item['name_id'],
                            'name_en'        => $item['name_en'],
                        ]);
                        if ($kirimsatusehat) {
                            $encounterId = $pt->encounter_id;
                            $PostCondition = app(StoreCondition::class);
                            if($icd10s){
                                $condition_id = $PostCondition->handle(
                                    encounterId: $encounterId,
                                    pasienNama: $pt->pasien->nama,
                                    pasienIhs: $pt->pasien->no_ihs,
                                    icdCode: $item['code'],
                                    icdName: $item['name_en'],
                                );
                                // Update condition_id pada tabel lokal
                                $icd10s->condition_id = $condition_id;
                                $icd10s->save();
                            }
                        }
                    }
                // }

            // ----- ASSESSMENT ----- //
                
            // ----- PLAN ----- //

                // SIMPAN DATA RENCANA LAYANAN REKAM MEDIS
                if (in_array('rencana-estetika', $this->selected_forms_plan)) {
                    foreach ($this->rencana_estetika['treatments_id'] as $index => $treatmentId) {
                        if (empty($treatmentId)) continue;
                        RencanaTreatmentRM::create([
                            'rekam_medis_id' => $rekammedis->id,
                            'treatments_id' => $treatmentId,
                            'jumlah_treatment' => $this->rencana_estetika['jumlah_treatment'][$index] ?? 1,
                            'potongan' => $this->rencana_estetika['potongan'][$index] ?? 0,
                            'diskon' => $this->rencana_estetika['diskon'][$index] ?? 0,
                            'subtotal' => $this->rencana_estetika['subtotal'][$index] ?? 0,
                        ]);
                    }
                }

                if (in_array('rencana-layanan', $this->selected_forms_plan)) {
                    foreach ($this->rencana_layanan['pelayanan_id'] as $index => $pelayananId) {
                        if (empty($pelayananId)) continue;
                        RencanaLayananRM::create([
                            'rekam_medis_id'   => $rekammedis->id,
                            'pelayanan_id'     => $pelayananId,
                            'jumlah_pelayanan' => $this->rencana_layanan['jumlah_pelayanan'][$index],
                        ]);
                    }
                }

                if (in_array('obat-estetika', $this->selected_forms_plan)) {
                    foreach ($this->obat_estetika['produk_id'] as $index => $produkId) {
                        if (empty($produkId)) continue;
                        RencanaProdukRM::create([
                            'rekam_medis_id'   => $rekammedis->id,
                            'produk_id'     => $produkId,
                            'jumlah_produk' => $this->obat_estetika['jumlah_produk'][$index] ?? 1,
                            'potongan' => $this->obat_estetika['potongan'][$index] ?? 0,
                            'diskon' => $this->obat_estetika['diskon'][$index] ?? 0,
                            'subtotal' => $this->obat_estetika['subtotal'][$index] ?? 0,
                        ]);
                    }
                }

                // SIMPAN DATA PAKET BUNDLING REKAM MEDIS
                // if (in_array('rencana-bundling', $this->selected_forms_plan)) {
                //     foreach ($this->rencana_bundling['bundling_id'] as $index => $bundlingId) {
                //         RencananaBundlingRM::create([
                //             'rekam_medis_id'   => $rekammedis->id,
                //             'bundling_id'      => $bundlingId,
                //             'jumlah_bundling'  => $this->rencana_bundling['jumlah_bundling'][$index] ?? 1,
                //             'potongan' => $this->rencana_bundling['potongan'][$index] ?? 0,
                //             'diskon' => $this->rencana_bundling['diskon'][$index] ?? 0,
                //             'subtotal' => $this->rencana_bundling['subtotal'][$index] ?? 0,
                //         ]);
                        
                //         // Ambil pasien_id
                //         $pasienId = $this->pasien_id;

                //         // Simpan detail treatment
                //         if (!empty($this->rencana_bundling['details']['treatments'][$index])) {
                //             foreach ($this->rencana_bundling['details']['treatments'][$index] as $t) {
                //                 TreatmentBundlingRM::create([
                //                     'pasien_id'      => $pasienId,
                //                     'bundling_id'    => $bundlingId,
                //                     'treatments_id'   => $t['treatments_id'],
                //                     'jumlah_awal'    => $t['jumlah_awal'],
                //                     'jumlah_terpakai'=> $t['jumlah_terpakai'],
                //                 ]);
                //             }
                //         }
                //         // Simpan detail Pelayanan
                //         if (!empty($this->rencana_bundling['details']['pelayanans'][$index])) {
                //             foreach ($this->rencana_bundling['details']['pelayanans'][$index] as $t) {
                //                 PelayananBundlingRM::create([
                //                     'pasien_id'      => $pasienId,
                //                     'bundling_id'    => $bundlingId,
                //                     'pelayanan_id'   => $t['pelayanan_id'],
                //                     'jumlah_awal'    => $t['jumlah_awal'],
                //                     'jumlah_terpakai'=> $t['jumlah_terpakai'],
                //                 ]);
                //             }
                //         }
                //         // Simpan detail Produk & Obat
                //         if (!empty($this->rencana_bundling['details']['produks'][$index])) {
                //             foreach ($this->rencana_bundling['details']['produks'][$index] as $t) {
                //                 ProdukObatBundlingRM::create([
                //                     'pasien_id'      => $pasienId,
                //                     'bundling_id'    => $bundlingId,
                //                     'produk_obat_id'   => $t['produk_obat_id'],
                //                     'jumlah_awal'    => $t['jumlah_awal'],
                //                     'jumlah_terpakai'=> $t['jumlah_terpakai'],
                //                 ]);
                //             }
                //         }
                //     }
                // }
                // SIMPAN DATA PAKET BUNDLING REKAM MEDIS KETIKA PERTAMA DIBELI
                if (in_array('rencana-bundling', $this->selected_forms_plan)) {
                    foreach ($this->rencana_bundling['bundling_id'] as $index => $bundlingId) {
                        if (empty($bundlingId)) continue;
                        $rekamMedisId = $rekammedis->id;
                        $group_bundling = 'GB-' . Str::random(4);

                        $bundlingRecord = RencananaBundlingRM::create([
                            'rekam_medis_id'   => $rekamMedisId,
                            'bundling_id'      => $bundlingId,
                            'jumlah_bundling'  => $this->rencana_bundling['jumlah_bundling'][$index] ?? 1,
                            'potongan' => $this->rencana_bundling['potongan'][$index] ?? 0,
                            'diskon' => $this->rencana_bundling['diskon'][$index] ?? 0,
                            'subtotal' => $this->rencana_bundling['subtotal'][$index] ?? 0,
                            'group_bundling'   => $group_bundling,
                        ]);
                        
                        // Ambil pasien_id
                        $pasienId = $this->pasien_id;
                        /**
                         * ==========================
                         * SIMPAN DETAIL TREATMENT
                         * ==========================
                         */
                        if (!empty($this->rencana_bundling['details']['treatments'][$index])) {
                            foreach ($this->rencana_bundling['details']['treatments'][$index] as $t) {
                                $treatmentRM = TreatmentBundlingRM::create([
                                    'pasien_id'       => $pasienId,
                                    'bundling_id'     => $bundlingId,
                                    'treatments_id'   => $t['treatments_id'],
                                    'jumlah_awal'     => $t['jumlah_awal'],
                                    'jumlah_terpakai' => $t['jumlah_terpakai'],
                                    'group_bundling'   => $group_bundling,
                                ]);

                                // Jika ada jumlah_terpakai > 0 → simpan usage awal
                                if (!empty($t['jumlah_terpakai']) && $t['jumlah_terpakai'] > 0) {
                                    \App\Models\TreatmentBundlingUsage::create([
                                        'pasien_id'       => $pasienId,
                                        'rekam_medis_id'  => $rekamMedisId,
                                        'bundling_id'     => $bundlingId,
                                        'group_bundling'   => $group_bundling,
                                        'treatments_id'   => $t['treatments_id'],
                                        'jumlah_dipakai'  => $t['jumlah_terpakai'],
                                        'kategori'        => 'penggunaan_sisa',
                                        'is_pembelian_baru' => true,
                                        'is_final'          => true,
                                    ]);
                                }
                            }
                        }

                        /**
                         * ==========================
                         * SIMPAN DETAIL PELAYANAN
                         * ==========================
                         */
                        if (!empty($this->rencana_bundling['details']['pelayanans'][$index])) {
                            foreach ($this->rencana_bundling['details']['pelayanans'][$index] as $t) {
                                $pelayananRM = PelayananBundlingRM::create([
                                    'pasien_id'       => $pasienId,
                                    'bundling_id'     => $bundlingId,
                                    'pelayanan_id'    => $t['pelayanan_id'],
                                    'jumlah_awal'     => $t['jumlah_awal'],
                                    'jumlah_terpakai' => $t['jumlah_terpakai'],
                                    'group_bundling'   => $group_bundling,
                                ]);

                                if (!empty($t['jumlah_terpakai']) && $t['jumlah_terpakai'] > 0) {
                                    \App\Models\PelayananBundlingUsage::create([
                                        'pasien_id'       => $pasienId,
                                        'rekam_medis_id'  => $rekamMedisId,
                                        'bundling_id'     => $bundlingId,
                                        'group_bundling'   => $group_bundling,
                                        'pelayanan_id'    => $t['pelayanan_id'],
                                        'jumlah_dipakai'  => $t['jumlah_terpakai'],
                                        'kategori'        => 'penggunaan_sisa',
                                        'is_pembelian_baru' => true,
                                        'is_final'          => true,
                                    ]);
                                }
                            }
                        }

                        /**
                         * ==========================
                         * SIMPAN DETAIL PRODUK / OBAT
                         * ==========================
                         */
                        if (!empty($this->rencana_bundling['details']['produks'][$index])) {
                            foreach ($this->rencana_bundling['details']['produks'][$index] as $t) {
                                $produkRM = ProdukObatBundlingRM::create([
                                    'pasien_id'       => $pasienId,
                                    'bundling_id'     => $bundlingId,
                                    'group_bundling'   => $group_bundling,
                                    'produk_obat_id'  => $t['produk_obat_id'],
                                    'jumlah_awal'     => $t['jumlah_awal'],
                                    'jumlah_terpakai' => $t['jumlah_terpakai'],
                                ]);

                                if (!empty($t['jumlah_terpakai']) && $t['jumlah_terpakai'] > 0) {
                                    \App\Models\ProdukBundlingUsage::create([
                                        'pasien_id'       => $pasienId,
                                        'rekam_medis_id'  => $rekamMedisId,
                                        'bundling_id'     => $bundlingId,
                                        'group_bundling'   => $group_bundling,
                                        'produk_obat_id'  => $t['produk_obat_id'],
                                        'jumlah_dipakai'  => $t['jumlah_terpakai'],
                                        'kategori'        => 'penggunaan_sisa',
                                        'is_pembelian_baru' => true,
                                        'is_final'          => true,
                                    ]);
                                }
                            }
                        }
                    }
                }
          
                // SIMPAN DATA OBAT NON RACIK
                if (in_array('obat-non-racikan', $this->selected_forms_plan)) {
                    foreach ($this->obat_non_racikan['nama_obat_non_racikan'] as $index => $namaObat) {
                        if (empty($namaObat)) continue;

                        $nonracik = ObatNonRacikanRM::create([
                            'rekam_medis_id' => $rekammedis->id,
                            'nama_obat_non_racikan' => $namaObat,
                            'jumlah_obat_non_racikan' => $this->obat_non_racikan['jumlah_obat_non_racikan'][$index] ?? 1,
                            'satuan_obat_non_racikan' => $this->obat_non_racikan['satuan_obat_non_racikan'][$index] ?? null,
                            'dosis_obat_non_racikan' => $this->obat_non_racikan['dosis_obat_non_racikan'][$index] ?? null,
                            'hari_obat_non_racikan' => $this->obat_non_racikan['hari_obat_non_racikan'][$index] ?? null,
                            'aturan_pakai_obat_non_racikan' => $this->obat_non_racikan['aturan_pakai_obat_non_racikan'][$index] ?? null,
                        ]);
                        $kfa = KfaObat::where('nama_obat_aktual', $namaObat)->first();
                        // dd($kfa);
                        $nonracik_id = null;
                        $nonracikrequest_id = null;
                        if ($kirimsatusehat && $kfa) {
                            $PostObatNonRacik = app(StoreObatNonRacik::class);
                            $nonracik_id = $PostObatNonRacik->handle(
                                kfaKodeAktual: $kfa->kode_kfa_aktual,
                                kfaNamaDagang: $kfa->nama_obat_aktual,
                                kfaKodeVirtual: $kfa->kode_kfa_virtual,
                                kfaNamaVirtual: $kfa->nama_obat_virtual,
                            );
                            $nonracik->medication_id = $nonracik_id;
                        }
                        if($nonracik_id){
                            $postIntruksiObatNonRacik = app(StoreIntruksiObatNonRacik::class);
                            $nonracikrequest_id = $postIntruksiObatNonRacik->handle(
                                medicationId: $nonracik_id,
                                kfaNamaDagang: $kfa->nama_obat_aktual,
                                pasienNama: $pt->pasien->nama,
                                pasienIhs: $pt->pasien->no_ihs,
                                encounterId: $pt->encounter_id,
                                dokterNama: $pt->dokter->nama_dokter,
                                dokterIhs: $pt->dokter->ihs,
                                waktuDiperiksa: $waktu_diperiksa,
                            );
                            $nonracik->medication_request_id = $nonracikrequest_id;
                        }
                        $nonracik->save();
                    }
                }
                
                // SIMPAN DATA OBAT RACIKAN
                if (in_array('obat-racikan', $this->selected_forms_plan)) {
                    foreach ($this->racikanItems as $racikan) {
                        // 1. Buat racikan utama
                        $obatRacikan = ObatRacikanRM::create([
                            'rekam_medis_id'      => $rekammedis->id,
                            'nama_racikan'        => $racikan['nama_racikan'] ?: null,
                            'jumlah_racikan'      => $racikan['jumlah_racikan'] ?: 1,
                            'satuan_racikan'      => $racikan['satuan_racikan'] ?: null,
                            'dosis_obat_racikan'  => $racikan['dosis_obat_racikan'] ?: null,
                            'hari_obat_racikan'   => $racikan['hari_obat_racikan'] ?: null,
                            'aturan_pakai_racikan'=> $racikan['aturan_pakai_racikan'] ?: null,
                            'metode_racikan'      => $racikan['metode_racikan'] ?: null,
                        ]);

                        // 2. Simpan bahan racikan (jika ada)
                        $bahanList = [];
                        if (!empty($racikan['bahan']) && is_array($racikan['bahan'])) {
                            foreach ($racikan['bahan'] as $bahan) {
                                $obatRacikan->bahanRacikan()->create([
                                    'obat_racikan_id' => $obatRacikan->id,
                                    'nama_obat_racikan' => $bahan['nama_obat_racikan'] ?: null,
                                    'jumlah_obat_racikan' => $bahan['jumlah_obat_racikan'] ?: 1,
                                    'satuan_obat_racikan' => $bahan['satuan_obat_racikan'] ?: null,
                                ]);
                                // kumpulkan bahan untuk payload SATUSEHAT
                                $kfa = KfaObat::where('nama_obat_aktual', $bahan['nama_obat_racikan'])->first();
                                if ($kfa) {
                                    $bahanList[] = [
                                        'kfaKodeAktual'   => $kfa->kode_kfa_aktual,
                                        'namaObatDagang'  => $kfa->nama_obat_aktual
                                    ];
                                }
                            }
                        }

                        $racik_medication_id = null;
                        $racikrequest_id = null;
                        if ($kirimsatusehat && count($bahanList) > 0) {
                            // POST Medication Racik
                            $PostObatRacik = app(StoreObatRacik::class);
                            $racik_medication_id = $PostObatRacik->handle(
                                namaRacikan: $racikan['nama_racikan'],
                                ingredients: $bahanList,
                            );
                            $obatRacikan->medication_id = $racik_medication_id;

                            // POST Instruksi Racik
                            if ($racik_medication_id) {
                                $postInstruksiRacik = app(StoreIntruksiObatRacik::class);
                                $racikrequest_id = $postInstruksiRacik->handle(
                                    medicationId: $racik_medication_id,
                                    namaRacikan: $racikan['nama_racikan'],
                                    encounterId: $pt->encounter_id,
                                    pasienNama: $pt->pasien->nama,
                                    pasienIhs: $pt->pasien->no_ihs,
                                    dokterNama: $pt->dokter->nama_dokter,
                                    dokterIhs: $pt->dokter->ihs,
                                    waktuDiperiksa: $waktu_diperiksa,
                                    aturanPakai: $racikan['aturan_pakai_racikan'],
                                    dosis: $racikan['dosis_obat_racikan'],
                                    jumlahHari: $racikan['hari_obat_racikan'],
                                    jumlahRacikan: $racikan['jumlah_racikan'],
                                );
                                $obatRacikan->medication_request_id = $racikrequest_id;
                            }
                        }
                        $obatRacikan->save();
                    }
                }
                // BUAT OBAT FINAL (menggantikan input ulang apoteker)
                $adaObatNonRacik = in_array('obat-non-racikan', $this->selected_forms_plan)
                    && collect($this->obat_non_racikan['nama_obat_non_racikan'] ?? [])->filter()->isNotEmpty();

                $adaObatRacik = in_array('obat-racikan', $this->selected_forms_plan)
                    && collect($this->racikanItems ?? [])->contains(fn ($r) => ! empty($r['nama_racikan']));

                if ($adaObatNonRacik || $adaObatRacik) {
                    $this->createobatfinal($rekammedis->id);
                }
                // HAPUS KALAU MEMALUI APOTEKER LAGI

                // SIMPAN DATA SISA ITEM BUNDLING YANG BELUM DIAMBIL
                if (!empty($this->layananTerpilih)) {
                    $pasienId = $this->pasien_id ?? null;

                    foreach ($this->layananTerpilih as $namaBundling => $items) {
                        foreach ($items as $item) {
                            $jumlahDipakai = (int) ($item['dipakai'] ?? 0);
                            $group_bundling_lama = $item['group_bundling_lama'];
                            if ($jumlahDipakai <= 0) continue;

                            switch ($item['tipe']) {
                                case 'treatment':
                                    $record = \App\Models\TreatmentBundlingRM::where('id', $item['id'])
                                        ->where('pasien_id', $pasienId)->first();
                                    break;
                                case 'produk':
                                    $record = \App\Models\ProdukObatBundlingRM::where('id', $item['id'])
                                        ->where('pasien_id', $pasienId)->first();
                                    break;
                                case 'pelayanan':
                                    $record = \App\Models\PelayananBundlingRM::where('id', $item['id'])
                                        ->where('pasien_id', $pasienId)->first();
                                    break;
                                default:
                                    $record = null;
                            }

                            if (!$record) continue;

                            // ✅ Hanya update jumlah_terpakai jika final (bukan keep)
                            if (!$keepStatus) {
                                $baruTerpakai = min(
                                    $record->jumlah_terpakai + $jumlahDipakai,
                                    $record->jumlah_awal
                                );
                                $record->update(['jumlah_terpakai' => $baruTerpakai]);
                            }

                            $basePayload = [
                                'pasien_id'         => $pasienId,
                                'rekam_medis_id'    => $rekammedis->id,
                                'bundling_id'       => $record->bundling_id,
                                'group_bundling'    => $group_bundling_lama,
                                'jumlah_dipakai'    => $jumlahDipakai,
                                'is_pembelian_baru' => false,
                                'is_final'          => !$keepStatus, // ✅ false jika keep, true jika final
                            ];

                            try {
                                match ($item['tipe']) {
                                    'treatment' => \App\Models\TreatmentBundlingUsage::create(
                                        $basePayload + ['treatments_id' => $record->treatments_id]
                                    ),
                                    'produk' => \App\Models\ProdukBundlingUsage::create(
                                        $basePayload + ['produk_obat_id' => $record->produk_obat_id]
                                    ),
                                    'pelayanan' => \App\Models\PelayananBundlingUsage::create(
                                        $basePayload + ['pelayanan_id' => $record->pelayanan_id]
                                    ),
                                };
                            } catch (\Exception $e) {
                                Log::error("Gagal create BundlingUsage", [
                                    'tipe'  => $item['tipe'],
                                    'error' => $e->getMessage(),
                                ]);
                            }
                        }
                    }
                }

            // ----- PLAN ----- //

                if($kirimsatusehat){
                    $reasonIcd = null;
                    foreach ($this->icd10 as $item) {
                        if (!empty($item['code'])) {
                            $reasonIcd = [
                                'code'    => $item['code'],
                                'display' => $item['name_en'],   // tetap pakai milikmu
                                'name_id' => $item['name_id'],   // tetap pakai milikmu
                            ];
                            break;
                        }
                    }
                    $encounterId = $pt->encounter_id;
                    $serviceId   = null;
                    if($reasonIcd){
                        $PostKonselingService = app(StoreKonselingService::class);
                        $serviceId = $PostKonselingService->handle(
                            encounterId: $encounterId,
                            pasienIhs: $pt->pasien->no_ihs,
                            dokterNama: $pt->dokter->nama_dokter,
                            dokterIhs: $pt->dokter->ihs,
                            WaktuDiperiksa: $waktu_diperiksa,
                            reasonIcd: $reasonIcd
                        );
                    }
                    
                    if($serviceId){
                        $PostKonselingProcedure = app(StoreKonselingProcedure::class);
                        $PostKonselingProcedure->handle(
                            encounterId: $encounterId,
                            pasienNama: $pt->pasien->nama,
                            pasienIhs: $pt->pasien->no_ihs,
                            dokterNama: $pt->dokter->nama_dokter,
                            dokterIhs: $pt->dokter->ihs,
                            WaktuDiperiksa: $waktu_diperiksa,
                            reasonIcd: $reasonIcd,
                            serviceId: $serviceId,
                        );
                    }   
                }
                
                DB::commit();
                if($kirimsatusehat){
                    $this->dispatch('toast', [
                        'type' => 'success',
                        'message' => 'Rekam Medis Berhasil Ditambahkan Dan Kirim Satu Sehat'
                        ]);
                    } elseif ($keepStatus) {
                    $this->dispatch('toast', [
                        'type' => 'success',
                        'message' => 'Data disimpan, status pasien tetap Konsultasi.'
                    ]);
                    } else {
                    $this->dispatch('toast', [
                        'type' => 'success',
                        'message' => 'Rekam Medis Berhasil Ditambahkan.'
                    ]);
                }

                $this->dispatch('closeStoreModal');                
                $rekammedis->load([
                    'rencanaLayananRM',
                    'rencanaTreatmentRM',
                    'rencanaBundlingRM',
                    'treatmentBundlingUsages',
                    'pelayananBundlingUsages',
                ]);
                if (!$keepStatus && (
                    $rekammedis->rencanaLayananRM->isNotEmpty() || 
                    $rekammedis->rencanaTreatmentRM->isNotEmpty() || 
                    $rekammedis->rencanaBundlingRM->isNotEmpty() || 
                    $rekammedis->treatmentBundlingUsages->isNotEmpty() || 
                    $rekammedis->pelayananBundlingUsages->isNotEmpty()
                )) {
                    return redirect()->route('rekam-medis-pasien.pengurangan', [
                        'pasien_terdaftar_id' => $this->pasien_terdaftar_id[0] ?? $this->pasien_terdaftar_id
                    ]);
                }else{
                    return redirect()->route('pendaftaran.data');
                }
                $this->reset();

            } catch (\Exception $e) {
                DB::rollBack();
                $this->dispatch('toast', [
                    'type' => 'error',
                    'message' => 'Gagal Menyimpan Data: ' . $e->getMessage()
                ]);
            }
    }

    /**
     * Membuat obat_finals (+ non racikan, racikan, bahan racikan) langsung dari data RM,
     * menggantikan input ulang oleh apoteker.
     *
     * Panggil di dalam DB::beginTransaction() milik penyimpanan RM, setelah blok
     * obat non racik dan racikan. Melempar exception jika obat tidak ada di
     * produk_dan_obats, sehingga seluruh transaksi rollback.
     */
    private function createobatfinal(int $rekamMedisId): ?ObatFinal
    {
        $nonRacikan = $this->siapkanNonRacikanFinal();
        $racikan = $this->siapkanRacikanFinal();

        // Tidak ada obat sama sekali -> tidak perlu membuat obat_finals
        if (empty($nonRacikan) && empty($racikan)) {
            return null;
        }

        $totalNonRacik = array_sum(array_column($nonRacikan, 'total_obat'));
        $totalRacik = array_sum(array_column($racikan, 'total_racikan'));

        // 1. obat_finals
        $obatFinal = ObatFinal::create([
            'rekam_medis_id' => $rekamMedisId,
            'totalnonracik' => $totalNonRacik,
            'totalracik' => $totalRacik,
            'embalase' => null, // diisi kasir
            'tuslah' => null,   // diisi kasir
        ]);

        // 2. Non racikan
        foreach ($nonRacikan as $item) {
            $obatFinal->obatNonRacikanFinals()->create($item);
        }

        // 3. Racikan + bahan
        foreach ($racikan as $racik) {
            $bahanList = $racik['bahan'];
            unset($racik['bahan']);

            $racikanFinal = $obatFinal->obatRacikanFinals()->create($racik);

            foreach ($bahanList as $bahan) {
                BahanRacikanFinal::create($bahan + [
                    'obat_racikan_final_id' => $racikanFinal->id,
                ]);
            }
        }

        return $obatFinal;
    }

    private function siapkanNonRacikanFinal(): array
    {
        if (! in_array('obat-non-racikan', $this->selected_forms_plan ?? [])) {
            return [];
        }

        $hasil = [];

        foreach ($this->obat_non_racikan['nama_obat_non_racikan'] ?? [] as $index => $namaObat) {
            if (empty($namaObat)) {
                continue;
            }

            $produk = $this->cariProdukFinal($namaObat);
            $harga = $this->hargaJualFinal($produk);
            $jumlah = (int) ($this->obat_non_racikan['jumlah_obat_non_racikan'][$index] ?? 1);

            $hasil[] = [
                'produk_id' => $produk->id,
                'jumlah_obat' => $jumlah,
                'satuan_obat' => $this->obat_non_racikan['satuan_obat_non_racikan'][$index] ?? null,
                'harga_obat' => $harga,
                'total_obat' => $harga * $jumlah,
                'dosis' => $this->obat_non_racikan['dosis_obat_non_racikan'][$index] ?? null,
                'hari' => $this->obat_non_racikan['hari_obat_non_racikan'][$index] ?? null,
                'aturan_pakai' => $this->obat_non_racikan['aturan_pakai_obat_non_racikan'][$index] ?? null,
                'konfirmasi' => 'proses',
            ];
        }

        return $hasil;
    }

    private function siapkanRacikanFinal(): array
    {
        if (! in_array('obat-racikan', $this->selected_forms_plan ?? [])) {
            return [];
        }

        $hasil = [];

        foreach ($this->racikanItems ?? [] as $racikan) {
            $bahanList = [];
            $totalRacikan = 0;

            foreach ($racikan['bahan'] ?? [] as $bahan) {
                if (empty($bahan['nama_obat_racikan'])) {
                    continue;
                }

                $produk = $this->cariProdukFinal($bahan['nama_obat_racikan']);
                $harga = $this->hargaJualFinal($produk);
                $jumlah = (int) ($bahan['jumlah_obat_racikan'] ?: 1);
                $total = $harga * $jumlah;

                $bahanList[] = [
                    'produk_id' => $produk->id,
                    'jumlah_obat' => $jumlah,
                    'satuan_obat' => $bahan['satuan_obat_racikan'] ?: null,
                    'harga_obat' => $harga,
                    'total_obat' => $total,
                ];

                $totalRacikan += $total;
            }

            $hasil[] = [
                'nama_racikan' => $racikan['nama_racikan'] ?: null,
                'jumlah_racikan' => (int) ($racikan['jumlah_racikan'] ?: 1),
                'satuan_racikan' => $racikan['satuan_racikan'] ?: null,
                'total_racikan' => $totalRacikan, // jumlah total bahan, sama seperti hitungTotalObat()
                'dosis' => $racikan['dosis_obat_racikan'] ?: null,
                'hari' => $racikan['hari_obat_racikan'] ?: null,
                'aturan_pakai' => $racikan['aturan_pakai_racikan'] ?: null,
                'metode_racikan' => $racikan['metode_racikan'] ?: null,
                'konfirmasi' => 'proses',
                'bahan' => $bahanList,
            ];
        }

        return $hasil;
    }

    private function cariProdukFinal(string $nama): ProdukDanObat
    {
        static $cache = [];

        $nama = trim($nama);

        return $cache[$nama] ??= (
            // format dropdown: "nama_dagang - sediaan"
            ProdukDanObat::whereRaw("CONCAT(nama_dagang, ' - ', sediaan) = ?", [$nama])->first()
            // fallback kalau RM menyimpan nama_dagang saja
            ?? ProdukDanObat::where('nama_dagang', $nama)->first()
            ?? throw new RuntimeException("Obat '{$nama}' tidak ditemukan di data produk.")
        );
    }

    private function hargaJualFinal(ProdukDanObat $produk): int
    {
        return (int) ($produk->harga_bersih ?? $produk->harga_dasar);
    }

    private function kajianAwalDariRekamMedis(RekamMedis $rekammedis): KajianAwal
    {
        // firstOrCreate: satu kajian awal per pasien_terdaftar, tidak dobel
        // walaupun beberapa form (data kesehatan, tanda vital, dll) disalin sekaligus
        return KajianAwal::firstOrCreate(
            ['pasien_terdaftar_id' => $rekammedis->pasien_terdaftar_id],
            ['nama_pengkaji' => $rekammedis->nama_dokter]
        );
    }

    public function render()
    {
        if (! Gate::allows('akses', 'Rekam Medis')) {
            session()->flash('toast', [
                'type' => 'error',
                'message' => 'Anda tidak memiliki akses.',
            ]);
            $this->redirectRoute('dashboard');
        }
        return view('livewire.rekammedis.create');
    }
}
