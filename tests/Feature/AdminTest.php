<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Media;
use App\Models\User;
use App\Services\Crypt;
use App\Services\TwoFactor;
use Core\App;
use Core\Database;
use Core\Request;
use Core\Response;
use Core\Session;
use Core\UploadedFile;
use PHPUnit\Framework\TestCase;

/**
 * Step 4 check: an Editor cannot open an Owner page. Also covers sign-in with
 * two-step codes, lockout, the shared list and form screens, and uploads.
 */
final class AdminTest extends TestCase
{
    private const PASSWORD = 'a long test password';

    protected function setUp(): void
    {
        $_SESSION = [];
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
     * A user with two-step sign-in already set up. Returns [id, email, secret].
     *
     * @return array{0: int, 1: string, 2: string}
     */
    private function makeUser(string $role, bool $withTwoFactor = true): array
    {
        $email = $role . '.' . bin2hex(random_bytes(4)) . '@example.org';
        $id = User::create(ucfirst($role) . ' Person', $email, self::PASSWORD, $role);
        $secret = TwoFactor::newSecret();
        if ($withTwoFactor) {
            User::setTwoFactorSecret($id, Crypt::encrypt($secret));
            User::confirmTwoFactor($id, 0);
        }

        return [$id, $email, $secret];
    }

    /**
     * Sign in fully, the way a person would.
     */
    private function signIn(string $role): int
    {
        [$id, $email, $secret] = $this->makeUser($role);
        $this->get('/manage/login');
        $this->post('/manage/login', ['email' => $email, 'password' => self::PASSWORD]);
        $this->post('/manage/two-factor', ['code' => TwoFactor::code($secret)]);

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

    public function testPasswordThenCodeSignsIn(): void
    {
        [, $email, $secret] = $this->makeUser('owner');
        $this->get('/manage/login');
        $tokenBefore = Session::token();

        $response = $this->post('/manage/login', ['email' => $email, 'password' => self::PASSWORD]);
        $this->assertStringEndsWith('/manage/two-factor', (string) $response->header('Location'));
        $this->assertNotSame($tokenBefore, Session::token(), 'The session changes after the password.');

        // The password alone does not open the admin.
        $this->assertSame(302, $this->get('/manage')->status());

        $response = $this->post('/manage/two-factor', ['code' => TwoFactor::code($secret)]);
        $this->assertStringEndsWith('/manage', (string) $response->header('Location'));
        $dashboard = $this->get('/manage');
        $this->assertSame(200, $dashboard->status());
        $this->assertStringContainsString('Owner Person', $dashboard->body());
        $this->assertSame('no-store, private', $dashboard->header('Cache-Control'));
    }

    public function testWrongPasswordAndWrongCodeAreRefused(): void
    {
        [, $email, $secret] = $this->makeUser('editor');
        $this->get('/manage/login');

        $this->post('/manage/login', ['email' => $email, 'password' => 'wrong password']);
        $this->assertStringContainsString('That email and password do not match an account.', $this->get('/manage/login')->body());

        $this->post('/manage/login', ['email' => $email, 'password' => self::PASSWORD]);
        $this->post('/manage/two-factor', ['code' => '000000' === TwoFactor::code($secret) ? '111111' : '000000']);
        $this->assertStringContainsString('That code is not right', $this->get('/manage/two-factor')->body());
        $this->assertSame(302, $this->get('/manage')->status());
    }

    public function testACodeCannotBeUsedTwice(): void
    {
        [, $email, $secret] = $this->makeUser('editor');
        $code = TwoFactor::code($secret);

        $this->get('/manage/login');
        $this->post('/manage/login', ['email' => $email, 'password' => self::PASSWORD]);
        $this->post('/manage/two-factor', ['code' => $code]);
        $this->assertSame(200, $this->get('/manage')->status());

        $this->post('/manage/logout');
        $_SESSION = [];
        $this->get('/manage/login');
        $this->post('/manage/login', ['email' => $email, 'password' => self::PASSWORD]);
        $this->post('/manage/two-factor', ['code' => $code]);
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
    }

    public function testFirstSignInSetsUpTwoStepSignIn(): void
    {
        [$id, $email] = $this->makeUser('support', withTwoFactor: false);
        $this->get('/manage/login');

        $response = $this->post('/manage/login', ['email' => $email, 'password' => self::PASSWORD]);
        $this->assertStringEndsWith('/manage/two-factor/setup', (string) $response->header('Location'));

        $page = $this->get('/manage/two-factor/setup')->body();
        $this->assertStringContainsString('otpauth://totp/', $page);
        $secret = Crypt::decrypt((string) Session::get('admin_setup_secret'));

        $this->post('/manage/two-factor/setup', ['code' => TwoFactor::code($secret)]);

        $this->assertSame(200, $this->get('/manage')->status());
        $user = User::find($id);
        $this->assertNotNull($user['two_factor_confirmed_at']);
        $this->assertNotSame($secret, $user['two_factor_secret'], 'The secret is stored encrypted.');
        $this->assertSame($secret, Crypt::decrypt((string) $user['two_factor_secret']));
    }

    public function testSwitchedOffAccountsCannotSignIn(): void
    {
        [$id, $email] = $this->makeUser('editor');
        User::updateDetails($id, 'Editor Person', $email, 'editor', false);
        $this->get('/manage/login');

        $this->post('/manage/login', ['email' => $email, 'password' => self::PASSWORD]);

        $this->assertNull(Session::get('admin_pending_id'));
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
        $this->assertStringContainsString('class="admin-table', $list);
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
