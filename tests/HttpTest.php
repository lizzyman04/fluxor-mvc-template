<?php

namespace Tests;

use PHPUnit\Framework\TestCase;

/**
 * Runs a copy of the application, without its .env, against a temporary SQLite
 * database. Local configuration and data are never read or modified.
 */
class HttpTest extends TestCase
{
    /** @var resource|null */
    private static $server = null;
    private static string $dir;
    private static string $base;

    /** @var array<string,string> */
    private array $cookies = [];

    public static function setUpBeforeClass(): void
    {
        $root = dirname(__DIR__);
        self::$dir = sys_get_temp_dir() . '/fluxor_mvc_' . bin2hex(random_bytes(6));
        mkdir(self::$dir . '/sessions', 0777, true);
        foreach (['app', 'db', 'public', 'src'] as $folder) {
            self::copyFolder("{$root}/{$folder}", self::$dir . "/{$folder}");
        }
        copy("{$root}/composer.json", self::$dir . '/composer.json');
        symlink("{$root}/vendor", self::$dir . '/vendor');

        $env = [
            ...getenv(),
            'APP_ENV' => 'testing',
            'APP_DEBUG' => 'false',
            'AUTH_SECRET_KEY' => bin2hex(random_bytes(32)),
            'DB_CONNECTION' => 'sqlite',
            'DB_DATABASE' => self::$dir . '/test.sqlite',
        ];

        $migrate = proc_open(
            [PHP_BINARY, 'vendor/bin/phinx', 'migrate', '-c', 'db/core/phinx.php'],
            [['file', '/dev/null', 'r'], ['file', self::$dir . '/migrate.log', 'w'], ['redirect', 1]],
            $pipes,
            self::$dir,
            $env
        );
        self::assertSame(0, proc_close($migrate), (string) file_get_contents(self::$dir . '/migrate.log'));

        $socket = stream_socket_server('tcp://127.0.0.1:0');
        $address = stream_socket_get_name($socket, false);
        fclose($socket);
        self::$base = "http://{$address}";
        self::$server = proc_open(
            [
                PHP_BINARY, '-d', 'session.save_path=' . self::$dir . '/sessions',
                '-d', 'error_log=' . self::$dir . '/error.log',
                '-S', $address, '-t', 'public', 'public/index.php',
            ],
            [['file', '/dev/null', 'r'], ['file', '/dev/null', 'w'], ['file', self::$dir . '/server.log', 'w']],
            $pipes,
            self::$dir,
            $env
        );

        for ($i = 0; $i < 100; $i++) {
            if ($connection = @stream_socket_client("tcp://{$address}", $code, $message, 0.1)) {
                fclose($connection);
                return;
            }
            usleep(20000);
        }
        self::fail('Test server did not start');
    }

    public static function tearDownAfterClass(): void
    {
        if (self::$server !== null) {
            proc_terminate(self::$server);
            proc_close(self::$server);
        }
        self::removeFolder(self::$dir);
    }

    public function testAccountAndPostLifecycle(): void
    {
        $token = $this->token($this->request('GET', '/auth/register')['body']);
        $anonymousId = $this->cookies['PHPSESSID'];

        $registered = $this->request('POST', '/auth/register', [
            'csrf_token' => $token,
            'name' => 'Test User',
            'email' => 'user@example.com',
            'password' => 'correct horse',
        ]);
        $this->assertSame(201, $registered['status'], $registered['body']);
        $this->assertNotSame($anonymousId, $this->cookies['PHPSESSID'], 'Session ID must change on login');

        $this->assertSame(419, $this->request('POST', '/posts/create', ['title' => 'T', 'content' => 'C'])['status']);
        $created = $this->request('POST', '/posts/create', ['csrf_token' => $token, 'title' => 'T', 'content' => 'C']);
        $this->assertSame(201, $created['status'], $created['body']);

        $list = $this->request('GET', '/posts')['body'];
        $this->assertSame(1, preg_match('/data-id="(\d+)" data-csrf="([^"]+)"/', $list, $button));
        [, $id, $deleteToken] = $button;
        $this->assertStringContainsString("data-csrf=\"{$deleteToken}\"", $this->request('GET', "/posts/{$id}")['body']);

        $this->assertSame(419, $this->request('POST', "/posts/{$id}/delete")['status']);
        $this->assertSame(200, $this->request('GET', "/posts/{$id}")['status']);
        $this->assertSame(200, $this->request('POST', "/posts/{$id}/delete", ['csrf_token' => $deleteToken])['status']);
        $this->assertSame(404, $this->request('GET', "/posts/{$id}")['status']);

        // Non-text input must be treated as missing, never as query operators.
        foreach (['email' => ['!=' => 'x'], 'password' => ['x']] as $field => $value) {
            $attempt = [...['email' => 'user@example.com', 'password' => 'correct horse'], $field => $value];
            $this->assertSame(401, $this->request('POST', '/auth/login', ['csrf_token' => $token, ...$attempt])['status']);
        }
        $this->assertSame(422, $this->request('POST', '/auth/register', [
            'csrf_token' => $token,
            'name' => 'Other',
            'email' => ['!=' => 'x'],
            'password' => 'correct horse',
        ])['status']);

        $this->cookies = [];
        $page = $this->request('GET', '/auth/login?redirect=' . urlencode('//evil.example'))['body'];
        $this->assertStringNotContainsString('evil.example', $page);
        $login = $this->request('POST', '/auth/login', [
            'csrf_token' => $this->token($page),
            'email' => 'user@example.com',
            'password' => 'correct horse',
            'redirect' => 'https://evil.example',
        ]);
        $this->assertSame('/', json_decode($login['body'], true)['data']['redirect']);
    }

