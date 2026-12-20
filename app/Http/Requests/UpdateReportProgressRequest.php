<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateReportProgressRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isPetugas() === true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('catatan'))) {
            $this->merge(['catatan' => trim($this->input('catatan'))]);
        }
    }

    public function rules(): array
    {
        return [
            'status' => ['required', 'string', 'in:Diproses,Selesai'],
            'catatan' => ['required', 'string', 'max:5000'],
            'foto_bukti' => [
                'required_if:status,Selesai',
                'nullable',
                'image',
                'mimes:jpg,jpeg,png',
                'max:5120',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'status.in' => 'Status progres hanya dapat berupa Diproses atau Selesai.',
            'catatan.required' => 'Catatan penanganan wajib diisi.',
            'foto_bukti.required_if' => 'Foto bukti wajib diunggah saat laporan diselesaikan.',
            'foto_bukti.image' => 'Bukti harus berupa file gambar.',
            'foto_bukti.mimes' => 'Format foto bukti harus JPG, JPEG, atau PNG.',
            'foto_bukti.max' => 'Ukuran foto bukti maksimal 5 MB.',
        ];
    }
}
