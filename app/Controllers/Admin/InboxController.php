<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Models\Submission;
use App\Models\SubmissionReply;
use App\Models\Subscriber;
use App\Services\Mailer;
use App\Services\Settings;
use App\Services\SubmissionText;
use Core\Exceptions\NotFoundException;
use Core\Exceptions\ValidationException;
use Core\Request;
use Core\Response;
use Core\Validator;

/**
 * Every message and offer from the website's forms, with a status and notes
 * for follow-up, a spreadsheet export, and delete for when someone asks.
 */
final class InboxController extends AdminController
{
    private const PER_PAGE = 25;

    public function index(Request $request): Response
    {
        $type = $request->query('type');
        $type = is_string($type) && isset(SubmissionText::TYPES[$type]) ? $type : null;
        $page = max(1, (int) $request->query('page', 1));
        $query = (string) $request->query('q', '');

        $result = Submission::adminSearch($query, $type !== null ? ['type' => $type] : [], 'created_at DESC, id DESC', $page, self::PER_PAGE);

        $tabs = [['label' => 'All', 'url' => self::adminUrl('inbox'), 'active' => $type === null, 'count' => Submission::count()]];
        foreach (SubmissionText::TYPES as $key => $label) {
            $tabs[] = ['label' => $label . 's', 'url' => self::adminUrl('inbox?type=' . $key), 'active' => $type === $key, 'count' => Submission::count($key)];
        }

        $typeTones = ['contact' => 'blue', 'volunteer' => 'green', 'partner' => 'amber', 'give' => 'red'];
        $statusTones = Submission::TONES;

        $rows = array_map(static function (array $row) use ($typeTones, $statusTones): array {
            $payload = json_decode((string) $row['payload'], true) ?: [];

            return [
                'cells' => [
                    'from' => ['text' => $row['name'], 'sub' => (string) ($row['email'] ?? '')],
                    'type' => ['badge' => SubmissionText::TYPES[$row['type']] ?? $row['type'], 'tone' => $typeTones[$row['type']] ?? 'grey'],
                    'about' => mb_strimwidth(SubmissionText::summary((string) $row['type'], $payload), 0, 80, '…'),
                    'status' => ['badge' => Submission::STATUSES[$row['status']] ?? $row['status'], 'tone' => $statusTones[$row['status']] ?? 'grey'],
                    'date' => date('j M, g:i a', strtotime((string) $row['created_at']) ?: time()),
                ],
                'url' => self::adminUrl('inbox/' . $row['id']),
            ];
        }, $result['items']);

        $listQuery = array_filter(['type' => $type, 'q' => $query !== '' ? $query : null]);

        return $this->view('admin/list', [
            'title' => 'Inbox',
            'intro' => 'Messages from the contact form, and offers to volunteer, partner or give.',
            'actions' => $result['total'] === 0 ? [] : [['Download as spreadsheet', self::adminUrl('inbox/export' . ($type !== null ? '?type=' . $type : '')), 'download', 'ghost']],
            'tabs' => $tabs,
            'search' => true,
            'query' => $query,
            'columns' => ['from' => 'From', 'type' => 'Type', 'about' => 'About', 'status' => 'Status', 'date' => 'Received'],
            'rows' => $rows,
            'total' => $result['total'],
            'empty' => 'No messages yet. Entries from the website’s forms appear here.',
            'rowLabel' => 'Open',
            'page' => $page,
            'pages' => max(1, (int) ceil($result['total'] / self::PER_PAGE)),
            'baseUrl' => self::adminUrl('inbox') . ($listQuery !== [] ? '?' . http_build_query($listQuery) : ''),
        ]);
    }

    public function show(Request $request, string $id): Response
    {
        $entry = $this->entry($id);
        Submission::markRead((int) $entry['id']);
        if ($entry['status'] === 'new') {
            $entry['status'] = 'read';
        }

        $payload = json_decode((string) $entry['payload'], true) ?: [];
        $typeLabel = SubmissionText::TYPES[$entry['type']] ?? $entry['type'];

        return $this->view('admin/inbox/show', [
            'title' => $entry['name'],
            'entry' => $entry,
            'typeLabel' => $typeLabel,
            'answers' => SubmissionText::describe((string) $entry['type'], $payload),
            'replies' => SubmissionReply::forSubmission((int) $entry['id']),
            'replySubject' => self::replySubject($typeLabel),
            'newsletter' => Subscriber::stateOf($entry['email'] ?? null),
        ]);
    }

