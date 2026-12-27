<?php

namespace App\Command;

use App\Entity\EventHighlight;
use App\Entity\ServiceItem;
use App\Service\SettingsProvider;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;

/**
 * Se corre una vez al instalar. Lo que carga después se edita desde el panel.
 */
#[AsCommand(name: 'app:load-landing-content', description: 'Reemplaza servicios, eventos y datos de contacto por los de Beats DJs')]
class LoadLandingContentCommand extends Command
{
    /** Sitio de Beats DJs: los servicios y eventos que carga este comando enlazan a sus páginas */
    private const SITE = 'https://sonidoeiluminacion.com.ar/';

    /** Título, descripción, foto y página */
    private const SERVICES = [
        ['DJ para eventos', 'Lectura de pista y música a medida. Se arma con vos antes y se ajusta en vivo.', 'dj.jpg', 'servicios/dj/'],
        ['Sonido profesional', 'Dimensionado para tu lugar e invitados. Watts RMS reales, con operador.', 'sonido.jpg', 'servicios/sonido/'],
        ['Iluminación', 'Pista, ambiente y show: par LED, cabezales móviles y control DMX.', 'luces.jpg', 'servicios/iluminacion/'],
        ['Pantallas y efectos', 'Pantallas LED, humo y chispas frías para los momentos fuertes.', 'efectos.jpg', 'servicios/pantallas-y-efectos/'],
    ];

    /** Página, nombre y descripción: se muestran en la lista principal */
    private const EVENTS = [
        ['casamientos', 'Casamientos', 'DJ, sonido y luces de la ceremonia al cierre'],
        ['fiestas-de-15', 'Fiestas de 15', 'Entrada, vals, tandas y pista llena, coordinado con la familia'],
        ['cumpleanos', 'Cumpleaños', 'De 18, 30, 40 o 50, en casa, quinta, terraza o salón'],
        ['corporativos', 'Corporativos', 'Sonido para los discursos y música para el after'],
        ['egresados', 'Egresados', 'La música que pide esa edad, con volumen y horarios bajo control'],
        ['bar-mitzvah', 'Bar y Bat Mitzvá', 'La hora, la silla en alto, las velas y la música de los chicos'],
    ];

    /** Página y nombre: van en "Ver todos los tipos de evento" */
    private const MORE_EVENTS = [
        ['fiestas-de-18', 'Fiestas de 18'],
        ['cumpleanos-de-30', 'Cumpleaños de 30'],
        ['cumpleanos-de-40', 'Cumpleaños de 40'],
        ['cumpleanos-de-50', 'Cumpleaños de 50'],
        ['cumpleanos-de-60', 'Cumpleaños de 60 y 70'],
        ['fiesta-en-casa', 'Fiesta en casa'],
        ['fiestas-chicas', 'Fiestas chicas'],
        ['casamientos-intimos', 'Casamientos íntimos'],
        ['bautismos-y-comuniones', 'Bautismos y comuniones'],
        ['graduaciones', 'Graduaciones'],
        ['jubilaciones', 'Jubilaciones'],
        ['halloween', 'Halloween'],
        ['reencuentros', 'Reencuentros'],
        ['baby-shower-y-revelacion', 'Baby shower y revelación'],
        ['eventos-de-colegio', 'Eventos de colegio'],
        ['desfiles-y-eventos-de-moda', 'Desfiles y moda'],
        ['cenas-de-gala-y-premiaciones', 'Cenas de gala y premios'],
        ['inauguraciones', 'Inauguraciones'],
        ['eventos-de-club', 'Eventos de club'],
        ['fiestas-de-fin-de-ano', 'Fiestas de fin de año'],
        ['aniversarios', 'Aniversarios'],
        ['despedidas-de-soltero', 'Despedidas de soltero'],
        ['fiestas-tematicas', 'Fiestas temáticas'],
        ['after-office', 'After office'],
        ['conferencias', 'Conferencias y jornadas'],
        ['lanzamientos', 'Lanzamientos y activaciones'],
    ];

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly SettingsProvider $settingsProvider,
        #[Autowire('%kernel.project_dir%')]
        private readonly string $projectDir,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $io->warning('Se borran los servicios y eventos cargados y se cambian marca, dirección, horario, título, descripción, WhatsApp, Instagram, favicon e imagen para compartir.');
        if (!$io->confirm('¿Continuar?', !$input->isInteractive())) {
            return Command::FAILURE;
        }

        $filesystem = new Filesystem();
        $this->entityManager->wrapInTransaction(function () use ($filesystem): void {
            foreach ([ServiceItem::class, EventHighlight::class] as $class) {
                $this->entityManager->createQuery("DELETE $class item")->execute();
            }

            foreach (self::SERVICES as $position => [$title, $description, $photo, $page]) {
                $path = sprintf('/uploads/service-%s.jpg', bin2hex(random_bytes(12)));
                $filesystem->copy($this->projectDir . '/assets/landing/servicios/' . $photo, $this->projectDir . '/public' . $path);
                $this->entityManager->persist((new ServiceItem())
                    ->setTitle($title)->setDescription($description)->setImagePath($path)
                    ->setUrl(self::SITE . $page)->setPosition($position));
            }

            foreach ([...self::EVENTS, ...self::MORE_EVENTS] as $position => $event) {
                $this->entityManager->persist((new EventHighlight())
                    ->setName($event[1])->setDetail($event[2] ?? '')
                    ->setUrl(self::SITE . 'eventos/' . $event[0] . '/')->setPosition($position));
            }

            $this->settingsProvider->getSettings()
                ->setBrand('Beats DJs')
                ->setTagline('Sonido e Iluminación')
                ->setAddress('Arenales 2370')
                ->setNeighborhood('Recoleta')
                ->setOpeningHours('de 9 a 21')
                ->setTitle('DJ para fiestas y eventos en Buenos Aires | Beats DJs')
                ->setMetaDescription('DJ para fiestas y eventos en Buenos Aires, con sonido profesional, iluminación y efectos de un solo equipo. CABA y Zona Norte. Presupuesto por WhatsApp en el día.')
                ->setWhatsappNumber('5491165844805')
                ->setWhatsappMessage('Hola Beats! Quiero pedir un presupuesto para mi evento.')
                ->setInstagramUrl('https://www.instagram.com/beatsdjs.ar/')
                ->setFaviconPath(null)
                ->setMetaImagePath(null);
        });

        $io->success('Contenido cargado.');

        return Command::SUCCESS;
    }
}
