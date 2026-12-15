<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Api\ApiResponder;
use App\Push\DeviceRegistry;
use App\Push\FcmClient;
use App\Push\InvalidDeviceTokenException;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\RateLimiter\RateLimiterFactory;

/**
 * Push-Registrierung der App (Vertrag: docs/openapi.yaml, /devices). Anders als der Rest der API
 * schreibend, deshalb mit Rate-Limit je IP. Die Antworten sind nie cachebar.
 */
class DevicesController
{
    public function __construct(
        private readonly DeviceRegistry $devices,
        private readonly FcmClient $fcm,
        private readonly ApiResponder $responder,
        #[Autowire(service: 'app.device_limiter')]
        private readonly RateLimiterFactory $limiter,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function register(Request $request): Response
    {
        if ($error = $this->guard($request)) {
            return $error;
        }

        $body = json_decode($request->getContent(), true);
        if (!\is_array($body)) {
            return $this->responder->error(422, 'validation_error', 'Ungültiger JSON-Body.');
        }

        $token = $body['token'] ?? null;
        $platform = $body['platform'] ?? null;
        if (!\is_string($token) || !preg_match('/^[A-Za-z0-9:_\-]{1,255}$/', $token)) {
            return $this->responder->error(422, 'validation_error', 'Ungültige Geräte-ID.');
        }
        if (!\is_string($platform) || !\in_array($platform, DeviceRegistry::PLATFORMS, true)) {
            return $this->responder->error(422, 'validation_error', 'Ungültige Plattform.');
        }

        // Weggelassen = alle Kanaele.
        $topics = $this->devices->validTopics(\array_key_exists('topics', $body) ? (array) $body['topics'] : DeviceRegistry::CHANNELS);
        if (null === $topics) {
            return $this->responder->error(422, 'validation_error', 'Unbekanntes Topic.');
        }

        try {
            $created = $this->devices->register(
                $token,
                $platform,
                $topics,
                \is_string($body['appVersion'] ?? null) ? $body['appVersion'] : '',
                \is_string($body['locale'] ?? null) ? $body['locale'] : '',
            );
        } catch (InvalidDeviceTokenException) {
            return $this->responder->error(422, 'validation_error', 'FCM kennt diese Geräte-ID nicht.');
        } catch (\Throwable $e) {
            $this->logger->error('Device registration failed: '.$e->getMessage());

            return $this->responder->error(503, 'push_unavailable', 'Push ist vorübergehend nicht verfügbar.');
        }

        return $this->noStore(new JsonResponse(
            ['data' => ['token' => $token, 'platform' => $platform, 'topics' => $topics]],
            $created ? Response::HTTP_CREATED : Response::HTTP_OK
        ));
    }

    public function unregister(Request $request, string $token): Response
    {
        if ($error = $this->guard($request)) {
            return $error;
        }

        try {
            $this->devices->unregister($token);
        } catch (\Throwable $e) {
            $this->logger->error('Device unregistration failed: '.$e->getMessage());

            return $this->responder->error(503, 'push_unavailable', 'Push ist vorübergehend nicht verfügbar.');
        }

        return $this->noStore(new Response('', Response::HTTP_NO_CONTENT));
    }

    private function guard(Request $request): ?Response
    {
        if (!$this->fcm->isConfigured()) {
            return $this->responder->error(503, 'push_unavailable', 'Push ist nicht eingerichtet.');
        }

        if (!$this->limiter->create($request->getClientIp() ?? 'unknown')->consume()->isAccepted()) {
            return $this->responder->error(429, 'too_many_requests', 'Zu viele Anfragen.');
        }

        return null;
    }

    private function noStore(Response $response): Response
    {
        $response->headers->set('Cache-Control', 'no-store');

        return $response;
    }
}
