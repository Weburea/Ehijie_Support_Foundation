<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Services\Mailer;
use Core\Exceptions\NotFoundException;
use Core\Request;
use Core\Response;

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
            'reply' => ['Reply from the team', 'Someone the team answers from the inbox', 'reply', [
                'name' => 'Ada Obi',
                'body' => "Thank you for writing to us. We would love you to join us at the next outreach.

We will share the date and place with you soon.",
                'sender' => 'Grace',
                'original' => 'I would like to know more about The Widows’ Heart.',
                'received' => '1 January 2027',
                'canReply' => true,
            ]],
            'newsletter-issue' => ['Newsletter', 'Confirmed subscribers, written in Newsletters', 'newsletter', [
                'name' => 'Ada',
                'body' => Mailer::richText('<h2>The Christmas Outreach is coming</h2><div>This year we visit widows and families in a new community. Come and help, or share this with a friend.</div>'),
                'buttonLabel' => 'See the event',
                'buttonUrl' => url('/events'),
                '_unsubscribe' => url('/newsletter/unsubscribe/example'),
            ]],
        ];
    }

    public function index(Request $request): Response
    {
        return $this->view('admin/emails', ['title' => 'Email design', 'emails' => self::emails()]);
    }

    public function show(Request $request, string $key): Response
    {
        [$subject, , $view, $data] = self::emails()[$key] ?? throw new NotFoundException();

        $html = Mailer::preview(Mailer::render($subject, $view, $data, $data['_unsubscribe'] ?? null));

        // Emails need inline styles, so this one page allows them. It loads nothing else.
        return Response::html($html, 200, [
            'Content-Security-Policy' => "default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; frame-ancestors 'self'",
            'X-Frame-Options' => 'SAMEORIGIN',
        ]);
    }
}
