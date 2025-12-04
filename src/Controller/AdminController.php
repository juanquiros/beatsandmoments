<?php

namespace App\Controller;

use App\Service\SettingsProvider;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use App\Repository\VisitRepository;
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
            $whatsappNumber = trim((string) $request->request->get('whatsapp_number'));
            $whatsappMessage = trim((string) $request->request->get('whatsapp_message'));

            $settings
                ->setTitle($title !== '' ? $title : null)
                ->setMetaDescription($metaDescription !== '' ? $metaDescription : null)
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

            $entityManager->flush();
            $success = true;
        }

        return $this->render('admin/settings.html.twig', [
            'settings' => $settings,
            'success' => $success,
        ]);
    }
}
