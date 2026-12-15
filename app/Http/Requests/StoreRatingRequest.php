<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class StoreRatingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isWarga() === true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('komentar'))) {
            $trimmed = trim($this->input('komentar'));
            $this->merge([
                'komentar' => $trimmed === '' ? null : $trimmed,
            ]);
        }
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'rating'   => ['required', 'integer', 'between:1,5'],
            'komentar' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'rating.required' => 'Nilai rating wajib dipilih.',
            'rating.integer'  => 'Nilai rating harus berupa bilangan bulat antara 1 sampai 5.',
            'rating.between'  => 'Nilai rating harus berada di antara 1 sampai 5.',
            'komentar.string' => 'Komentar harus berupa teks.',
            'komentar.max'    => 'Komentar maksimal 1000 karakter.',
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        if ($this->expectsJson() || $this->is('api/*')) {
            throw new HttpResponseException(response()->json([
                'success' => false,
                'message' => 'Validasi penilaian kepuasan gagal.',
                'errors'  => $validator->errors(),
            ], 422));
        }

        parent::failedValidation($validator);
    }
}
