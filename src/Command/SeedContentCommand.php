<?php

namespace App\Command;

use App\Entity\EventHighlight;
use App\Entity\ServiceItem;
use App\Service\ContentProvider;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Se corre una sola vez al instalar. No carga testimonios: tienen que ser de clientes reales.
 */
#[AsCommand(name: 'app:seed-content', description: 'Carga servicios y eventos iniciales si todavía no hay ninguno')]
class SeedContentCommand extends Command
{
    private const SERVICES = [
        ['DJ sets a medida', 'Curaduría musical personalizada para cada tipo de evento: bodas, corporativos, cumpleaños y más.'],
        ['Equipos de sonido premium', 'Line arrays, subwoofers, mixers y microfonía profesional con técnicos especializados.'],
        ['Iluminación y ambientación', 'Luces robóticas, ambientación LED y efectos especiales para acompañar cada momento.'],
        ['Cobertura integral', 'Transporte, armado, pruebas de sonido y operación en vivo incluidos en cada producción.'],
    ];

    private const EVENTS = [
        ['Casamientos y fiestas sociales', 'Recepción cálida, baile sin cortes y cierres épicos que se recuerdan.', 'Buenos Aires'],
        ['Eventos corporativos', 'Presentaciones, lanzamientos y after offices con audio e iluminación impecables.', 'AMBA'],
        ['DJ sets para bares y rooftops', 'Selecciones house, pop y electrónica con sonido balanceado para cada espacio.', 'CABA y alrededores'],
    ];

    public function __construct(
        private readonly ContentProvider $contentProvider,
        private readonly EntityManagerInterface $entityManager,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $created = 0;

        if ($this->contentProvider->getServices() === []) {
            foreach (self::SERVICES as $position => [$title, $description]) {
                $this->entityManager->persist((new ServiceItem())->setTitle($title)->setDescription($description)->setIcon('')->setPosition($position));
                ++$created;
            }
        }

        if ($this->contentProvider->getEvents() === []) {
            foreach (self::EVENTS as $position => [$name, $detail, $location]) {
                $this->entityManager->persist((new EventHighlight())->setName($name)->setDetail($detail)->setLocation($location)->setPosition($position));
                ++$created;
            }
        }

        $this->entityManager->flush();
        (new SymfonyStyle($input, $output))->success(sprintf('%d elementos cargados.', $created));

        return Command::SUCCESS;
    }
}
