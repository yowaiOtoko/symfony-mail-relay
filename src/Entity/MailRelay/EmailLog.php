<?php

namespace App\Entity\MailRelay;

use App\Repository\MailRelay\EmailLogRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: EmailLogRepository::class)]
#[ORM\Table(name: 'email_log')]
class EmailLog
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'queue_id', referencedColumnName: 'id', nullable: true, onDelete: 'SET NULL')]
    private ?EmailQueue $queue = null;

    #[ORM\Column(length: 64, nullable: true)]
    private ?string $odooDatabase = null;

    #[ORM\Column(nullable: true)]
    private ?int $companyId = null;

    #[ORM\Column(length: 30)]
    private string $eventType = '';

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $brevoMessageId = null;

    #[ORM\Column(type: Types::JSON, nullable: true)]
    private ?array $payload = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private ?\DateTimeImmutable $createdAt = null;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getQueue(): ?EmailQueue
    {
        return $this->queue;
    }

    public function setQueue(?EmailQueue $queue): static
    {
        $this->queue = $queue;

        return $this;
    }

    public function getOdooDatabase(): ?string
    {
        return $this->odooDatabase;
    }

    public function setOdooDatabase(?string $odooDatabase): static
    {
        $this->odooDatabase = $odooDatabase;

        return $this;
    }

    public function getCompanyId(): ?int
    {
        return $this->companyId;
    }

    public function setCompanyId(?int $companyId): static
    {
        $this->companyId = $companyId;

        return $this;
    }

    public function getEventType(): string
    {
        return $this->eventType;
    }

    public function setEventType(string $eventType): static
    {
        $this->eventType = $eventType;

        return $this;
    }

    public function getBrevoMessageId(): ?string
    {
        return $this->brevoMessageId;
    }

    public function setBrevoMessageId(?string $brevoMessageId): static
    {
        $this->brevoMessageId = $brevoMessageId;

        return $this;
    }

    public function getPayload(): ?array
    {
        return $this->payload;
    }

    public function setPayload(?array $payload): static
    {
        $this->payload = $payload;

        return $this;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }
}
