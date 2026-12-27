<?php

namespace App\Controller;

use App\Service\SettingsProvider;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use App\Service\ContentProvider;
use App\Exception\InvalidImageException;
use App\Service\ImageUploader;
use App\Service\MailerGateway;
use App\Repository\ContactMessageRepository;
use App\Repository\VisitRepository;
use App\Entity\EventHighlight;
use App\Entity\DynamicSection;
use App\Entity\ServiceItem;
use App\Entity\TeamMember;
use App\Entity\Testimonial;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
#[IsCsrfTokenValid('admin', tokenKey: '_csrf_token', methods: ['POST'])]
class AdminController extends AbstractController
{
    #[Route('/admin', name: 'app_admin_dashboard', methods: ['GET'])]
    public function dashboard(VisitRepository $visitRepository, SettingsProvider $settingsProvider): Response
    {
        return $this->render('admin/dashboard.html.twig', [
            'totalVisits' => $visitRepository->countTotal(),
            'monthVisits' => $visitRepository->countForCurrentMonth(),
            'yearVisits' => $visitRepository->countForCurrentYear(),
            'settings' => $settingsProvider->getSettings(),
        ]);
    }

    #[Route('/admin/visits', name: 'app_admin_visits', methods: ['GET'])]
    public function visits(VisitRepository $visitRepository, SettingsProvider $settingsProvider): Response
    {
        return $this->render('admin/visits.html.twig', [
            'monthGroups' => $visitRepository->groupBySourceForCurrentMonth(),
            'yearGroups' => $visitRepository->groupBySourceForCurrentYear(),
            'monthTotal' => $visitRepository->countForCurrentMonth(),
            'yearTotal' => $visitRepository->countForCurrentYear(),
            'settings' => $settingsProvider->getSettings(),
        ]);
    }

