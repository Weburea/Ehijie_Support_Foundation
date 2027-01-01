<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\Submission;
use App\Requests\ContactRequest;
use App\Services\FormGuard;
use App\Services\Mailer;
use App\Services\NewsletterSignup;
use App\Services\Turnstile;
use Core\Controller;
use Core\Exceptions\ValidationException;
use Core\Request;
use Core\Response;
use Core\Session;

final class ContactController extends Controller
{
    public function show(Request $request): Response
    {
        return $this->view('pages/contact', [
            'title' => 'Contact us',
            'description' => 'Send the Ehijie Ebhodaghe Love Support Foundation a message, or call, WhatsApp or email the team.',
            'subjects' => ContactRequest::SUBJECTS,
        ]);
    }

    public function store(Request $request): Response
    {
        $thanks = 'Thank you. Your message has reached the team, and we have sent you a copy by email. We aim to reply within a few working days.';

        // Automated sends are thanked but never stored.
        if (FormGuard::isSpam($request)) {
            return $this->done($thanks);
        }

        if (! Turnstile::passes($request)) {
            throw new ValidationException(['turnstile' => 'Please complete the check that you are not a robot.'], $request->all(), 'send-message');
        }

        $data = (new ContactRequest($request))->validated();
        $payload = ['subject' => $data['subject'], 'message' => $data['message']];

        // The same message sent twice, for example by a double tap, is stored once.
        if (Submission::recentDuplicate('contact', $data['email'], $payload) !== null) {
            return $this->done($thanks);
        }

        $id = Submission::create('contact', $data['name'], $data['email'], $data['phone'], $payload);
        // Ticked "also send me news": they confirm from the email below, as on the sign-up.
        $token = ($data['newsletter'] ?? null) === '1' ? NewsletterSignup::request($data['email'], $data['name'], 'contact-form') : null;
        $subject = ContactRequest::SUBJECTS[$data['subject']];

        $queued = [
            Mailer::queue(setting('notification_email'), null, 'New message: ' . $subject, 'team-submission', [
                'heading' => 'New message from the website',
                'type' => 'Contact',
                'submission' => $id,
                'rows' => [
                    'Name' => $data['name'],
                    'Email' => $data['email'],
                    'Phone' => $data['phone'] ?? 'Not given',
                    'About' => $subject,
                    'Message' => $data['message'],
                ],
            ]),
            Mailer::queue($data['email'], $data['name'], 'We have received your message', 'visitor-confirmation', [
                'name' => $data['name'],
                'intro' => 'Thank you for contacting the Ehijie Ebhodaghe Love Support Foundation. Your message has reached our team, and we aim to reply within a few working days.',
                'rows' => ['About' => $subject, 'Your message' => $data['message']],
                'confirmUrl' => $token !== null ? NewsletterSignup::confirmUrl($token) : null,
            ]),
        ];
        Mailer::sendDue($queued);

        return $this->done($thanks);
    }

    private function done(string $message): Response
    {
        Session::flash('status', $message);

        return $this->redirect('/contact#form-status', 303);
    }
}
