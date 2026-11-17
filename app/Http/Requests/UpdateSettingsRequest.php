<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'store_name' => ['required', 'string', 'max:100'],
            'store_tagline' => ['nullable', 'string', 'max:120'],
            'store_address' => ['nullable', 'string', 'max:255'],
            'store_phone' => ['nullable', 'string', 'max:40'],
            'store_instagram' => ['nullable', 'string', 'max:60'],
            'receipt_width' => ['required', 'in:58,80'],
            'receipt_footer' => ['nullable', 'string', 'max:200'],
            'printer_driver' => ['required', 'in:browser,windows,network'],
            'printer_target' => ['nullable', 'string', 'max:120'],
            'ongkir_free_km' => ['required', 'numeric', 'min:0', 'max:100'],
            'ongkir_rate' => ['required', 'integer', 'min:0', 'max:500000'],
            'bank_info' => ['nullable', 'string', 'max:500'],
            'qris_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_qris' => ['nullable', 'boolean'],
        ];
    }
}