    #[Route('/admin/settings', name: 'app_admin_settings', methods: ['GET', 'POST'])]
    public function settings(
        Request $request,
        SettingsProvider $settingsProvider,
        ImageUploader $imageUploader,
        EntityManagerInterface $entityManager,
    ): Response {
        $settings = $settingsProvider->getSettings();

        if ($request->isMethod('POST')) {
            $title = trim((string) $request->request->get('title'));
            $metaDescription = trim((string) $request->request->get('meta_description'));
            $contactEmail = trim((string) $request->request->get('contact_email'));
            $whatsappNumber = preg_replace('/\D+/', '', (string) $request->request->get('whatsapp_number'));
            $whatsappMessage = trim((string) $request->request->get('whatsapp_message'));
            $heroVideoUrl = trim((string) $request->request->get('hero_video_url'));
            $instagramUrl = trim((string) $request->request->get('instagram_url'));
            $facebookUrl = trim((string) $request->request->get('facebook_url'));
            $tiktokUrl = trim((string) $request->request->get('tiktok_url'));
            $youtubeUrl = trim((string) $request->request->get('youtube_url'));
            $spotifyUrl = trim((string) $request->request->get('spotify_url'));
            $xUrl = trim((string) $request->request->get('x_url'));
            $privacyPolicy = trim((string) $request->request->get('privacy_policy'));
            $termsOfService = trim((string) $request->request->get('terms_of_service'));
            foreach (['Brand' => 120, 'Tagline' => 120, 'Address' => 180, 'Neighborhood' => 120, 'OpeningHours' => 120] as $field => $length) {
                $value = trim((string) $request->request->get(strtolower(preg_replace('/(?<!^)[A-Z]/', '_$0', $field))));
                $settings->{'set' . $field}($value !== '' ? mb_substr($value, 0, $length) : null);
            }
            $settings
                ->setTitle($title !== '' ? $title : null)
                ->setMetaDescription($metaDescription !== '' ? $metaDescription : null)
                ->setContactEmail($contactEmail !== '' ? $contactEmail : null)
                ->setWhatsappNumber($whatsappNumber !== '' ? $whatsappNumber : null)
                ->setWhatsappMessage($whatsappMessage !== '' ? $whatsappMessage : null)
                ->setHeroVideoUrl($heroVideoUrl !== '' ? $heroVideoUrl : null)
                ->setInstagramUrl($instagramUrl !== '' ? $instagramUrl : null)
                ->setFacebookUrl($facebookUrl !== '' ? $facebookUrl : null)
                ->setTiktokUrl($tiktokUrl !== '' ? $tiktokUrl : null)
                ->setYoutubeUrl($youtubeUrl !== '' ? $youtubeUrl : null)
                ->setSpotifyUrl($spotifyUrl !== '' ? $spotifyUrl : null)
                ->setXUrl($xUrl !== '' ? $xUrl : null)
                ->setPrivacyPolicy($privacyPolicy !== '' ? $privacyPolicy : null)
                ->setTermsOfService($termsOfService !== '' ? $termsOfService : null);

            $errors = [];

            foreach ($this->findInvalidUrls([
                'Video de fondo' => $heroVideoUrl,
                'Instagram' => $instagramUrl,
                'Facebook' => $facebookUrl,
                'TikTok' => $tiktokUrl,
                'YouTube' => $youtubeUrl,
                'Spotify' => $spotifyUrl,
                'X' => $xUrl,
            ]) as $label) {
                $errors[] = sprintf('El enlace de %s tiene que empezar con https:// y tener hasta 255 caracteres.', $label);
            }

            if ($contactEmail !== '' && !filter_var($contactEmail, FILTER_VALIDATE_EMAIL)) {
                $errors[] = 'El correo para recibir mensajes no es válido.';
            }

            if (mb_strlen($title) > 255 || strlen($whatsappNumber) > 50) {
                $errors[] = 'El título o el número de WhatsApp es demasiado largo.';
            }

            if ($errors === []) {
                try {
                    $logo = $request->files->get('logo');
                    if ($logo instanceof UploadedFile) {
                        $settings->setLogoPath($imageUploader->upload($logo, 'logo', 1200, 1200));
                        $settings->setFaviconPath($imageUploader->upload($logo, 'favicon', 512, 512));
                    }

                    $metaImage = $request->files->get('meta_image');
                    if ($metaImage instanceof UploadedFile) {
                        $settings->setMetaImagePath($imageUploader->upload($metaImage, 'meta', 1400, 800));
                    }

                    $overlay = $request->files->get('overlay_image');
                    if ($overlay instanceof UploadedFile) {
                        $settings->setOverlayImagePath($imageUploader->upload($overlay, 'overlay', 2000, 1200));
                    }
                } catch (InvalidImageException $exception) {
                    $errors[] = $exception->getMessage();
                }
            }

            if ($errors !== []) {
                // Se muestran los datos cargados, pero no se guarda nada.
                foreach ($errors as $error) {
                    $this->addFlash('error', $error);
                }

                return $this->render('admin/settings.html.twig', ['settings' => $settings], new Response(status: Response::HTTP_UNPROCESSABLE_ENTITY));
            }

            $entityManager->flush();
            $this->addFlash('success', 'Guardamos la configuración correctamente.');

            return $this->redirectToRoute('app_admin_settings');
        }

        return $this->render('admin/settings.html.twig', [
            'settings' => $settings,
        ]);
    }

    /**
     * @param array<string, string> $urls
     *
     * @return list<string>
     */
    private function findInvalidUrls(array $urls): array
    {
        $invalid = [];
        foreach ($urls as $label => $url) {
            if ($url !== '' && (strlen($url) > 255 || !preg_match('~^https?://~i', $url) || !filter_var($url, FILTER_VALIDATE_URL))) {
                $invalid[] = $label;
            }
        }

        return $invalid;
    }

