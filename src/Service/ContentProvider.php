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

class ContentProvider
{
    public function __construct(
        private readonly ServiceItemRepository $serviceRepository,
        private readonly TestimonialRepository $testimonialRepository,
        private readonly EventHighlightRepository $eventRepository,
        private readonly DynamicSectionRepository $dynamicSectionRepository,
        private readonly TeamMemberRepository $teamMemberRepository,
    ) {
    }

    /**
     * @return ServiceItem[]
     */
    public function getServices(): array
    {
        return $this->serviceRepository->findBy([], ['position' => 'ASC', 'id' => 'ASC']);
    }

    /**
     * @return Testimonial[]
     */
    public function getTestimonials(): array
    {
        return $this->testimonialRepository->findBy([], ['position' => 'ASC', 'id' => 'ASC']);
    }

    /**
     * @return EventHighlight[]
     */
    public function getEvents(): array
    {
        return $this->eventRepository->findBy([], ['position' => 'ASC', 'id' => 'ASC']);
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
        return $this->teamMemberRepository->findBy([], ['position' => 'ASC', 'id' => 'ASC']);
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
