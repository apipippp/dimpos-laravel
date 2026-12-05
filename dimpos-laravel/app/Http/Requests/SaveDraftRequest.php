<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SaveDraftRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'draft_id' => ['nullable', 'integer', 'exists:orders,id'],
            'draft_label' => ['nullable', 'string', 'max:80'],
            'order_type' => ['required', 'in:takeaway,delivery'],
            'payment_method' => ['nullable', 'in:cash,qris,transfer'],
            'customer_name' => ['nullable', 'string', 'max:100'],
            'customer_phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:255'],
            'distance_km' => ['nullable', 'numeric', 'min:0', 'max:200'],
            'pickup_time' => ['nullable', 'date'],
            'paid_amount' => ['nullable', 'integer', 'min:0'],
            'note' => ['nullable', 'string', 'max:255'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['required', 'integer', 'exists:menus,id'],
            'items.*.qty' => ['required', 'integer', 'min:1', 'max:500'],
        ];
    }
}