    #[Route('/admin/settings/outlook/connect', name: 'app_admin_settings_outlook_connect', methods: ['GET'])]
    public function connectOutlook(
        Request $request,
        #[Autowire(env: 'OUTLOOK_CLIENT_ID')] string $clientId,
        #[Autowire(env: 'OUTLOOK_CLIENT_SECRET')] string $clientSecret,
        #[Autowire(env: 'OUTLOOK_TENANT_ID')] string $tenantId,
        UrlGeneratorInterface $urlGenerator,
    ): Response {
        if ($clientId === '' || $clientSecret === '') {
            $this->addFlash('error', 'Todavía no se puede vincular Outlook: faltan OUTLOOK_CLIENT_ID u OUTLOOK_CLIENT_SECRET en la configuración del servidor.');

            return $this->redirectToRoute('app_admin_settings');
        }

        $tenantId = $tenantId ?: 'consumers';

        $redirectUri = $urlGenerator->generate('app_admin_settings_outlook_callback', [], UrlGeneratorInterface::ABSOLUTE_URL);
        $state = bin2hex(random_bytes(16));
        $request->getSession()->set('outlook_oauth_state', $state);

        $codeVerifier = $this->generateCodeVerifier();
        $codeChallenge = $this->base64UrlEncode(hash('sha256', $codeVerifier, true));
        $request->getSession()->set('outlook_oauth_code_verifier', $codeVerifier);

        $scopes = [
            'offline_access',
            'https://graph.microsoft.com/Mail.Send',
            'email',
            'openid',
            'profile',
        ];

        $authorizeUrl = sprintf(
            'https://login.microsoftonline.com/%s/oauth2/v2.0/authorize?%s',
            $tenantId,
            http_build_query([
                'client_id' => $clientId,
                'response_type' => 'code',
                'redirect_uri' => $redirectUri,
                'response_mode' => 'query',
                'scope' => implode(' ', $scopes),
                'state' => $state,
                'prompt' => 'select_account',
                'code_challenge' => $codeChallenge,
                'code_challenge_method' => 'S256',
            ])
        );

        return $this->redirect($authorizeUrl);
    }

    #[Route('/admin/settings/outlook/callback', name: 'app_admin_settings_outlook_callback', methods: ['GET'])]
    public function handleOutlookCallback(
        Request $request,
        SettingsProvider $settingsProvider,
        EntityManagerInterface $entityManager,
        HttpClientInterface $httpClient,
        #[Autowire(env: 'OUTLOOK_CLIENT_ID')] string $clientId,
        #[Autowire(env: 'OUTLOOK_CLIENT_SECRET')] string $clientSecret,
        #[Autowire(env: 'OUTLOOK_TENANT_ID')] string $tenantId,
    ): Response {
        $expectedState = $request->getSession()->get('outlook_oauth_state');
        $state = (string) $request->query->get('state');
        $code = (string) $request->query->get('code');
        $codeVerifier = (string) $request->getSession()->get('outlook_oauth_code_verifier');

        $request->getSession()->remove('outlook_oauth_state');
        $request->getSession()->remove('outlook_oauth_code_verifier');

        if (!$expectedState || $state !== $expectedState) {
            $this->addFlash('error', 'El estado OAuth no coincide, intentá vincular de nuevo.');

            return $this->redirectToRoute('app_admin_settings');
        }

        if ($code === '') {
            $this->addFlash('error', 'No recibimos el código de autorización de Outlook.');

            return $this->redirectToRoute('app_admin_settings');
        }

        if ($codeVerifier === '') {
            $this->addFlash('error', 'No se encontró el código PKCE para completar el intercambio. Volvé a iniciar el proceso de vinculación.');

            return $this->redirectToRoute('app_admin_settings');
        }

        $tenantId = $tenantId ?: 'consumers';
        $redirectUri = $this->generateUrl('app_admin_settings_outlook_callback', [], UrlGeneratorInterface::ABSOLUTE_URL);

        try {
            $tokenResponse = $httpClient->request('POST', sprintf('https://login.microsoftonline.com/%s/oauth2/v2.0/token', $tenantId), [
                'body' => [
                    'client_id' => $clientId,
                'client_secret' => $clientSecret,
                'grant_type' => 'authorization_code',
                'code' => $code,
                'redirect_uri' => $redirectUri,
                'scope' => 'offline_access https://graph.microsoft.com/Mail.Send email openid profile',
                'code_verifier' => $codeVerifier,
            ],
        ]);

            $data = $tokenResponse->toArray(false);

            if (!isset($data['access_token'])) {
                $errorMessage = 'Outlook no devolvió un token de acceso.';

                if (isset($data['error_description'])) {
                    $errorMessage .= ' Detalle: ' . $data['error_description'];
                } elseif (isset($data['error'])) {
                    $errorMessage .= ' Detalle: ' . $data['error'];
                }

                throw new \RuntimeException($errorMessage);
            }

            $accessToken = (string) $data['access_token'];
            $refreshToken = isset($data['refresh_token']) ? (string) $data['refresh_token'] : null;
            $expiresIn = isset($data['expires_in']) ? (int) $data['expires_in'] : 3600;

            $profileEmail = null;

            try {
                $profileResponse = $httpClient->request('GET', 'https://graph.microsoft.com/v1.0/me', [
                    'headers' => [
                        'Authorization' => 'Bearer ' . $accessToken,
                    ],
                ]);

                $profile = $profileResponse->toArray(false);
                $profileEmail = $profile['mail'] ?? $profile['userPrincipalName'] ?? null;
            } catch (\Throwable $exception) {
                // Ignore profile fetch failures and fall back to ID token parsing below.
                $this->addFlash('warning', 'No pudimos obtener el perfil de Outlook, intentando derivar el correo desde el token');
            }

            $email = $profileEmail ?: $this->extractEmailFromIdToken($data['id_token'] ?? null);

            $settings = $settingsProvider->getSettings();
            $settings
                ->setOutlookAccessToken($accessToken)
                ->setOutlookRefreshToken($refreshToken)
                ->setOutlookExpiresAt((new \DateTimeImmutable())->modify(sprintf('+%d seconds', $expiresIn)))
                ->setOutlookEmail($email);

            $entityManager->flush();

            $this->addFlash('success', 'Cuenta de Outlook vinculada correctamente.');
        } catch (\Throwable $exception) {
            $message = 'No pudimos vincular Outlook: ' . $exception->getMessage();

            if (str_contains($exception->getMessage(), 'AADSTS9002346')) {
                $message .= ' Usá "consumers" como OUTLOOK_TENANT_ID para cuentas personales de Microsoft.';
            }

            $this->addFlash('error', $message);
        }

        return $this->redirectToRoute('app_admin_settings');
    }

