<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Media;
use App\Models\User;
use App\Services\Mailer;
use Core\App;
use Core\Database;
use Core\Request;
use Core\Response;
use Core\Session;
use Core\UploadedFile;
use PHPUnit\Framework\TestCase;

/**
 * Step 4 check: an Editor cannot open an Owner page. Also covers sign-in with
 * emailed codes, lockout, the shared list and form screens, and uploads.
 */
final class AdminTest extends TestCase
{
    private const PASSWORD = 'a long test password';

    protected function setUp(): void
    {
        $_SESSION = [];
        Mailer::$sent = [];
        Database::connection()->exec('DELETE FROM login_attempts');
        foreach (glob(base_path('storage/cache/throttle/*')) ?: [] as $file) {
            unlink($file);
        }
    }

    private function get(string $uri): Response
    {
        return App::instance()->handle(Request::create('GET', $uri));
    }

    /**
     * @param array<string, mixed> $data
     * @param array<string, UploadedFile> $files
     */
    private function post(string $uri, array $data = [], array $files = []): Response
    {
        return App::instance()->handle(Request::create('POST', $uri, $data + ['_token' => Session::token()], [], [], $files));
    }

    /**
     * A new user. Returns [id, email].
     *
     * @return array{0: int, 1: string}
     */
    private function makeUser(string $role): array
    {
        $email = $role . '.' . bin2hex(random_bytes(4)) . '@example.org';

        return [User::create(ucfirst($role) . ' Person', $email, self::PASSWORD, $role), $email];
    }

    /**
     * The code in the newest sign-in email sent to this address.
     */
    private function codeFor(string $email): string
    {
        foreach (array_reverse(Mailer::$sent) as $message) {
            if ($message['to'] === $email && preg_match('/\b(\d{6})\b/', $message['text'], $m)) {
                return $m[1];
            }
        }

        $this->fail('No sign-in code was emailed to ' . $email);
    }

    /**
     * Sign in fully, the way a person would.
     */
    private function signIn(string $role): int
    {
        [$id, $email] = $this->makeUser($role);
        $this->get('/manage/login');
        $this->post('/manage/login', ['email' => $email, 'password' => self::PASSWORD]);
        $this->post('/manage/two-factor', ['code' => $this->codeFor($email)]);

        return $id;
    }

    // Signing in -------------------------------------------------------

    public function testGuestsAreSentToTheSignInPage(): void
    {
        foreach (['/manage', '/manage/users', '/manage/media'] as $uri) {
            $response = $this->get($uri);
            $this->assertSame(302, $response->status(), $uri);
            $this->assertStringEndsWith('/manage/login', (string) $response->header('Location'));
        }
        $this->assertStringContainsString('Sign in', $this->get('/manage/login')->body());
    }

    public function testPasswordThenEmailedCodeSignsIn(): void
    {
        [, $email] = $this->makeUser('owner');
        $this->get('/manage/login');
        $tokenBefore = Session::token();

        $response = $this->post('/manage/login', ['email' => $email, 'password' => self::PASSWORD]);
        $this->assertStringEndsWith('/manage/two-factor', (string) $response->header('Location'));
        $this->assertNotSame($tokenBefore, Session::token(), 'The session changes after the password.');
        $this->assertSame('Your sign-in code', Mailer::$sent[0]['subject']);
        $this->assertStringContainsString('Check your email', $this->get('/manage/two-factor')->body());

        // The password alone does not open the admin, and the code is not kept in plain text.
        $this->assertSame(302, $this->get('/manage')->status());
        $this->assertStringNotContainsString($this->codeFor($email), (string) json_encode($_SESSION));

        $response = $this->post('/manage/two-factor', ['code' => $this->codeFor($email)]);
        $this->assertStringEndsWith('/manage', (string) $response->header('Location'));
        $dashboard = $this->get('/manage');
        $this->assertSame(200, $dashboard->status());
        $this->assertStringContainsString('Owner Person', $dashboard->body());
        $this->assertSame('no-store, private', $dashboard->header('Cache-Control'));
    }

    public function testWrongPasswordAndWrongCodeAreRefused(): void
    {
        [, $email] = $this->makeUser('editor');
        $this->get('/manage/login');

        $this->post('/manage/login', ['email' => $email, 'password' => 'wrong password']);
        $this->assertStringContainsString('That email and password do not match an account.', $this->get('/manage/login')->body());
        $this->assertSame([], Mailer::$sent, 'No code is sent for a wrong password.');

        $this->post('/manage/login', ['email' => $email, 'password' => self::PASSWORD]);
        $wrong = $this->codeFor($email) === '000000' ? '111111' : '000000';
        $this->post('/manage/two-factor', ['code' => $wrong]);
        $this->assertStringContainsString('That code is not right', $this->get('/manage/two-factor')->body());
        $this->assertSame(302, $this->get('/manage')->status());
    }

