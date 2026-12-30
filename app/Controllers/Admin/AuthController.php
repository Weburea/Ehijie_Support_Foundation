<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Models\LoginAttempt;
use App\Models\PasswordReset;
use App\Models\User;
use App\Services\AdminAuth;
use App\Services\Mailer;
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

    public function showForgot(Request $request): Response
    {
        return $this->view('admin/auth/forgot', ['title' => 'Forgot your password?']);
    }

    /**
     * Email a reset link. The reply is the same whether or not the address has an
     * account, so the form cannot be used to find out who works here.
     */
    public function sendReset(Request $request): Response
    {
        $validator = new Validator($request->all(), ['email' => 'required|email']);
        if ($validator->fails()) {
            throw new ValidationException($validator->errors(), ['email' => $request->input('email')]);
        }
        $email = $validator->validated()['email'];

        $user = User::findByEmail($email);
        if ($user !== null && (int) $user['is_active'] === 1 && PasswordReset::recentCount((int) $user['id']) < 3) {
            $token = PasswordReset::create((int) $user['id']);
            $id = Mailer::queue((string) $user['email'], (string) $user['name'], 'Reset your password', 'admin-reset', [
                'name' => $user['name'],
                'url' => url(config('app.admin_path') . '/reset-password/' . $token),
                'minutes' => PasswordReset::MINUTES,
            ]);
            Mailer::sendDue([$id]);
        }

        Session::flash('status', 'If that email belongs to an account, a link to reset the password is on its way. It works for ' . PasswordReset::MINUTES . ' minutes.');

        return $this->toAdmin('forgot-password');
    }

    public function showReset(Request $request, string $token): Response
    {
        $user = PasswordReset::findUser($token);
        if ($user === null) {
            Session::flash('errors', ['email' => 'That reset link has expired or was already used. Please ask for a new one.']);

            return $this->toAdmin('forgot-password');
        }

        return $this->view('admin/auth/reset', ['title' => 'Choose a new password', 'token' => $token, 'user' => $user]);
    }

    public function reset(Request $request, string $token): Response
    {
        $user = PasswordReset::findUser($token);
        if ($user === null) {
            Session::flash('errors', ['email' => 'That reset link has expired or was already used. Please ask for a new one.']);

            return $this->toAdmin('forgot-password');
        }

        $validator = new Validator($request->all(), ['password' => 'required|string|min:10|max:200|confirmed'], [
            'password.min' => 'Your new password must be at least 10 characters.',
            'password.confirmed' => 'The two passwords do not match.',
        ]);
        if ($validator->fails()) {
            throw new ValidationException($validator->errors());
        }

        User::setPassword((int) $user['id'], (string) $validator->validated()['password']);
        PasswordReset::markUsed($token);
        AdminAuth::logout();
        Session::flash('status', 'Your password has been changed. Please sign in with it.');

        return $this->toAdmin('login');
    }

    public function logout(Request $request): Response
    {
        AdminAuth::logout();
        Session::flash('status', 'You have signed out.');

        return $this->toAdmin('login');
    }
}
