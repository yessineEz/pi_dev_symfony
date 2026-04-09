<?php

namespace App\Entity;

use App\Repository\RecrutementRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: RecrutementRepository::class)]
#[ORM\Table(name: 'recrutement')]
class Recrutement
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'idRec')]
    private ?int $id = null;

    #[ORM\Column(name: 'idOffre')]
    private ?int $idOffre = null;

    #[ORM\Column(name: 'idCandidat')]
    private ?int $idCandidat = null;

    public function getId(): ?int { return $this->id; }
    public function getIdOffre(): ?int { return $this->idOffre; }
    public function setIdOffre(int $idOffre): static { $this->idOffre = $idOffre; return $this; }
    public function getIdCandidat(): ?int { return $this->idCandidat; }
    public function setIdCandidat(int $idCandidat): static { $this->idCandidat = $idCandidat; return $this; }
}
