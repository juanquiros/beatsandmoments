<?php

namespace App\Service;

use App\Entity\SiteSettings;
use Symfony\Component\Mailer\Mailer;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mailer\Transport;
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

        $customMailer = $this->buildOutlookMailer($settings);

        if ($customMailer instanceof MailerInterface) {
            try {
                $customMailer->send($email);

                return;
            } catch (\Throwable $exception) {
                $this->logger->error('Fallo envío Outlook configurado, se usa transporte de respaldo', ['exception' => $exception]);
            }
        }

        $this->mailer->send($email);
    }

    public function sendOutlookTestEmail(): void
    {
        $settings = $this->settingsProvider->getSettings();

        $customMailer = $this->buildOutlookMailer($settings);

        if (! $customMailer instanceof MailerInterface) {
            throw new \RuntimeException('No hay una cuenta de Outlook vinculada para probar.');
        }

        $from = $settings->getOutlookEmail() ?: $this->defaultFrom;
        $to = $from;

        $email = (new Email())
            ->from($from)
            ->to($to)
            ->subject('Prueba de conexión de Outlook')
            ->text('Este es un correo de prueba para confirmar la configuración SMTP de Outlook.');

        try {
            $customMailer->send($email);
        } catch (\Symfony\Component\Mailer\Exception\TransportExceptionInterface $exception) {
            $message = strtolower($exception->getMessage());

            throw new \RuntimeException('No pudimos autenticar contra Outlook con OAuth: ' . $exception->getMessage(), 0, $exception);
        } catch (\Throwable $exception) {
            throw new \RuntimeException('No pudimos completar la conexión SMTP de Outlook: ' . $exception->getMessage(), 0, $exception);
        }
    }

    private function buildOutlookMailer(SiteSettings $settings): ?MailerInterface
    {
        $email = $settings->getOutlookEmail();
        $accessToken = $this->getValidAccessToken($settings);

        if (! $email || ! $accessToken) {
            return null;
        }

        try {
            $dsn = sprintf(
                'smtp://%s@smtp.office365.com:587?encryption=tls&auth_mode=xoauth2&access_token=%s',
                rawurlencode($email),
                rawurlencode($accessToken)
            );

            $transport = Transport::fromDsn($dsn);

            return new Mailer($transport);
        } catch (\Throwable $exception) {
            $this->logger->error('No se pudo crear el transport Outlook personalizado', ['exception' => $exception]);

            return null;
        }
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
                    'scope' => 'offline_access https://outlook.office365.com/SMTP.Send email openid profile',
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
