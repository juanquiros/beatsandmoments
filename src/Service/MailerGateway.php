<?php

namespace App\Service;

use App\Entity\SiteSettings;
use Symfony\Component\Mailer\Mailer;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mailer\Transport;
use Symfony\Component\Mime\Email;
use Psr\Log\LoggerInterface;

class MailerGateway
{
    public function __construct(
        private readonly MailerInterface $mailer,
        private readonly SettingsProvider $settingsProvider,
        private readonly LoggerInterface $logger,
        #[Autowire(env: 'MAILER_FROM')]
        private readonly string $defaultFrom,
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

    private function buildOutlookMailer(SiteSettings $settings): ?MailerInterface
    {
        $host = $settings->getOutlookHost();
        $username = $settings->getOutlookUsername() ?: $settings->getOutlookEmail();
        $password = $settings->getOutlookPassword();

        if (! $host || ! $username || ! $password) {
            return null;
        }

        $port = $settings->getOutlookPort();
        $encryption = $settings->getOutlookEncryption() ?: 'tls';

        $dsn = sprintf(
            'smtp://%s:%s@%s%s',
            rawurlencode($username),
            rawurlencode($password),
            $host,
            $port ? ':' . $port : ''
        );

        if ($encryption && $encryption !== 'none') {
            $dsn .= '?encryption=' . urlencode($encryption);
        }

        try {
            $transport = Transport::fromDsn($dsn);

            return new Mailer($transport);
        } catch (\Throwable $exception) {
            $this->logger->error('No se pudo crear el transport Outlook personalizado', ['exception' => $exception]);

            return null;
        }
    }
}
