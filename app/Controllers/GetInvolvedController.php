<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\Media;
use App\Models\Page;
use App\Models\Program;
use App\Models\Submission;
use App\Requests\GetInvolvedRequest;
use App\Services\FormGuard;
use App\Services\Mailer;
use App\Services\NewsletterSignup;
use App\Services\SubmissionText;
use App\Services\Turnstile;
use Core\Controller;
use Core\Exceptions\ValidationException;
use Core\Request;
use Core\Response;
use Core\Session;

/**
 * One form for three ways to help: volunteer, partner or give.
 */
final class GetInvolvedController extends Controller
{
    public function show(Request $request): Response
    {
        $as = $request->query('as');
        $home = Page::fields('home');
        $image = Media::find(isset($home['get_involved_image']) ? (int) $home['get_involved_image'] : null);

        return $this->view('pages/get-involved', [
            'title' => 'Get involved',
            'description' => 'Volunteer your time and skills, partner with the foundation, or give food, school materials and other support.',
            'seo' => ['image' => $image],
            'initialType' => is_string($as) && isset(GetInvolvedRequest::TYPES[$as]) ? $as : '',
            'causes' => SubmissionText::causes(),
            'image' => $image,
        ]);
    }

    public function store(Request $request): Response
    {
        $type = (string) $request->input('type', '');
        $thanks = 'Thank you for offering to help. We have sent you a confirmation by email, and a member of the team will be in touch.';

        if (FormGuard::isSpam($request)) {
            return $this->done($thanks, $type);
        }

        if (! Turnstile::passes($request)) {
            throw new ValidationException(['turnstile' => 'Please complete the check that you are not a robot.'], $request->all(), 'form');
        }

        $causes = SubmissionText::causes();
        $data = (new GetInvolvedRequest($request, array_keys($causes)))->validated();
        $type = $data['type'];

        $payload = match ($type) {
            'volunteer' => ['skills' => $data['skills'], 'location' => $data['location'], 'availability' => $data['availability']],
            'partner' => ['organisation' => $data['organisation'], 'organisation_type' => $data['organisation_type'], 'support' => $data['support']],
            'give' => ['cause' => $data['cause'], 'gifts' => $data['gifts'], 'items' => $data['items']],
        };
        $payload['message'] = $data['message'];

        if (Submission::recentDuplicate($type, $data['email'], $payload) !== null) {
            return $this->done($thanks, $type);
        }

        $id = Submission::create($type, $data['name'], $data['email'], $data['phone'], $payload);
        // Ticked "also send me news": they confirm from the email below, as on the sign-up.
        $token = ($data['newsletter'] ?? null) === '1' ? NewsletterSignup::request($data['email'], $data['name'], 'get-involved') : null;
        $label = GetInvolvedRequest::TYPES[$type];
        $details = SubmissionText::describe($type, $payload, $causes);

        $queued = [
            Mailer::queue(setting('notification_email'), null, 'New offer to help: ' . $label, 'team-submission', [
                'heading' => 'Someone would like to help',
                'type' => $label,
                'submission' => $id,
                'rows' => ['Name' => $data['name'], 'Email' => $data['email'], 'Phone' => $data['phone'] ?? 'Not given'] + $details,
            ]),
            Mailer::queue($data['email'], $data['name'], 'Thank you for offering to help', 'visitor-confirmation', [
                'name' => $data['name'],
                'intro' => 'Thank you for offering to help the Ehijie Ebhodaghe Love Support Foundation. We have your details, and a member of our team will be in touch to talk about next steps.',
                'rows' => ['How you would like to help' => $label] + $details,
                'confirmUrl' => $token !== null ? NewsletterSignup::confirmUrl($token) : null,
            ]),
        ];
        Mailer::sendDue($queued);

        return $this->done($thanks, $type);
    }

    private function done(string $message, string $type): Response
    {
        Session::flash('status', $message);

        return $this->redirect('/get-involved' . (isset(GetInvolvedRequest::TYPES[$type]) ? '?as=' . $type : '') . '#form-status', 303);
    }
}
