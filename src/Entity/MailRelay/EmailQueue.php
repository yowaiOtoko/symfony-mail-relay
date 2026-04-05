<?php

namespace App\Entity\MailRelay;

use App\Repository\MailRelay\EmailQueueRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: EmailQueueRepository::class)]
#[ORM\Table(name: 'email_queue')]
#[ORM\HasLifecycleCallbacks]
class EmailQueue
{
    public const STATE_PENDING = 'pending';

    public const STATE_PROCESSING = 'processing';

    public const STATE_SENT = 'sent';

    public const STATE_FAILED = 'failed';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 64)]
    private string $odooDatabase = '';

    #[ORM\Column]
    private int $companyId = 0;

    #[ORM\Column(length: 20)]
    private string $state = self::STATE_PENDING;

    #[ORM\Column(type: Types::TEXT)]
    private string $emailTo = '';

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $emailFrom = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $replyTo = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $subject = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $bodyHtml = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $brevoTemplateId = null;

    #[ORM\Column(type: Types::JSON, nullable: true)]
    private ?array $templateVars = null;

    #[ORM\Column]
    private int $priority = 10;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private ?\DateTimeImmutable $processAfter = null;

    #[ORM\Column]
    private int $retryCount = 0;

    #[ORM\Column]
    private int $maxRetries = 5;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $lastError = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private ?\DateTimeImmutable $updatedAt = null;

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

    public function getCompanyId(): int
    {
        return $this->companyId;
    }

    public function setCompanyId(int $companyId): static
    {
        $this->companyId = $companyId;

        return $this;
    }

    public function getState(): string
    {
        return $this->state;
    }

    public function setState(string $state): static
    {
        $this->state = $state;

        return $this;
    }

    public function getEmailTo(): string
    {
        return $this->emailTo;
    }

    public function setEmailTo(string $emailTo): static
    {
        $this->emailTo = $emailTo;

        return $this;
    }

    public function getEmailFrom(): ?string
    {
        return $this->emailFrom;
    }

    public function setEmailFrom(?string $emailFrom): static
    {
        $this->emailFrom = $emailFrom;

        return $this;
    }

    public function getReplyTo(): ?string
    {
        return $this->replyTo;
    }

    public function setReplyTo(?string $replyTo): static
    {
        $this->replyTo = $replyTo;

        return $this;
    }

    public function getSubject(): ?string
    {
        return $this->subject;
    }

    public function setSubject(?string $subject): static
    {
        $this->subject = $subject;

        return $this;
    }

    public function getBodyHtml(): ?string
    {
        return $this->bodyHtml;
    }

    public function setBodyHtml(?string $bodyHtml): static
    {
        $this->bodyHtml = $bodyHtml;

        return $this;
    }

    public function getBrevoTemplateId(): ?string
    {
        return $this->brevoTemplateId;
    }

    public function setBrevoTemplateId(?string $brevoTemplateId): static
    {
        $this->brevoTemplateId = $brevoTemplateId;

        return $this;
    }

    public function getTemplateVars(): ?array
    {
        return $this->templateVars;
    }

    public function setTemplateVars(?array $templateVars): static
    {
        $this->templateVars = $templateVars;

        return $this;
    }

    public function getPriority(): int
    {
        return $this->priority;
    }

    public function setPriority(int $priority): static
    {
        $this->priority = $priority;

        return $this;
    }

    public function getProcessAfter(): ?\DateTimeImmutable
    {
        return $this->processAfter;
    }

    public function setProcessAfter(\DateTimeImmutable $processAfter): static
    {
        $this->processAfter = $processAfter;

        return $this;
    }

    public function getRetryCount(): int
    {
        return $this->retryCount;
    }

    public function setRetryCount(int $retryCount): static
    {
        $this->retryCount = $retryCount;

        return $this;
    }

    public function getMaxRetries(): int
    {
        return $this->maxRetries;
    }

    public function setMaxRetries(int $maxRetries): static
    {
        $this->maxRetries = $maxRetries;

        return $this;
    }

    public function getLastError(): ?string
    {
        return $this->lastError;
    }

    public function setLastError(?string $lastError): static
    {
        $this->lastError = $lastError;

        return $this;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->updatedAt;
    }

    #[ORM\PrePersist]
    public function onPrePersist(): void
    {
        $now = new \DateTimeImmutable();
        if ($this->processAfter === null) {
            $this->processAfter = $now;
        }
        $this->createdAt = $now;
        $this->updatedAt = $now;
    }

    #[ORM\PreUpdate]
    public function onPreUpdate(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }
}
