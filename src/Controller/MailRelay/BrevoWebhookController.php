<?php

namespace App\Controller\MailRelay;

use App\Service\MailRelay\BrevoWebhookService;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class BrevoWebhookController
{
    public function __construct(
        private BrevoWebhookService $webhookService,
        private string $brevoWebhookSecret,
    ) {
    }

    #[Route('/webhooks/brevo', name: 'brevo_webhook', methods: ['POST'])]
    public function __invoke(Request $request): JsonResponse
    {
        $expected = $this->brevoWebhookSecret;
        if ($expected === '') {
            return new JsonResponse(['status' => 'error', 'message' => 'Webhook not configured'], Response::HTTP_SERVICE_UNAVAILABLE);
        }
        $headerSecret = $request->headers->get('X-Sib-Webhook-Secret', '');
        if (!hash_equals($expected, $headerSecret)) {
            return new JsonResponse(['status' => 'error', 'message' => 'Invalid signature'], Response::HTTP_UNAUTHORIZED);
        }
        $data = json_decode($request->getContent(), true);
        if (!\is_array($data)) {
            return new JsonResponse(['status' => 'error', 'message' => 'Invalid JSON'], Response::HTTP_BAD_REQUEST);
        }
        $this->webhookService->processEvent($data);

        return new JsonResponse(['status' => 'ok']);
    }
}
