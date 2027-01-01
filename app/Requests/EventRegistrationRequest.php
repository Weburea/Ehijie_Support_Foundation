<?php

declare(strict_types=1);

namespace App\Requests;

/**
 * Event sign-up. Built now, switched off until FEATURE_EVENT_REGISTRATION is true.
 */
final class EventRegistrationRequest extends FormRequest
{
    protected function rules(): array
    {
        return [
            'name' => 'required|string|min:2|max:120',
            'email' => 'required|email|max:190',
            'phone' => ['nullable', 'string', 'max:40', 'regex:/^\+?[0-9 ()-]{7,20}$/'],
            'guests' => 'required|integer|min:1|max:10',
            'consent' => 'accepted',
        ];
    }

    protected function fragment(): ?string
    {
        return 'register';
    }

    protected function messages(): array
    {
        return [
            'guests.max' => 'You can register up to 10 people at once. For a larger group, please contact us.',
            'consent.accepted' => 'Please tick the box so we can store your registration.',
        ];
    }
}
