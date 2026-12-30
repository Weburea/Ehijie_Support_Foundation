<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Models\Donation;
use App\Services\Payments\DonationService;
use Core\Exceptions\NotFoundException;
use Core\Request;
use Core\Response;

/**
 * Gifts made online. Owners only. Ready now; filled once online giving is switched on.
 */
final class DonationController extends AdminController
{
    private const PER_PAGE = 25;

    private const STATUS_LABELS = [
        'paid' => 'Paid',
        'pending' => 'Waiting for payment',
        'failed' => 'Failed',
        'abandoned' => 'Not completed',
        'refunded' => 'Refunded',
    ];

    private const TONES = ['paid' => 'green', 'pending' => 'amber', 'failed' => 'red', 'abandoned' => 'grey', 'refunded' => 'blue'];

    public function index(Request $request): Response
    {
        $status = $request->query('status');
        $status = is_string($status) && isset(self::STATUS_LABELS[$status]) ? $status : null;
        $page = max(1, (int) $request->query('page', 1));
        $query = (string) $request->query('q', '');
        $result = Donation::adminPage($status, $query, $page, self::PER_PAGE);

        $counts = Donation::countByStatus();
        $tabs = [['label' => 'All', 'url' => self::adminUrl('donations'), 'active' => $status === null, 'count' => array_sum($counts)]];
        foreach (self::STATUS_LABELS as $key => $label) {
            $tabs[] = ['label' => $label, 'url' => self::adminUrl('donations?status=' . $key), 'active' => $status === $key, 'count' => $counts[$key] ?? 0];
        }

        $rows = array_map(static fn (array $row): array => [
            'cells' => [
                'amount' => ['text' => money((int) $row['amount'], (string) $row['currency']), 'sub' => (string) $row['reference']],
                'donor' => ['text' => $row['donor_name'], 'sub' => (string) $row['donor_email']],
                'cause' => $row['program_title'] ?? 'Wherever it is needed most',
                'status' => self::badge((string) $row['status']),
                'date' => date('j M Y, g:i a', strtotime((string) $row['created_at']) ?: time()),
            ],
            'url' => self::adminUrl('donations/' . $row['id']),
        ], $result['items']);

        $totals = Donation::paidTotals();
        $received = $totals === [] ? money(0) : implode(' + ', array_map(static fn (string $currency, int $total): string => money($total, $currency), array_keys($totals), $totals));
        $listQuery = array_filter(['status' => $status, 'q' => $query !== '' ? $query : null]);

        return $this->view('admin/list', [
            'title' => 'Donations',
            'intro' => 'Received so far: ' . $received . ', from ' . ($counts['paid'] ?? 0) . ' paid ' . (($counts['paid'] ?? 0) === 1 ? 'gift' : 'gifts') . '.',
            'notice' => self::notice(),
            'tabs' => $tabs,
            'search' => true,
            'query' => $query,
            'columns' => ['amount' => 'Amount', 'donor' => 'Donor', 'cause' => 'For', 'status' => 'Status', 'date' => 'Made'],
            'rows' => $rows,
            'total' => $result['total'],
            'empty' => 'No donations yet.',
            'rowLabel' => 'Open',
            'page' => $page,
            'pages' => max(1, (int) ceil($result['total'] / self::PER_PAGE)),
            'baseUrl' => self::adminUrl('donations') . ($listQuery !== [] ? '?' . http_build_query($listQuery) : ''),
        ]);
    }

    public function show(Request $request, string $id): Response
    {
        $donation = $this->donation($id);

        return $this->view('admin/donations/show', [
            'title' => money((int) $donation['amount'], (string) $donation['currency']) . ' from ' . $donation['donor_name'],
            'donation' => $donation,
            'badge' => self::badge((string) $donation['status']),
            'notice' => self::notice(),
        ]);
    }

    /**
     * Ask the provider again about a payment that is still waiting.
     */
    public function check(Request $request, string $id): Response
    {
        $donation = $this->donation($id);
        $status = DonationService::make()->confirm((string) $donation['reference']);

        return $this->toAdmin('donations/' . $donation['id'], match ($status) {
            'paid' => 'The provider confirmed the payment. It is marked paid.',
            'failed', 'abandoned' => 'The provider says the payment was not completed.',
            default => 'Still waiting: the provider has not confirmed this payment.',
        });
    }

    /**
     * @return array{badge: string, tone: string}
     */
    public static function badge(string $status): array
    {
        return ['badge' => self::STATUS_LABELS[$status] ?? ucfirst($status), 'tone' => self::TONES[$status] ?? 'grey'];
    }

    /**
     * Whether online giving is on, in words for the top of each giving screen.
     *
     * @return array{title: string, text: string, tone: string, icon: string}
     */
    public static function notice(): array
    {
        return config('features.donations')
            ? ['title' => 'Online giving is on', 'text' => 'Visitors can give on the website. Each gift is marked paid only after the payment provider confirms it.', 'tone' => 'green', 'icon' => 'check-circle']
            : ['title' => 'Online giving is switched off', 'text' => 'Nothing about online giving shows on the website. In Get involved, “Give” stays a form that tells the team what someone would like to give. These screens are ready and will fill up once online giving is switched on.', 'tone' => 'amber', 'icon' => 'lock'];
    }

    /**
     * @return array<string, mixed>
     */
    private function donation(string $id): array
    {
        return ctype_digit($id) ? (Donation::findWithDonor((int) $id) ?? throw new NotFoundException()) : throw new NotFoundException();
    }
}
