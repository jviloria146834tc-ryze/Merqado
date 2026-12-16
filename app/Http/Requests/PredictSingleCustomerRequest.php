<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PredictSingleCustomerRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'customer_ref' => ['nullable', 'string', 'max:64'],
            'total_views' => ['required', 'integer', 'min:0', 'max:1000000'],
            'purchase_freq' => ['required', 'integer', 'min:0', 'max:100000'],
            'total_spend' => ['required', 'numeric', 'min:0', 'max:10000000'],
            'avg_item_price' => ['required', 'numeric', 'min:0', 'max:1000000'],
            'category_diversity' => ['required', 'integer', 'min:1', 'max:100'],
        ];
    }
}
