<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Models\Donation;
use App\Models\Donor;
use Core\Exceptions\NotFoundException;
use Core\Request;
use Core\Response;

/**
 * People who have given online. Owners only. Their details stay private; a donor
 * is shown publicly only after ticking a box that is off by default.
 */
final class DonorController extends AdminController
{
    private const PER_PAGE = 25;

    public function index(Request $request): Response
    {
        $page = max(1, (int) $request->query('page', 1));
        $query = (string) $request->query('q', '');
        $result = Donor::adminPage($query, $page, self::PER_PAGE);
        $currency = (string) config('payments.currency', 'NGN');

        $rows = array_map(static fn (array $row): array => [
            'cells' => [
                'name' => ['text' => $row['name'], 'sub' => (string) $row['email']],
                'gifts' => ['text' => money((int) $row['paid_total'], $currency), 'sub' => $row['paid_count'] . ' paid ' . ((int) $row['paid_count'] === 1 ? 'gift' : 'gifts')],
                'public' => $row['show_publicly'] ? ['badge' => 'Agreed to be named', 'tone' => 'green'] : ['badge' => 'Private', 'tone' => 'grey'],
                'date' => date('j M Y', strtotime((string) $row['created_at']) ?: time()),
            ],
            'url' => self::adminUrl('donors/' . $row['id']),
        ], $result['items']);

        return $this->view('admin/list', [
            'title' => 'Donors',
            'intro' => 'People who have given online. Their details are private to the foundation.',
            'notice' => DonationController::notice(),
            'search' => true,
            'query' => $query,
            'columns' => ['name' => 'Donor', 'gifts' => 'Given', 'public' => 'Supporters list', 'date' => 'First gift'],
            'rows' => $rows,
            'total' => $result['total'],
            'empty' => 'No donors yet.',
            'rowLabel' => 'Open',
            'page' => $page,
            'pages' => max(1, (int) ceil($result['total'] / self::PER_PAGE)),
            'baseUrl' => self::adminUrl('donors') . ($query !== '' ? '?' . http_build_query(['q' => $query]) : ''),
        ]);
    }

    public function show(Request $request, string $id): Response
    {
        $donor = ctype_digit($id) ? (Donor::find((int) $id) ?? throw new NotFoundException()) : throw new NotFoundException();

        return $this->view('admin/donors/show', [
            'title' => (string) $donor['name'],
            'donor' => $donor,
            'donations' => Donation::forDonor((int) $donor['id']),
        ]);
    }
}
