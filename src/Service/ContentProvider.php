<?php

namespace App\Service;

use App\Entity\EventHighlight;
use App\Entity\DynamicSection;
use App\Entity\ServiceItem;
use App\Entity\TeamMember;
use App\Entity\Testimonial;
use App\Repository\EventHighlightRepository;
use App\Repository\DynamicSectionRepository;
use App\Repository\ServiceItemRepository;
use App\Repository\TeamMemberRepository;
use App\Repository\TestimonialRepository;
use Doctrine\ORM\EntityManagerInterface;

class ContentProvider
{
    public function __construct(
        private readonly ServiceItemRepository $serviceRepository,
        private readonly TestimonialRepository $testimonialRepository,
        private readonly EventHighlightRepository $eventRepository,
        private readonly DynamicSectionRepository $dynamicSectionRepository,
        private readonly TeamMemberRepository $teamMemberRepository,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    /**
     * @return ServiceItem[]
     */
    public function getServices(): array
    {
        $services = $this->serviceRepository->findBy([], ['position' => 'ASC', 'id' => 'ASC']);

        if ($services === []) {
            $services = $this->seedServices();
        }

        return $services;
    }

    /**
     * @return Testimonial[]
     */
    public function getTestimonials(): array
    {
        $testimonials = $this->testimonialRepository->findBy([], ['position' => 'ASC', 'id' => 'ASC']);

        if ($testimonials === []) {
            $testimonials = $this->seedTestimonials();
        }

        return $testimonials;
    }

    /**
     * @return EventHighlight[]
     */
    public function getEvents(): array
    {
        $events = $this->eventRepository->findBy([], ['position' => 'ASC', 'id' => 'ASC']);

        if ($events === []) {
            $events = $this->seedEvents();
        }

        return $events;
    }

    /**
     * @return DynamicSection[]
     */
    public function getDynamicSections(): array
    {
        return $this->dynamicSectionRepository->findBy([], ['position' => 'ASC', 'id' => 'ASC']);
    }

    /**
     * @return TeamMember[]
     */
    public function getTeamMembers(): array
    {
        $members = $this->teamMemberRepository->findBy([], ['position' => 'ASC', 'id' => 'ASC']);

        if ($members === []) {
            $members = $this->seedTeamMembers();
        }

        return $members;
    }

    private function seedServices(): array
    {
        $defaults = [
            ['title' => 'DJ sets a medida', 'description' => 'Curaduría musical personalizada para cada tipo de evento: bodas, corporativos, cumpleaños y más.', 'icon' => ''],
            ['title' => 'Equipos de sonido premium', 'description' => 'Line arrays, subwoofers, mixers y microfonía profesional con técnicos especializados.', 'icon' => ''],
            ['title' => 'Iluminación y ambientación', 'description' => 'Luces robóticas, ambientación LED y efectos especiales para acompañar cada momento.', 'icon' => ''],
            ['title' => 'Cobertura integral', 'description' => 'Transporte, armado, pruebas de sonido y operación en vivo incluidos en cada producción.', 'icon' => ''],
        ];

        $entities = [];
        foreach ($defaults as $index => $service) {
            $entity = (new ServiceItem())
                ->setTitle($service['title'])
                ->setDescription($service['description'])
                ->setIcon($service['icon'])
                ->setPosition($index);

            $this->entityManager->persist($entity);
            $entities[] = $entity;
        }

        $this->entityManager->flush();

        return $entities;
    }

    private function seedTeamMembers(): array
    {
        $defaults = [
            ['name' => 'Max Rhythm', 'role' => 'House / Techno', 'handle' => 'maxrhythm'],
            ['name' => 'Luna Wave', 'role' => 'Deep House', 'handle' => 'lunawave'],
            ['name' => 'Echo Base', 'role' => 'Progressive', 'handle' => 'echobase'],
            ['name' => 'Nova Sound', 'role' => 'EDM / Festival', 'handle' => 'novasound'],
        ];

        $entities = [];
        foreach ($defaults as $index => $member) {
            $entity = (new TeamMember())
                ->setName($member['name'])
                ->setRole($member['role'])
                ->setHandle($member['handle'])
                ->setPosition($index);

            $this->entityManager->persist($entity);
            $entities[] = $entity;
        }

        $this->entityManager->flush();

        return $entities;
    }

    private function seedTestimonials(): array
    {
        $defaults = [
            ['name' => 'Sofi & Marcos', 'quote' => 'La música acompañó cada momento y el sonido fue impecable. ¡La pista no se vació nunca!'],
            ['name' => 'Ana, Evento Corporativo', 'quote' => 'Llegaron puntuales, armaron todo rapidísimo y entendieron perfecto la energía que buscábamos.'],
            ['name' => 'Luis, Bar Manager', 'quote' => 'Siempre profesionales. El set fue perfecto para el rooftop y el público quedó encantado.'],
        ];

        $entities = [];
        foreach ($defaults as $index => $testimonial) {
            $entity = (new Testimonial())
                ->setName($testimonial['name'])
                ->setQuote($testimonial['quote'])
                ->setPosition($index);

            $this->entityManager->persist($entity);
            $entities[] = $entity;
        }

        $this->entityManager->flush();

        return $entities;
    }

    private function seedEvents(): array
    {
        $defaults = [
            ['name' => 'Casamientos y fiestas sociales', 'detail' => 'Recepción cálida, baile sin cortes y cierres épicos que se recuerdan.', 'location' => 'Buenos Aires'],
            ['name' => 'Eventos corporativos', 'detail' => 'Presentaciones, lanzamientos y after offices con audio e iluminación impecables.', 'location' => 'AMBA'],
            ['name' => 'DJ sets para bares y rooftops', 'detail' => 'Selecciones house, pop y electrónica con sonido balanceado para cada espacio.', 'location' => 'CABA y alrededores'],
        ];

        $entities = [];
        foreach ($defaults as $index => $event) {
            $entity = (new EventHighlight())
                ->setName($event['name'])
                ->setDetail($event['detail'])
                ->setLocation($event['location'])
                ->setPosition($index);

            $this->entityManager->persist($entity);
            $entities[] = $entity;
        }

        $this->entityManager->flush();

        return $entities;
    }

    public function nextServicePosition(): int
    {
        return $this->serviceRepository->findMaxPosition() + 1;
    }

    public function nextTestimonialPosition(): int
    {
        return $this->testimonialRepository->findMaxPosition() + 1;
    }

    public function nextEventPosition(): int
    {
        return $this->eventRepository->findMaxPosition() + 1;
    }

    public function nextDynamicSectionPosition(): int
    {
        return $this->dynamicSectionRepository->findMaxPosition() + 1;
    }

    public function nextTeamMemberPosition(): int
    {
        return $this->teamMemberRepository->findMaxPosition() + 1;
    }
}
