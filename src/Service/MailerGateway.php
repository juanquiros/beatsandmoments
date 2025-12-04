<?php

namespace App\Service;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Psr\Log\LoggerInterface;

class MailerGateway
{
    public function __construct(
        private readonly MailerInterface $mailer,
        private readonly SettingsProvider $settingsProvider,
        private readonly OutlookMailer $outlookMailer,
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

        if ($this->outlookMailer->isConfigured($settings)) {
            try {
                $this->outlookMailer->sendWithOutlook($settings, $email);

                return;
            } catch (\Throwable $exception) {
                $this->logger->error('Fallo envío Outlook, se usa transporte de respaldo', ['exception' => $exception]);
            }
        }

        $this->mailer->send($email);
    }
}
