<?php

namespace App\Controller\MailRelay;

use App\Dto\MailRelay\MailRelayEnqueueRequest;
use App\Entity\MailRelay\EmailQueue;
use App\Service\MailRelay\MailRelayTenantCredentialService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;

class MailRelayEnqueueController
{
    public function __construct(
        private MailRelayTenantCredentialService $tenantCredentialService,
        #[Autowire(service: 'doctrine.orm.mail_relay_entity_manager')]
        private EntityManagerInterface $entityManager,
    ) {
    }

    #[Route('/api/mail-relay/enqueue', name: 'mail_relay_enqueue', methods: ['POST'])]
    public function __invoke(Request $request, #[MapRequestPayload(acceptFormat: 'json')] MailRelayEnqueueRequest $payload): JsonResponse
    {
        $apiKey = $request->headers->get('X-API-Key');
        if ($apiKey === null || $apiKey === '') {
            return new JsonResponse(['status' => 'error', 'message' => 'Missing X-API-Key'], Response::HTTP_UNAUTHORIZED);
        }
        if (!$this->tenantCredentialService->verifyApiKey($payload->odoo_database, $apiKey)) {
            return new JsonResponse(['status' => 'error', 'message' => 'Invalid API key'], Response::HTTP_UNAUTHORIZED);
        }
        $queue = (new EmailQueue())
            ->setOdooDatabase($payload->odoo_database)
            ->setCompanyId($payload->company_id)
            ->setEmailTo($payload->email_to)
            ->setEmailFrom($payload->email_from)
            ->setReplyTo($payload->reply_to)
            ->setSubject($payload->subject)
            ->setBodyHtml($payload->body_html)
            ->setBrevoTemplateId($payload->brevo_template_id)
            ->setTemplateVars($payload->template_vars)
            ->setPriority($payload->priority)
            ->setMaxRetries($payload->max_retries);
        if ($payload->process_after !== null && $payload->process_after !== '') {
            try {
                $queue->setProcessAfter(new \DateTimeImmutable($payload->process_after));
            } catch (\Exception) {
                return new JsonResponse(['status' => 'error', 'message' => 'Invalid process_after'], Response::HTTP_BAD_REQUEST);
            }
        }
        $this->entityManager->persist($queue);
        $this->entityManager->flush();

        return new JsonResponse(['status' => 'ok', 'id' => $queue->getId()], Response::HTTP_CREATED);
    }
}
