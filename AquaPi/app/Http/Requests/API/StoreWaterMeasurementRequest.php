<?php

namespace App\Http\Requests\API;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreWaterMeasurementRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'date_mesure' => ['required', 'date'],
            'temperature' => ['nullable', 'numeric', 'between:-5,60'],
            'ph' => ['nullable', 'numeric', 'between:0,14'],
            'oxygene_dissous' => ['nullable', 'numeric', 'between:0,30'],
            'transparence_cm' => ['nullable', 'numeric', 'between:0,500'],
            'donnees_brutes' => ['nullable', 'array'],
        ];
    }

    public function withValidator(Validator $validator)
    {
        $validator->after(function (Validator $validator) {
            $parameters = ['temperature', 'ph', 'oxygene_dissous', 'transparence_cm'];
            foreach ($parameters as $parameter) {
                if ($this->filled($parameter)) {
                    return;
                }
            }
            $validator->errors()->add('mesure', 'Au moins un paramètre de qualité de l’eau doit être fourni.');
        });
    }
}