    private function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private function generateCodeVerifier(): string
    {
        return $this->base64UrlEncode(random_bytes(64));
    }

    private function extractEmailFromIdToken(?string $idToken): ?string
    {
        if (!$idToken) {
            return null;
        }

        $parts = explode('.', $idToken);
        if (count($parts) < 2) {
            return null;
        }

        $payload = json_decode(base64_decode(strtr($parts[1], '-_', '+/')), true);

        if (!is_array($payload)) {
            return null;
        }

        return $payload['preferred_username']
            ?? $payload['email']
            ?? $payload['upn']
            ?? null;
    }

    #[Route('/admin/settings/outlook/disconnect', name: 'app_admin_settings_outlook_disconnect', methods: ['POST'])]
    public function disconnectOutlook(SettingsProvider $settingsProvider, EntityManagerInterface $entityManager): Response
    {
        $settings = $settingsProvider->getSettings();
        $settings
            ->setOutlookAccessToken(null)
            ->setOutlookRefreshToken(null)
            ->setOutlookExpiresAt(null)
            ->setOutlookEmail(null);

        $entityManager->flush();

        $this->addFlash('success', 'Se desvinculó Outlook de la plataforma.');

        return $this->redirectToRoute('app_admin_settings');
    }

    #[Route('/admin/settings/test-outlook', name: 'app_admin_settings_test_outlook', methods: ['POST'])]
    public function testOutlookConnection(MailerGateway $mailerGateway): Response
    {
        try {
            $mailerGateway->sendOutlookTestEmail();
            $this->addFlash('success', 'La conexión con Outlook (OAuth2) es correcta. Revisá tu bandeja de entrada para el correo de prueba.');
        } catch (\Throwable $exception) {
            $this->addFlash('error', $exception->getMessage() ?: 'No pudimos enviar el correo de prueba. Verificá los datos de Outlook y guardá antes de probar de nuevo.');
        }

        return $this->redirectToRoute('app_admin_settings');
    }

