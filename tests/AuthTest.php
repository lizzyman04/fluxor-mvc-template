<?php

namespace Tests;

use App\Core\Auth;
use Fluxor\Core\App\Environment;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class AuthTest extends TestCase
{
    protected function setUp(): void
    {
        Environment::set('AUTH_SECRET_KEY', 'test-secret-not-an-example');
    }

    #[DataProvider('unusableSecrets')]
    public function testUnusableSecretIsRefused(string $secret): void
    {
        Environment::set('AUTH_SECRET_KEY', $secret);

        $this->expectException(\RuntimeException::class);
        Auth::assertConfigured();
    }

    public static function unusableSecrets(): array
    {
        return [[''], ['your-super-secret-key'], ['your-super-secret-key-change-this-in-production']];
    }

    public function testTokenRoundTripAndTampering(): void
    {
        $data = ['user_id' => 1, 'name' => 'A|B'];
        $token = Auth::generateToken($data, 'remember');

        $this->assertSame($data, Auth::validateToken($token, 'remember'));
        $this->assertNull(Auth::validateToken($token, 'other'));

        $forged = base64_encode(str_replace('"user_id":1', '"user_id":2', base64_decode($token)));
        $this->assertNull(Auth::validateToken($forged, 'remember'));

        Environment::set('AUTH_SECRET_KEY', 'another-secret');
        $this->assertNull(Auth::validateToken($token, 'remember'));
    }

    #[DataProvider('redirects')]
    public function testOnlyLocalRedirectsAreAccepted(mixed $url, string $expected): void
    {
        $this->assertSame($expected, Auth::localRedirect($url));
    }

    public static function redirects(): array
    {
        return [
            ['/posts?page=2', '/posts?page=2'],
            ['/', '/'],
            ['https://evil.example', '/'],
            ['//evil.example', '/'],
            ['/\\evil.example', '/'],
            ["/\t/evil.example", '/'],
            ["/ok\n", '/'],
            ['javascript:alert(1)', '/'],
            [['/a'], '/'],
            [null, '/'],
        ];
    }
}
