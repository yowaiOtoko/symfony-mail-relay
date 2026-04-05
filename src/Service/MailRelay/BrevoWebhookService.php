<?php

namespace App\Service\MailRelay;

use App\Entity\MailRelay\EmailLog;
use App\Entity\MailRelay\EmailQueue;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

class BrevoWebhookService
{
    public function __construct(
        #[Autowire(service: 'doctrine.dbal.mail_relay_connection')]
        private Connection $connection,
        #[Autowire(service: 'doctrine.orm.mail_relay_entity_manager')]
        private EntityManagerInterface $entityManager,
        private LoggerInterface $logger,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public function processEvent(array $data): void
    {
        $event = isset($data['event']) && \is_string($data['event']) ? $data['event'] : 'unknown';
        $messageId = null;
        if (isset($data['message-id']) && \is_string($data['message-id'])) {
            $messageId = $data['message-id'];
        } elseif (isset($data['messageId']) && \is_string($data['messageId'])) {
            $messageId = $data['messageId'];
        }
        $queueId = null;
        if ($messageId !== null) {
            $queueId = $this->connection->fetchOne(
                'SELECT queue_id FROM email_log WHERE brevo_message_id = ? AND event_type = ? ORDER BY id DESC LIMIT 1',
                [$messageId, 'sent']
            );
            $queueId = $queueId !== false ? (int) $queueId : null;
        }
        $log = (new EmailLog())
            ->setEventType($this->normalizeEventType($event))
            ->setBrevoMessageId($messageId)
            ->setPayload($data);
        if ($queueId !== null) {
            $queue = $this->entityManager->find(EmailQueue::class, $queueId);
            if ($queue !== null) {
                $log->setQueue($queue);
                $log->setOdooDatabase($queue->getOdooDatabase());
                $log->setCompanyId($queue->getCompanyId());
            }
        }
        try {
            $this->entityManager->persist($log);
            $this->entityManager->flush();
        } catch (\Throwable $e) {
            $this->logger->error('mail_relay webhook persist failed', ['exception' => $e->getMessage()]);
        }
    }

    private function normalizeEventType(string $event): string
    {
        return match (strtolower($event)) {
            'delivered', 'request' => 'delivered',
            'hard_bounce', 'hardbounce', 'bounce' => 'bounced',
            'spam', 'complaint' => 'complained',
            'opened', 'open' => 'opened',
            default => $event,
        };
    }
}
