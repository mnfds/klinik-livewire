<?php

namespace App\Livewire\Tv;

use App\Models\PoliKlinik as ModelsPoliKlinik;
use Livewire\Component;

class Poliklinik extends Component
{
    public $poli;

    public function mount()
    {
        $this->loadAntrianPoli();
    }

    public function loadAntrianPoli()
    {
        $today = today()->toDateString();

        $this->poli = ModelsPoliKlinik::where('status', true)
            ->with(['pasienTerdaftars' => function ($q) use ($today) {
                $q->with('pasien')
                ->whereDate('created_at', $today)
                ->whereIn('status_terdaftar', ['terdaftar', 'konsultasi'])
                ->orderBy('created_at', 'asc');
            }])
            ->get()
            ->each(function ($poli) {
                // Kecantikan langsung konsultasi, poli lain menunggu kajian awal (terdaftar)
                $status = $poli->kode === 'KCT'   // sesuaikan dengan penanda poli kecantikan Anda
                    ? ['konsultasi']
                    : ['konsultasi']; // konsultasi karena dokter stanley mau skip bagian perawat
                    // : ['terdaftar']; // kalau ada kajian awal (bagian perawat)

                $pasien = $poli->pasienTerdaftars->whereIn('status_terdaftar', $status);

                $dipanggil = $pasien->whereNotNull('dipanggil_at')->take(1);
                $menunggu  = $pasien->whereNull('dipanggil_at')->take(5);

                $poli->setRelation('pasienTerdaftars', $dipanggil->concat($menunggu)->values());
            });
    }

    public function render()
    {
        return view('livewire.tv.poliklinik');
    }
}
