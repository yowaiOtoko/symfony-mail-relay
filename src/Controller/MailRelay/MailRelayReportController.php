<?php

namespace App\Controller\MailRelay;

use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/mail-relay', name: 'mail_relay_report_')]
#[IsGranted('ROLE_MAIL_RELAY_REPORT')]
class MailRelayReportController
{
    public function __construct(
        #[Autowire(service: 'doctrine.dbal.mail_relay_connection')]
        private Connection $connection,
        #[Autowire('%env(int:MAIL_RELAY_RATE_LIMIT_MAX)%')]
        private int $mailRelayRateLimitMax,
    ) {
    }

    #[Route('/stats', name: 'stats', methods: ['GET'])]
    public function stats(): JsonResponse
    {
        $rows = $this->connection->fetchAllAssociative(
            'SELECT state, COUNT(*)::int AS c FROM email_queue GROUP BY state'
        );
        $byState = [];
        foreach ($rows as $row) {
            $byState[$row['state']] = (int) $row['c'];
        }
        $logsToday = (int) $this->connection->fetchOne(
            "SELECT COUNT(*)::int FROM email_log WHERE created_at >= CURRENT_DATE"
        );

        return new JsonResponse([
            'queue_by_state' => $byState,
            'email_logs_today' => $logsToday,
        ]);
    }

    #[Route('/client/{database}/{companyId}', name: 'client', methods: ['GET'], requirements: ['companyId' => '\d+'])]
    public function clientStats(string $database, int $companyId): JsonResponse
    {
        $pending = (int) $this->connection->fetchOne(
            'SELECT COUNT(*)::int FROM email_queue WHERE odoo_database = ? AND company_id = ? AND state = ?',
            [$database, $companyId, 'pending']
        );
        $sentToday = (int) $this->connection->fetchOne(
            "SELECT COUNT(*)::int FROM email_log WHERE odoo_database = ? AND company_id = ? AND event_type = 'sent' AND created_at >= CURRENT_DATE",
            [$database, $companyId]
        );
        $failed = (int) $this->connection->fetchOne(
            'SELECT COUNT(*)::int FROM email_queue WHERE odoo_database = ? AND company_id = ? AND state = ?',
            [$database, $companyId, 'failed']
        );

        return new JsonResponse([
            'odoo_database' => $database,
            'company_id' => $companyId,
            'pending' => $pending,
            'sent_today' => $sentToday,
            'failed_total' => $failed,
        ]);
    }

    #[Route('/queue/status', name: 'queue_status', methods: ['GET'])]
    public function queueStatus(): JsonResponse
    {
        $pending = (int) $this->connection->fetchOne(
            "SELECT COUNT(*)::int FROM email_queue WHERE state = 'pending'"
        );
        $failed = (int) $this->connection->fetchOne(
            "SELECT COUNT(*)::int FROM email_queue WHERE state = 'failed'"
        );
        $sentToday = (int) $this->connection->fetchOne(
            "SELECT COUNT(*)::int FROM email_log WHERE event_type = 'sent' AND created_at >= CURRENT_DATE"
        );

        return new JsonResponse([
            'pending' => $pending,
            'failed' => $failed,
            'sent_today' => $sentToday,
        ]);
    }

    #[Route('/dashboard', name: 'dashboard', methods: ['GET'])]
    public function dashboard(): JsonResponse
    {
        $totalSent = (int) $this->connection->fetchOne(
            "SELECT COUNT(*)::int FROM email_log WHERE event_type = 'sent'"
        );
        $sentLast24h = (int) $this->connection->fetchOne(
            "SELECT COUNT(*)::int FROM email_log WHERE event_type = 'sent' AND created_at >= NOW() - INTERVAL '24 hours'"
        );
        $topSenders = $this->connection->fetchAllAssociative(
            <<<'SQL'
                SELECT odoo_database, company_id, COUNT(*)::int AS sent_count
                FROM email_log
                WHERE event_type = 'sent' AND odoo_database IS NOT NULL AND company_id IS NOT NULL
                GROUP BY odoo_database, company_id
                ORDER BY sent_count DESC
                LIMIT 20
                SQL
        );
        $limit = $this->mailRelayRateLimitMax;
        $tenantsAtRateLimit = $this->connection->fetchAllAssociative(
            <<<'SQL'
                SELECT odoo_database, company_id, COUNT(*)::int AS sent_last_24h
                FROM email_log
                WHERE event_type = 'sent'
                  AND odoo_database IS NOT NULL
                  AND company_id IS NOT NULL
                  AND created_at >= NOW() - INTERVAL '24 hours'
                GROUP BY odoo_database, company_id
                HAVING COUNT(*) >= ?
                ORDER BY sent_last_24h DESC
                SQL,
            [$limit]
        );

        return new JsonResponse([
            'total_sent' => $totalSent,
            'sent_last_24h' => $sentLast24h,
            'rate_limit_max_per_day' => $limit,
            'top_senders' => array_map(static fn (array $r): array => [
                'odoo_database' => $r['odoo_database'],
                'company_id' => (int) $r['company_id'],
                'sent_count' => (int) $r['sent_count'],
            ], $topSenders),
            'tenants_at_rate_limit' => array_map(static fn (array $r): array => [
                'odoo_database' => $r['odoo_database'],
                'company_id' => (int) $r['company_id'],
                'sent_last_24h' => (int) $r['sent_last_24h'],
            ], $tenantsAtRateLimit),
        ]);
    }
}