    #[Route('/admin/mensajes', name: 'app_admin_messages', methods: ['GET'])]
    public function messages(ContactMessageRepository $contactMessageRepository, SettingsProvider $settingsProvider): Response
    {
        return $this->render('admin/messages.html.twig', [
            'messages' => $contactMessageRepository->findBy([], ['createdAt' => 'DESC'], 200),
            'settings' => $settingsProvider->getSettings(),
        ]);
    }

    #[Route('/admin/contenido', name: 'app_admin_content', methods: ['GET'])]
    public function content(SettingsProvider $settingsProvider): Response
    {
        return $this->render('admin/content_hub.html.twig', [
            'settings' => $settingsProvider->getSettings(),
        ]);
    }

    #[Route('/admin/contenido/servicios', name: 'app_admin_content_services', methods: ['GET', 'POST'])]
    public function contentServices(
        Request $request,
        ContentProvider $contentProvider,
        EntityManagerInterface $entityManager,
        SettingsProvider $settingsProvider,
        ImageUploader $imageUploader,
    ): Response {
        $message = null;
        $errors = [];

        if ($request->isMethod('POST')) {
            $action = (string) $request->request->get('action');

            if ($action === 'add_service') {
                $title = trim((string) $request->request->get('service_title'));
                $description = trim((string) $request->request->get('service_description'));
                $url = trim((string) $request->request->get('service_url'));
                $image = null;

                if ($title === '' || $description === '') {
                    $errors[] = 'Completá el título y la descripción del servicio.';
                }

                if ($this->findInvalidUrls(['enlace' => $url]) !== []) {
                    $errors[] = 'El enlace tiene que empezar con http:// o https://.';
                }

                if ($errors === [] && $request->files->get('service_image') instanceof UploadedFile) {
                    try {
                        $image = $imageUploader->upload($request->files->get('service_image'), 'service', 900, 1200);
                    } catch (InvalidImageException $exception) {
                        $errors[] = $exception->getMessage();
                    }
                }

                if (empty($errors)) {
                    $service = (new ServiceItem())
                        ->setTitle($title)
                        ->setDescription($description)
                        ->setIcon('')
                        ->setImagePath($image)
                        ->setUrl($url !== '' ? $url : null)
                        ->setPosition($contentProvider->nextServicePosition());

                    $entityManager->persist($service);
                    $entityManager->flush();
                    $message = 'Servicio agregado correctamente.';
                }
            }

            if ($action === 'edit_service') {
                $id = (int) $request->request->get('service_id');
                $title = trim((string) $request->request->get('service_title'));
                $description = trim((string) $request->request->get('service_description'));
                $url = trim((string) $request->request->get('service_url'));
                $image = null;

                if ($title === '' || $description === '') {
                    $errors[] = 'Completá el título y la descripción del servicio.';
                }

                if ($this->findInvalidUrls(['enlace' => $url]) !== []) {
                    $errors[] = 'El enlace tiene que empezar con http:// o https://.';
                }

                if ($errors === [] && $request->files->get('service_image') instanceof UploadedFile) {
                    try {
                        $image = $imageUploader->upload($request->files->get('service_image'), 'service', 900, 1200);
                    } catch (InvalidImageException $exception) {
                        $errors[] = $exception->getMessage();
                    }
                }

                $service = $entityManager->getRepository(ServiceItem::class)->find($id);
                if (!$service) {
                    $errors[] = 'No encontramos el servicio a editar.';
                }

                if (empty($errors) && $service) {
                    $service
                        ->setTitle($title)
                        ->setDescription($description)
                        ->setUrl($url !== '' ? $url : null);
                    if ($image !== null) {
                        $service->setImagePath($image);
                    }
                    $entityManager->flush();
                    $message = 'Servicio actualizado.';
                }
            }

            if ($action === 'delete_service') {
                $id = (int) $request->request->get('service_id');
                $service = $entityManager->getRepository(ServiceItem::class)->find($id);
                if ($service) {
                    $entityManager->remove($service);
                    $entityManager->flush();
                    $message = 'Servicio eliminado.';
                }
            }

            if ($message) {
                $this->addFlash('success', $message);
            }

            if (!empty($errors)) {
                $this->addFlash('error_list', $errors);
            }

            return $this->redirectToRoute('app_admin_content_services');
        }

        return $this->render('admin/content_services.html.twig', [
            'services' => $contentProvider->getServices(),
            'settings' => $settingsProvider->getSettings(),
        ]);
    }

