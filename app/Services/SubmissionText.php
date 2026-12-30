<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Program;
use App\Requests\ContactRequest;
use App\Requests\GetInvolvedRequest;

/**
 * A form entry's answers in plain words, for emails and the admin inbox.
 */
final class SubmissionText
{
    public const TYPES = [
        'contact' => 'Message',
        'volunteer' => 'Volunteer',
        'partner' => 'Partner',
        'give' => 'Gift',
    ];

    /**
     * @param array<string, mixed> $payload
     * @param array<string, string>|null $causes Program slug => title. Loaded when null.
     * @return array<string, string> Question => answer.
     */
    public static function describe(string $type, array $payload, ?array $causes = null): array
    {
        $list = static fn (mixed $keys, array $labels): string => implode(', ', array_map(static fn ($k) => $labels[$k] ?? (string) $k, (array) $keys));

        $rows = match ($type) {
            'contact' => [
                'About' => ContactRequest::SUBJECTS[$payload['subject'] ?? ''] ?? (string) ($payload['subject'] ?? ''),
            ],
            'volunteer' => [
                'Skills' => $list($payload['skills'] ?? [], GetInvolvedRequest::SKILLS),
                'Location' => (string) ($payload['location'] ?? ''),
                'Availability' => GetInvolvedRequest::AVAILABILITY[$payload['availability'] ?? ''] ?? '',
            ],
            'partner' => [
                'Organisation' => (string) ($payload['organisation'] ?? ''),
                'Kind of organisation' => GetInvolvedRequest::ORGANISATION_TYPES[$payload['organisation_type'] ?? ''] ?? '',
                'Support offered' => $list($payload['support'] ?? [], GetInvolvedRequest::SUPPORT_TYPES),
            ],
            'give' => [
                'For' => (($causes ?? self::causes())[$payload['cause'] ?? ''] ?? (string) ($payload['cause'] ?? '')),
                'Gift' => $list($payload['gifts'] ?? [], GetInvolvedRequest::GIFTS),
                'Items' => (string) ($payload['items'] ?? '') ?: 'Not described',
            ],
            default => [],
        };

        if (! empty($payload['message'])) {
            $rows['Message'] = (string) $payload['message'];
        }

        return $rows;
    }

    /**
     * One short line for lists, such as the subject or the organisation.
     *
     * @param array<string, mixed> $payload
     */
    public static function summary(string $type, array $payload): string
    {
        return match ($type) {
            'contact' => (ContactRequest::SUBJECTS[$payload['subject'] ?? ''] ?? '') . ': ' . mb_strimwidth((string) ($payload['message'] ?? ''), 0, 70, '…'),
            'volunteer' => 'Volunteer in ' . ($payload['location'] ?? ''),
            'partner' => (string) ($payload['organisation'] ?? ''),
            'give' => 'Offers ' . mb_strtolower(implode(', ', array_map(static fn ($k) => GetInvolvedRequest::GIFTS[$k] ?? $k, (array) ($payload['gifts'] ?? [])))),
            default => '',
        };
    }

    /**
     * Where a gift can go: anywhere it is needed, or a published program.
     *
     * @return array<string, string>
     */
    public static function causes(): array
    {
        $causes = ['any' => 'Wherever it is needed most'];
        foreach (Program::published() as $program) {
            $causes[(string) $program['slug']] = (string) $program['title'];
        }

        return $causes;
    }
}
