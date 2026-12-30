<?php

namespace App\Http\Requests\Integrations\HubSpot;

use Illuminate\Foundation\Http\FormRequest;

class UpdateHubSpotSyncRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manageHubSpot') ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'create_contact' => ['required', 'boolean'],
            'log_call_engagement' => ['required', 'boolean'],
            'create_ticket_on_transfer' => ['required', 'boolean'],
        ];
    }
}