    #[Route('/admin/contenido/testimonios', name: 'app_admin_content_testimonials', methods: ['GET', 'POST'])]
    public function contentTestimonials(
        Request $request,
        ContentProvider $contentProvider,
        EntityManagerInterface $entityManager,
        SettingsProvider $settingsProvider,
    ): Response {
        $message = null;
        $errors = [];

        if ($request->isMethod('POST')) {
            $action = (string) $request->request->get('action');

            if ($action === 'add_testimonial') {
                $name = trim((string) $request->request->get('testimonial_name'));
                $quote = trim((string) $request->request->get('testimonial_quote'));

                if ($name === '' || $quote === '') {
                    $errors[] = 'Completá el nombre y el testimonio.';
                }

                if (empty($errors)) {
                    $testimonial = (new Testimonial())
                        ->setName($name)
                        ->setQuote($quote)
                        ->setPosition($contentProvider->nextTestimonialPosition());

                    $entityManager->persist($testimonial);
                    $entityManager->flush();
                    $message = 'Testimonio agregado.';
                }
            }

            if ($action === 'edit_testimonial') {
                $id = (int) $request->request->get('testimonial_id');
                $name = trim((string) $request->request->get('testimonial_name'));
                $quote = trim((string) $request->request->get('testimonial_quote'));

                if ($name === '' || $quote === '') {
                    $errors[] = 'Completá el nombre y el testimonio.';
                }

                $testimonial = $entityManager->getRepository(Testimonial::class)->find($id);
                if (!$testimonial) {
                    $errors[] = 'No encontramos el testimonio a editar.';
                }

                if (empty($errors) && $testimonial) {
                    $testimonial
                        ->setName($name)
                        ->setQuote($quote);
                    $entityManager->flush();
                    $message = 'Testimonio actualizado.';
                }
            }

            if ($action === 'delete_testimonial') {
                $id = (int) $request->request->get('testimonial_id');
                $testimonial = $entityManager->getRepository(Testimonial::class)->find($id);
                if ($testimonial) {
                    $entityManager->remove($testimonial);
                    $entityManager->flush();
                    $message = 'Testimonio eliminado.';
                }
            }

            if ($message) {
                $this->addFlash('success', $message);
            }

            if (!empty($errors)) {
                $this->addFlash('error_list', $errors);
            }

            return $this->redirectToRoute('app_admin_content_testimonials');
        }

        return $this->render('admin/content_testimonials.html.twig', [
            'testimonials' => $contentProvider->getTestimonials(),
            'settings' => $settingsProvider->getSettings(),
        ]);
    }

