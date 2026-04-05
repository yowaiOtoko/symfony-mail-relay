<?php

namespace App\Service\MailRelay;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\RateLimiter\RateLimiterFactory;

class MailRelayRateLimitService
{
    public function __construct(
        #[Autowire(service: 'limiter.mail_relay_outbound')]
        private RateLimiterFactory $limiterFactory,
    ) {
    }

    public function canSend(string $database, int $companyId): bool
    {
        $key = $database . '-' . $companyId;
        $limiter = $this->limiterFactory->create($key);

        return $limiter->consume(1)->isAccepted();
    }
}
