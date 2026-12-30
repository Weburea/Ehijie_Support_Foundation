<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Models\LoginAttempt;
use App\Models\User;
use App\Services\AdminAuth;
use App\Services\Crypt;
use App\Services\TwoFactor;
use Core\Exceptions\ValidationException;
use Core\Request;
use Core\Response;
use Core\Session;
use Core\Validator;

/**
 * Sign in with a password, then a code from an authenticator app. The first time,
 * the person sets up the app before they can go further.
 */
final class AuthController extends AdminController
{
    private const LOCKED = 'Too many attempts. For your security, please wait 15 minutes and try again.';

    public function showLogin(Request $request): Response
    {
        if (AdminAuth::user() !== null) {
            return $this->toAdmin();
        }

        return $this->view('admin/auth/login', ['title' => 'Sign in']);
    }

    public function login(Request $request): Response
    {
        $validator = new Validator($request->all(), ['email' => 'required|email', 'password' => 'required|string|max:200']);
        if ($validator->fails()) {
            throw new ValidationException($validator->errors(), ['email' => $request->input('email')]);
        }
        ['email' => $email, 'password' => $password] = $validator->validated();

        if (AdminAuth::isLockedOut($email, $request->ip())) {
            throw new ValidationException(['email' => self::LOCKED], ['email' => $email]);
        }

        $user = AdminAuth::checkPassword($email, $password, $request->ip());
        if ($user === null) {
            throw new ValidationException(['email' => 'That email and password do not match an account.'], ['email' => $email]);
        }

        AdminAuth::startTwoFactor((int) $user['id']);

        return $this->toAdmin($user['two_factor_confirmed_at'] === null ? 'two-factor/setup' : 'two-factor');
    }

    public function showTwoFactor(Request $request): Response
    {
        $user = AdminAuth::pendingUser();
        if ($user === null) {
            return $this->toAdmin('login');
        }
        if ($user['two_factor_confirmed_at'] === null) {
            return $this->toAdmin('two-factor/setup');
        }

        return $this->view('admin/auth/two-factor', ['title' => 'Enter your code', 'user' => $user]);
    }

    public function verifyTwoFactor(Request $request): Response
    {
        $user = AdminAuth::pendingUser();
        if ($user === null || $user['two_factor_confirmed_at'] === null) {
            return $this->toAdmin('login');
        }

        if (AdminAuth::isLockedOut((string) $user['email'], $request->ip())) {
            AdminAuth::logout();
            Session::flash('errors', ['email' => self::LOCKED]);

            return $this->toAdmin('login');
        }

        $slice = 0;
        $ok = TwoFactor::verify(Crypt::decrypt((string) $user['two_factor_secret']), (string) $request->input('code', ''), $slice)
            && User::useTwoFactorSlice((int) $user['id'], $slice);

        if (! $ok) {
            LoginAttempt::record((string) $user['email'], $request->ip(), false);
            throw new ValidationException(['code' => 'That code is not right, or it has already been used. Please enter the newest code from your app.']);
        }

        AdminAuth::completeLogin((int) $user['id'], (string) $user['email'], $request->ip());

        return $this->toAdmin();
    }

    public function showSetup(Request $request): Response
    {
        $user = AdminAuth::pendingUser();
        if ($user === null) {
            return $this->toAdmin('login');
        }
        if ($user['two_factor_confirmed_at'] !== null) {
            return $this->toAdmin('two-factor');
        }

        // The new key waits in the session until the person proves their app works.
        $encrypted = Session::get('admin_setup_secret');
        if (! is_string($encrypted)) {
            $encrypted = Crypt::encrypt(TwoFactor::newSecret());
            Session::put('admin_setup_secret', $encrypted);
        }
        $secret = Crypt::decrypt($encrypted);

        return $this->view('admin/auth/two-factor-setup', [
            'title' => 'Set up two-step sign-in',
            'user' => $user,
            'secret' => $secret,
            'uri' => TwoFactor::uri((string) $user['email'], $secret),
        ]);
    }

    public function confirmSetup(Request $request): Response
    {
        $user = AdminAuth::pendingUser();
        $encrypted = Session::get('admin_setup_secret');
        if ($user === null || ! is_string($encrypted)) {
            return $this->toAdmin('login');
        }

        $slice = 0;
        if (! TwoFactor::verify(Crypt::decrypt($encrypted), (string) $request->input('code', ''), $slice)) {
            LoginAttempt::record((string) $user['email'], $request->ip(), false);
            throw new ValidationException(['code' => 'That code is not right. Check that the app shows this account, and enter the newest code.']);
        }

        User::setTwoFactorSecret((int) $user['id'], $encrypted);
        User::confirmTwoFactor((int) $user['id'], $slice);
        Session::forget('admin_setup_secret');
        AdminAuth::completeLogin((int) $user['id'], (string) $user['email'], $request->ip());

        return $this->toAdmin('', 'Two-step sign-in is on. Next time, you will need a code from your app.');
    }

    public function logout(Request $request): Response
    {
        AdminAuth::logout();
        Session::flash('status', 'You have signed out.');

        return $this->toAdmin('login');
    }
}
