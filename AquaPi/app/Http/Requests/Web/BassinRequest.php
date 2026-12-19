<?php

namespace App\Http\Requests\Web;

use App\Models\Bassin;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BassinRequest extends FormRequest
{
    public function authorize()
    {
        $user = $this->user();
        $bassin = $this->route('bassin');

        return $user && ($bassin ? $user->can('update', $bassin) : $user->can('create', Bassin::class));
    }

    public function rules()
    {
        $uniqueName = Rule::unique('bassins', 'nom')->where(function ($query) {
            return $query->where('exploitation_id', $this->user()->exploitation_id);
        });
        $bassin = $this->route('bassin');
        if ($bassin) {
            $uniqueName->ignore($bassin->id);
        }

        return [
            'nom' => ['required', 'string', 'max:100', $uniqueName],
            'type' => ['required', 'string', 'max:50'],
            'volume_m3' => ['nullable', 'numeric', 'gt:0', 'max:99999999.99'],
            'capacite_max' => ['nullable', 'integer', 'min:1'],
            'statut' => ['required', Rule::in(['disponible', 'occupe', 'maintenance'])],
            'description' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
