<?php

namespace App\Service;

use App\Entity\SiteSettings;

/**
 * Textos fijos de la portada. Marca, contacto, servicios y eventos se editan desde el panel.
 */
class LandingContent
{
    /** Las páginas internas (servicios, eventos, zonas y guías) siguen en el sitio original del cliente. */
    public const SITE = 'https://sonidoeiluminacion.com.ar/';

    /** Página, título y descripción */
    public const GUIDES = [
        ['cuanto-cuesta-un-dj', 'Cómo presupuestar un DJ', 'Qué exigir en una propuesta y cómo comparar sin costos ocultos.'],
        ['como-elegir-dj', 'Cómo elegir un DJ', 'Las preguntas que tenés que hacer antes de señar.'],
        ['musica-para-fiestas', 'La música de una fiesta', 'Recepción, tandas, ganchos y cierre: la curva de la noche.'],
        ['iluminacion-para-fiestas', 'Luces para fiestas', 'Qué tipo de luz hace qué, y cuál te conviene.'],
    ];

    public const ZONES = [
        'CABA' => ['zonas/caba/', [
            ['palermo', 'Palermo'],
            ['belgrano', 'Belgrano'],
            ['recoleta', 'Recoleta'],
            ['caballito', 'Caballito'],
            ['nunez', 'Núñez'],
            ['villa-urquiza', 'Villa Urquiza'],
            ['puerto-madero', 'Puerto Madero'],
            ['san-telmo', 'San Telmo'],
            ['villa-devoto', 'Villa Devoto'],
            ['saavedra', 'Saavedra'],
            ['colegiales', 'Colegiales'],
            ['almagro', 'Almagro'],
            ['villa-crespo', 'Villa Crespo'],
            ['flores', 'Flores'],
        ]],
        'Zona Norte' => ['zonas/zona-norte/', [
            ['vicente-lopez', 'Vicente López'],
            ['san-isidro', 'San Isidro'],
            ['tigre', 'Tigre y Nordelta'],
            ['pilar', 'Pilar'],
            ['escobar', 'Escobar'],
            ['bella-vista', 'Bella Vista'],
            ['san-fernando', 'San Fernando'],
            ['san-miguel', 'San Miguel y Muñiz'],
            ['malvinas-argentinas', 'Malvinas Argentinas'],
        ]],
    ];

    /** Publicación de Instagram, imagen y texto */
    public const REELS = [
        ['reel/Dg-WkXTR0Ju', 'boda', 'Armado completo y pista llena en un casamiento'],
        ['reel/DP4lsdxEr6q', 'carga', 'Saliendo con los equipos al hombro'],
        ['reel/DPFfcOujJZj', 'armado', 'Montaje de estructura al aire libre'],
        ['reel/DPAPW7PjLxw', 'noche', 'Charla de cabina: esa noche que no se olvida'],
        ['reel/DO4LDFXkkmN', 'dj', 'Charla de cabina: ser DJ'],
        ['p/DOwVUnzku7x', 'auris', 'Por qué los DJs usan auriculares'],
    ];

    private const FAQ = [
        ['¿Qué incluye el servicio?', 'Podés contratar solo el DJ, si tu salón ya tiene sonido, solo los equipos con operador, o el combo completo. En todos los casos incluye traslado, armado, prueba de sonido y equipos de respaldo.'],
        ['¿Puedo contratar el sonido o las luces sin DJ?', 'Sí. Cada servicio se contrata por separado, con técnico incluido y dimensionado para tu lugar y tu cantidad de invitados.'],
        ['¿Con cuánta anticipación conviene reservar?', 'Para fechas fuertes, de septiembre a diciembre y sábados en general, conviene moverse con 3 a 6 meses. Entre semana o fuera de temporada suele haber lugar con menos anticipación.'],
        ['¿Qué pasa si falla un equipo el día del evento?', 'Trabajamos con respaldo: doble computadora, controlador de emergencia y cableado redundante. Si el lugar es una quinta sin potencia eléctrica asegurada, lo prevemos antes con grupo electrógeno.'],
        ['¿Trabajan en CABA y en Zona Norte?', 'Sí. Salimos desde %direccion%, en Capital, con equipos y logística propios. Si tu evento queda más lejos, consultanos igual: depende de la fecha y la distancia.'],
        ['¿Cómo pido presupuesto?', 'Por WhatsApp al %telefono%, con cuatro datos: fecha, zona o salón, cantidad aproximada de invitados y qué servicios te interesan.'],
    ];

