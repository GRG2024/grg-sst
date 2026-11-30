<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'event_name' => ['required', 'string', 'max:255'],
            'event_id' => ['nullable', 'string', 'max:64'],
            'client_id' => ['required', 'string', 'max:255'],
            'source' => ['sometimes', 'string', 'in:gtm,pixel,server'],
            'properties' => ['nullable', 'array'],
            'user_data' => ['nullable', 'array'],
            'user_data.email' => ['nullable', 'string'],
            'user_data.phone' => ['nullable', 'string'],
            'user_data.ip' => ['nullable', 'string'],
            'user_data.ua' => ['nullable', 'string'],
            'user_data.fbc' => ['nullable', 'string'],
            'user_data.fbp' => ['nullable', 'string'],
            'user_data.gclid' => ['nullable', 'string'],
            'user_data.ttclid' => ['nullable', 'string'],
            'user_data.epik' => ['nullable', 'string'],
            'attribution' => ['nullable', 'array'],
            'attribution.first_touch' => ['nullable', 'array'],
            'attribution.last_touch' => ['nullable', 'array'],
        ];
    }
}
