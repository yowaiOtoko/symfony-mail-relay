<?php

namespace App\Service\MailRelay;

use App\Entity\MailRelay\EmailQueue;
use Psr\Log\LoggerInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class BrevoMailSender
{
    private const API_URL = 'https://api.brevo.com/v3/smtp/email';

    public function __construct(
        private HttpClientInterface $httpClient,
        private LoggerInterface $logger,
        private string $brevoApiKey,
        private string $mailerDeliveryAddress = '',
    ) {
    }

    public function send(EmailQueue $email): ?string
    {
        if ($this->brevoApiKey === '') {
            $this->logger->error('Brevo API key not configured');

            return null;
        }

        $payload = $this->buildPayload($email);
        try {
            $response = $this->httpClient->request('POST', self::API_URL, [
                'headers' => [
                    'api-key' => $this->brevoApiKey,
                    'Content-Type' => 'application/json',
                    'Accept' => 'application/json',
                ],
                'json' => $payload,
                'timeout' => 60,
            ]);
            $status = $response->getStatusCode();
            $data = $response->toArray(false);
            if ($status >= 200 && $status < 300) {
                $messageId = $data['messageId'] ?? null;

                return \is_string($messageId) ? $messageId : null;
            }
            $this->logger->warning('Brevo send non-success', [
                'status' => $status,
                'body' => $data,
            ]);
        } catch (\Throwable $e) {
            $this->logger->error('Brevo send exception', [
                'exception' => $e->getMessage(),
            ]);
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    private function buildPayload(EmailQueue $email): array
    {
        $to = array_map('trim', explode(',', $email->getEmailTo()));
        $toList = [];
        foreach ($to as $addr) {
            if ($addr !== '') {
                $toList[] = ['email' => $addr];
            }
        }
        if ($toList === []) {
            $toList[] = ['email' => $email->getEmailTo()];
        }

        $redirect = trim($this->mailerDeliveryAddress);
        if ($redirect !== '') {
            $original = implode(', ', array_map(static fn (array $r) => $r['email'], $toList));
            $toList = [['email' => $redirect]];
            $this->logger->info('mail_relay recipient redirect via MAILER_DELIVERY_ADDRESS', [
                'original' => $original,
                'redirect' => $redirect,
            ]);
        }

        $senderEmail = $email->getEmailFrom() ?? 'noreply@example.com';
        $payload = [
            'sender' => ['email' => $senderEmail],
            'to' => $toList,
        ];
        if ($email->getReplyTo() !== null && $email->getReplyTo() !== '') {
            $payload['replyTo'] = ['email' => $email->getReplyTo()];
        }
        $templateId = $email->getBrevoTemplateId();
        if ($templateId !== null && $templateId !== '' && ctype_digit((string) $templateId)) {
            $payload['templateId'] = (int) $templateId;
            $vars = $email->getTemplateVars();
            if ($vars !== null && $vars !== []) {
                $payload['params'] = $vars;
            }
        } else {
            if ($email->getSubject() !== null) {
                $payload['subject'] = $email->getSubject();
            }
            if ($email->getBodyHtml() !== null) {
                $payload['htmlContent'] = $email->getBodyHtml();
            }
        }

        if ($redirect !== '' && ($payload['htmlContent'] ?? null) !== null) {
            $payload['htmlContent'] = '<p><strong>Original To:</strong> ' . htmlspecialchars($original, \ENT_QUOTES | \ENT_SUBSTITUTE, 'UTF-8') . "</p>\n" . $payload['htmlContent'];
        } elseif ($redirect !== '' && ($payload['subject'] ?? null) !== null) {
            $payload['subject'] = '[dev to: ' . $original . '] ' . $payload['subject'];
        }

        return $payload;
    }
}
