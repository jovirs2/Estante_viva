<?php

namespace App\Http\Requests;

use App\Support\Catalog;
use App\Support\Money;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->route('story')->user_id === $this->user()?->id;
    }

    /**
     * O formulário trabalha em reais ("29,90"); o banco guarda centavos.
     */
    protected function prepareForValidation(): void
    {
        if ($this->has('price')) {
            $this->merge(['price_cents' => Money::toCents($this->input('price')) ?? 0]);
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $currentGenre = $this->route('story')->genre;
        $genres = array_filter([...Catalog::genreNames(), $currentGenre]);

        return [
            'title' => ['required', 'string', 'max:255'],
            'genre' => ['nullable', 'string', Rule::in($genres)],
            'cover_tone' => ['nullable', Rule::in(array_keys(Catalog::TONES))],
            'cover' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'remove_cover' => ['nullable', 'boolean'],
            'tags' => ['nullable', 'string', 'max:200'],
            'strangeness_level' => ['required', 'integer', 'between:1,5'],
            'synopsis' => ['nullable', 'string', 'max:1200'],
            'price_cents' => ['required', 'integer', 'min:0', 'max:10000000'],
            'offer_type' => ['required', 'in:free,story'],
            'is_published' => ['nullable', 'boolean'],
        ];
    }

    public function after(): array
    {
        return [
            function ($validator): void {
                $paid = $this->input('offer_type') === 'story';
                $cents = (int) $this->input('price_cents', 0);

                if ($paid && $cents < 100) {
                    $validator->errors()->add('price', 'O preço de uma obra à venda começa em R$ 1,00.');
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'cover.image' => 'A capa precisa ser uma imagem (JPG, PNG ou WebP).',
            'cover.max' => 'A capa pode ter no máximo 3 MB.',
        ];
    }
}
