<?php

namespace App\Entity;

use App\Repository\OffreRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: OffreRepository::class)]
#[ORM\Table(name: 'offre')]
class Offre
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'idOffre')]
    private ?int $id = null;

    #[ORM\Column(name: 'nomOffre', length: 255)]
    private ?string $nomOffre = null;

    #[ORM\Column(length: 20)]
    private ?string $type = null;

    #[ORM\Column(length: 255)]
    private ?string $competences = null;

    #[ORM\Column]
    private ?int $salaire = null;

    public function getId(): ?int { return $this->id; }
    public function getNomOffre(): ?string { return $this->nomOffre; }
    public function setNomOffre(string $nomOffre): static { $this->nomOffre = $nomOffre; return $this; }
    public function getType(): ?string { return $this->type; }
    public function setType(string $type): static { $this->type = $type; return $this; }
    public function getCompetences(): ?string { return $this->competences; }
    public function setCompetences(string $competences): static { $this->competences = $competences; return $this; }
    public function getSalaire(): ?int { return $this->salaire; }
    public function setSalaire(int $salaire): static { $this->salaire = $salaire; return $this; }
}
