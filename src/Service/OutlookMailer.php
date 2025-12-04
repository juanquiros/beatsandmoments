<?php

namespace App\Service;

use App\Entity\SiteSettings;
use DateInterval;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Psr\Log\LoggerInterface;

class OutlookMailer
{
    private const AUTHORIZE_URL = 'https://login.microsoftonline.com/common/oauth2/v2.0/authorize';
    private const TOKEN_URL = 'https://login.microsoftonline.com/common/oauth2/v2.0/token';
    private const GRAPH_ME = 'https://graph.microsoft.com/v1.0/me';
    private const GRAPH_SEND = 'https://graph.microsoft.com/v1.0/me/sendMail';

    public function __construct(
        private readonly HttpClientInterface $client,
        private readonly UrlGeneratorInterface $urlGenerator,
        private readonly EntityManagerInterface $entityManager,
        private readonly LoggerInterface $logger,
        #[Autowire(env: 'OUTLOOK_CLIENT_ID')]
        private readonly string $clientId,
        #[Autowire(env: 'OUTLOOK_CLIENT_SECRET')]
        private readonly string $clientSecret,
    ) {
    }

    public function getAuthorizationUrl(string $state): ?string
    {
        if (!$this->isClientConfigured()) {
            return null;
        }

        $redirectUri = $this->getRedirectUri();
        $scopes = 'https://graph.microsoft.com/Mail.Send offline_access https://graph.microsoft.com/User.Read';

        return sprintf(
            '%s?client_id=%s&response_type=code&redirect_uri=%s&response_mode=query&scope=%s&state=%s',
            self::AUTHORIZE_URL,
            urlencode($this->clientId),
            urlencode($redirectUri),
            urlencode($scopes),
            urlencode($state)
        );
    }

    public function isClientConfigured(): bool
    {
        return $this->clientId !== '' && $this->clientSecret !== '';
    }

    public function getRedirectUri(): string
    {
        return $this->urlGenerator->generate('app_admin_outlook_callback', [], UrlGeneratorInterface::ABSOLUTE_URL);
    }

    public function isConfigured(SiteSettings $settings): bool
    {
        return $this->isClientConfigured()
            && $settings->getOutlookAccessToken()
            && $settings->getOutlookRefreshToken()
            && $settings->getOutlookEmail();
    }

    public function exchangeCode(SiteSettings $settings, string $code): bool
    {
        if (!$this->isClientConfigured()) {
            return false;
        }

        $response = $this->client->request('POST', self::TOKEN_URL, [
            'body' => [
                'client_id' => $this->clientId,
                'client_secret' => $this->clientSecret,
                'grant_type' => 'authorization_code',
                'code' => $code,
                'redirect_uri' => $this->getRedirectUri(),
            ],
        ]);

        $data = $response->toArray(false);
        if (!isset($data['access_token'], $data['refresh_token'])) {
            return false;
        }

        $this->applyTokenData($settings, $data);

        $email = $this->fetchMailboxEmail($settings);
        if ($email !== null) {
            $settings->setOutlookEmail($email);
        }

        $this->entityManager->flush();

        return true;
    }

    public function disconnect(SiteSettings $settings): void
    {
        $settings
            ->setOutlookAccessToken(null)
            ->setOutlookRefreshToken(null)
            ->setOutlookExpiresAt(null)
            ->setOutlookEmail(null);

        $this->entityManager->flush();
    }

    public function sendWithOutlook(SiteSettings $settings, Email $email): void
    {
        $accessToken = $this->ensureValidToken($settings);
        if ($accessToken === null) {
            throw new \RuntimeException('Outlook no configurado.');
        }

        $htmlBody = $email->getHtmlBody() ?? nl2br($email->getTextBody() ?? '');
        $recipients = array_map(
            static fn (Address $address) => [
                'emailAddress' => [
                    'address' => $address->getAddress(),
                    'name' => $address->getName() ?: $address->getAddress(),
                ],
            ],
            $email->getTo()
        );

        $replyTo = array_map(
            static fn (Address $address) => [
                'emailAddress' => [
                    'address' => $address->getAddress(),
                    'name' => $address->getName() ?: $address->getAddress(),
                ],
            ],
            $email->getReplyTo()
        );

        $payload = [
            'message' => [
                'subject' => $email->getSubject() ?? '',
                'body' => [
                    'contentType' => 'HTML',
                    'content' => $htmlBody,
                ],
                'toRecipients' => $recipients,
                'from' => [
                    'emailAddress' => [
                        'address' => $settings->getOutlookEmail(),
                        'name' => $settings->getOutlookEmail(),
                    ],
                ],
                'replyTo' => $replyTo,
            ],
            'saveToSentItems' => false,
        ];

        $response = $this->client->request('POST', self::GRAPH_SEND, [
            'headers' => [
                'Authorization' => 'Bearer ' . $accessToken,
                'Content-Type' => 'application/json',
            ],
            'json' => $payload,
        ]);

        $status = $response->getStatusCode();
        if ($status >= 300) {
            throw new \RuntimeException('No se pudo enviar el correo con Outlook. Código ' . $status);
        }
    }

    public function ensureValidToken(SiteSettings $settings): ?string
    {
        if (! $this->isConfigured($settings)) {
            return null;
        }

        $expiresAt = $settings->getOutlookExpiresAt();
        $now = new DateTimeImmutable();
        if ($expiresAt instanceof DateTimeImmutable && $expiresAt > $now->add(new DateInterval('PT90S'))) {
            return $settings->getOutlookAccessToken();
        }

        if (! $settings->getOutlookRefreshToken()) {
            return null;
        }

        $response = $this->client->request('POST', self::TOKEN_URL, [
            'body' => [
                'client_id' => $this->clientId,
                'client_secret' => $this->clientSecret,
                'grant_type' => 'refresh_token',
                'refresh_token' => $settings->getOutlookRefreshToken(),
                'redirect_uri' => $this->getRedirectUri(),
            ],
        ]);

        $data = $response->toArray(false);
        if (!isset($data['access_token'])) {
            $this->logger->error('Falló la renovación de token de Outlook', ['response' => $data]);

            return null;
        }

        $this->applyTokenData($settings, $data);
        $this->entityManager->flush();

        return $settings->getOutlookAccessToken();
    }

    private function applyTokenData(SiteSettings $settings, array $data): void
    {
        $expiresIn = isset($data['expires_in']) ? (int) $data['expires_in'] : 3600;
        $settings
            ->setOutlookAccessToken($data['access_token'])
            ->setOutlookRefreshToken($data['refresh_token'] ?? $settings->getOutlookRefreshToken())
            ->setOutlookExpiresAt((new DateTimeImmutable())->add(new DateInterval('PT' . $expiresIn . 'S')));
    }

    private function fetchMailboxEmail(SiteSettings $settings): ?string
    {
        try {
            $response = $this->client->request('GET', self::GRAPH_ME, [
                'headers' => [
                    'Authorization' => 'Bearer ' . $settings->getOutlookAccessToken(),
                ],
            ]);

            $data = $response->toArray(false);
            return $data['mail'] ?? $data['userPrincipalName'] ?? null;
        } catch (\Throwable $exception) {
            $this->logger->error('No se pudo leer el perfil de Outlook', ['exception' => $exception]);

            return null;
        }
    }
}
