<?php

namespace App\Entity;

use App\Repository\DisabledDateRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\GetCollection;

#[ORM\Entity(repositoryClass: DisabledDateRepository::class)]
#[ApiResource]
#[GetCollection(
    uriTemplate: '/rdv/disabled-dates/{serviceType}',
    controller: 'App\Controller\DisabledDateController::getDatesByServiceType'
)]
class DisabledDate
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: Types::DATE_MUTABLE)]
    private ?\DateTimeInterface $date = null;

    #[ORM\Column(length: 30)]
    private ?string $serviceType = null;

    #[ORM\ManyToOne(targetEntity: RDV::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?RDV $rdv = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDate(): ?\DateTimeInterface
    {
        return $this->date;
    }

    public function setDate(\DateTimeInterface $date): static
    {
        $this->date = $date;
        return $this;
    }

    public function getServiceType(): ?string
    {
        return $this->serviceType;
    }

    public function setServiceType(string $serviceType): static
    {
        $this->serviceType = $serviceType;
        return $this;
    }

    public function getRdv(): ?RDV
    {
        return $this->rdv;
    }

    public function setRdv(?RDV $rdv): static
    {
        $this->rdv = $rdv;
        return $this;
    }
}
