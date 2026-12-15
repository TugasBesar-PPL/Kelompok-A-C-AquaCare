<?php

namespace App\Http\Requests;

use Carbon\Carbon;
use Closure;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class RatingFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'from' => $this->normalizeEmptyString($this->query('from', $this->input('from'))),
            'to'   => $this->normalizeEmptyString($this->query('to', $this->input('to'))),
            'page' => $this->normalizeEmptyString($this->query('page', $this->input('page'))),
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $toRules = [
            'bail',
            'nullable',
            'string',
            'date',
            function (string $attribute, mixed $value, Closure $fail): void {
                if (! is_string($value) || ! $this->isParsableDate($value)) {
                    $fail('Tanggal akhir (to) tidak valid.');
                }
            },
        ];

        if ($this->filled('from') && is_string($this->input('from')) && $this->isParsableDate($this->input('from'))) {
            $toRules[] = 'after_or_equal:from';
        }

        return [
            'from' => [
                'bail',
                'nullable',
                'string',
                'date',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! is_string($value) || ! $this->isParsableDate($value)) {
                        $fail('Tanggal awal (from) tidak valid.');
                    }
                },
            ],
            'to'   => $toRules,
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'from.string'       => 'Tanggal awal (from) tidak valid.',
            'from.date'         => 'Tanggal awal (from) tidak valid.',
            'to.string'         => 'Tanggal akhir (to) tidak valid.',
            'to.date'           => 'Tanggal akhir (to) tidak valid.',
            'to.after_or_equal' => 'Tanggal akhir (to) harus sama dengan atau setelah tanggal awal (from).',
            'page.integer'      => 'Nomor halaman (page) harus berupa bilangan bulat.',
            'page.min'          => 'Nomor halaman (page) minimal 1.',
        ];
    }

    /**
     * Kembalikan parameter filter yang telah tervalidasi dan dinormalisasi.
     *
     * @return array{from: string|null, to: string|null, page: int}
     */
    public function filters(): array
    {
        $validated = $this->validated();

        return [
            'from' => ! empty($validated['from'])
                ? Carbon::parse($validated['from'])->toDateString()
                : null,
            'to'   => ! empty($validated['to'])
                ? Carbon::parse($validated['to'])->toDateString()
                : null,
            'page' => isset($validated['page'])
                ? (int) $validated['page']
                : 1,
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
                'message' => 'Validasi parameter filter penilaian kepuasan gagal.',
                'errors'  => $validator->errors(),
            ], 422));
        }

        parent::failedValidation($validator);
    }
}