    #[Route('/admin/contenido/eventos', name: 'app_admin_content_events', methods: ['GET', 'POST'])]
    public function contentEvents(
        Request $request,
        ContentProvider $contentProvider,
        EntityManagerInterface $entityManager,
        SettingsProvider $settingsProvider,
    ): Response {
        $message = null;
        $errors = [];

        if ($request->isMethod('POST')) {
            $action = (string) $request->request->get('action');

            if ($action === 'add_event') {
                $name = trim((string) $request->request->get('event_name'));
                $detail = trim((string) $request->request->get('event_detail'));
                $url = trim((string) $request->request->get('event_url'));

                if ($name === '') {
                    $errors[] = 'Completá el nombre del evento.';
                }

                if ($this->findInvalidUrls(['enlace' => $url]) !== []) {
                    $errors[] = 'El enlace tiene que empezar con http:// o https://.';
                }

                if (empty($errors)) {
                    $event = (new EventHighlight())
                        ->setName($name)
                        ->setDetail($detail)
                        ->setUrl($url !== '' ? $url : null)
                        ->setPosition($contentProvider->nextEventPosition());

                    $entityManager->persist($event);
                    $entityManager->flush();
                    $message = 'Evento agregado.';
                }
            }

            if ($action === 'edit_event') {
                $id = (int) $request->request->get('event_id');
                $name = trim((string) $request->request->get('event_name'));
                $detail = trim((string) $request->request->get('event_detail'));
                $url = trim((string) $request->request->get('event_url'));

                if ($name === '') {
                    $errors[] = 'Completá el nombre del evento.';
                }

                if ($this->findInvalidUrls(['enlace' => $url]) !== []) {
                    $errors[] = 'El enlace tiene que empezar con http:// o https://.';
                }

                $event = $entityManager->getRepository(EventHighlight::class)->find($id);
                if (!$event) {
                    $errors[] = 'No encontramos el evento a editar.';
                }

                if (empty($errors) && $event) {
                    $event
                        ->setName($name)
                        ->setDetail($detail)
                        ->setUrl($url !== '' ? $url : null);
                    $entityManager->flush();
                    $message = 'Evento actualizado.';
                }
            }

            if ($action === 'delete_event') {
                $id = (int) $request->request->get('event_id');
                $event = $entityManager->getRepository(EventHighlight::class)->find($id);
                if ($event) {
                    $entityManager->remove($event);
                    $entityManager->flush();
                    $message = 'Evento eliminado.';
                }
            }

            if ($message) {
                $this->addFlash('success', $message);
            }

            if (!empty($errors)) {
                $this->addFlash('error_list', $errors);
            }

            return $this->redirectToRoute('app_admin_content_events');
        }

        return $this->render('admin/content_events.html.twig', [
            'events' => $contentProvider->getEvents(),
            'settings' => $settingsProvider->getSettings(),
        ]);
    }

    #[Route('/admin/contenido/team', name: 'app_admin_content_team', methods: ['GET', 'POST'])]
    public function contentTeam(
        Request $request,
        ContentProvider $contentProvider,
        EntityManagerInterface $entityManager,
        SettingsProvider $settingsProvider,
    ): Response {
        $message = null;
        $errors = [];

        if ($request->isMethod('POST')) {
            $action = (string) $request->request->get('action');

            if ($action === 'add_team_member') {
                $name = trim((string) $request->request->get('team_member_name'));
                $role = trim((string) $request->request->get('team_member_role'));
                $handle = trim((string) $request->request->get('team_member_handle'));

                if ($name === '' || $role === '') {
                    $errors[] = 'Completá el nombre y el rol del integrante.';
                }

                if (empty($errors)) {
                    $member = (new TeamMember())
                        ->setName($name)
                        ->setRole($role)
                        ->setHandle($handle !== '' ? $handle : null)
                        ->setPosition($contentProvider->nextTeamMemberPosition());

                    $entityManager->persist($member);
                    $entityManager->flush();
                    $message = 'Integrante agregado.';
                }
            }

            if ($action === 'edit_team_member') {
                $id = (int) $request->request->get('team_member_id');
                $name = trim((string) $request->request->get('team_member_name'));
                $role = trim((string) $request->request->get('team_member_role'));
                $handle = trim((string) $request->request->get('team_member_handle'));

                if ($name === '' || $role === '') {
                    $errors[] = 'Completá el nombre y el rol del integrante.';
                }

                $member = $entityManager->getRepository(TeamMember::class)->find($id);
                if (!$member) {
                    $errors[] = 'No encontramos el integrante a editar.';
                }

                if (empty($errors) && $member) {
                    $member
                        ->setName($name)
                        ->setRole($role)
                        ->setHandle($handle !== '' ? $handle : null);
                    $entityManager->flush();
                    $message = 'Integrante actualizado.';
                }
            }

            if ($action === 'delete_team_member') {
                $id = (int) $request->request->get('team_member_id');
                $member = $entityManager->getRepository(TeamMember::class)->find($id);
                if ($member) {
                    $entityManager->remove($member);
                    $entityManager->flush();
                    $message = 'Integrante eliminado.';
                }
            }

            if ($message) {
                $this->addFlash('success', $message);
            }

            if (!empty($errors)) {
                $this->addFlash('error_list', $errors);
            }

            return $this->redirectToRoute('app_admin_content_team');
        }

        return $this->render('admin/content_team.html.twig', [
            'teamMembers' => $contentProvider->getTeamMembers(),
            'settings' => $settingsProvider->getSettings(),
        ]);
    }

