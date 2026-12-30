<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Models\LoginAttempt;
use App\Services\AdminAuth;
use Core\Exceptions\ValidationException;
use Core\Request;
use Core\Response;
use Core\Session;
use Core\Validator;

/**
 * Sign in with a password, then a 6-digit code emailed to the person.
 */
final class AuthController extends AdminController
{
    private const LOCKED = 'Too many attempts. For your security, please wait 15 minutes and try again.';

    private const NOT_SENT = 'We could not send the code. Please check the email settings in .env (MAIL_PASSWORD), then use “Send a new code”.';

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
        if (! AdminAuth::sendCode($user)) {
            Session::flash('errors', ['code' => self::NOT_SENT]);
        }

        return $this->toAdmin('two-factor');
    }

    public function showTwoFactor(Request $request): Response
    {
        $user = AdminAuth::pendingUser();
        if ($user === null) {
            return $this->toAdmin('login');
        }

        return $this->view('admin/auth/two-factor', ['title' => 'Check your email', 'user' => $user]);
    }

    public function verifyTwoFactor(Request $request): Response
    {
        $user = AdminAuth::pendingUser();
        if ($user === null) {
            return $this->toAdmin('login');
        }

        if (AdminAuth::isLockedOut((string) $user['email'], $request->ip())) {
            AdminAuth::logout();
            Session::flash('errors', ['email' => self::LOCKED]);

            return $this->toAdmin('login');
        }

        if (! AdminAuth::checkCode((string) $request->input('code', ''))) {
            LoginAttempt::record((string) $user['email'], $request->ip(), false);
            throw new ValidationException(['code' => 'That code is not right, or it has expired. Check the newest email, or send a new code.']);
        }

        AdminAuth::completeLogin((int) $user['id'], (string) $user['email'], $request->ip());

        return $this->toAdmin();
    }

    public function resendCode(Request $request): Response
    {
        $user = AdminAuth::pendingUser();
        if ($user === null) {
            return $this->toAdmin('login');
        }

        if (AdminAuth::secondsSinceCode() < 60) {
            throw new ValidationException(['code' => 'A code was sent less than a minute ago. Please check your inbox and spam folder first.']);
        }

        if (! AdminAuth::sendCode($user)) {
            throw new ValidationException(['code' => self::NOT_SENT]);
        }

        Session::flash('status', 'A new code is on its way to ' . $user['email'] . '.');

        return $this->toAdmin('two-factor');
    }

    public function logout(Request $request): Response
    {
        AdminAuth::logout();
        Session::flash('status', 'You have signed out.');

        return $this->toAdmin('login');
    }
}
