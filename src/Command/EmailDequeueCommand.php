<?php

namespace App\Command;

use App\Entity\MailRelay\EmailLog;
use App\Entity\MailRelay\EmailQueue;
use App\Service\MailRelay\BrevoMailSender;
use App\Service\MailRelay\MailRelayRateLimitService;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

#[AsCommand(name: 'app:emails:dequeue')]
class EmailDequeueCommand extends Command
{
    public function __construct(
        #[Autowire(service: 'doctrine.dbal.mail_relay_connection')]
        private Connection $connection,
        #[Autowire(service: 'doctrine.orm.mail_relay_entity_manager')]
        private EntityManagerInterface $entityManager,
        private MailRelayRateLimitService $rateLimitService,
        private BrevoMailSender $brevoMailSender,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('once', null, InputOption::VALUE_NONE, 'Process at most one email then exit');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $once = (bool) $input->getOption('once');
        $running = true;
        if (\function_exists('pcntl_signal')) {
            pcntl_signal(\SIGTERM, function () use (&$running): void {
                $running = false;
            });
            pcntl_signal(\SIGINT, function () use (&$running): void {
                $running = false;
            });
        }

        do {
            if (\function_exists('pcntl_signal_dispatch')) {
                pcntl_signal_dispatch();
            }
            if (!$running) {
                break;
            }
            $processed = $this->processNext();
            if ($once) {
                break;
            }
            if (!$processed) {
                sleep(3);
            }
        } while ($running && !$once);

        return Command::SUCCESS;
    }

    private function processNext(): bool
    {
        $this->connection->beginTransaction();
        try {
            $row = $this->connection->fetchAssociative(
                <<<'SQL'
                    SELECT * FROM email_queue
                    WHERE state = :pending
                      AND process_after <= NOW()
                    ORDER BY priority DESC, created_at ASC
                    LIMIT 1
                    FOR UPDATE SKIP LOCKED
                    SQL,
                ['pending' => EmailQueue::STATE_PENDING]
            );
            if ($row === false) {
                $this->connection->rollBack();

                return false;
            }
            $id = (int) $row['id'];
            $this->connection->update('email_queue', [
                'state' => EmailQueue::STATE_PROCESSING,
                'updated_at' => (new \DateTimeImmutable())->format('Y-m-d H:i:s.u'),
            ], ['id' => $id]);
            $this->connection->commit();
        } catch (\Throwable) {
            if ($this->connection->isTransactionActive()) {
                $this->connection->rollBack();
            }
            sleep(1);

            return false;
        }

        $email = $this->entityManager->find(EmailQueue::class, $id);
        if (!$email instanceof EmailQueue) {
            return true;
        }

        if (!$this->rateLimitService->canSend($email->getOdooDatabase(), $email->getCompanyId())) {
            $email->setState(EmailQueue::STATE_PENDING);
            $email->setProcessAfter(new \DateTimeImmutable('+30 seconds'));
            $this->entityManager->flush();

            return true;
        }

        $messageId = $this->brevoMailSender->send($email);
        if ($messageId !== null) {
            $email->setState(EmailQueue::STATE_SENT);
            $email->setLastError(null);
            $log = (new EmailLog())
                ->setQueue($email)
                ->setOdooDatabase($email->getOdooDatabase())
                ->setCompanyId($email->getCompanyId())
                ->setEventType('sent')
                ->setBrevoMessageId($messageId)
                ->setPayload(['source' => 'worker']);
            $this->entityManager->persist($log);
        } else {
            $retry = $email->getRetryCount() + 1;
            $email->setRetryCount($retry);
            if ($retry >= $email->getMaxRetries()) {
                $email->setState(EmailQueue::STATE_FAILED);
                $email->setLastError('Brevo send failed after max retries');
                $log = (new EmailLog())
                    ->setQueue($email)
                    ->setOdooDatabase($email->getOdooDatabase())
                    ->setCompanyId($email->getCompanyId())
                    ->setEventType('failed')
                    ->setPayload(['reason' => 'brevo_send_failed']);
                $this->entityManager->persist($log);
            } else {
                $email->setState(EmailQueue::STATE_PENDING);
                $email->setProcessAfter(new \DateTimeImmutable('+60 seconds'));
                $email->setLastError('Brevo send failed, will retry');
            }
        }
        $this->entityManager->flush();

        return true;
    }
}