    #[Route('/admin/contenido/secciones', name: 'app_admin_content_dynamic_sections', methods: ['GET', 'POST'])]
    public function contentDynamicSections(
        Request $request,
        ContentProvider $contentProvider,
        EntityManagerInterface $entityManager,
        ImageUploader $imageUploader,
        SettingsProvider $settingsProvider,
        LoggerInterface $logger,
    ): Response {
        $message = null;
        $errors = [];

        if ($request->isMethod('POST')) {
            $action = (string) $request->request->get('action');

            if ($action === '') {
                $this->addFlash('error', 'No pudimos procesar la solicitud. Intentá nuevamente.');

                return $this->redirectToRoute('app_admin_content_dynamic_sections');
            }

            try {
                if ($action === 'save_dynamic_section') {
                    $id = (int) $request->request->get('section_id');
                    $title = trim((string) $request->request->get('section_title'));
                    $description = trim((string) $request->request->get('section_description'));
                    $positionRaw = trim((string) $request->request->get('section_position', ''));
                    $position = $positionRaw === '' ? null : (int) $positionRaw;
                    /** @var UploadedFile|null $image */
                    $image = $request->files->get('section_image');

                    if ($title === '' || $description === '') {
                        $errors[] = 'Completá el título y la descripción de la sección.';
                    }

                    if ($id === 0 && !$image instanceof UploadedFile) {
                        $errors[] = 'Subí una imagen para la sección.';
                    }

                    $section = null;
                    $isNew = $id === 0;

                    if (!$isNew) {
                        $section = $entityManager->getRepository(DynamicSection::class)->find($id);
                        if (!$section) {
                            $errors[] = 'No se encontró la sección seleccionada.';
                        }
                    } else {
                        $section = new DynamicSection();
                    }

                    if ($section && empty($errors)) {
                        $section
                            ->setTitle($title)
                            ->setDescription($description);

                        if ($position !== null && $position > 0) {
                            $section->setPosition($position);
                        } elseif ($isNew) {
                            $section->setPosition($contentProvider->nextDynamicSectionPosition());
                        }

                        if ($image instanceof UploadedFile) {
                            $section->setImagePath($imageUploader->upload($image, 'section', 1600, 900));
                        }

                        if ($isNew) {
                            $entityManager->persist($section);
                            $message = 'Sección agregada correctamente.';
                        } else {
                            $message = 'Sección actualizada.';
                        }

                        $entityManager->flush();
                    }
                } elseif ($action === 'delete_dynamic_section') {
                    $id = (int) $request->request->get('section_id');
                    $section = $entityManager->getRepository(DynamicSection::class)->find($id);
                    if ($section) {
                        $entityManager->remove($section);
                        $entityManager->flush();
                        $message = 'Sección eliminada.';
                    }
                } else {
                    $this->addFlash('error', 'No pudimos procesar la solicitud enviada.');

                    return $this->redirectToRoute('app_admin_content_dynamic_sections');
                }
            } catch (InvalidImageException $exception) {
                $errors[] = $exception->getMessage();
            } catch (\Throwable $exception) {
                $logger->error('No se pudo guardar la sección dinámica', ['exception' => $exception]);
                $errors[] = 'No pudimos guardar los cambios de la sección. Intentalo nuevamente.';
            }

            if ($message) {
                $this->addFlash('success', $message);
            }

            if (!empty($errors)) {
                $this->addFlash('error_list', $errors);
            }

            return $this->redirectToRoute('app_admin_content_dynamic_sections');
        }

        return $this->render('admin/content_dynamic_sections.html.twig', [
            'dynamicSections' => $contentProvider->getDynamicSections(),
            'settings' => $settingsProvider->getSettings(),
        ]);
    }
}
