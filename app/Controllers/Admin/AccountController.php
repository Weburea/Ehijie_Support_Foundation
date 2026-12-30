<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Models\User;
use Core\Exceptions\ValidationException;
use Core\Request;
use Core\Response;
use Core\Session;
use Core\Validator;

/**
 * The signed-in person's own account and password.
 */
final class AccountController extends AdminController
{
    public function show(Request $request): Response
    {
        return $this->view('admin/form', [
            'title' => 'My account',
            'intro' => 'Signed in as ' . $this->user()['email'] . ' (' . (User::ROLES[$this->user()['role']] ?? '') . '). Each sign-in also needs a code sent to this email.',
            'action' => self::adminUrl('account/password'),
            'submit' => 'Change password',
            'sections' => [
                ['title' => 'Password', 'description' => 'Use at least 10 characters. A short sentence is easy to remember and hard to guess.', 'fields' => [
                    ['name' => 'current_password', 'label' => 'Current password', 'type' => 'password', 'required' => true, 'autocomplete' => 'current-password'],
                    ['type' => 'row', 'fields' => [
                        ['name' => 'password', 'label' => 'New password', 'type' => 'password', 'required' => true, 'autocomplete' => 'new-password'],
                        ['name' => 'password_confirmation', 'label' => 'New password again', 'type' => 'password', 'required' => true, 'autocomplete' => 'new-password'],
                    ]],
                ]],
            ],
        ]);
    }

    public function updatePassword(Request $request): Response
    {
        $user = $this->user();
        $validator = new Validator($request->all(), [
            'current_password' => 'required|string',
            'password' => 'required|string|min:10|max:200|confirmed',
        ], [
            'password.min' => 'Your new password must be at least 10 characters.',
            'password.confirmed' => 'The two new passwords do not match.',
        ]);
        if ($validator->fails()) {
            throw new ValidationException($validator->errors());
        }
        $data = $validator->validated();

        if (! password_verify((string) $data['current_password'], (string) $user['password_hash'])) {
            throw new ValidationException(['current_password' => 'Your current password is not right.']);
        }

        User::setPassword((int) $user['id'], (string) $data['password']);
        Session::regenerate();

        return $this->toAdmin('account', 'Your password has been changed.');
    }
}
