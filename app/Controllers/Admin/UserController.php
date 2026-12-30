<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Models\User;
use Core\Exceptions\NotFoundException;
use Core\Exceptions\ValidationException;
use Core\Request;
use Core\Response;
use Core\Session;
use Core\Validator;

/**
 * Staff accounts. Owner only. Uses the shared list and form screens.
 */
final class UserController extends AdminController
{
    public function index(Request $request): Response
    {
        $rows = array_map(static fn (array $user): array => [
            'cells' => [
                'name' => ['text' => $user['name'], 'sub' => $user['email']],
                'role' => ['badge' => User::ROLES[$user['role']] ?? $user['role'], 'tone' => ['owner' => 'red', 'editor' => 'blue', 'support' => 'amber'][$user['role']] ?? 'grey'],
                'status' => (int) $user['is_active'] === 1 ? ['badge' => 'Active', 'tone' => 'green'] : ['badge' => 'Switched off', 'tone' => 'grey'],
                'last_login' => $user['last_login_at'] !== null ? date('j M Y, g:i a', strtotime((string) $user['last_login_at']) ?: time()) : 'Never',
            ],
            'url' => self::adminUrl('users/' . $user['id'] . '/edit'),
        ], User::all());

        return $this->view('admin/list', [
            'title' => 'Users',
            'intro' => 'People who can sign in to manage the website, and what each one can do.',
            'actions' => [['Add a user', self::adminUrl('users/create'), 'plus']],
            'columns' => ['name' => 'Name', 'role' => 'Role', 'status' => 'Status', 'last_login' => 'Last signed in'],
            'rows' => $rows,
            'empty' => 'No users yet.',
            'rowLabel' => 'Edit',
        ]);
    }

    public function create(Request $request): Response
    {
        return $this->form(null);
    }

    public function store(Request $request): Response
    {
        $data = $this->validated($request, null);
        $password = self::temporaryPassword();
        User::create($data['name'], $data['email'], $password, $data['role']);

        Session::flash('status', 'User added. Their temporary password is shown below, once. Share it with them privately. Each time they sign in, a code is also sent to their email.');
        Session::flash('secret', $password);

        return $this->toAdmin('users');
    }

    public function edit(Request $request, string $id): Response
    {
        return $this->form($this->findOrFail($id));
    }

    public function update(Request $request, string $id): Response
    {
        $user = $this->findOrFail($id);
        $data = $this->validated($request, $user);
        $active = $request->input('is_active') === '1';
        $me = (int) $this->user()['id'] === (int) $user['id'];

        if ($me && (! $active || $data['role'] !== 'owner')) {
            throw new ValidationException(['role' => 'You cannot remove your own Owner access or switch off your own account.'], $request->all());
        }
        if ($user['role'] === 'owner' && ($data['role'] !== 'owner' || ! $active) && User::countActiveOwners() <= 1) {
            throw new ValidationException(['role' => 'The website must always have at least one active Owner.'], $request->all());
        }

        User::updateDetails((int) $user['id'], $data['name'], $data['email'], $data['role'], $active);

        return $this->toAdmin('users', 'Changes saved.');
    }

    public function resetPassword(Request $request, string $id): Response
    {
        $user = $this->findOrFail($id);
        $password = self::temporaryPassword();
        User::setPassword((int) $user['id'], $password);
        Session::flash('secret', $password);

        return $this->toAdmin('users/' . $user['id'] . '/edit', 'A new temporary password is shown below, once. Share it with them privately.');
    }

    /**
     * @param array<string, mixed>|null $user
     */
    private function form(?array $user): Response
    {
        $access = [
            ['name' => 'role', 'label' => 'Role', 'type' => 'radio-cards', 'required' => true, 'value' => $user['role'] ?? 'editor', 'options' => User::ROLES, 'hints' => User::ROLE_HINTS],
        ];
        if ($user !== null) {
            $access[] = ['name' => 'is_active', 'label' => 'This account can sign in', 'type' => 'checkbox', 'value' => (string) $user['is_active'], 'hint' => 'Untick to stop this person signing in, without deleting their account.'];
        }

        return $this->view('admin/form', [
            'title' => $user === null ? 'Add a user' : $user['name'],
            'intro' => $user === null ? 'Owners can add other admins. They get a temporary password from you, and a code by email each time they sign in.' : null,
            'crumbs' => [['Users', self::adminUrl('users')]],
            'back' => [self::adminUrl('users'), 'All users'],
            'action' => self::adminUrl($user === null ? 'users' : 'users/' . $user['id']),
            'submit' => $user === null ? 'Add user' : 'Save changes',
            'sections' => [
                ['title' => 'Details', 'description' => 'Their name, and the email they sign in with. Sign-in codes go to this address.', 'fields' => [
                    ['type' => 'row', 'fields' => [
                        ['name' => 'name', 'label' => 'Full name', 'required' => true, 'value' => $user['name'] ?? '', 'autocomplete' => 'off'],
                        ['name' => 'email', 'label' => 'Email address', 'type' => 'email', 'required' => true, 'value' => $user['email'] ?? '', 'autocomplete' => 'off'],
                    ]],
                ]],
                ['title' => 'Access', 'description' => 'What they can see and change in the admin.', 'fields' => $access],
            ],
            'extra' => $user === null ? null : ['admin/users/extra', ['user' => $user]],
        ]);
    }

    /**
     * @param array<string, mixed>|null $user
     * @return array{name: string, email: string, role: string}
     */
    private function validated(Request $request, ?array $user): array
    {
        $validator = new Validator($request->all(), [
            'name' => 'required|string|min:2|max:120',
            'email' => 'required|email|max:190',
            'role' => 'required|in:' . implode(',', array_keys(User::ROLES)),
        ]);
        if ($validator->fails()) {
            throw new ValidationException($validator->errors(), $request->all());
        }
        $data = $validator->validated();

        $existing = User::findByEmail($data['email']);
        if ($existing !== null && ($user === null || (int) $existing['id'] !== (int) $user['id'])) {
            throw new ValidationException(['email' => 'Another user already has this email address.'], $request->all());
        }

        return $data;
    }

    /**
     * @return array<string, mixed>
     */
    private function findOrFail(string $id): array
    {
        return ctype_digit($id) ? (User::find((int) $id) ?? throw new NotFoundException()) : throw new NotFoundException();
    }

    /**
     * Easy to read aloud: no 0/O or 1/l, in groups of four.
     */
    private static function temporaryPassword(): string
    {
        $alphabet = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $groups = [];
        for ($g = 0; $g < 4; $g++) {
            $group = '';
            for ($i = 0; $i < 4; $i++) {
                $group .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
            $groups[] = $group;
        }

        return implode('-', $groups);
    }
}
