<?php

namespace App\Entity;

use App\Repository\SiteSettingsRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: SiteSettingsRepository::class)]
class SiteSettings
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $title = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $metaDescription = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $metaImagePath = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $logoPath = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $faviconPath = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $contactEmail = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $overlayImagePath = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $whatsappNumber = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $whatsappMessage = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $outlookEmail = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $heroVideoUrl = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $outlookAccessToken = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $outlookRefreshToken = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $outlookExpiresAt = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $instagramUrl = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $facebookUrl = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $tiktokUrl = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $youtubeUrl = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $spotifyUrl = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $xUrl = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $privacyPolicy = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $termsOfService = null;

    #[ORM\Column(length: 120, nullable: true)]
    private ?string $brand = null;

    #[ORM\Column(length: 120, nullable: true)]
    private ?string $tagline = null;

    #[ORM\Column(length: 180, nullable: true)]
    private ?string $address = null;

    #[ORM\Column(length: 120, nullable: true)]
    private ?string $neighborhood = null;

    #[ORM\Column(length: 120, nullable: true)]
    private ?string $openingHours = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTitle(): ?string
    {
        return $this->title;
    }

    public function setTitle(?string $title): self
    {
        $this->title = $title;

        return $this;
    }

    public function getMetaDescription(): ?string
    {
        return $this->metaDescription;
    }

    public function setMetaDescription(?string $metaDescription): self
    {
        $this->metaDescription = $metaDescription;

        return $this;
    }

    public function getMetaImagePath(): ?string
    {
        return $this->metaImagePath;
    }

    public function setMetaImagePath(?string $metaImagePath): self
    {
        $this->metaImagePath = $metaImagePath;

        return $this;
    }

    public function getLogoPath(): ?string
    {
        return $this->logoPath;
    }

    public function setLogoPath(?string $logoPath): self
    {
        $this->logoPath = $logoPath;

        return $this;
    }

    public function getFaviconPath(): ?string
    {
        return $this->faviconPath;
    }

    public function setFaviconPath(?string $faviconPath): self
    {
        $this->faviconPath = $faviconPath;

        return $this;
    }

    public function getContactEmail(): ?string
    {
        return $this->contactEmail;
    }

    public function setContactEmail(?string $contactEmail): self
    {
        $this->contactEmail = $contactEmail;

        return $this;
    }

    public function getOverlayImagePath(): ?string
    {
        return $this->overlayImagePath;
    }

    public function setOverlayImagePath(?string $overlayImagePath): self
    {
        $this->overlayImagePath = $overlayImagePath;

        return $this;
    }

    public function getWhatsappNumber(): ?string
    {
        return $this->whatsappNumber;
    }

    public function setWhatsappNumber(?string $whatsappNumber): self
    {
        $this->whatsappNumber = $whatsappNumber;

        return $this;
    }

    public function getWhatsappMessage(): ?string
    {
        return $this->whatsappMessage;
    }

    public function setWhatsappMessage(?string $whatsappMessage): self
    {
        $this->whatsappMessage = $whatsappMessage;

        return $this;
    }

    public function getOutlookEmail(): ?string
    {
        return $this->outlookEmail;
    }

    public function setOutlookEmail(?string $outlookEmail): self
    {
        $this->outlookEmail = $outlookEmail;

        return $this;
    }

    public function getHeroVideoUrl(): ?string
    {
        return $this->heroVideoUrl;
    }

    public function setHeroVideoUrl(?string $heroVideoUrl): self
    {
        $this->heroVideoUrl = $heroVideoUrl;

        return $this;
    }

    public function getOutlookAccessToken(): ?string
    {
        return $this->outlookAccessToken;
    }

    public function setOutlookAccessToken(?string $outlookAccessToken): self
    {
        $this->outlookAccessToken = $outlookAccessToken;

        return $this;
    }

    public function getOutlookRefreshToken(): ?string
    {
        return $this->outlookRefreshToken;
    }

    public function setOutlookRefreshToken(?string $outlookRefreshToken): self
    {
        $this->outlookRefreshToken = $outlookRefreshToken;

        return $this;
    }

    public function getOutlookExpiresAt(): ?\DateTimeImmutable
    {
        return $this->outlookExpiresAt;
    }

    public function setOutlookExpiresAt(?\DateTimeImmutable $outlookExpiresAt): self
    {
        $this->outlookExpiresAt = $outlookExpiresAt;

        return $this;
    }

    public function getInstagramUrl(): ?string
    {
        return $this->instagramUrl;
    }

    public function setInstagramUrl(?string $instagramUrl): self
    {
        $this->instagramUrl = $instagramUrl;

        return $this;
    }

    public function getFacebookUrl(): ?string
    {
        return $this->facebookUrl;
    }

    public function setFacebookUrl(?string $facebookUrl): self
    {
        $this->facebookUrl = $facebookUrl;

        return $this;
    }

    public function getTiktokUrl(): ?string
    {
        return $this->tiktokUrl;
    }

    public function setTiktokUrl(?string $tiktokUrl): self
    {
        $this->tiktokUrl = $tiktokUrl;

        return $this;
    }

    public function getYoutubeUrl(): ?string
    {
        return $this->youtubeUrl;
    }

    public function setYoutubeUrl(?string $youtubeUrl): self
    {
        $this->youtubeUrl = $youtubeUrl;

        return $this;
    }

    public function getSpotifyUrl(): ?string
    {
        return $this->spotifyUrl;
    }

    public function setSpotifyUrl(?string $spotifyUrl): self
    {
        $this->spotifyUrl = $spotifyUrl;

        return $this;
    }

    public function getXUrl(): ?string
    {
        return $this->xUrl;
    }

    public function setXUrl(?string $xUrl): self
    {
        $this->xUrl = $xUrl;

        return $this;
    }

    public function getPrivacyPolicy(): ?string
    {
        return $this->privacyPolicy;
    }

    public function setPrivacyPolicy(?string $privacyPolicy): self
    {
        $this->privacyPolicy = $privacyPolicy;

        return $this;
    }

    public function getTermsOfService(): ?string
    {
        return $this->termsOfService;
    }

    public function setTermsOfService(?string $termsOfService): self
    {
        $this->termsOfService = $termsOfService;

        return $this;
    }

    public function getBrand(): string
    {
        return $this->brand ?? 'Beats and Moments';
    }

    public function setBrand(?string $brand): self
    {
        $this->brand = $brand;

        return $this;
    }

    public function getTagline(): ?string
    {
        return $this->tagline;
    }

    public function setTagline(?string $tagline): self
    {
        $this->tagline = $tagline;

        return $this;
    }

    public function getAddress(): ?string
    {
        return $this->address;
    }

    public function setAddress(?string $address): self
    {
        $this->address = $address;

        return $this;
    }

    public function getNeighborhood(): ?string
    {
        return $this->neighborhood;
    }

    public function setNeighborhood(?string $neighborhood): self
    {
        $this->neighborhood = $neighborhood;

        return $this;
    }

    public function getOpeningHours(): ?string
    {
        return $this->openingHours;
    }

    public function setOpeningHours(?string $openingHours): self
    {
        $this->openingHours = $openingHours;

        return $this;
    }
}
