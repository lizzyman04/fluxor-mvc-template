<?php

namespace App\Core;

use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;
use Symfony\Component\Mailer\Transport\TransportInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\Exception\ExceptionInterface as MimeException;

/**
 * Sends email through the SMTP server configured in the MAIL_* variables.
 */
class Mailer
{
    private ?TransportInterface $transport;

    public function __construct(?TransportInterface $transport = null)
    {
        $this->transport = $transport ?? self::smtpTransport();
    }

    /**
     * Returns false, and logs the reason, when the message was not accepted.
     */
    public function send(string $to, string $subject, string $htmlBody, ?string $textBody = null): bool
    {
        if ($this->transport === null) {
            error_log('Mail not configured (MAIL_HOST is empty). Message skipped.');
            return false;
        }

        try {
            $email = (new Email())
                ->from(new Address(
                    (string) (env('MAIL_FROM_ADDRESS') ?: 'noreply@example.com'),
                    (string) env('MAIL_FROM_NAME', 'Fluxor App')
                ))
                ->to($to)
                ->subject($subject)
                ->html($htmlBody)
                ->text($textBody ?? html_entity_decode(strip_tags($htmlBody), ENT_QUOTES | ENT_HTML5, 'UTF-8'));

            $this->transport->send($email);

            return true;
        } catch (TransportExceptionInterface | MimeException $e) {
            error_log('Mail not sent: ' . $e->getMessage());
            return false;
        }
    }

    public function sendTemplate(string $to, string $template, array $data = []): bool
    {
        $subject = $data['subject'] ?? 'Message from Fluxor App';
        $htmlBody = $this->renderTemplate($template, $data);
        return $this->send($to, $subject, $htmlBody);
    }

    private static function smtpTransport(): ?TransportInterface
    {
        $host = (string) env('MAIL_HOST', '');
        if ($host === '') {
            return null;
        }

        $port = (int) (env('MAIL_PORT') ?: 587);
        // Port 465 is TLS from the start; others upgrade with STARTTLS when offered.
        $transport = new EsmtpTransport($host, $port, $port === 465);
        $transport->setUsername((string) env('MAIL_USERNAME', ''));
        $transport->setPassword((string) env('MAIL_PASSWORD', ''));

        return $transport;
    }

    private function renderTemplate(string $template, array $data): string
    {
        extract($data);
        ob_start();
        include base_path("src/Views/emails/{$template}.php");
        return ob_get_clean();
    }
}
