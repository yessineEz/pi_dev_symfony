<?php

namespace App\Entity;

use App\Repository\CandidatRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: CandidatRepository::class)]
#[ORM\Table(name: 'candidat')]
class Candidat
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'idCandidat')]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $nom = null;

    #[ORM\Column(length: 255)]
    private ?string $prenom = null;

    #[ORM\Column(name: 'CIN')]
    private ?int $cin = null;

    #[ORM\Column]
    private ?int $tel = null;

    #[ORM\Column(length: 255)]
    private ?string $email = null;

    #[ORM\Column(length: 255)]
    private ?string $adresse = null;

    #[ORM\Column(name: 'CV', length: 255)]
    private ?string $cv = null;

    #[ORM\Column(name: 'ai_analyse', type: 'text', nullable: true)]
    private ?string $aiAnalyse = null;

    #[ORM\Column(name: 'ai_score')]
    private ?int $aiScore = 0;

    #[ORM\Column(length: 60)]
    private ?string $statut = 'Nouveau';

    public function getId(): ?int { return $this->id; }
    public function getNom(): ?string { return $this->nom; }
    public function setNom(string $nom): static { $this->nom = $nom; return $this; }
    public function getPrenom(): ?string { return $this->prenom; }
    public function setPrenom(string $prenom): static { $this->prenom = $prenom; return $this; }
    public function getCin(): ?int { return $this->cin; }
    public function setCin(int $cin): static { $this->cin = $cin; return $this; }
    public function getTel(): ?int { return $this->tel; }
    public function setTel(int $tel): static { $this->tel = $tel; return $this; }
    public function getEmail(): ?string { return $this->email; }
    public function setEmail(string $email): static { $this->email = $email; return $this; }
    public function getAdresse(): ?string { return $this->adresse; }
    public function setAdresse(string $adresse): static { $this->adresse = $adresse; return $this; }
    public function getCv(): ?string { return $this->cv; }
    public function setCv(string $cv): static { $this->cv = $cv; return $this; }
    public function getAiAnalyse(): ?string { return $this->aiAnalyse; }
    public function setAiAnalyse(?string $aiAnalyse): static { $this->aiAnalyse = $aiAnalyse; return $this; }
    public function getAiScore(): ?int { return $this->aiScore; }
    public function setAiScore(int $aiScore): static { $this->aiScore = $aiScore; return $this; }
    public function getStatut(): ?string { return $this->statut; }
    public function setStatut(string $statut): static { $this->statut = $statut; return $this; }
}
