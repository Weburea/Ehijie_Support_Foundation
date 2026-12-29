<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\Subscriber;
use App\Requests\NewsletterRequest;
use App\Services\FormGuard;
use App\Services\Mailer;
use Core\Controller;
use Core\Request;
use Core\Response;
use Core\Session;

/**
 * Newsletter sign-up with double opt-in: nobody is added until they click the
 * link in the confirmation email. The reply never reveals whether an address is
 * already on the list.
 */
final class NewsletterController extends Controller
{
    private const CHECK_EMAIL = 'Nearly there. Please check your email and click the link to confirm your subscription.';

    public function store(Request $request): Response
    {
        $back = $this->backTo($request);

        if (FormGuard::isSpam($request)) {
            return $this->done(self::CHECK_EMAIL, $back);
        }

        $data = (new NewsletterRequest($request))->validated();
        $subscriber = Subscriber::findByEmail($data['email']);

        if ($subscriber === null) {
            $this->sendConfirmation($data['email'], $data['name'], Subscriber::create($data['email'], $data['name'], 'website'));
        } elseif ($subscriber['unsubscribed_at'] !== null) {
            $this->sendConfirmation($data['email'], $data['name'], Subscriber::restart((int) $subscriber['id'], $data['name']));
        } elseif ($subscriber['confirmed_at'] === null) {
            // Still waiting: send the same link again, at most once every ten minutes.
            $last = Session::get('newsletter_sent_' . md5(mb_strtolower($data['email'])));
            if (! is_int($last) || time() - $last > 600) {
                $this->sendConfirmation($data['email'], $data['name'], (string) $subscriber['token']);
            }
        }
        // Already confirmed: nothing to do, and the same reply is shown.

        return $this->done(self::CHECK_EMAIL, $back);
    }

    public function confirm(Request $request, string $token): Response
    {
        $subscriber = Subscriber::findByToken($token);
        if ($subscriber === null) {
            return $this->status('This link has expired', 'The confirmation link is not valid any more. Please sign up again and use the newest email we send you.', 404);
        }

        Subscriber::confirm((int) $subscriber['id']);

        return $this->status('You are subscribed', 'Thank you for confirming. We will email you news from the outreaches and the dates of upcoming events.');
    }

    public function unsubscribe(Request $request, string $token): Response
    {
        $subscriber = Subscriber::findByToken($token);
        if ($subscriber === null) {
            return $this->status('This link has expired', 'We could not find that subscription. If you are still receiving emails, please contact us.', 404);
        }

        Subscriber::unsubscribe((int) $subscriber['id']);

        return $this->status('You have unsubscribed', 'You will not receive any more newsletter emails from us. You are welcome back at any time.');
    }

    private function sendConfirmation(string $email, ?string $name, string $token): void
    {
        Session::put('newsletter_sent_' . md5(mb_strtolower($email)), time());

        $id = Mailer::queue($email, $name, 'Please confirm your subscription', 'newsletter-confirm', [
            'name' => $name,
            'confirmUrl' => url('/newsletter/confirm/' . $token),
            'unsubscribeUrl' => url('/newsletter/unsubscribe/' . $token),
        ]);
        Mailer::sendDue([$id]);
    }

    private function status(string $heading, string $message, int $code = 200): Response
    {
        return $this->view('pages/newsletter-status', ['title' => $heading, 'heading' => $heading, 'message' => $message], $code);
    }

    /**
     * Back to the page the form was on, at the sign-up section.
     */
    private function backTo(Request $request): string
    {
        $from = (string) $request->input('from', '/');

        return (preg_match('#^/[a-z0-9/_-]*$#i', $from) ? $from : '/') . '#newsletter';
    }

    private function done(string $message, string $back): Response
    {
        Session::flash('newsletter_status', $message);

        return $this->redirect($back, 303);
    }
}
