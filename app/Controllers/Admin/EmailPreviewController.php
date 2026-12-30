<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Services\Mailer;
use Core\Exceptions\NotFoundException;
use Core\Request;
use Core\Response;
use Core\View;

/**
 * See every email the website sends, with sample details, exactly as people receive it.
 */
final class EmailPreviewController extends AdminController
{
    /**
     * @return array<string, array{0: string, 1: string, 2: string, 3: array<string, mixed>}> Key => title, who gets it, view, sample data.
     */
    private static function emails(): array
    {
        return [
            'contact' => ['Message received', 'The visitor, after the contact form', 'visitor-confirmation', [
                'name' => 'Ada Obi',
                'intro' => 'Thank you for contacting the Ehijie Ebhodaghe Love Support Foundation. Your message has reached our team, and we aim to reply within a few working days.',
                'rows' => ['About' => 'Our programs', 'Your message' => 'I would like to know more about The Widows’ Heart.'],
            ]],
            'team' => ['New message for the team', 'The team, for every form', 'team-submission', [
                'heading' => 'New message from the website', 'type' => 'Contact', 'submission' => 12,
                'rows' => ['Name' => 'Ada Obi', 'Email' => 'ada@example.org', 'Phone' => '+234 803 000 0000', 'About' => 'Our programs', 'Message' => 'I would like to know more about The Widows’ Heart.'],
            ]],
            'newsletter' => ['Confirm your subscription', 'A new newsletter subscriber', 'newsletter-confirm', [
                'name' => 'Ada', 'confirmUrl' => url('/'), 'unsubscribeUrl' => url('/'),
            ]],
            'code' => ['Sign-in code', 'An admin signing in', 'admin-code', ['name' => 'Ada Obi', 'code' => '481 926', 'minutes' => 10]],
            'reset' => ['Reset your password', 'An admin who forgot their password', 'admin-reset', ['name' => 'Ada Obi', 'url' => url('/'), 'minutes' => 30]],
        ];
    }

    public function index(Request $request): Response
    {
        return $this->view('admin/emails', ['title' => 'Email design', 'emails' => self::emails()]);
    }

    public function show(Request $request, string $key): Response
    {
        [$subject, , $view, $data] = self::emails()[$key] ?? throw new NotFoundException();

        $html = Mailer::preview(View::make('emails/layout', ['subject' => $subject, 'content' => View::make('emails/' . $view, $data)]));

        // Emails need inline styles, so this one page allows them. It loads nothing else.
        return Response::html($html, 200, [
            'Content-Security-Policy' => "default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; frame-ancestors 'self'",
            'X-Frame-Options' => 'SAMEORIGIN',
        ]);
    }
}
