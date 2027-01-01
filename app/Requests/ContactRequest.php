<?php

declare(strict_types=1);

namespace App\Requests;

final class ContactRequest extends FormRequest
{
    public const SUBJECTS = [
        'general' => 'A general question',
        'programs' => 'Our programs',
        'events' => 'Events and outreaches',
        'media' => 'Media and interviews',
        'other' => 'Something else',
    ];

    protected function rules(): array
    {
        return [
            'name' => 'required|string|min:2|max:120',
            'email' => 'required|email|max:190',
            'phone' => ['nullable', 'string', 'max:40', 'regex:/^\+?[0-9 ()-]{7,20}$/'],
            'subject' => 'required|in:' . implode(',', array_keys(self::SUBJECTS)),
            'message' => 'required|string|min:10|max:5000',
            'consent' => 'accepted',
            'newsletter' => 'nullable|in:1',
        ];
    }

    protected function fragment(): ?string
    {
        return 'send-message';
    }

    protected function messages(): array
    {
        return [
            'name.required' => 'Please enter your name.',
            'email.required' => 'Please enter your email address, so we can reply.',
            'phone.regex' => 'Please enter a phone number using digits, such as +234 803 000 0000.',
            'subject.required' => 'Please choose what your message is about.',
            'message.required' => 'Please write your message.',
            'message.min' => 'Please tell us a little more, at least 10 characters.',
            'consent.accepted' => 'Please tick the box so we can store your message and reply.',
        ];
    }
}
