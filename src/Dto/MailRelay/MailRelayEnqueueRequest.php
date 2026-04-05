<?php

namespace App\Dto\MailRelay;

use Symfony\Component\Validator\Constraints as Assert;

class MailRelayEnqueueRequest
{
    #[Assert\NotBlank]
    public string $odoo_database = '';

    #[Assert\Positive]
    public int $company_id = 0;

    #[Assert\NotBlank]
    public string $email_to = '';

    public ?string $email_from = null;

    public ?string $reply_to = null;

    public ?string $subject = null;

    public ?string $body_html = null;

    public ?string $brevo_template_id = null;

    /**
     * @var array<string, mixed>|null
     */
    public ?array $template_vars = null;

    #[Assert\PositiveOrZero]
    public int $priority = 10;

    public ?string $process_after = null;

    #[Assert\Positive]
    public int $max_retries = 5;
}