    public function testRepeatedFailedLoginsAreThrottled(): void
    {
        $token = $this->token($this->request('GET', '/auth/login')['body']);
        $attempt = fn(string $email) => $this->request('POST', '/auth/login', [
            'csrf_token' => $token,
            'email' => $email,
            'password' => 'wrong',
        ])['status'];

        for ($i = 0; $i < 5; $i++) {
            $this->assertSame(401, $attempt('victim@example.com'));
        }
        $this->assertSame(429, $attempt('victim@example.com'));
        $this->assertSame(429, $attempt('VICTIM@example.com'));
        $this->assertSame(401, $attempt('someone-else@example.com'));
    }

    public function testRegistrationIsValidatedOnTheServer(): void
    {
        $token = $this->token($this->request('GET', '/auth/register')['body']);
        $valid = ['name' => 'N', 'email' => 'new@example.com', 'password' => 'long enough'];

        foreach ([
            ['name' => str_repeat('n', 101)],
            ['email' => 'not-an-email'],
            ['password' => 'short'],
            ['password' => str_repeat('p', 73)],
            ['password' => "nul\0inside"],
        ] as $change) {
            $response = $this->request('POST', '/auth/register', ['csrf_token' => $token, ...$valid, ...$change]);
            $this->assertSame(422, $response['status'], $response['body']);
        }
    }

    public function testOrmSchemaIsCachedAndRefreshedWhenModelsChange(): void
    {
        $token = $this->token($this->request('GET', '/auth/login')['body']);
        $query = fn() => $this->request('POST', '/auth/login', [
            'csrf_token' => $token,
            'email' => 'schema@example.com',
            'password' => 'wrong',
        ])['status'];
        $files = fn() => glob(self::$dir . '/storage/cache/orm_schema_*');

        $this->assertSame(401, $query());
        $before = $files();
        $this->assertCount(1, $before);

        touch(self::$dir . '/src/Models/Post.php', time() - 1000);
        $this->assertSame(401, $query());
        $this->assertCount(1, $files());
        $this->assertNotSame($before, $files());
    }

