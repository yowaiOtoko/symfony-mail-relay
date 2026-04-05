<?php

namespace App\Security;

use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;

class MailRelayApiKeyUser implements PasswordAuthenticatedUserInterface
{
    public function __construct(
        private string $userIdentifier,
        private string $hashedPassword,
    ) {
    }

    public function getUserIdentifier(): string
    {
        return $this->userIdentifier;
    }

    public function getRoles(): array
    {
        return [];
    }

    public function eraseCredentials(): void
    {
    }

    public function getPassword(): ?string
    {
        return $this->hashedPassword;
    }
}
