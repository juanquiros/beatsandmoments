<?php

namespace App\Service;

use App\Entity\SiteSettings;
use App\Repository\SiteSettingsRepository;
use Doctrine\ORM\EntityManagerInterface;

class SettingsProvider
{
    public function __construct(
        private readonly SiteSettingsRepository $repository,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    public function getSettings(): SiteSettings
    {
        $settings = $this->repository->findOneBy([], ['id' => 'ASC']);

        if (! $settings instanceof SiteSettings) {
            $settings = (new SiteSettings())
                ->setTitle('DJ para fiestas y eventos en Buenos Aires | Beats DJs')
                ->setMetaDescription('DJ, sonido y luces de un solo equipo. CABA y Zona Norte.')
                ->setWhatsappMessage('Hola Beats! Quiero pedir un presupuesto para mi evento.')
                ->setInstagramUrl('https://www.instagram.com/beatsdjs.ar/');

            $this->entityManager->persist($settings);
            $this->entityManager->flush();
        }

        return $settings;
    }
}
