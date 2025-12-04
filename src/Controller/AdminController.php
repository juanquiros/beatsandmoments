<?php

namespace App\Controller;

use App\Repository\VisitRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class AdminController extends AbstractController
{
    #[Route('/admin', name: 'app_admin_dashboard', methods: ['GET'])]
    public function dashboard(VisitRepository $visitRepository): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        return $this->render('admin/dashboard.html.twig', [
            'totalVisits' => $visitRepository->countTotal(),
            'monthVisits' => $visitRepository->countForCurrentMonth(),
            'yearVisits' => $visitRepository->countForCurrentYear(),
        ]);
    }

    #[Route('/admin/visits', name: 'app_admin_visits', methods: ['GET'])]
    public function visits(VisitRepository $visitRepository): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        return $this->render('admin/visits.html.twig', [
            'monthGroups' => $visitRepository->groupBySourceForCurrentMonth(),
            'yearGroups' => $visitRepository->groupBySourceForCurrentYear(),
            'monthTotal' => $visitRepository->countForCurrentMonth(),
            'yearTotal' => $visitRepository->countForCurrentYear(),
        ]);
    }
}
