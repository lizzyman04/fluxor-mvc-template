<?php

namespace Tests;

use App\Core\Mailer;
use Fluxor\Core\App\Environment;
use PHPUnit\Framework\TestCase;

class MailerTest extends TestCase
{
    private string|false $errorLog;

    protected function setUp(): void
    {
        $this->errorLog = ini_set('error_log', '/dev/null');
        Environment::set('MAIL_USERNAME', '');
        Environment::set('MAIL_PASSWORD', '');
        Environment::set('MAIL_FROM_ADDRESS', 'app@example.com');
        Environment::set('MAIL_FROM_NAME', 'App');
    }

    protected function tearDown(): void
    {
        ini_set('error_log', (string) $this->errorLog);
        Environment::set('MAIL_HOST', '');
    }

    public function testMessageIsDeliveredToTheConfiguredServer(): void
    {
        $process = proc_open(
            [PHP_BINARY, __DIR__ . '/smtp-server.php'],
            [['file', '/dev/null', 'r'], ['pipe', 'w'], ['file', '/dev/null', 'w']],
            $pipes
        );
        [$host, $port] = explode(':', trim((string) fgets($pipes[1])));
        Environment::set('MAIL_HOST', $host);
        Environment::set('MAIL_PORT', (int) $port);

        $mailer = new Mailer();
        $sent = $mailer->send('user@example.com', 'Olá', '<p>Hello &amp; bye</p>');
        unset($mailer); // Closes the connection.
        gc_collect_cycles();
        $session = (string) stream_get_contents($pipes[1]);
        proc_close($process);

        $this->assertTrue($sent);
        $this->assertStringContainsString('RCPT TO:<user@example.com>', $session);
        $this->assertStringContainsString('From: App <app@example.com>', $session);
        $this->assertSame(1, preg_match_all('/^Content-Type: multipart\/alternative/mi', $session));
        $this->assertStringContainsString("\r\nHello & bye\r\n", $session);
    }

    public function testFailuresReturnFalse(): void
    {
        Environment::set('MAIL_HOST', '');
        $this->assertFalse((new Mailer())->send('user@example.com', 'S', 'B'));

        Environment::set('MAIL_HOST', '127.0.0.1');
        Environment::set('MAIL_PORT', 1);
        $this->assertFalse((new Mailer())->send('user@example.com', 'S', 'B'));
        $this->assertFalse((new Mailer())->send("bad\r\nBcc: x@example.com", 'S', 'B'));
    }
}
