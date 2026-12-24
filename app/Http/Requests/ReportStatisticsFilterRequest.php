<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReportStatisticsFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    protected function prepareForValidation(): void
    {
        foreach (['from', 'to', 'group_by'] as $key) {
            $value = $this->query($key, $this->input($key));
            if (is_string($value)) {
                $value = trim($value);
                $this->merge([$key => $value === '' ? null : $value]);
            }
        }

        if ($this->input('group_by') === null) {
            $this->merge(['group_by' => 'kategori_masalah']);
        }
    }

    public function rules(): array
    {
        return [
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'group_by' => ['required', 'in:kategori_masalah,wilayah'],
        ];
    }

    /** @return array{from: string|null, to: string|null, group_by: string} */
    public function filters(): array
    {
        $validated = $this->validated();

        return [
            'from' => $validated['from'] ?? null,
            'to' => $validated['to'] ?? null,
            'group_by' => $validated['group_by'],
        ];
    }
}