    public function testACodeWorksOnlyOnceAndANewOneCanBeSent(): void
    {
        [, $email] = $this->makeUser('editor');
        $this->get('/manage/login');
        $this->post('/manage/login', ['email' => $email, 'password' => self::PASSWORD]);
        $first = $this->codeFor($email);

        // Too soon for another code.
        $this->post('/manage/two-factor/resend');
        $this->assertStringContainsString('less than a minute ago', $this->get('/manage/two-factor')->body());
        $this->assertCount(1, Mailer::$sent);

        $_SESSION['admin_code_sent_at'] = time() - 120;
        $this->post('/manage/two-factor/resend');
        $this->assertCount(2, Mailer::$sent);
        $second = $this->codeFor($email);

        if ($first !== $second) {
            $this->post('/manage/two-factor', ['code' => $first]);
            $this->assertSame(302, $this->get('/manage')->status(), 'An older code no longer works.');
        }
        $this->post('/manage/two-factor', ['code' => $second]);
        $this->assertSame(200, $this->get('/manage')->status());

        // Signed out, the same code cannot be used again.
        $this->post('/manage/logout');
        $this->post('/manage/two-factor', ['code' => $second]);
        $this->assertSame(302, $this->get('/manage')->status());
    }

    public function testAnExpiredCodeIsRefused(): void
    {
        [, $email] = $this->makeUser('support');
        $this->get('/manage/login');
        $this->post('/manage/login', ['email' => $email, 'password' => self::PASSWORD]);
        $_SESSION['admin_code_expires'] = time() - 1;

        $this->post('/manage/two-factor', ['code' => $this->codeFor($email)]);

        $this->assertSame(302, $this->get('/manage')->status());
    }

    public function testRepeatedFailuresLockTheAccountOut(): void
    {
        [, $email] = $this->makeUser('owner');
        $this->get('/manage/login');

        for ($i = 0; $i < 5; $i++) {
            $this->post('/manage/login', ['email' => $email, 'password' => 'guess ' . $i]);
        }
        // Even the right password is refused while locked out.
        $this->post('/manage/login', ['email' => $email, 'password' => self::PASSWORD]);

        $this->assertStringContainsString('Too many attempts', $this->get('/manage/login')->body());
        $this->assertNull(Session::get('admin_pending_id'));
        $this->assertSame([], Mailer::$sent);
    }

    public function testSwitchedOffAccountsCannotSignIn(): void
    {
        [$id, $email] = $this->makeUser('editor');
        User::updateDetails($id, 'Editor Person', $email, 'editor', false);
        $this->get('/manage/login');

        $this->post('/manage/login', ['email' => $email, 'password' => self::PASSWORD]);

        $this->assertNull(Session::get('admin_pending_id'));
    }

    // Forgot password -------------------------------------------------

    public function testForgotPasswordSendsALinkThatWorksOnce(): void
    {
        [$id, $email] = $this->makeUser('editor');
        $this->get('/manage/forgot-password');

        $this->post('/manage/forgot-password', ['email' => $email]);
        $this->assertStringContainsString('If that email belongs to an account', $this->get('/manage/forgot-password')->body());
        $this->assertSame('Reset your password', Mailer::$sent[0]['subject']);
        preg_match('#/manage/reset-password/([a-f0-9]{64})#', Mailer::$sent[0]['html'], $m);
        $token = $m[1];

        $this->assertStringContainsString('Choose a new password', $this->get('/manage/reset-password/' . $token)->body());
        $this->post('/manage/reset-password/' . $token, ['password' => 'short', 'password_confirmation' => 'short']);
        $this->assertStringContainsString('at least 10 characters', $this->get('/manage/reset-password/' . $token)->body());

        $this->post('/manage/reset-password/' . $token, ['password' => 'a brand new password', 'password_confirmation' => 'a brand new password']);
        $this->assertTrue(password_verify('a brand new password', (string) User::find($id)['password_hash']));

        // The same link does not work twice.
        $response = $this->get('/manage/reset-password/' . $token);
        $this->assertStringEndsWith('/manage/forgot-password', (string) $response->header('Location'));
    }

    public function testForgotPasswordDoesNotRevealWhoHasAnAccount(): void
    {
        $this->get('/manage/forgot-password');

        $this->post('/manage/forgot-password', ['email' => 'nobody.here@example.org']);

        $this->assertStringContainsString('If that email belongs to an account', $this->get('/manage/forgot-password')->body());
        $this->assertSame([], Mailer::$sent);
    }

    public function testOwnerCanPreviewEveryEmail(): void
    {
        $this->signIn('owner');

        $this->assertStringContainsString('Email design', $this->get('/manage/email-preview')->body());
        $preview = $this->get('/manage/email-preview/contact');
        $this->assertSame(200, $preview->status());
        $this->assertStringContainsString('assets/email/logo.png', $preview->body());
        $this->assertStringContainsString('assets/email/medallion.jpg', $preview->body());
        $this->assertStringNotContainsString('cid:', $preview->body());
    }

