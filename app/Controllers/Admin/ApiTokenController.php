<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Models\ApiToken;
use Core\Exceptions\NotFoundException;
use Core\Exceptions\ValidationException;
use Core\Request;
use Core\Response;
use Core\Session;
use Core\Validator;

/**
 * Keys for apps and partners that use the API. Owners only. A token is shown
 * once when it is made; only a hash is kept. A token can be revoked at any time.
 */
final class ApiTokenController extends AdminController
{
    private const EXPIRY = ['30' => '30 days', '90' => '90 days', '180' => '6 months', '365' => '1 year'];

    public function index(Request $request): Response
    {
        $result = ApiToken::adminSearch((string) $request->query('q', ''), [], 'id DESC', 1, 100);

        $rows = array_map(static fn (array $row): array => [
            'cells' => [
                'name' => ['text' => $row['name'], 'sub' => 'Made ' . date('j M Y', strtotime((string) $row['created_at']) ?: time())],
                'abilities' => implode(', ', json_decode((string) $row['abilities'], true) ?: []),
                'state' => self::badge($row),
                'used' => $row['last_used_at'] ? date('j M Y, g:i a', strtotime((string) $row['last_used_at']) ?: time()) : 'Never',
            ],
            'url' => self::adminUrl('api-tokens/' . $row['id']),
        ], $result['items']);

        return $this->view('admin/list', [
            'title' => 'API tokens',
            'intro' => 'Keys for apps and partners that read the website’s content, and for the foundation’s own records. Each token is shown once.',
            'actions' => [['Make a token', self::adminUrl('api-tokens/create'), 'plus']],
            'search' => true,
            'query' => (string) $request->query('q', ''),
            'columns' => ['name' => 'Name', 'abilities' => 'Can read', 'state' => 'Status', 'used' => 'Last used'],
            'rows' => $rows,
            'total' => $result['total'],
            'empty' => 'No tokens yet. Public content can be read without one.',
            'rowLabel' => 'Open',
        ]);
    }

    public function create(Request $request): Response
    {
        return $this->view('admin/form', [
            'title' => 'Make a token',
            'crumbs' => [['API tokens', self::adminUrl('api-tokens')]],
            'back' => [self::adminUrl('api-tokens'), 'All tokens'],
            'action' => self::adminUrl('api-tokens'),
            'submit' => 'Make token',
            'sections' => [
                ['title' => 'Token', 'description' => 'Give each app or partner its own token, so one can be revoked without affecting the others.', 'fields' => [
                    ['name' => 'name', 'label' => 'Who it is for', 'required' => true, 'placeholder' => 'Partner app, reporting sheet…'],
                    ['name' => 'abilities[]', 'label' => 'What it can read', 'type' => 'checkboxes', 'options' => ApiToken::ABILITIES, 'value' => ['content:read'],
                        'hint' => 'Choose only what is needed. Donor records are private: tick that box only for the foundation’s own systems.'],
                    ['name' => 'expires', 'label' => 'Stops working after', 'type' => 'radio-cards', 'options' => self::EXPIRY, 'value' => '90'],
                ]],
            ],
        ]);
    }

    public function store(Request $request): Response
    {
        $validator = new Validator($request->all(), [
            'name' => 'required|string|max:120',
            'abilities' => 'required|array|each_in:' . implode(',', array_keys(ApiToken::ABILITIES)),
            'expires' => 'required|in:' . implode(',', array_keys(self::EXPIRY)),
        ], [
            'abilities.required' => 'Choose at least one thing the token can read.',
        ]);
        if ($validator->fails()) {
            throw new ValidationException($validator->errors(), $request->all());
        }
        $data = $validator->validated();

        $issued = ApiToken::issue(
            (string) $data['name'],
            array_values(array_unique(array_map('strval', (array) $data['abilities']))),
            date('Y-m-d H:i:s', strtotime('+' . (int) $data['expires'] . ' days')),
            isset($this->user()['id']) ? (int) $this->user()['id'] : null,
        );
        Session::flash('secret', $issued['token']);

        return $this->toAdmin('api-tokens/' . $issued['id'], 'Token made. Copy it now and keep it somewhere safe: it will not be shown again.');
    }

    public function show(Request $request, string $id): Response
    {
        $token = $this->token($id);

        return $this->view('admin/api-tokens/show', [
            'title' => (string) $token['name'],
            'token' => $token,
            'abilities' => json_decode((string) $token['abilities'], true) ?: [],
            'badge' => self::badge($token),
            'log' => ApiToken::accessLog((int) $token['id']),
        ]);
    }

    public function revoke(Request $request, string $id): Response
    {
        $token = $this->token($id);
        if ($request->input('confirm') !== '1') {
            throw new ValidationException(['confirm' => 'Tick the box to confirm you want to revoke this token.']);
        }

        ApiToken::revoke((int) $token['id']);

        return $this->toAdmin('api-tokens/' . $token['id'], 'Token revoked. It no longer works.');
    }

    /**
     * @param array<string, mixed> $row
     * @return array{badge: string, tone: string}
     */
    private static function badge(array $row): array
    {
        return match (true) {
            $row['revoked_at'] !== null => ['badge' => 'Revoked', 'tone' => 'grey'],
            (strtotime((string) $row['expires_at']) ?: 0) <= time() => ['badge' => 'Expired', 'tone' => 'amber'],
            default => ['badge' => 'Active', 'tone' => 'green'],
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function token(string $id): array
    {
        return ctype_digit($id) ? (ApiToken::adminFind((int) $id) ?? throw new NotFoundException()) : throw new NotFoundException();
    }
}
