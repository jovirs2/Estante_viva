<?php

namespace App\Http\Requests;

use App\Support\Catalog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreStoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'genre' => ['nullable', 'string', Rule::in(Catalog::genreNames())],
            'strangeness_level' => ['nullable', 'integer', 'between:1,5'],
            'premise' => ['nullable', 'string', 'max:5000'],
            'synopsis' => ['nullable', 'string', 'max:1200'],
            'draft' => ['nullable', 'string', 'max:50000'],
            'protagonist_id' => ['nullable', 'exists:protagonists,id'],
            'setting_id' => ['nullable', 'exists:settings,id'],
            'cosmic_anomaly_id' => ['nullable', 'exists:cosmic_anomalies,id'],
            'taboo_id' => ['nullable', 'exists:taboos,id'],
        ];
    }
}
