<?php

declare(strict_types=1);

namespace App\Requests;

/**
 * One form for three ways to help. The shared fields are always checked; the
 * rest depend on the choice. Option lists come from the foundation's profile.
 */
final class GetInvolvedRequest extends FormRequest
{
    public const TYPES = [
        'volunteer' => 'Volunteer',
        'partner' => 'Partner with us',
        'give' => 'Give',
    ];

    public const SKILLS = [
        'outreach' => 'Outreach days and distribution',
        'teaching' => 'Teaching and mentoring',
        'digital' => 'Digital skills training',
        'health' => 'Health awareness',
        'media' => 'Photography, video and social media',
        'logistics' => 'Transport and logistics',
        'admin' => 'Office and administration',
        'other' => 'Something else',
    ];

    public const AVAILABILITY = [
        'outreach-days' => 'Outreach days only',
        'weekends' => 'Some weekends',
        'monthly' => 'A few hours a month',
        'weekly' => 'Every week',
        'remote' => 'Remote help only',
    ];

    public const ORGANISATION_TYPES = [
        'government' => 'Government institution or agency',
        'development' => 'International development organisation',
        'faith' => 'Church or faith-based organisation',
        'education' => 'School, university or training institution',
        'technology' => 'Technology company',
        'business' => 'Corporate organisation or business',
        'philanthropy' => 'Philanthropist, foundation or donor',
        'other' => 'Other',
    ];

    public const SUPPORT_TYPES = [
        'sponsor' => 'Sponsor a humanitarian or educational programme',
        'digital' => 'Support digital training and technology',
        'supplies' => 'Provide food, learning materials or supplies',
        'expertise' => 'Offer professional volunteering, training or mentorship',
        'scholarships' => 'Support scholarships and livelihoods',
        'research' => 'Collaborate on research or programme design',
    ];

    public const GIFTS = [
        'food' => 'Food items',
        'school' => 'School materials',
        'clothing' => 'Clothing',
        'money' => 'Money, once online giving opens',
        'other' => 'Something else',
    ];

    /** @param list<string> $causes Program slugs a gift can go to, plus "any". */
    public function __construct(\Core\Request $request, private readonly array $causes = ['any'])
    {
        parent::__construct($request);
    }

    protected function rules(): array
    {
        $rules = [
            'type' => 'required|in:' . implode(',', array_keys(self::TYPES)),
            'name' => 'required|string|min:2|max:120',
            'email' => 'required|email|max:190',
            'phone' => ['nullable', 'string', 'max:40', 'regex:/^\+?[0-9 ()-]{7,20}$/'],
            'message' => 'nullable|string|max:3000',
            'consent' => 'accepted',
            'newsletter' => 'nullable|in:1',
        ];

        return $rules + match ($this->request->input('type')) {
            'volunteer' => [
                'skills' => 'required|array|max:8|each_in:' . implode(',', array_keys(self::SKILLS)),
                'location' => 'required|string|max:120',
                'availability' => 'required|in:' . implode(',', array_keys(self::AVAILABILITY)),
            ],
            'partner' => [
                'organisation' => 'required|string|max:150',
                'organisation_type' => 'required|in:' . implode(',', array_keys(self::ORGANISATION_TYPES)),
                'support' => 'required|array|max:6|each_in:' . implode(',', array_keys(self::SUPPORT_TYPES)),
            ],
            'give' => [
                'cause' => 'required|in:' . implode(',', $this->causes),
                'gifts' => 'required|array|max:5|each_in:' . implode(',', array_keys(self::GIFTS)),
                'items' => 'nullable|string|max:1000',
            ],
            default => [],
        };
    }

    protected function fragment(): ?string
    {
        return 'form';
    }

    protected function messages(): array
    {
        return [
            'type.required' => 'Please choose how you would like to help.',
            'name.required' => 'Please enter your name.',
            'email.required' => 'Please enter your email address, so we can reply.',
            'phone.regex' => 'Please enter a phone number using digits, such as +234 803 000 0000.',
            'consent.accepted' => 'Please tick the box so we can store your details and contact you.',
            'skills.required' => 'Please choose at least one way you could help.',
            'location.required' => 'Please tell us your town or state.',
            'availability.required' => 'Please choose when you are usually free.',
            'organisation.required' => 'Please enter your organisation’s name.',
            'organisation_type.required' => 'Please choose the kind of organisation.',
            'support.required' => 'Please choose at least one kind of support.',
            'cause.required' => 'Please choose where your gift should go.',
            'gifts.required' => 'Please choose what you would like to give.',
        ];
    }
}
