<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Models\EmailQueue;
use App\Models\Newsletter;
use App\Models\Subscriber;
use App\Services\Mailer;
use App\Services\NewsletterSignup;
use Core\Exceptions\NotFoundException;
use Core\Exceptions\ValidationException;
use Core\Request;
use Core\Response;

/**
 * Newsletters to everyone who confirmed their subscription: write a draft, see it
 * as it will arrive, send a test to yourself, then send it to all. Each email has
 * the reader's own unsubscribe link. Emails go out in batches: the first straight
 * away, the rest through "php cli.php mail:send" (every 5 minutes on the server).
 */
final class NewsletterController extends ResourceController
{
    /** Emails sent while the admin waits. The rest go out in the background. */
    private const SEND_NOW = 25;

    protected function path(): string
    {
        return 'newsletters';
    }

    protected function names(): array
    {
        return ['newsletter', 'Newsletters'];
    }

    protected function intro(): string
    {
        $count = Subscriber::countConfirmed();

        return 'Send news and upcoming events by email to everyone who confirmed their subscription. '
            . ($count === 1 ? '1 person is' : $count . ' people are') . ' subscribed now.';
    }

    protected function listActions(): array
    {
        return [['See subscribers', self::adminUrl('subscribers'), 'users', 'ghost']];
    }

    protected function columns(): array
    {
        return ['subject' => 'Newsletter', 'status' => 'Status', 'recipients' => 'Sent to'];
    }

    protected function listing(Request $request, int $page): array
    {
        $tab = (string) $request->query('tab', 'all');
        $where = in_array($tab, ['draft', 'sent'], true) ? ['status' => $tab] : [];
        $result = Newsletter::adminSearch((string) $request->query('q', ''), $where, 'id DESC', $page, $this->perPage());

        return [
            'total' => $result['total'],
            'tabs' => $this->tabs($request, [
                'all' => ['All', Newsletter::count()],
                'draft' => ['Drafts', Newsletter::count('draft')],
                'sent' => ['Sent', Newsletter::count('sent')],
            ]),
            'rows' => array_map(static fn (array $row): array => [
                'cells' => [
                    'subject' => ['text' => $row['subject'], 'sub' => $row['status'] === 'sent'
                        ? 'Sent ' . self::shortDate($row['sent_at'])
                        : 'Last changed ' . self::shortDate($row['updated_at'] ?? $row['created_at'])],
                    'status' => $row['status'] === 'sent' ? ['badge' => 'Sent', 'tone' => 'green'] : ['badge' => 'Draft', 'tone' => 'amber'],
                    'recipients' => $row['status'] === 'sent' ? (string) $row['recipients'] : '',
                ],
                'url' => self::adminUrl('newsletters/' . $row['id']),
            ], $result['items']),
        ];
    }

    protected function sections(?array $row): array
    {
        return [
            ['title' => 'Message', 'description' => '“Dear …” with the reader’s name, the foundation’s sign-off and an unsubscribe link are added for you.', 'fields' => [
                ['name' => 'subject', 'label' => 'Subject', 'required' => true, 'value' => $row['subject'] ?? '', 'placeholder' => 'Join us at the Christmas Outreach 2027', 'hint' => 'What people see in their inbox. Keep it short and clear.'],
                ['name' => 'body', 'label' => 'Message', 'type' => 'richtext', 'required' => true, 'value' => $row['body'] ?? ''],
            ]],
            ['title' => 'Button', 'description' => 'A button under the message, such as “See the event”. Leave empty for none.', 'fields' => [
                ['type' => 'row', 'fields' => [
                    ['name' => 'button_label', 'label' => 'Button text', 'value' => $row['button_label'] ?? '', 'placeholder' => 'See the event'],
                    ['name' => 'button_url', 'label' => 'Button link', 'type' => 'url', 'value' => $row['button_url'] ?? '', 'placeholder' => url('/events')],
                ]],
            ]],
        ];
    }

