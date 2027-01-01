<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\Media;
use App\Models\Page;
use App\Models\Subscriber;
use App\Requests\NewsletterRequest;
use App\Services\FormGuard;
use App\Services\Mailer;
use App\Services\NewsletterSignup;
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
        $waiting = Subscriber::stateOf($data['email']) === 'pending';
        $token = NewsletterSignup::request($data['email'], $data['name'], 'website');

        // Still waiting: the same link is sent again, at most once every ten minutes.
        // Already confirmed: nothing is sent, and the same reply is shown.
        $last = Session::get('newsletter_sent_' . md5(mb_strtolower($data['email'])));
        if ($token !== null && (! $waiting || ! is_int($last) || time() - $last > 600)) {
            $this->sendConfirmation($data['email'], $data['name'], $token);
        }

        return $this->done(self::CHECK_EMAIL, $back);
    }

    public function confirm(Request $request, string $token): Response
    {
        $subscriber = Subscriber::findByToken($token);
        if ($subscriber === null) {
            return $this->status('This link has expired', 'The confirmation link is not valid any more. Please sign up again and use the newest email we send you.', 404);
        }

        Subscriber::confirm((int) $subscriber['id']);

        return $this->status('You are subscribed', 'Thank you for confirming. We will email you news from the outreaches and the dates of upcoming events.', badge: 'Thank you for joining us');
    }

    /**
     * The unsubscribe link in every newsletter. It asks first: email security
     * scanners open links by themselves, and must not unsubscribe anyone.
     */
    public function unsubscribe(Request $request, string $token): Response
    {
        $subscriber = Subscriber::findByToken($token);
        if ($subscriber === null) {
            return $this->notFound();
        }
        if ($subscriber['unsubscribed_at'] !== null) {
            return $this->left();
        }

        return $this->status(
            'Unsubscribe from our emails?',
            'You will stop receiving news and event dates from the foundation at ' . $subscriber['email'] . '.',
            badge: 'We are sorry to see you go',
            form: ['action' => NewsletterSignup::unsubscribeUrl($token), 'label' => 'Yes, unsubscribe me'],
        );
    }

    public function leave(Request $request, string $token): Response
    {
        $subscriber = Subscriber::findByToken($token);
        if ($subscriber === null) {
            return $this->notFound();
        }

        Subscriber::unsubscribe((int) $subscriber['id']);

        return $this->left();
    }

    /**
     * Mail apps' own Unsubscribe button (RFC 8058) posts here, with no form and no
     * session, so this address is outside the site's form-token check.
     */
    public function oneClick(Request $request, string $token): Response
    {
        $subscriber = Subscriber::findByToken($token);
        if ($subscriber !== null) {
            Subscriber::unsubscribe((int) $subscriber['id']);
        }

        return new Response('You have unsubscribed.', $subscriber !== null ? 200 : 404, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    /**
     * Someone opened the one-click address in a browser: show them the page that asks.
     */
    public function oneClickPage(Request $request, string $token): Response
    {
        return $this->redirect(NewsletterSignup::unsubscribeUrl($token));
    }

    private function sendConfirmation(string $email, ?string $name, string $token): void
    {
        Session::put('newsletter_sent_' . md5(mb_strtolower($email)), time());

        $id = Mailer::queue($email, $name, 'Please confirm your subscription', 'newsletter-confirm', [
            'name' => $name,
            'confirmUrl' => NewsletterSignup::confirmUrl($token),
            'unsubscribeUrl' => NewsletterSignup::unsubscribeUrl($token),
        ]);
        Mailer::sendDue([$id]);
    }

    private function notFound(): Response
    {
        return $this->status('This link has expired', 'We could not find that subscription. If you are still receiving emails, please contact us.', 404);
    }

    private function left(): Response
    {
        return $this->status('You have unsubscribed', 'You will not receive any more newsletter emails from us. You are welcome back at any time.', badge: 'You are welcome back at any time');
    }

    /**
     * @param array{action: string, label: string}|null $form A button that posts, such as the unsubscribe confirmation.
     */
    private function status(string $heading, string $message, int $code = 200, string $badge = 'Thank you for staying in touch', ?array $form = null): Response
    {
        // The team photo from the home page's Get involved section, chosen in Pages.
        $home = Page::fields('home');
        $photo = Media::find(is_numeric($home['get_involved_image'] ?? null) ? (int) $home['get_involved_image'] : null)
            ?? Media::find(is_numeric($home['who_images'][0] ?? null) ? (int) $home['who_images'][0] : null);

        return $this->view('pages/newsletter-status', [
            'title' => $heading,
            'heading' => $heading,
            'message' => $message,
            'photo' => $photo,
            'badge' => $badge,
            'form' => $form,
        ], $code);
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
