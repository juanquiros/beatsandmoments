<?php

namespace App\Service;

use App\Entity\SiteSettings;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Psr\Log\LoggerInterface;
use Doctrine\ORM\EntityManagerInterface;

class MailerGateway
{
    public function __construct(
        private readonly MailerInterface $mailer,
        private readonly SettingsProvider $settingsProvider,
        private readonly LoggerInterface $logger,
        private readonly EntityManagerInterface $entityManager,
        private readonly HttpClientInterface $httpClient,
        #[Autowire(env: 'MAILER_FROM')]
        private readonly string $defaultFrom,
        #[Autowire(env: 'OUTLOOK_CLIENT_ID')]
        private readonly string $outlookClientId,
        #[Autowire(env: 'OUTLOOK_CLIENT_SECRET')]
        private readonly string $outlookClientSecret,
        #[Autowire(env: 'OUTLOOK_TENANT_ID')]
        private readonly string $outlookTenant,
    ) {
    }

    public function send(Email $email): void
    {
        $settings = $this->settingsProvider->getSettings();

        if (!count($email->getFrom())) {
            $email->from($settings->getOutlookEmail() ?: $this->defaultFrom);
        }

        try {
            if ($this->sendWithOutlookGraph($email, $settings)) {
                return;
            }
        } catch (\Throwable $exception) {
            $this->logger->error('Fallo envío Outlook configurado, se usa transporte de respaldo', ['exception' => $exception]);
        }

        $this->mailer->send($email);
    }

    public function sendOutlookTestEmail(): void
    {
        $settings = $this->settingsProvider->getSettings();

        $from = $settings->getOutlookEmail() ?: $this->defaultFrom;
        $to = $from;

        $email = (new Email())
            ->from($from)
            ->to($to)
            ->subject('Prueba de conexión de Outlook')
            ->text('Este es un correo de prueba para confirmar el envío con Microsoft Graph.');

        try {
            if ($this->sendWithOutlookGraph($email, $settings)) {
                return;
            }

            throw new \RuntimeException('No hay una cuenta de Outlook vinculada para probar.');
        } catch (\Throwable $exception) {
            throw new \RuntimeException('No pudimos autenticar contra Outlook con OAuth: ' . $exception->getMessage(), 0, $exception);
        }
    }

    private function sendWithOutlookGraph(Email $email, SiteSettings $settings): bool
    {
        $fromAddress = $settings->getOutlookEmail();
        $accessToken = $this->getValidAccessToken($settings);

        if (! $fromAddress || ! $accessToken) {
            return false;
        }

        try {
            $contentType = $email->getHtmlBody() ? 'HTML' : 'Text';
            $body = $email->getHtmlBody() ?: ($email->getTextBody() ?? '');

            $payload = [
                'message' => [
                    'subject' => $email->getSubject() ?? '',
                    'body' => [
                        'contentType' => $contentType,
                        'content' => $body,
                    ],
                    'toRecipients' => $this->mapAddresses($email->getTo()),
                    'ccRecipients' => $this->mapAddresses($email->getCc()),
                    'bccRecipients' => $this->mapAddresses($email->getBcc()),
                    'replyTo' => $this->mapAddresses($email->getReplyTo()),
                    'from' => [
                        'emailAddress' => ['address' => $fromAddress],
                    ],
                ],
                'saveToSentItems' => false,
            ];

            $response = $this->httpClient->request('POST', 'https://graph.microsoft.com/v1.0/me/sendMail', [
                'headers' => [
                    'Authorization' => 'Bearer ' . $accessToken,
                    'Content-Type' => 'application/json',
                ],
                'json' => $payload,
            ]);

            if ($response->getStatusCode() >= 300) {
                $data = $response->toArray(false);
                $message = $data['error']['message'] ?? 'Error desconocido enviando con Outlook';

                throw new \RuntimeException($message);
            }

            return true;
        } catch (\Throwable $exception) {
            $this->logger->error('No se pudo enviar con Outlook via Graph', ['exception' => $exception]);

            return false;
        }
    }

    /**
     * @param array<int, \Symfony\Component\Mime\Address> $addresses
     */
    private function mapAddresses(array $addresses): array
    {
        return array_map(static fn ($address) => ['emailAddress' => ['address' => $address->getAddress(), 'name' => $address->getName()]], $addresses);
    }

    private function getValidAccessToken(SiteSettings $settings): ?string
    {
        $accessToken = $settings->getOutlookAccessToken();
        $expiresAt = $settings->getOutlookExpiresAt();

        if ($accessToken && $expiresAt instanceof \DateTimeImmutable && $expiresAt > (new \DateTimeImmutable('+2 minutes'))) {
            return $accessToken;
        }

        $refreshToken = $settings->getOutlookRefreshToken();

        if (! $refreshToken) {
            return null;
        }

        try {
            $tenant = $this->outlookTenant ?: 'consumers';

            $response = $this->httpClient->request('POST', sprintf('https://login.microsoftonline.com/%s/oauth2/v2.0/token', $tenant), [
                'body' => [
                    'client_id' => $this->outlookClientId,
                    'client_secret' => $this->outlookClientSecret,
                    'grant_type' => 'refresh_token',
                    'refresh_token' => $refreshToken,
                    'scope' => 'offline_access https://graph.microsoft.com/Mail.Send email openid profile',
                ],
            ]);

            $data = $response->toArray(false);

            if (!isset($data['access_token'])) {
                return null;
            }

            $newAccessToken = (string) $data['access_token'];
            $newRefreshToken = isset($data['refresh_token']) ? (string) $data['refresh_token'] : $refreshToken;
            $expiresIn = isset($data['expires_in']) ? (int) $data['expires_in'] : 3600;

            $settings
                ->setOutlookAccessToken($newAccessToken)
                ->setOutlookRefreshToken($newRefreshToken)
                ->setOutlookExpiresAt((new \DateTimeImmutable())->modify(sprintf('+%d seconds', $expiresIn)));

            $this->entityManager->flush();

            return $newAccessToken;
        } catch (\Throwable $exception) {
            $this->logger->error('No se pudo refrescar el token de Outlook', ['exception' => $exception]);

            return null;
        }
    }
}
