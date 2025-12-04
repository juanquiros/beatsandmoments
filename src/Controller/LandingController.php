<?php

namespace App\Controller;

use App\Entity\Visit;
use App\Service\SettingsProvider;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class LandingController extends AbstractController
{
    #[Route('/', name: 'app_landing', methods: ['GET', 'POST'])]
    public function __invoke(Request $request, EntityManagerInterface $entityManager, SettingsProvider $settingsProvider): Response
    {
        $settings = $settingsProvider->getSettings();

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
        $success = false;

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

            if (!$errors) {
                $success = true;
                $formData = [
                    'name' => '',
                    'email' => '',
                    'eventDate' => '',
                    'message' => '',
                ];
            }
        }

        $services = [
            [
                'title' => 'DJ sets a medida',
                'description' => 'Curaduría musical personalizada para cada tipo de evento: bodas, corporativos, cumpleaños y más.',
                'icon' => '🎧',
            ],
            [
                'title' => 'Equipos de sonido premium',
                'description' => 'Line arrays, subwoofers, mixers y microfonía profesional con técnicos especializados.',
                'icon' => '🔊',
            ],
            [
                'title' => 'Iluminación y ambientación',
                'description' => 'Luces robóticas, ambientación LED y efectos especiales para acompañar cada momento.',
                'icon' => '✨',
            ],
            [
                'title' => 'Cobertura integral',
                'description' => 'Transporte, armado, pruebas de sonido y operación en vivo incluidos en cada producción.',
                'icon' => '🚚',
            ],
        ];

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

        $events = [
            [
                'name' => 'Casamientos y fiestas sociales',
                'detail' => 'Recepción cálida, baile sin cortes y cierres épicos que se recuerdan.',
            ],
            [
                'name' => 'Eventos corporativos',
                'detail' => 'Presentaciones, lanzamientos y after offices con audio e iluminación impecables.',
            ],
            [
                'name' => 'DJ sets para bares y rooftops',
                'detail' => 'Selecciones house, pop y electrónica con sonido balanceado para cada espacio.',
            ],
        ];

        $testimonials = [
            [
                'name' => 'Sofi & Marcos',
                'quote' => 'La música acompañó cada momento y el sonido fue impecable. ¡La pista no se vació nunca!'
            ],
            [
                'name' => 'Ana, Evento Corporativo',
                'quote' => 'Llegaron puntuales, armaron todo rapidísimo y entendieron perfecto la energía que buscábamos.'
            ],
            [
                'name' => 'Luis, Bar Manager',
                'quote' => 'Siempre profesionales. El set fue perfecto para el rooftop y el público quedó encantado.'
            ],
        ];

        return $this->render('landing/index.html.twig', [
            'services' => $services,
            'highlights' => $highlights,
            'events' => $events,
            'testimonials' => $testimonials,
            'formData' => $formData,
            'errors' => $errors,
            'success' => $success,
            'settings' => $settings,
        ]);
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