    /**
     * Email the person from the inbox. The reply is kept with their entry, and goes
     * out from the website's email address; their answer comes back to the public
     * email once that is set in Settings.
     */
    public function reply(Request $request, string $id): Response
    {
        $entry = $this->entry($id);
        if (empty($entry['email'])) {
            throw new ValidationException(['reply' => 'This person did not give an email address. Please call or message them instead.']);
        }

        $validator = new Validator($request->all(), [
            'subject' => 'required|string|max:190',
            'reply' => 'required|string|min:2|max:10000',
        ], [
            'subject.required' => 'Please give the email a subject.',
            'reply.required' => 'Please write your reply.',
        ]);
        if ($validator->fails()) {
            throw new ValidationException($validator->errors(), $request->all(), 'reply');
        }
        $data = $validator->validated();

        $payload = json_decode((string) $entry['payload'], true) ?: [];
        $original = SubmissionText::describe((string) $entry['type'], $payload)['Message'] ?? null;
        $replyTo = Settings::confirmed('contact_email');

        $emailId = Mailer::queue((string) $entry['email'], (string) $entry['name'], $data['subject'], 'reply', [
            'name' => $entry['name'],
            'body' => $data['reply'],
            'sender' => (string) ($this->user()['name'] ?? 'The team'),
            'original' => $original,
            'received' => date('j F Y', strtotime((string) $entry['created_at']) ?: time()),
            'canReply' => $replyTo !== '',
        ], ['reply_to' => $replyTo !== '' ? $replyTo : null]);

        SubmissionReply::create((int) $entry['id'], isset($this->user()['id']) ? (int) $this->user()['id'] : null, $data['subject'], $data['reply'], $emailId);
        Submission::markReplied((int) $entry['id']);
        $result = Mailer::sendDue([$emailId]);

        return $this->toAdmin(
            'inbox/' . $entry['id'],
            $result['sent'] === 1
                ? 'Reply sent to ' . $entry['email'] . '.'
                : 'Reply saved, but the email could not be sent just now. It will be tried again automatically.',
        );
    }

    private static function replySubject(string $typeLabel): string
    {
        return 'Re: your ' . mb_strtolower($typeLabel) . ' to the Ehijie Ebhodaghe Love Support Foundation';
    }

    public function update(Request $request, string $id): Response
    {
        $entry = $this->entry($id);
        $validator = new Validator($request->all(), [
            'status' => 'required|in:' . implode(',', array_keys(Submission::STATUSES)),
            'notes' => 'nullable|string|max:5000',
        ]);
        if ($validator->fails()) {
            throw new ValidationException($validator->errors(), $request->all());
        }

        Submission::updateStatus((int) $entry['id'], $validator->validated()['status'], $validator->validated()['notes']);

        return $this->toAdmin('inbox/' . $entry['id'], 'Saved.');
    }

    /**
     * Remove a person's entry, for example when they ask for their data to be deleted.
     */
    public function destroy(Request $request, string $id): Response
    {
        $entry = $this->entry($id);
        if ($request->input('confirm') !== '1') {
            throw new ValidationException(['confirm' => 'Tick the box to confirm you want to delete this entry.']);
        }

        Submission::adminDelete((int) $entry['id']);

        return $this->toAdmin('inbox', 'Entry deleted.');
    }

    /**
     * A CSV file that opens in Excel or Google Sheets.
     */
    public function export(Request $request): Response
    {
        $type = $request->query('type');
        $type = is_string($type) && isset(SubmissionText::TYPES[$type]) ? $type : null;
        $entries = Submission::forExport($type);

        $rows = [];
        $questions = [];
        foreach ($entries as $entry) {
            $answers = SubmissionText::describe((string) $entry['type'], json_decode((string) $entry['payload'], true) ?: []);
            $questions = array_unique(array_merge($questions, array_keys($answers)));
            $rows[] = [$entry, $answers];
        }

        $out = fopen('php://temp', 'r+');
        fwrite($out, "\xEF\xBB\xBF"); // So Excel reads the letters correctly.
        fputcsv($out, array_merge(['Received', 'Type', 'Name', 'Email', 'Phone', 'Status'], $questions, ['Notes']));
        foreach ($rows as [$entry, $answers]) {
            $line = [
                $entry['created_at'],
                SubmissionText::TYPES[$entry['type']] ?? $entry['type'],
                $entry['name'],
                $entry['email'] ?? '',
                $entry['phone'] ?? '',
                Submission::STATUSES[$entry['status']] ?? $entry['status'],
            ];
            foreach ($questions as $question) {
                $line[] = $answers[$question] ?? '';
            }
            $line[] = $entry['notes'] ?? '';
            fputcsv($out, array_map([self::class, 'safeCell'], $line));
        }
        rewind($out);
        $csv = (string) stream_get_contents($out);
        fclose($out);

        $name = 'inbox-' . ($type ?? 'all') . '-' . date('Y-m-d') . '.csv';

        return new Response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $name . '"',
            'Cache-Control' => 'no-store, private',
        ]);
    }

    /**
     * Stop spreadsheet apps from treating a visitor's text as a formula.
     */
    public static function safeCell(mixed $value): string
    {
        $value = (string) $value;

        return preg_match('/^[=+\-@\t\r]/', $value) ? "'" . $value : $value;
    }

    /**
     * @return array<string, mixed>
     */
    private function entry(string $id): array
    {
        return ctype_digit($id) ? (Submission::adminFind((int) $id) ?? throw new NotFoundException()) : throw new NotFoundException();
    }
}
