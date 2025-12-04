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
        $settings = $this->repository->findOneBy([]);

        if (! $settings instanceof SiteSettings) {
            $settings = (new SiteSettings())
                ->setTitle('Beats and Moments | DJ y sonido para eventos')
                ->setMetaDescription('Beats and Moments ofrece DJ sets, sonido profesional e iluminación para eventos en Buenos Aires.')
                ->setWhatsappNumber('5491112345678')
                ->setWhatsappMessage('Hola! Quisiera más info sobre Beats and Moments.');

            $this->entityManager->persist($settings);
            $this->entityManager->flush();
        }

        return $settings;
    }
}
