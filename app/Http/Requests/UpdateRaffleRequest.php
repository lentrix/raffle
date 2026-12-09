<?php

namespace App\Http\Requests;

use App\Enums\RaffleStatus;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class UpdateRaffleRequest extends FormRequest
{
    /**
     * Returns the policy's response (not just a bool) so that another
     * user's raffle responds with 404, as the policy decides.
     */
    public function authorize(): Response
    {
        return Gate::inspect('update', $this->route('raffle'));
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'date' => ['required', 'date'],
            'venue' => ['nullable', 'string', 'max:255'],
            'status' => ['required', Rule::enum(RaffleStatus::class)],
        ];
    }
}
