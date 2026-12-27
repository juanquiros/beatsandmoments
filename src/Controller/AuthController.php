<?php

namespace App\Controller;

use App\Entity\User;
use App\Repository\UserRepository;
use App\Service\MailerGateway;
use App\Service\SettingsProvider;
use DateInterval;
use DateTimeImmutable;
use App\Command\CreateAdminCommand;
use Psr\Log\LoggerInterface;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Mime\Email;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

class AuthController extends AbstractController
{
    public function __construct(
        #[Autowire(env: 'MAILER_FROM')]
        private readonly string $mailerFrom,
    ) {
    }

    #[Route('/admin/login', name: 'app_login', methods: ['GET', 'POST'])]
    public function login(AuthenticationUtils $authenticationUtils, SettingsProvider $settingsProvider): Response
    {
        if ($this->getUser()) {
            return $this->redirectToRoute('app_admin_dashboard');
        }

        return $this->render('security/login.html.twig', [
            'last_username' => $authenticationUtils->getLastUsername(),
            'error' => $authenticationUtils->getLastAuthenticationError(),
            'settings' => $settingsProvider->getSettings(),
        ]);
    }

    #[Route('/admin/logout', name: 'app_logout')]
    public function logout(): never
    {
        throw new \LogicException('Logout is handled by Symfony security.');
    }

    #[Route('/admin/forgot-password', name: 'app_forgot_password', methods: ['GET', 'POST'])]
    #[IsCsrfTokenValid('password_reset', tokenKey: '_csrf_token', methods: ['POST'])]
    public function forgotPassword(
        Request $request,
        UserRepository $userRepository,
        EntityManagerInterface $entityManager,
        MailerGateway $mailerGateway,
        SettingsProvider $settingsProvider,
        LoggerInterface $logger,
        #[Autowire(service: 'limiter.password_reset')] RateLimiterFactoryInterface $resetLimiter,
    ): Response
    {
        if ($request->isMethod('POST')) {
            $providedEmail = trim((string) $request->request->get('email'));
            // Si se pasa del límite se responde igual, para no dar pistas.
            if ($providedEmail !== '' && $resetLimiter->create($request->getClientIp())->consume()->isAccepted()) {
                $user = $userRepository->findOneBy(['email' => strtolower($providedEmail)]);
                if ($user instanceof User) {
                    $token = bin2hex(random_bytes(32));
                    $user->setResetToken(hash('sha256', $token));
                    $user->setResetRequestedAt(new DateTimeImmutable());
                    $entityManager->flush();

                    $resetLink = $this->generateUrl('app_reset_password', ['token' => $token], UrlGeneratorInterface::ABSOLUTE_URL);

                    $fromAddress = $settingsProvider->getSettings()->getOutlookEmail() ?: $this->mailerFrom;

                    $email = (new Email())
                        ->from($fromAddress)
                        ->to($user->getEmail())
                        ->subject('Restablecer contraseña - Beats and Moments')
                        ->html(<<<HTML
                            <p>Hola {$user->getEmail()},</p>
                            <p>Recibimos tu solicitud para restablecer la contraseña del panel de Beats and Moments.</p>
                            <p>Ingresá con el siguiente enlace (válido por 24 horas): <a href="{$resetLink}">Restablecer contraseña</a></p>
                            <p>Si no hiciste esta solicitud, podés ignorar este correo.</p>
                        HTML);

                    try {
                        $mailerGateway->send($email);
                    } catch (\Throwable $exception) {
                        $logger->error('No se pudo enviar el correo de recuperación', ['exception' => $exception]);
                    }
                }
            }

            $this->addFlash('reset_email', $providedEmail);
            $this->addFlash('reset_requested', '1');

            return $this->redirectToRoute('app_forgot_password_confirmation');
        }

        return $this->render('security/forgot_password.html.twig', [
            'settings' => $settingsProvider->getSettings(),
        ]);
    }

    #[Route('/admin/forgot-password/confirm', name: 'app_forgot_password_confirmation', methods: ['GET'])]
    public function forgotPasswordConfirmation(Request $request, SettingsProvider $settingsProvider): Response
    {
        $session = $request->getSession();

        $requested = $session?->getFlashBag()->get('reset_requested') ?? [];
        $emailFlash = $session?->getFlashBag()->get('reset_email') ?? [];

        if ($requested === []) {
            return $this->redirectToRoute('app_forgot_password');
        }

        return $this->render('security/forgot_password_confirmation.html.twig', [
            'email' => $emailFlash[0] ?? '',
            'settings' => $settingsProvider->getSettings(),
        ]);
    }

    #[Route('/admin/reset-password/{token}', name: 'app_reset_password', methods: ['GET', 'POST'])]
    #[IsCsrfTokenValid('password_reset', tokenKey: '_csrf_token', methods: ['POST'])]
    public function resetPassword(
        string $token,
        Request $request,
        UserRepository $userRepository,
        EntityManagerInterface $entityManager,
        UserPasswordHasherInterface $passwordHasher,
        SettingsProvider $settingsProvider,
    ): Response {
        /** @var User|null $user */
        $user = $userRepository->findOneBy(['resetToken' => hash('sha256', $token)]);
        if (! $user instanceof User) {
            $this->addFlash('error', 'El enlace de recuperación no es válido.');

            return $this->redirectToRoute('app_forgot_password');
        }

        $expiresAt = $user->getResetRequestedAt()?->add(new DateInterval('P1D'));
        if (!$expiresAt || $expiresAt < new DateTimeImmutable()) {
            $this->addFlash('error', 'El enlace de recuperación expiró, solicitá uno nuevo.');

            return $this->redirectToRoute('app_forgot_password');
        }

        $passwordError = null;
        if ($request->isMethod('POST')) {
            $password = (string) $request->request->get('password');
            $confirm = (string) $request->request->get('confirm');

            if (strlen($password) < CreateAdminCommand::MIN_PASSWORD_LENGTH) {
                $passwordError = sprintf('La contraseña debe tener al menos %d caracteres.', CreateAdminCommand::MIN_PASSWORD_LENGTH);
            } elseif ($password !== $confirm) {
                $passwordError = 'Las contraseñas no coinciden.';
            }

            if ($passwordError === null) {
                $hashedPassword = $passwordHasher->hashPassword($user, $password);
                $user->setPassword($hashedPassword);
                $user->setResetToken(null);
                $user->setResetRequestedAt(null);
                $entityManager->flush();

                $this->addFlash('success', 'Tu contraseña se actualizó correctamente.');

                return $this->redirectToRoute('app_login');
            }
        }

        return $this->render('security/reset_password.html.twig', [
            'token' => $token,
            'passwordError' => $passwordError,
            'settings' => $settingsProvider->getSettings(),
        ], new Response(status: $passwordError === null ? Response::HTTP_OK : Response::HTTP_UNPROCESSABLE_ENTITY));
    }
}
