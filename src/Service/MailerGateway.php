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

    public function sendOutlookTestEmail(): void
    {
        $settings = $this->settingsProvider->getSettings();

        $customMailer = $this->buildOutlookMailer($settings);

        if (! $customMailer instanceof MailerInterface) {
            throw new \RuntimeException('No hay configuración SMTP de Outlook válida para probar.');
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

            if (str_contains($message, 'basic authentication is disabled') || str_contains($message, '5.7.139')) {
                throw new \RuntimeException('Outlook rechazó el inicio de sesión porque la autenticación básica SMTP está deshabilitada para la cuenta. Usá una contraseña de aplicación (sin OAuth) y asegurate de tener habilitado "SMTP AUTH" en el buzón.', 0, $exception);
            }

            if (str_contains($message, 'authentication unsuccessful') || str_contains($message, 'invalid credentials') || str_contains($message, '535')) {
                throw new \RuntimeException('El servidor rechazó el inicio de sesión SMTP de Outlook. Verificá usuario, contraseña de aplicación y cifrado (TLS/SSL) y que SMTP AUTH esté permitido.', 0, $exception);
            }

            throw new \RuntimeException('No pudimos autenticar contra Outlook SMTP: ' . $exception->getMessage(), 0, $exception);
        } catch (\Throwable $exception) {
            throw new \RuntimeException('No pudimos completar la conexión SMTP de Outlook: ' . $exception->getMessage(), 0, $exception);
        }
    }

    private function buildOutlookMailer(SiteSettings $settings): ?MailerInterface
    {
        $host = $settings->getOutlookHost() ?: 'smtp-mail.outlook.com';
        $username = $settings->getOutlookUsername() ?: $settings->getOutlookEmail();
        $password = $settings->getOutlookPassword();

        if (! $host || ! $username || ! $password) {
            return null;
        }

        $port = $settings->getOutlookPort();
        $encryption = $settings->getOutlookEncryption() ?: 'tls';

        try {
            $dsn = sprintf(
                'smtp://%s:%s@%s%s',
                rawurlencode($username),
                rawurlencode($password),
                $host,
                $port ? ':' . $port : ''
            );

            $query = ['auth_mode' => 'login'];

            // TLS (STARTTLS) is Outlook's recommended option; allow SSL or disable if explicitly chosen.
            if ($encryption && $encryption !== 'none') {
                $query['encryption'] = $encryption;
            } else {
                $query['encryption'] = 'tls';
            }

            // Force login-only authentication to avoid XOAUTH2 attempts that can be rejected on consumer Outlook accounts.
            $query['authenticators'] = ['login'];

            $dsn .= '?' . http_build_query($query);

            $transport = Transport::fromDsn($dsn);

            return new Mailer($transport);
        } catch (\Throwable $exception) {
            $this->logger->error('No se pudo crear el transport Outlook personalizado', ['exception' => $exception]);

            return null;
        }
    }
}
