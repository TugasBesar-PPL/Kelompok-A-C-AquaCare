<?php

namespace App\Http\Requests;

class WaterQualityExportRequest extends WaterQualityExportFilterRequest
{
    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        $format = $this->query('format', $this->input('format'));
        if (is_string($format)) {
            $trimmed = strtolower(trim($format));
            $this->merge([
                'format' => $trimmed === '' ? null : $trimmed,
            ]);
        }
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'format' => ['required', 'string', 'in:pdf,xlsx'],
        ]);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return array_merge(parent::messages(), [
            'format.required' => 'Format ekspor wajib dipilih (pdf atau xlsx).',
            'format.string'   => 'Format ekspor tidak valid.',
            'format.in'       => 'Format ekspor harus berupa pdf atau xlsx.',
        ]);
    }

    public function exportFormat(): string
    {
        return (string) $this->validated('format');
    }
}