    #[\PHPUnit\Framework\Attributes\TestWith(['production', 0])]
    #[\PHPUnit\Framework\Attributes\TestWith(['development', 2])]
    public function testDemoUsersAreNotSeededInProduction(string $environment, int $expected): void
    {
        $database = self::$dir . "/seed-{$environment}.sqlite";
        copy(self::$dir . '/test.sqlite', $database);
        $pdo = new \PDO("sqlite:{$database}");
        $pdo->exec('DELETE FROM users');

        $seed = proc_open(
            [PHP_BINARY, 'vendor/bin/phinx', 'seed:run', '-c', 'db/core/phinx.php'],
            [['file', '/dev/null', 'r'], ['file', self::$dir . '/seed.log', 'w'], ['redirect', 1]],
            $pipes,
            self::$dir,
            [...getenv(), 'APP_ENV' => $environment, 'DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => $database]
        );

        $this->assertSame(0, proc_close($seed), (string) file_get_contents(self::$dir . '/seed.log'));
        $this->assertSame($expected, (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn());
    }

    public function testRememberedLoginSurvivesTheSessionUntilRevokedOrExpired(): void
    {
        $this->registerUser('remember@example.com', true);
        $token = $this->cookies['remember_token'];
        $hash = hash('sha256', $token);
        $pdo = new \PDO('sqlite:' . self::$dir . '/test.sqlite');
        $stored = $pdo->query('SELECT * FROM remember_tokens')->fetchAll(\PDO::FETCH_ASSOC);
        $this->assertSame([$hash], array_column($stored, 'token_hash'));
        $this->assertStringNotContainsString($token, json_encode($stored));

        // An idle session ends, but the token starts a new one with fresh data.
        $pdo->exec("UPDATE users SET name = 'Renamed' WHERE email = 'remember@example.com'");
        $this->ageSession(1801);
        $this->assertStringContainsString('Renamed', $this->request('GET', '/')['body']);

        // Expired tokens are refused.
        $restore = $stored[0]['expires_at'];
        $pdo->exec('UPDATE remember_tokens SET expires_at = ' . (time() - 1));
        $this->cookies = ['remember_token' => $token];
        $this->assertSame(302, $this->request('GET', '/posts')['status']);

        $pdo->exec("UPDATE remember_tokens SET expires_at = {$restore}");
        $this->cookies = ['remember_token' => $token];
        $this->assertSame(200, $this->request('GET', '/posts')['status']);

        // Logging out makes a copied token useless.
        $csrf = $this->token($this->request('GET', '/')['body']);
        $this->assertSame(405, $this->request('GET', '/auth/logout')['status']);
        $this->assertSame(419, $this->request('POST', '/auth/logout')['status']);
        $this->assertSame(200, $this->request('GET', '/posts')['status']);
        $this->assertSame(302, $this->request('POST', '/auth/logout', ['csrf_token' => $csrf])['status']);
        $this->cookies = ['remember_token' => $token];
        $this->assertSame(302, $this->request('GET', '/posts')['status']);
    }

    public function testSessionExpiresByInactivityOnly(): void
    {
        $this->registerUser('idle@example.com');

        foreach ([1000, 1000, 1000] as $seconds) {
            $this->ageSession($seconds);
            $this->assertSame(200, $this->request('GET', '/posts')['status']);
        }
        $this->ageSession(1801);
        $this->assertSame(302, $this->request('GET', '/posts')['status']);
    }

    public function testOversizedPostsAreRejected(): void
    {
        $csrf = $this->registerUser('long@example.com');
        $create = fn(string $title, string $content) => $this->request('POST', '/posts/create', [
            'csrf_token' => $csrf,
            'title' => $title,
            'content' => $content,
        ])['status'];

        $this->assertSame(201, $create(str_repeat('é', 255), 'C'));
        $this->assertSame(422, $create(str_repeat('t', 256), 'C'));
        $this->assertSame(422, $create('T', str_repeat('c', 65536)));
    }

    /**
     * Registers and logs in a user. Returns the CSRF token.
     */
    private function registerUser(string $email, bool $remember = false): string
    {
        $csrf = $this->token($this->request('GET', '/auth/register')['body']);
        $response = $this->request('POST', '/auth/register', [
            'csrf_token' => $csrf,
            'name' => 'Test User',
            'email' => $email,
            'password' => 'correct horse',
            ...($remember ? ['remember' => '1'] : []),
        ]);
        $this->assertSame(201, $response['status'], $response['body']);

        return $csrf;
    }

    /**
     * Makes the current session look as if it was last used $seconds earlier.
     */
    private function ageSession(int $seconds): void
    {
        $file = self::$dir . '/sessions/sess_' . $this->cookies['PHPSESSID'];
        $data = preg_replace_callback(
            '/(auth_last_activity\|i:)(\d+)/',
            fn(array $m) => $m[1] . ($m[2] - $seconds),
            (string) file_get_contents($file),
            -1,
            $count
        );
        $this->assertSame(1, $count);
        file_put_contents($file, $data);
    }

    private function token(string $html): string
    {
        $this->assertSame(1, preg_match('/name="csrf_token" value="([^"]+)"/', $html, $m), $html);

        return $m[1];
    }

    /** @return array{status:int,body:string} */
    private function request(string $method, string $path, array $form = []): array
    {
        $ch = curl_init(self::$base . $path);
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_COOKIE => http_build_query($this->cookies, '', '; '),
            CURLOPT_HEADERFUNCTION => function ($ch, string $line): int {
                if (preg_match('/^Set-Cookie: ([^=]+)=([^;]*)/i', $line, $m)) {
                    $this->cookies[$m[1]] = urldecode($m[2]);
                }
                return strlen($line);
            },
        ]);
        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($form));
        }
        $body = curl_exec($ch);
        $this->assertIsString($body, curl_error($ch));

        return ['status' => curl_getinfo($ch, CURLINFO_RESPONSE_CODE), 'body' => $body];
    }

    private static function copyFolder(string $from, string $to): void
    {
        mkdir($to, 0777, true);
        foreach (array_diff(scandir($from), ['.', '..']) as $item) {
            is_dir("{$from}/{$item}")
                ? self::copyFolder("{$from}/{$item}", "{$to}/{$item}")
                : copy("{$from}/{$item}", "{$to}/{$item}");
        }
    }

    private static function removeFolder(string $path): void
    {
        foreach (array_diff(scandir($path), ['.', '..']) as $item) {
            $full = "{$path}/{$item}";
            is_dir($full) && !is_link($full) ? self::removeFolder($full) : unlink($full);
        }
        rmdir($path);
    }
}
