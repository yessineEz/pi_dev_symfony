<?php

namespace App\Entity;

use App\Repository\ReunionRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ReunionRepository::class)]
#[ORM\Table(name: 'reunion')]
class Reunion
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'idReunion')]
    private ?int $id = null;

    #[ORM\Column(name: 'idRH')]
    private ?int $idRh = null;

    #[ORM\Column(name: 'idCandidat')]
    private ?int $idCandidat = null;

    #[ORM\Column(type: 'datetime')]
    private ?\DateTimeInterface $date = null;

    #[ORM\Column(length: 255)]
    private ?string $link = null;

    public function getId(): ?int { return $this->id; }
    public function getIdRh(): ?int { return $this->idRh; }
    public function setIdRh(int $idRh): static { $this->idRh = $idRh; return $this; }
    public function getIdCandidat(): ?int { return $this->idCandidat; }
    public function setIdCandidat(int $idCandidat): static { $this->idCandidat = $idCandidat; return $this; }
    public function getDate(): ?\DateTimeInterface { return $this->date; }
    public function setDate(\DateTimeInterface $date): static { $this->date = $date; return $this; }
    public function getLink(): ?string { return $this->link; }
    public function setLink(string $link): static { $this->link = $link; return $this; }
}
