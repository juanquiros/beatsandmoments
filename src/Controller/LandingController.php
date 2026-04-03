<?php

namespace App\Controller;

use App\Entity\ContactMessage;
use App\Entity\Visit;
use App\Service\ContentProvider;
use App\Service\SettingsProvider;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Service\MailerGateway;
use Symfony\Component\Mime\Email;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class LandingController extends AbstractController
{
    #[Route('/', name: 'app_landing', methods: ['GET', 'POST'])]
    public function __invoke(
        Request $request,
        EntityManagerInterface $entityManager,
        SettingsProvider $settingsProvider,
        ContentProvider $contentProvider,
        MailerGateway $mailerGateway,
        HttpClientInterface $httpClient,
        #[Autowire(env: 'MAILER_FROM')] string $mailerFrom,
        #[Autowire('%env(default::GOOGLE_RECAPTCHA_SITE_KEY)%')] string $recaptchaSiteKey,
        #[Autowire('%env(default::GOOGLE_RECAPTCHA_SECRET)%')] string $recaptchaSecret
    ): Response
    {
        $settings = $settingsProvider->getSettings();
        $hasRecaptcha = $recaptchaSiteKey !== '' && $recaptchaSecret !== '';

        $visit = new Visit();
        $visit->setSource($this->resolveSource($request));
        $visit->setVisitedAt(new DateTimeImmutable());

        $entityManager->persist($visit);
        $entityManager->flush();

        $formData = [
            'name' => '',
            'email' => '',
            'eventDate' => '',
            'message' => '',
        ];
        $errors = [];

        if ($request->isMethod('POST')) {
            $formData['name'] = trim((string) $request->request->get('name'));
            $formData['email'] = trim((string) $request->request->get('email'));
            $formData['eventDate'] = trim((string) $request->request->get('eventDate'));
            $formData['message'] = trim((string) $request->request->get('message'));

            if ($formData['name'] === '') {
                $errors[] = 'Ingresá tu nombre para que podamos conocerte.';
            }

            if ($formData['email'] === '' || !filter_var($formData['email'], FILTER_VALIDATE_EMAIL)) {
                $errors[] = 'Necesitamos un correo válido para responderte.';
            }

            if ($formData['message'] === '') {
                $errors[] = 'Contanos qué necesitás para tu evento.';
            }

            if ($hasRecaptcha) {
                $recaptchaToken = trim((string) $request->request->get('g-recaptcha-response'));

                if ($recaptchaToken === '' || !$this->verifyRecaptcha($httpClient, $recaptchaSecret, $recaptchaToken, $request->getClientIp())) {
                    $errors[] = 'Validá el captcha para enviar tu consulta.';
                }
            }

            if (!$errors) {
                $contactMessage = (new ContactMessage())
                    ->setName($formData['name'])
                    ->setEmail($formData['email'])
                    ->setEventDate($formData['eventDate'] !== '' ? $formData['eventDate'] : null)
                    ->setMessage($formData['message'])
                    ->setCreatedAt(new DateTimeImmutable());

                $entityManager->persist($contactMessage);
                $entityManager->flush();

                $recipient = $settings->getContactEmail() ?: $mailerFrom;
                $fromAddress = $settings->getOutlookEmail() ?: $mailerFrom;

                if ($recipient !== '') {
                    try {
                        $safeMessage = nl2br(htmlspecialchars($contactMessage->getMessage(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));
                        $safeDate = htmlspecialchars($contactMessage->getEventDate() ?: 'No indicada', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                        $safeName = htmlspecialchars($contactMessage->getName(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                        $safeEmail = htmlspecialchars($contactMessage->getEmail(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

                        $email = (new Email())
                            ->from($fromAddress)
                            ->to($recipient)
                            ->subject('Nuevo mensaje de contacto - Beats and Moments')
                            ->html(<<<HTML
                                <p><strong>Nombre:</strong> {$safeName}</p>
                                <p><strong>Correo:</strong> {$safeEmail}</p>
                                <p><strong>Fecha del evento:</strong> {$safeDate}</p>
                                <p><strong>Mensaje:</strong><br>{$safeMessage}</p>
                            HTML);

                        $mailerGateway->send($email);
                    } catch (\Throwable) {
                        // Avoid breaking the UX if mail transport fails.
                    }
                }


                $this->addFlash('contact_submitted', '1');

                return $this->redirectToRoute('app_contact_confirmation');
            }
        }

        $services = $contentProvider->getServices();

        $highlights = [
            [
                'title' => 'Experiencia en vivo',
                'text' => 'Más de 200 eventos producidos con pistas dinámicas que mantienen la pista encendida.',
            ],
            [
                'title' => 'Atención personalizada',
                'text' => 'Un equipo que escucha tus ideas, propone, y arma un plan musical completo.',
            ],
            [
                'title' => 'Cobertura en Buenos Aires',
                'text' => 'Nos movemos por toda la provincia y alrededores para llegar donde sea tu celebración.',
            ],
        ];

        $events = $contentProvider->getEvents();

        $testimonials = $contentProvider->getTestimonials();

        $dynamicSections = $contentProvider->getDynamicSections();

        $teamMembers = $contentProvider->getTeamMembers();

        $socialLinks = $this->buildSocialLinks($settings);

        return $this->render('landing/index.html.twig', [
            'services' => $services,
            'highlights' => $highlights,
            'events' => $events,
            'testimonials' => $testimonials,
            'formData' => $formData,
            'errors' => $errors,
            'settings' => $settings,
            'dynamicSections' => $dynamicSections,
            'teamMembers' => $teamMembers,
            'heroVideoEmbed' => $this->buildYoutubeEmbed($settings->getHeroVideoUrl()),
            'socialLinks' => $socialLinks,
            'recaptchaSiteKey' => $hasRecaptcha ? $recaptchaSiteKey : null,
        ]);
    }

    #[Route('/contacto/confirmacion', name: 'app_contact_confirmation', methods: ['GET'])]
    public function contactConfirmation(SettingsProvider $settingsProvider): Response
    {
        return $this->render('landing/contact_confirmation.html.twig', [
            'settings' => $settingsProvider->getSettings(),
        ]);
    }

    #[Route('/politica-privacidad', name: 'app_privacy_policy', methods: ['GET'])]
    public function privacyPolicy(SettingsProvider $settingsProvider): Response
    {
        $settings = $settingsProvider->getSettings();

        return $this->render('landing/privacy_policy.html.twig', [
            'settings' => $settings,
            'socialLinks' => $this->buildSocialLinks($settings),
        ]);
    }

    #[Route('/terminos', name: 'app_terms_of_service', methods: ['GET'])]
    public function termsOfService(SettingsProvider $settingsProvider): Response
    {
        $settings = $settingsProvider->getSettings();

        return $this->render('landing/terms_of_service.html.twig', [
            'settings' => $settings,
            'socialLinks' => $this->buildSocialLinks($settings),
        ]);
    }

    private function buildYoutubeEmbed(?string $rawUrl): ?string
    {
        if ($rawUrl === null || trim($rawUrl) === '') {
            return null;
        }

        $patterns = [
            '~youtu\.be/([\w-]{11})~i',
            '~youtube\.com/(?:watch\?v=|embed/|shorts/|v/)([\w-]{11})~i',
        ];

        $videoId = null;
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $rawUrl, $matches) === 1 && isset($matches[1])) {
                $videoId = $matches[1];
                break;
            }
        }

        if ($videoId === null) {
            return null;
        }

        $base = sprintf('https://www.youtube.com/embed/%s', $videoId);
        $params = http_build_query([
            'autoplay' => 1,
            'mute' => 1,
            'loop' => 1,
            'playlist' => $videoId,
            'controls' => 0,
            'showinfo' => 0,
            'rel' => 0,
            'modestbranding' => 1,
            'playsinline' => 1,
        ]);

        return $base . '?' . $params;
    }

    private function buildSocialLinks($settings): array
    {
        $links = [];

        $candidates = [
            ['field' => 'getInstagramUrl', 'label' => 'Instagram', 'type' => 'instagram'],
            ['field' => 'getFacebookUrl', 'label' => 'Facebook', 'type' => 'facebook'],
            ['field' => 'getTiktokUrl', 'label' => 'TikTok', 'type' => 'tiktok'],
            ['field' => 'getYoutubeUrl', 'label' => 'YouTube', 'type' => 'youtube'],
            ['field' => 'getSpotifyUrl', 'label' => 'Spotify', 'type' => 'spotify'],
            ['field' => 'getXUrl', 'label' => 'X', 'type' => 'x'],
        ];

        foreach ($candidates as $candidate) {
            if (!method_exists($settings, $candidate['field'])) {
                continue;
            }

            $url = trim((string) $settings->{$candidate['field']}());
            if ($url === '') {
                continue;
            }

            $links[] = [
                'label' => $candidate['label'],
                'url' => $url,
                'type' => $candidate['type'],
            ];
        }

        return $links;
    }

    private function verifyRecaptcha(HttpClientInterface $httpClient, string $secret, string $token, ?string $clientIp): bool
    {
        try {
            $payload = [
                'secret' => $secret,
                'response' => $token,
            ];

            if ($clientIp !== null && $clientIp !== '') {
                $payload['remoteip'] = $clientIp;
            }

            $response = $httpClient->request('POST', 'https://www.google.com/recaptcha/api/siteverify', [
                'body' => $payload,
            ]);

            if ($response->getStatusCode() !== 200) {
                return false;
            }

            $data = $response->toArray(false);

            return isset($data['success']) && $data['success'] === true;
        } catch (\Throwable) {
            return false;
        }
    }

    private function resolveSource(Request $request): string
    {
        $source = $request->query->get('utm_source')
            ?? $request->query->get('source')
            ?? '';

        if ($source !== '') {
            return mb_strtolower($source);
        }

        $referer = $request->headers->get('referer');
        if ($referer) {
            $host = parse_url($referer, PHP_URL_HOST);
            if (is_string($host) && $host !== '') {
                return mb_strtolower($host);
            }
        }

        return 'direct';
    }
}