    // Roles: the step 4 check ------------------------------------------

    public function testAnEditorCannotOpenAnOwnerPage(): void
    {
        $this->signIn('editor');

        foreach (['/manage/users', '/manage/users/create'] as $uri) {
            $response = $this->get($uri);
            $this->assertSame(403, $response->status(), $uri);
            $this->assertStringContainsString('You do not have access to this page', $response->body());
        }
        $this->assertSame(403, $this->post('/manage/users', ['name' => 'Sneaky', 'email' => 'sneaky@example.org', 'role' => 'owner'])->status());
        $this->assertNull(User::findByEmail('sneaky@example.org'));

        // An editor can use the media library, and the menu does not offer Users.
        $media = $this->get('/manage/media');
        $this->assertSame(200, $media->status());
        $this->assertStringNotContainsString('>Users<', str_replace(["\n", ' '], '', $media->body()));
    }

    public function testSupportCannotOpenEditorPages(): void
    {
        $this->signIn('support');

        $this->assertSame(403, $this->get('/manage/media')->status());
        $this->assertSame(403, $this->get('/manage/users')->status());
        $this->assertSame(200, $this->get('/manage')->status());
    }

    // The shared list and form screens, through Users ------------------

    public function testOwnerManagesUsersWithTheSharedScreens(): void
    {
        $this->signIn('owner');

        $list = $this->get('/manage/users')->body();
        $this->assertStringContainsString('class="adm-table', $list);
        $this->assertStringContainsString('data-label="Role"', $list);

        $form = $this->get('/manage/users/create')->body();
        $this->assertStringContainsString('name="role"', $form);

        $email = 'new.' . bin2hex(random_bytes(3)) . '@example.org';
        $this->post('/manage/users', ['name' => 'Grace Bello', 'email' => $email, 'role' => 'support']);
        $created = User::findByEmail($email);
        $this->assertSame('support', $created['role']);
        $this->assertMatchesRegularExpression('/[A-Za-z0-9]{4}-[A-Za-z0-9]{4}-/', (string) Session::get('secret'));

        $this->post('/manage/users', ['name' => 'Copy', 'email' => $email, 'role' => 'editor']);
        $this->assertStringContainsString('Another user already has this email address.', $this->get('/manage/users/create')->body());
    }

    public function testTheLastOwnerCannotBeRemoved(): void
    {
        Database::connection()->exec("UPDATE users SET is_active = 0 WHERE role = 'owner'");
        $id = $this->signIn('owner');
        $me = User::find($id);

        $this->post('/manage/users/' . $id, ['name' => $me['name'], 'email' => $me['email'], 'role' => 'editor', 'is_active' => '1']);

        $this->assertSame('owner', User::find($id)['role']);
    }

    // Uploads ----------------------------------------------------------

    public function testEditorUploadsAPhotoWithADescription(): void
    {
        $this->signIn('editor');
        $path = tempnam(sys_get_temp_dir(), 'img');
        $image = imagecreatetruecolor(1200, 800);
        imagefill($image, 0, 0, imagecolorallocate($image, 179, 38, 30));
        imagejpeg($image, $path);

        $response = $this->post('/manage/media', ['alt_text' => 'A red test square', 'focus' => 'center'], ['photo' => UploadedFile::local($path, 'red.jpg')]);

        $this->assertSame(303, $response->status());
        $media = Media::findByOriginalName('red.jpg');
        $this->assertSame('A red test square', $media['alt_text']);
        $this->assertSame([480, 960, 1200], array_map('intval', array_keys($media['sizes'])));
        foreach ($media['sizes'] as $file) {
            $this->assertFileExists(base_path('public/' . $file));
            unlink(base_path('public/' . $file));
        }
    }

    public function testUploadsNeedADescriptionAndARealImage(): void
    {
        $this->signIn('editor');
        $path = tempnam(sys_get_temp_dir(), 'txt');
        file_put_contents($path, '<?php echo "not an image";');

        $this->post('/manage/media', ['alt_text' => '', 'focus' => 'center'], ['photo' => UploadedFile::local($path, 'evil.php.jpg')]);
        $this->assertStringContainsString('Please describe the photo', $this->get('/manage/media/upload')->body());

        $this->post('/manage/media', ['alt_text' => 'Not really a photo', 'focus' => 'center'], ['photo' => UploadedFile::local($path, 'evil.php.jpg')]);
        $this->assertStringContainsString('Only JPEG, PNG and WebP images can be uploaded.', $this->get('/manage/media/upload')->body());
        $this->assertNull(Media::findByOriginalName('evil.php.jpg'));
    }
}
