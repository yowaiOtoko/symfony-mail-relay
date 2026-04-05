<?php

namespace App\Entity\MailRelay;

use App\Repository\MailRelay\MailRelayTenantCredentialRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: MailRelayTenantCredentialRepository::class)]
#[ORM\Table(name: 'mail_relay_tenant_credential')]
#[ORM\UniqueConstraint(name: 'uniq_mail_relay_odoo_database', columns: ['odoo_database'])]
class MailRelayTenantCredential
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 64)]
    private string $odooDatabase = '';

    #[ORM\Column(length: 255)]
    private string $apiKeyHash = '';

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $revokedAt = null;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getOdooDatabase(): string
    {
        return $this->odooDatabase;
    }

    public function setOdooDatabase(string $odooDatabase): static
    {
        $this->odooDatabase = $odooDatabase;

        return $this;
    }

    public function getApiKeyHash(): string
    {
        return $this->apiKeyHash;
    }

    public function setApiKeyHash(string $apiKeyHash): static
    {
        $this->apiKeyHash = $apiKeyHash;

        return $this;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getRevokedAt(): ?\DateTimeImmutable
    {
        return $this->revokedAt;
    }

    public function setRevokedAt(?\DateTimeImmutable $revokedAt): static
    {
        $this->revokedAt = $revokedAt;

        return $this;
    }

    public function isActive(): bool
    {
        return $this->revokedAt === null;
    }
}
