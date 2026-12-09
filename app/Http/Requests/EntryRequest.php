<?php

namespace App\Http\Requests;

use App\Models\Entry;
use App\Models\Raffle;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Adding or editing a single entry.
 */
class EntryRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Raffle $raffle */
        $raffle = $this->route('raffle');

        /** @var Entry|null $entry */
        $entry = $this->route('entry');

        return [
            'name' => ['required', 'string', 'max:255'],
            'reference' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique(Entry::class)->where('raffle_id', $raffle->id)->ignore($entry),
            ],
            'description' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'reference.unique' => 'Another entry in this raffle already has this reference.',
        ];
    }
}