    protected function rules(?array $row): array
    {
        return [
            'subject' => 'required|string|max:150',
            'body' => 'required|string|max:100000',
            'button_label' => 'nullable|string|max:60',
            'button_url' => 'nullable|url|max:255',
        ];
    }

    protected function messages(): array
    {
        return [
            'subject.required' => 'Please give the newsletter a subject.',
            'body.required' => 'Please write the message.',
            'button_url.url' => 'Please paste a full web address, starting with https://.',
        ];
    }

    protected function prepare(array $data, ?array $row): array
    {
        if (trim(strip_tags((string) $data['body'])) === '') {
            $this->reject('body', 'Please write the message.');
        }
        if (($data['button_label'] ?? null) === null xor ($data['button_url'] ?? null) === null) {
            $this->reject(($data['button_label'] ?? null) === null ? 'button_label' : 'button_url', 'A button needs both its text and its link.');
        }
        if ($row === null) {
            $data['created_by'] = isset($this->user()['id']) ? (int) $this->user()['id'] : null;
        }

        return $data;
    }

    protected function find(int $id): ?array
    {
        return Newsletter::adminFind($id);
    }

    protected function persist(?int $id, array $data): int
    {
        return Newsletter::adminSave($id, $data);
    }

    protected function remove(array $row): void
    {
        Newsletter::adminDelete((int) $row['id']);
    }

    protected function cannotDelete(array $row): ?string
    {
        return $row['status'] === 'sent' ? 'A sent newsletter is kept as a record of what people received.' : null;
    }

    // Screens --------------------------------------------------------

    public function store(Request $request): Response
    {
        $response = parent::store($request);
        $location = (string) $response->header('Location');

        return $this->toAdmin(preg_replace('#^.*?/newsletters/(\d+)/edit$#', 'newsletters/$1', $location) ?? 'newsletters', 'Draft saved. Check it below, send yourself a test, then send it.');
    }

    public function edit(Request $request, string $id): Response
    {
        $newsletter = $this->newsletter($id);
        if ($newsletter['status'] === 'sent') {
            return $this->toAdmin('newsletters/' . $newsletter['id']);
        }

        return parent::edit($request, $id);
    }

    public function update(Request $request, string $id): Response
    {
        $newsletter = $this->newsletter($id);
        if ($newsletter['status'] === 'sent') {
            throw new ValidationException(['subject' => 'This newsletter has been sent, so it cannot be changed.']);
        }
        parent::update($request, $id);

        return $this->toAdmin('newsletters/' . $newsletter['id'], 'Changes saved.');
    }

    /**
     * The newsletter as it will arrive, with the test and send buttons, or, once
     * sent, how many emails have gone out.
     */
    public function show(Request $request, string $id): Response
    {
        $newsletter = $this->newsletter($id);

        return $this->view('admin/newsletters/show', [
            'title' => $newsletter['subject'],
            'newsletter' => $newsletter,
            'audience' => Subscriber::countConfirmed(),
            'counts' => $newsletter['status'] === 'sent' ? EmailQueue::newsletterCounts((int) $newsletter['id']) : null,
            'me' => (string) ($this->user()['email'] ?? ''),
        ]);
    }

    /**
     * The email alone, for the preview frame. Emails need inline styles, so this one
     * page allows them. It loads nothing else.
     */
    public function preview(Request $request, string $id): Response
    {
        $newsletter = $this->newsletter($id);
        $html = Mailer::preview($this->render($newsletter, (string) ($this->user()['name'] ?? ''), url('/newsletter/unsubscribe/example')));

        return Response::html($html, 200, [
            'Content-Security-Policy' => "default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; frame-ancestors 'self'",
            'X-Frame-Options' => 'SAMEORIGIN',
        ]);
    }

