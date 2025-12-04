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
    private ?string $outlookHost = null;

    #[ORM\Column(nullable: true)]
    private ?int $outlookPort = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $outlookUsername = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $outlookPassword = null;

    #[ORM\Column(length: 20, nullable: true)]
    private ?string $outlookEncryption = null;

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

    public function getOutlookHost(): ?string
    {
        return $this->outlookHost;
    }

    public function setOutlookHost(?string $outlookHost): self
    {
        $this->outlookHost = $outlookHost;

        return $this;
    }

    public function getOutlookPort(): ?int
    {
        return $this->outlookPort;
    }

    public function setOutlookPort(?int $outlookPort): self
    {
        $this->outlookPort = $outlookPort;

        return $this;
    }

    public function getOutlookUsername(): ?string
    {
        return $this->outlookUsername;
    }

    public function setOutlookUsername(?string $outlookUsername): self
    {
        $this->outlookUsername = $outlookUsername;

        return $this;
    }

    public function getOutlookPassword(): ?string
    {
        return $this->outlookPassword;
    }

    public function setOutlookPassword(?string $outlookPassword): self
    {
        $this->outlookPassword = $outlookPassword;

        return $this;
    }

    public function getOutlookEncryption(): ?string
    {
        return $this->outlookEncryption;
    }

    public function setOutlookEncryption(?string $outlookEncryption): self
    {
        $this->outlookEncryption = $outlookEncryption;

        return $this;
    }
}
