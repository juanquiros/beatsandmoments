<?php

namespace App\Controller;

use App\Service\SettingsProvider;
use App\Service\OutlookMailer;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use App\Service\ContentProvider;
use App\Repository\ContactMessageRepository;
use App\Repository\VisitRepository;
use App\Entity\EventHighlight;
use App\Entity\ServiceItem;
use App\Entity\Testimonial;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class AdminController extends AbstractController
{
    #[Route('/admin', name: 'app_admin_dashboard', methods: ['GET'])]
    public function dashboard(VisitRepository $visitRepository, SettingsProvider $settingsProvider): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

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
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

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
        EntityManagerInterface $entityManager,
        #[Autowire('%kernel.project_dir%')] string $projectDir,
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $settings = $settingsProvider->getSettings();
        $filesystem = new Filesystem();
        $uploadsDir = $projectDir . '/public/uploads';
        $filesystem->mkdir($uploadsDir);

        $success = false;

        if ($request->isMethod('POST')) {
            $title = trim((string) $request->request->get('title'));
            $metaDescription = trim((string) $request->request->get('meta_description'));
            $contactEmail = trim((string) $request->request->get('contact_email'));
            $whatsappNumber = trim((string) $request->request->get('whatsapp_number'));
            $whatsappMessage = trim((string) $request->request->get('whatsapp_message'));

            $settings
                ->setTitle($title !== '' ? $title : null)
                ->setMetaDescription($metaDescription !== '' ? $metaDescription : null)
                ->setContactEmail($contactEmail !== '' ? $contactEmail : null)
                ->setWhatsappNumber($whatsappNumber !== '' ? $whatsappNumber : null)
                ->setWhatsappMessage($whatsappMessage !== '' ? $whatsappMessage : null);

            /** @var UploadedFile|null $logo */
            $logo = $request->files->get('logo');
            if ($logo instanceof UploadedFile && $logo->isValid()) {
                $extension = $logo->guessExtension() ?? $logo->getClientOriginalExtension() ?? 'png';
                $logoName = 'logo-' . uniqid('', true) . '.' . $extension;
                $logo->move($uploadsDir, $logoName);

                $logoPath = '/uploads/' . $logoName;
                $settings->setLogoPath($logoPath);

                $faviconName = 'favicon-' . uniqid('', true) . '.' . $extension;
                $filesystem->copy($uploadsDir . '/' . $logoName, $uploadsDir . '/' . $faviconName, true);
                $settings->setFaviconPath('/uploads/' . $faviconName);
            }

            /** @var UploadedFile|null $metaImage */
            $metaImage = $request->files->get('meta_image');
            if ($metaImage instanceof UploadedFile && $metaImage->isValid()) {
                $extension = $metaImage->guessExtension() ?? $metaImage->getClientOriginalExtension() ?? 'png';
                $metaImageName = 'meta-' . uniqid('', true) . '.' . $extension;
                $metaImage->move($uploadsDir, $metaImageName);

                $settings->setMetaImagePath('/uploads/' . $metaImageName);
            }

            /** @var UploadedFile|null $overlay */
            $overlay = $request->files->get('overlay_image');
            if ($overlay instanceof UploadedFile && $overlay->isValid()) {
                $extension = $overlay->guessExtension() ?? $overlay->getClientOriginalExtension() ?? 'png';
                $overlayName = 'overlay-' . uniqid('', true) . '.' . $extension;
                $overlay->move($uploadsDir, $overlayName);

                $settings->setOverlayImagePath('/uploads/' . $overlayName);
            }

            $entityManager->flush();
            $success = true;
        }

        return $this->render('admin/settings.html.twig', [
            'settings' => $settings,
            'success' => $success,
        ]);
    }

    #[Route('/admin/outlook/conectar', name: 'app_admin_outlook_connect', methods: ['POST'])]
    public function connectOutlook(Request $request, OutlookMailer $outlookMailer): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        if (! $outlookMailer->isClientConfigured()) {
            $this->addFlash('error', 'Faltan OUTLOOK_CLIENT_ID u OUTLOOK_CLIENT_SECRET en las variables de entorno.');

            return $this->redirectToRoute('app_admin_settings');
        }

        $state = bin2hex(random_bytes(16));
        $request->getSession()->set('outlook_oauth_state', $state);

        $authUrl = $outlookMailer->getAuthorizationUrl($state);
        if ($authUrl === null) {
            $this->addFlash('error', 'No se pudo generar el enlace de autorización.');

            return $this->redirectToRoute('app_admin_settings');
        }

        return $this->redirect($authUrl);
    }

    #[Route('/admin/outlook/callback', name: 'app_admin_outlook_callback', methods: ['GET'])]
    public function outlookCallback(Request $request, SettingsProvider $settingsProvider, OutlookMailer $outlookMailer): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $expectedState = (string) $request->getSession()->get('outlook_oauth_state');
        $providedState = (string) $request->query->get('state');
        $code = (string) $request->query->get('code');

        if ($expectedState === '' || $expectedState !== $providedState || $code === '') {
            $this->addFlash('error', 'No pudimos validar la solicitud de conexión con Outlook. Intentalo nuevamente.');

            return $this->redirectToRoute('app_admin_settings');
        }

        $settings = $settingsProvider->getSettings();
        $linked = $outlookMailer->exchangeCode($settings, $code);

        if ($linked) {
            $this->addFlash('success', 'Vinculamos la cuenta de Outlook. Usaremos este correo para los envíos.');
        } else {
            $this->addFlash('error', 'No pudimos vincular Outlook. Revisá los permisos y volvé a intentar.');
        }

        return $this->redirectToRoute('app_admin_settings');
    }

    #[Route('/admin/outlook/desconectar', name: 'app_admin_outlook_disconnect', methods: ['POST'])]
    public function disconnectOutlook(SettingsProvider $settingsProvider, OutlookMailer $outlookMailer): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $outlookMailer->disconnect($settingsProvider->getSettings());
        $this->addFlash('success', 'Se removió la conexión de Outlook. Usaremos el servidor definido en .env.');

        return $this->redirectToRoute('app_admin_settings');
    }

    #[Route('/admin/mensajes', name: 'app_admin_messages', methods: ['GET'])]
    public function messages(ContactMessageRepository $contactMessageRepository, SettingsProvider $settingsProvider): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        return $this->render('admin/messages.html.twig', [
            'messages' => $contactMessageRepository->findBy([], ['createdAt' => 'DESC']),
            'settings' => $settingsProvider->getSettings(),
        ]);
    }

    #[Route('/admin/contenido', name: 'app_admin_content', methods: ['GET', 'POST'])]
    public function content(
        Request $request,
        ContentProvider $contentProvider,
        EntityManagerInterface $entityManager,
        SettingsProvider $settingsProvider,
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $message = null;

        if ($request->isMethod('POST')) {
            $action = (string) $request->request->get('action');

            if ($action === 'add_service') {
                $title = trim((string) $request->request->get('service_title'));
                $description = trim((string) $request->request->get('service_description'));
                $icon = trim((string) $request->request->get('service_icon')) ?: '🎧';

                if ($title !== '' && $description !== '') {
                    $service = (new ServiceItem())
                        ->setTitle($title)
                        ->setDescription($description)
                        ->setIcon($icon)
                        ->setPosition($contentProvider->nextServicePosition());

                    $entityManager->persist($service);
                    $entityManager->flush();
                    $message = 'Servicio agregado correctamente.';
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

            if ($action === 'add_testimonial') {
                $name = trim((string) $request->request->get('testimonial_name'));
                $quote = trim((string) $request->request->get('testimonial_quote'));

                if ($name !== '' && $quote !== '') {
                    $testimonial = (new Testimonial())
                        ->setName($name)
                        ->setQuote($quote)
                        ->setPosition($contentProvider->nextTestimonialPosition());

                    $entityManager->persist($testimonial);
                    $entityManager->flush();
                    $message = 'Testimonio agregado.';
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

            if ($action === 'add_event') {
                $name = trim((string) $request->request->get('event_name'));
                $detail = trim((string) $request->request->get('event_detail'));
                $location = trim((string) $request->request->get('event_location'));

                if ($name !== '' && $detail !== '') {
                    $event = (new EventHighlight())
                        ->setName($name)
                        ->setDetail($detail)
                        ->setLocation($location !== '' ? $location : null)
                        ->setPosition($contentProvider->nextEventPosition());

                    $entityManager->persist($event);
                    $entityManager->flush();
                    $message = 'Evento agregado.';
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
        }

        return $this->render('admin/content.html.twig', [
            'services' => $contentProvider->getServices(),
            'testimonials' => $contentProvider->getTestimonials(),
            'events' => $contentProvider->getEvents(),
            'settings' => $settingsProvider->getSettings(),
            'message' => $message,
        ]);
    }
}