    public function test(Request $request, string $id): Response
    {
        $newsletter = $this->newsletter($id);
        $user = $this->user();
        if (empty($user['email'])) {
            throw new NotFoundException();
        }

        $emailId = Mailer::queue((string) $user['email'], (string) ($user['name'] ?? ''), '[Test] ' . $newsletter['subject'], 'newsletter', $this->data($newsletter, (string) ($user['name'] ?? '')), [
            'unsubscribe' => url('/newsletter/unsubscribe/example'),
        ]);
        $result = Mailer::sendDue([$emailId]);

        return $this->toAdmin('newsletters/' . $newsletter['id'], $result['sent'] === 1
            ? 'Test sent to ' . $user['email'] . '. Check your inbox (and the spam folder).'
            : 'The test could not be sent just now. Check the email settings, or try again in a few minutes.');
    }

    /**
     * Send to every confirmed subscriber. Each email is queued with the reader's own
     * unsubscribe link; the first batch goes now, the rest in the background.
     */
    public function send(Request $request, string $id): Response
    {
        $newsletter = $this->newsletter($id);
        if ($newsletter['status'] === 'sent') {
            return $this->toAdmin('newsletters/' . $newsletter['id'], 'This newsletter has already been sent.');
        }
        if ($request->input('confirm') !== '1') {
            throw new ValidationException(['confirm' => 'Tick the box to confirm you want to send it to everyone.']);
        }
        $audience = Subscriber::audience();
        if ($audience === []) {
            throw new ValidationException(['confirm' => 'Nobody has confirmed a subscription yet, so there is no one to send it to.']);
        }

        $ids = [];
        foreach ($audience as $reader) {
            $ids[] = Mailer::queue($reader['email'], $reader['name'], (string) $newsletter['subject'], 'newsletter', $this->data($newsletter, $reader['name']), [
                'unsubscribe' => NewsletterSignup::unsubscribeUrl($reader['token']),
                'unsubscribe_post' => NewsletterSignup::oneClickUrl($reader['token']),
                'newsletter_id' => (int) $newsletter['id'],
            ]);
        }
        Newsletter::markSent((int) $newsletter['id'], count($ids), isset($this->user()['id']) ? (int) $this->user()['id'] : null);
        Mailer::sendDue(array_slice($ids, 0, self::SEND_NOW), self::SEND_NOW);

        return $this->toAdmin('newsletters/' . $newsletter['id'], count($ids) <= self::SEND_NOW
            ? 'Newsletter sent to ' . count($ids) . ' ' . (count($ids) === 1 ? 'person' : 'people') . '.'
            : 'Sending to ' . count($ids) . ' people. The first ' . self::SEND_NOW . ' have gone; the rest follow over the next few minutes.');
    }

    /**
     * Send the next batch now, instead of waiting for the background job.
     */
    public function sendMore(Request $request, string $id): Response
    {
        $newsletter = $this->newsletter($id);
        $result = Mailer::sendDue(EmailQueue::newsletterWaiting((int) $newsletter['id'], 50), 50);

        return $this->toAdmin('newsletters/' . $newsletter['id'], $result['sent'] . ' more sent.');
    }

    /**
     * @param array<string, mixed> $newsletter
     * @return array<string, mixed>
     */
    private function data(array $newsletter, ?string $name): array
    {
        return [
            'name' => $name,
            'body' => Mailer::richText((string) $newsletter['body']),
            'buttonLabel' => $newsletter['button_label'],
            'buttonUrl' => $newsletter['button_url'],
        ];
    }

    /**
     * @param array<string, mixed> $newsletter
     */
    private function render(array $newsletter, ?string $name, string $unsubscribeUrl): string
    {
        return Mailer::render((string) $newsletter['subject'], 'newsletter', $this->data($newsletter, $name), $unsubscribeUrl);
    }

    /**
     * @return array<string, mixed>
     */
    private function newsletter(string $id): array
    {
        return ctype_digit($id) ? (Newsletter::adminFind((int) $id) ?? throw new NotFoundException()) : throw new NotFoundException();
    }
}
