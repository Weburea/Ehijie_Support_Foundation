<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Models\Subscriber;
use Core\Exceptions\NotFoundException;
use Core\Exceptions\ValidationException;
use Core\Request;
use Core\Response;

/**
 * People who asked for news by email. Only those who confirmed receive it.
 */
final class SubscriberController extends AdminController
{
    private const PER_PAGE = 50;

    private const TABS = [
        'all' => 'All',
        'confirmed' => 'Confirmed',
        'pending' => 'Not confirmed yet',
        'unsubscribed' => 'Left',
    ];

    public function index(Request $request): Response
    {
        $state = (string) $request->query('tab', 'all');
        $state = isset(self::TABS[$state]) ? $state : 'all';
        $page = max(1, (int) $request->query('page', 1));
        $query = (string) $request->query('q', '');

        $result = Subscriber::adminList($state, $query, $page, self::PER_PAGE);

        $tabs = [];
        foreach (self::TABS as $key => $label) {
            $tabs[] = [
                'label' => $label,
                'url' => self::adminUrl('subscribers' . ($key === 'all' ? '' : '?tab=' . $key)),
                'active' => $state === $key,
                'count' => Subscriber::countState($key),
            ];
        }

        $rows = array_map(static fn (array $row): array => [
            'cells' => [
                'email' => ['text' => $row['email'], 'sub' => (string) ($row['name'] ?? '')],
                'state' => self::badge($row),
                'source' => ucfirst(str_replace(['-', '_'], ' ', (string) ($row['source'] ?? ''))),
                'date' => date('j M Y', strtotime((string) $row['created_at']) ?: time()),
            ],
            'url' => self::adminUrl('subscribers/' . $row['id']),
        ], $result['items']);

        $listQuery = array_filter(['tab' => $state !== 'all' ? $state : null, 'q' => $query !== '' ? $query : null]);

        return $this->view('admin/list', [
            'title' => 'Subscribers',
            'intro' => 'People who asked for news by email, on the sign-up or by ticking the box on the contact and Get involved forms. Only those who confirmed by clicking the link in their email receive newsletters.',
            'actions' => array_merge(
                Subscriber::countConfirmed() === 0 ? [] : [['Download confirmed', self::adminUrl('subscribers/export'), 'download', 'ghost']],
                [['Write a newsletter', self::adminUrl('newsletters/create'), 'send']],
            ),
            'tabs' => $tabs,
            'search' => true,
            'query' => $query,
            'columns' => ['email' => 'Email', 'state' => 'Status', 'source' => 'Signed up on', 'date' => 'Date'],
            'rows' => $rows,
            'total' => $result['total'],
            'empty' => 'No subscribers yet. People who sign up for news on the website appear here.',
            'rowLabel' => 'Open',
            'page' => $page,
            'pages' => max(1, (int) ceil($result['total'] / self::PER_PAGE)),
            'baseUrl' => self::adminUrl('subscribers') . ($listQuery !== [] ? '?' . http_build_query($listQuery) : ''),
        ]);
    }

    public function show(Request $request, string $id): Response
    {
        $subscriber = $this->subscriber($id);

        return $this->view('admin/subscribers/show', [
            'title' => (string) $subscriber['email'],
            'subscriber' => $subscriber,
            'badge' => self::badge($subscriber),
        ]);
    }

    public function destroy(Request $request, string $id): Response
    {
        $subscriber = $this->subscriber($id);
        if ($request->input('confirm') !== '1') {
            throw new ValidationException(['confirm' => 'Tick the box to confirm you want to delete this subscriber.']);
        }

        Subscriber::adminDelete((int) $subscriber['id']);

        return $this->toAdmin('subscribers', 'Subscriber deleted.');
    }

    /**
     * Confirmed subscribers as a CSV file, for a mailing tool.
     */
    public function export(Request $request): Response
    {
        $out = fopen('php://temp', 'r+');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['Email', 'Name', 'Signed up on', 'Confirmed']);
        foreach (Subscriber::confirmedList() as $row) {
            fputcsv($out, array_map([InboxController::class, 'safeCell'], [$row['email'], $row['name'] ?? '', $row['source'] ?? '', $row['confirmed_at']]));
        }
        rewind($out);
        $csv = (string) stream_get_contents($out);
        fclose($out);

        return new Response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="subscribers-' . date('Y-m-d') . '.csv"',
            'Cache-Control' => 'no-store, private',
        ]);
    }

    /**
     * @param array<string, mixed> $row
     * @return array{badge: string, tone: string}
     */
    private static function badge(array $row): array
    {
        return match (true) {
            $row['unsubscribed_at'] !== null => ['badge' => 'Left', 'tone' => 'grey'],
            $row['confirmed_at'] !== null => ['badge' => 'Confirmed', 'tone' => 'green'],
            default => ['badge' => 'Not confirmed yet', 'tone' => 'amber'],
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function subscriber(string $id): array
    {
        return ctype_digit($id) ? (Subscriber::adminFind((int) $id) ?? throw new NotFoundException()) : throw new NotFoundException();
    }
}
