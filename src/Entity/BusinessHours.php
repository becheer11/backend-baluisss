<?php

namespace App\Entity;

use App\Repository\BusinessHoursRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\Patch;

#[ORM\Entity(repositoryClass: BusinessHoursRepository::class)]
#[ApiResource]
#[Get]
#[Patch(security: "is_granted('ROLE_ADMIN')")]
class BusinessHours
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 5)]
    #[Assert\Regex('/^\d{2}:\d{2}$/')]
    private string $openTime = '09:00';

    #[ORM\Column(length: 5)]
    #[Assert\Regex('/^\d{2}:\d{2}$/')]
    private string $closeTime = '17:00';

    #[ORM\Column]
    private bool $isActive = true;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getOpenTime(): ?string
    {
        return $this->openTime;
    }

    public function setOpenTime(string $openTime): static
    {
        $this->openTime = $openTime;
        return $this;
    }

    public function getCloseTime(): ?string
    {
        return $this->closeTime;
    }

    public function setCloseTime(string $closeTime): static
    {
        $this->closeTime = $closeTime;
        return $this;
    }

    public function getIsActive(): ?bool
    {
        return $this->isActive;
    }

    public function setIsActive(bool $isActive): static
    {
        $this->isActive = $isActive;
        return $this;
    }
}
