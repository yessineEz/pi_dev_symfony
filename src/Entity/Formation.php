<?php

namespace App\Entity;

use App\Enum\CategorieFormation;
use App\Enum\NiveauFormation;
use App\Repository\FormationRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: FormationRepository::class)]
#[ORM\Table(name: 'formation')]
class Formation
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'id_formation')]
    private ?int $id = null;

    #[ORM\Column(name: 'titre', length: 255)]
    #[Assert\NotBlank(message: 'Le titre est obligatoire.')]
    private ?string $titre = null;

    #[ORM\Column(name: 'description', type: 'text')]
    #[Assert\NotBlank(message: 'La description est obligatoire.')]
    private ?string $description = null;

    #[ORM\Column(name: 'duree')]
    #[Assert\NotBlank(message: 'La durée est obligatoire.')]
    #[Assert\Positive(message: 'La durée doit être positive.')]
    private ?int $duree = null;

    #[ORM\Column(name: 'niveau', enumType: NiveauFormation::class)]
    #[Assert\NotNull(message: 'Le niveau est obligatoire.')]
    private ?NiveauFormation $niveau = null;

    #[ORM\Column(name: 'categorie', enumType: CategorieFormation::class)]
    #[Assert\NotNull(message: 'La catégorie est obligatoire.')]
    private ?CategorieFormation $categorie = null;

    #[ORM\Column(name: 'certification')]
    private bool $certification = false;

    /**
     * @var Collection<int, Apprenant>
     */
    #[ORM\OneToMany(targetEntity: Apprenant::class, mappedBy: 'formation')]
    private Collection $apprenants;

    public function __construct()
    {
        $this->apprenants = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTitre(): ?string
    {
        return $this->titre;
    }

    public function setTitre(string $titre): static
    {
        $this->titre = $titre;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function getDuree(): ?int
    {
        return $this->duree;
    }

    public function setDuree(int $duree): static
    {
        $this->duree = $duree;

        return $this;
    }

    public function getNiveau(): ?NiveauFormation
    {
        return $this->niveau;
    }

    public function setNiveau(NiveauFormation $niveau): static
    {
        $this->niveau = $niveau;

        return $this;
    }

    public function getCategorie(): ?CategorieFormation
    {
        return $this->categorie;
    }

    public function setCategorie(CategorieFormation $categorie): static
    {
        $this->categorie = $categorie;

        return $this;
    }

    public function isCertification(): bool
    {
        return $this->certification;
    }

    public function setCertification(bool $certification): static
    {
        $this->certification = $certification;

        return $this;
    }

    /**
     * @return Collection<int, Apprenant>
     */
    public function getApprenants(): Collection
    {
        return $this->apprenants;
    }

    public function addApprenant(Apprenant $apprenant): static
    {
        if (!$this->apprenants->contains($apprenant)) {
            $this->apprenants->add($apprenant);
            $apprenant->setFormation($this);
        }

        return $this;
    }

    public function removeApprenant(Apprenant $apprenant): static
    {
        if ($this->apprenants->removeElement($apprenant) && $apprenant->getFormation() === $this) {
            $apprenant->setFormation(null);
        }

        return $this;
    }

    public function __toString(): string
    {
        return $this->titre ?? 'Formation';
    }
}