    /** @return list<array{string, string}> */
    public function faq(SiteSettings $settings): array
    {
        $whatsappNumber = $settings->getWhatsappNumber();

        return array_map(fn (array $item): array => [$item[0], strtr($item[1], [
            'al %telefono%' => $whatsappNumber ? 'al ' . $this->phone($whatsappNumber) : 'desde el formulario',
            'Salimos desde %direccion%, en Capital, con' => $settings->getAddress() ? 'Salimos desde ' . $settings->getAddress() . ', en Capital, con' : 'Vamos con',
        ])], self::FAQ);
    }

    /** 5491165844805 => 11 6584-4805 */
    public function phone(string $number): string
    {
        $digits = preg_replace('/\D/', '', $number);

        return preg_match('/^549?(11)(\d{4})(\d{4})$/', $digits, $m) ? "$m[1] $m[2]-$m[3]" : '+' . $digits;
    }

    /** https://www.instagram.com/beatsdjs.ar/ => @beatsdjs.ar */
    public function handle(string $url): string
    {
        return '@' . trim((string) parse_url($url, PHP_URL_PATH), '/@');
    }

    /** Datos estructurados para buscadores. */
    public function jsonLd(string $url, SiteSettings $settings): string
    {
        $whatsappNumber = $settings->getWhatsappNumber();
        $instagramUrl = $settings->getInstagramUrl();
        $business = [
            '@type' => ['EntertainmentBusiness', 'Organization'],
            '@id' => $url . '#organization',
            'name' => $settings->getBrand(),
            'url' => $url,
            'description' => 'DJ, sonido profesional, iluminación y técnica para eventos en CABA y la Zona Norte del Gran Buenos Aires.',
            'priceRange' => '$$',
            'areaServed' => ['Ciudad Autónoma de Buenos Aires', 'Zona Norte del Gran Buenos Aires'],
        ];
        if ($settings->getAddress()) {
            $business['address'] = ['@type' => 'PostalAddress', 'streetAddress' => $settings->getAddress(), 'addressLocality' => 'Ciudad Autónoma de Buenos Aires', 'addressRegion' => 'CABA', 'addressCountry' => 'AR'];
        }
        if (preg_match('/^de (\d{1,2}) a (\d{1,2})$/', (string) $settings->getOpeningHours(), $hours)) {
            $business['openingHoursSpecification'] = ['@type' => 'OpeningHoursSpecification', 'dayOfWeek' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'], 'opens' => sprintf('%02d:00', $hours[1]), 'closes' => sprintf('%02d:00', $hours[2])];
        }
        if ($whatsappNumber) {
            $business['telephone'] = '+' . preg_replace('/\D/', '', $whatsappNumber);
        }
        if ($instagramUrl) {
            $business['sameAs'] = [$instagramUrl];
        }

        $questions = array_map(static fn (array $item): array => [
            '@type' => 'Question',
            'name' => $item[0],
            'acceptedAnswer' => ['@type' => 'Answer', 'text' => $item[1]],
        ], $this->faq($settings));

        return json_encode(
            ['@context' => 'https://schema.org', '@graph' => [$business, ['@type' => 'FAQPage', '@id' => $url . '#faq', 'mainEntity' => $questions]]],
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG,
        );
    }
}
