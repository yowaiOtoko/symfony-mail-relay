<?php

namespace App\Service\MailRelay;

use App\Entity\MailRelay\MailRelayTenantCredential;
use App\Repository\MailRelay\MailRelayTenantCredentialRepository;
use App\Security\MailRelayApiKeyUser;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class MailRelayTenantCredentialService
{
    public function __construct(
        #[Autowire(service: 'doctrine.orm.mail_relay_entity_manager')]
        private EntityManagerInterface $entityManager,
        private UserPasswordHasherInterface $passwordHasher,
        private LoggerInterface $logger,
    ) {
    }

    public function verifyApiKey(string $odooDatabase, string $plainApiKey): bool
    {
        $cred = $this->getRepository()->findActiveByOdooDatabase($odooDatabase);
        if ($cred === null) {
            return false;
        }

        $user = new MailRelayApiKeyUser($odooDatabase, $cred->getApiKeyHash());

        return $this->passwordHasher->isPasswordValid($user, $plainApiKey);
    }

    /**
     * @return non-empty-string|null Plain API key for Odoo config (only at provision time)
     */
    public function provisionOrRotateCredential(string $odooDatabase): ?string
    {
        try {
            $plainKey = 'mr_' . bin2hex(random_bytes(32));
            $user = new MailRelayApiKeyUser($odooDatabase, '');
            $hash = $this->passwordHasher->hashPassword($user, $plainKey);

            $repo = $this->getRepository();
            $existing = $repo->findOneBy(['odooDatabase' => $odooDatabase]);
            if ($existing instanceof MailRelayTenantCredential) {
                $existing->setApiKeyHash($hash);
                $existing->setRevokedAt(null);
            } else {
                $row = (new MailRelayTenantCredential())
                    ->setOdooDatabase($odooDatabase)
                    ->setApiKeyHash($hash);
                $this->entityManager->persist($row);
            }
            $this->entityManager->flush();

            return $plainKey;
        } catch (\Throwable $e) {
            $this->logger->error('mail_relay tenant credential provision failed', [
                'odoo_database' => $odooDatabase,
                'exception' => $e->getMessage(),
            ]);

            return null;
        }
    }

    private function getRepository(): MailRelayTenantCredentialRepository
    {
        return $this->entityManager->getRepository(MailRelayTenantCredential::class);
    }
}
