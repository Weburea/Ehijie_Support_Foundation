<?php

declare(strict_types=1);

namespace App\Requests;

final class NewsletterRequest extends FormRequest
{
    protected function rules(): array
    {
        return [
            'email' => 'required|email|max:190',
            'name' => 'nullable|string|max:120',
            'consent' => 'accepted',
        ];
    }

    protected function fragment(): ?string
    {
        return 'newsletter';
    }

    protected function messages(): array
    {
        return [
            'email.required' => 'Please enter your email address.',
            'consent.accepted' => 'Please tick the box to agree to receive our emails.',
        ];
    }
}
