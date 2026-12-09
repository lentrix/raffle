<?php

namespace App\Http\Requests;

use App\Models\Prize;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Validator;

class UpdatePrizeRequest extends StorePrizeRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'remove_photo' => ['boolean'],
        ];
    }

    /**
     * A prize's quantity can't be lowered below the winners it already has.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->has('quantity')) {
                    return;
                }

                /** @var Prize $prize */
                $prize = $this->route('prize');
                $winners = $prize->wonDraws()->count();

                if ($this->integer('quantity') < $winners) {
                    $validator->errors()->add(
                        'quantity',
                        "This prize already has {$winners} ".str('winner')->plural($winners).', so the quantity must be at least that.',
                    );
                }
            },
        ];
    }
}
