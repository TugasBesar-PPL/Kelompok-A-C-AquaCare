<?php

namespace App\Http\Requests;

use Carbon\Carbon;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class WaterQualityExportFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'from'           => $this->normalizeEmptyString($this->query('from', $this->input('from'))),
            'to'             => $this->normalizeEmptyString($this->query('to', $this->input('to'))),
            'water_point_id' => $this->normalizeEmptyString($this->query('water_point_id', $this->input('water_point_id'))),
        ]);
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        $toRules = ['nullable', 'date'];
        if ($this->filled('from') && $this->isParsableDate((string) $this->input('from'))) {
            $toRules[] = 'after_or_equal:from';
        }

        return [
            'from'           => ['nullable', 'date'],
            'to'             => $toRules,
            'water_point_id' => ['nullable', 'integer', 'exists:titik_sumber_air,titik_air_id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'from.date'              => 'Tanggal awal (from) tidak valid.',
            'to.date'                => 'Tanggal akhir (to) tidak valid.',
            'to.after_or_equal'      => 'Tanggal akhir (to) harus sama dengan atau setelah tanggal awal (from).',
            'water_point_id.integer' => 'ID titik sumber air harus berupa angka.',
            'water_point_id.exists'  => 'Titik sumber air yang dipilih tidak ditemukan.',
        ];
    }

    /**
     * Kembalikan filter tervalidasi dalam bentuk terstandar agar konsisten
     * dipakai pada endpoint pratinjau maupun ekspor.
     *
     * @return array{from: string|null, to: string|null, water_point_id: int|null}
     */
    public function filters(): array
    {
        $validated = $this->validated();

        return [
            'from'           => ! empty($validated['from'])
                ? Carbon::parse($validated['from'])->toDateString()
                : null,
            'to'             => ! empty($validated['to'])
                ? Carbon::parse($validated['to'])->toDateString()
                : null,
            'water_point_id' => isset($validated['water_point_id'])
                ? (int) $validated['water_point_id']
                : null,
        ];
    }

    private function normalizeEmptyString(mixed $value): mixed
    {
        if (is_string($value) && trim($value) === '') {
            return null;
        }

        return is_string($value) ? trim($value) : $value;
    }

    private function isParsableDate(string $value): bool
    {
        $parsed = date_parse($value);

        return ($parsed['error_count'] ?? 1) === 0
            && ($parsed['warning_count'] ?? 1) === 0
            && ! empty($parsed['year'])
            && ! empty($parsed['month'])
            && ! empty($parsed['day'])
            && checkdate((int) $parsed['month'], (int) $parsed['day'], (int) $parsed['year']);
    }

    protected function failedValidation(Validator $validator): void
    {
        if ($this->expectsJson() || $this->is('api/*')) {
            throw new HttpResponseException(response()->json([
                'success' => false,
                'message' => 'Validasi parameter filter laporan kualitas air gagal.',
                'errors'  => $validator->errors(),
            ], 422));
        }

        parent::failedValidation($validator);
    }
}
