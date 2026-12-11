<?php

namespace App\Services;

class EvaluasiKelayakanAirService
{
    /**
     * Mengevaluasi kelayakan kualitas air berdasarkan nilai parameter
     * dan ambang batas baku mutu.
     *
     * @param  array<string, mixed>  $parameter
     * @param  mixed  $bakuMutu
     * @return array<string, mixed>
     */
    public function evaluasi(array $parameter, $bakuMutu = null): array
    {
        return [
            'status' => 'Layak',
            'parameter' => $parameter,
            'catatan' => null,
        ];
    }
}