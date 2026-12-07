<?php

namespace App\Entity;

use ApiPlatform\Doctrine\Orm\Filter\DateFilter;
use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\QueryParameter;
use App\Enum\StatutCommande;
use App\Repository\CommandeRepository;
use App\State\CommandeProcessor;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: CommandeRepository::class)]
#[ApiResource(
    normalizationContext: ['groups' => ['commande:read']],
    order: ['dateCreation' => 'DESC'],
    operations: [
        // Serveur, barman et patron : commandes passées sur une période
        // ex: /api/commandes?dateCreation[after]=2026-11-01&dateCreation[before]=2026-11-30
        new GetCollection(
            security: "is_granted('ROLE_SERVEUR') or is_granted('ROLE_BARMAN') or is_granted('ROLE_PATRON')",
            parameters: [
                'dateCreation' => new QueryParameter(filter: new DateFilter(), property: 'dateCreation'),
            ],
        ),
        // Barman : commandes en cours de préparation
        new GetCollection(
            uriTemplate: '/commandes/en-cours',
            name: self::OPERATION_EN_COURS,
            security: "is_granted('ROLE_BARMAN')",
            order: ['dateCreation' => 'ASC'],
        ),
        // Serveur et barman : détail d'une commande
        new Get(security: "is_granted('ROLE_SERVEUR') or is_granted('ROLE_BARMAN')"),
        // Serveur : nouvelle commande (date, statut et serveur renseignés automatiquement)
        new Post(
            security: "is_granted('ROLE_SERVEUR')",
            denormalizationContext: ['groups' => ['commande:create']],
            processor: CommandeProcessor::class,
        ),
        // Serveur : modifier les boissons d'une commande non payée
        new Patch(
            uriTemplate: '/commandes/{id}/boissons',
            name: self::OPERATION_BOISSONS,
            security: "is_granted('ROLE_SERVEUR') and !object.estPayee()",
            securityMessage: "Seul un serveur peut modifier les boissons d'une commande non payée.",
            denormalizationContext: ['groups' => ['commande:boissons']],
        ),
        // Serveur : enregistrer le paiement
        new Patch(
            uriTemplate: '/commandes/{id}/paiement',
            name: self::OPERATION_PAIEMENT,
            security: "is_granted('ROLE_SERVEUR') and !object.estPayee()",
            securityMessage: "Seul un serveur peut enregistrer le paiement d'une commande non payée.",
            deserialize: false,
            processor: CommandeProcessor::class,
        ),
        // Barman : s'attribuer la commande
        new Patch(
            uriTemplate: '/commandes/{id}/attribution',
            name: self::OPERATION_ATTRIBUTION,
            security: "is_granted('ROLE_BARMAN') and object.estEnCoursDePreparation()",
            securityMessage: "Seul un barman peut s'attribuer une commande en cours de préparation.",
            deserialize: false,
            processor: CommandeProcessor::class,
        ),
        // Barman : passer la commande au statut "prête"
        new Patch(
            uriTemplate: '/commandes/{id}/prete',
            name: self::OPERATION_PRETE,
            security: "is_granted('ROLE_BARMAN') and object.estEnCoursDePreparation()",
            securityMessage: 'Seul un barman peut passer à "prête" une commande en cours de préparation.',
            deserialize: false,
            processor: CommandeProcessor::class,
        ),
    ],
)]
class Commande
{
    public const string OPERATION_EN_COURS = 'commandes_en_cours';
    public const string OPERATION_BOISSONS = 'commande_boissons';
    public const string OPERATION_PAIEMENT = 'commande_paiement';
    public const string OPERATION_ATTRIBUTION = 'commande_attribution';
    public const string OPERATION_PRETE = 'commande_prete';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['commande:read'])]
    private ?int $id = null;

    #[ORM\Column]
    #[ApiProperty(writable: false)]
    #[Groups(['commande:read'])]
    private \DateTimeImmutable $dateCreation;

    /** @var Collection<int, Boisson> */
    #[ORM\ManyToMany(targetEntity: Boisson::class)]
    #[ORM\InverseJoinColumn(onDelete: 'CASCADE')]
    #[Assert\Count(min: 1, minMessage: 'Une commande doit contenir au moins une boisson.')]
    #[Groups(['commande:read', 'commande:create', 'commande:boissons'])]
    private Collection $boissons;

    #[ORM\Column]
    #[Assert\NotNull]
    #[Assert\Positive]
    #[Groups(['commande:read', 'commande:create'])]
    private ?int $numeroTable = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    #[ApiProperty(writable: false)]
    #[Groups(['commande:read'])]
    private ?User $serveur = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    #[ApiProperty(writable: false)]
    #[Groups(['commande:read'])]
    private ?User $barman = null;

    #[ORM\Column(enumType: StatutCommande::class)]
    #[ApiProperty(writable: false)]
    #[Groups(['commande:read'])]
    private StatutCommande $statut = StatutCommande::EnCoursDePreparation;

    public function __construct()
    {
        $this->dateCreation = new \DateTimeImmutable();
        $this->boissons = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDateCreation(): \DateTimeImmutable
    {
        return $this->dateCreation;
    }

    /** @return Collection<int, Boisson> */
    public function getBoissons(): Collection
    {
        return $this->boissons;
    }

    public function addBoisson(Boisson $boisson): static
    {
        if (!$this->boissons->contains($boisson)) {
            $this->boissons->add($boisson);
        }

        return $this;
    }

    public function removeBoisson(Boisson $boisson): static
    {
        $this->boissons->removeElement($boisson);

        return $this;
    }

    public function getNumeroTable(): ?int
    {
        return $this->numeroTable;
    }

    public function setNumeroTable(int $numeroTable): static
    {
        $this->numeroTable = $numeroTable;

        return $this;
    }

    public function getServeur(): ?User
    {
        return $this->serveur;
    }

    public function setServeur(?User $serveur): static
    {
        $this->serveur = $serveur;

        return $this;
    }

    public function getBarman(): ?User
    {
        return $this->barman;
    }

    public function setBarman(?User $barman): static
    {
        $this->barman = $barman;

        return $this;
    }

    public function getStatut(): StatutCommande
    {
        return $this->statut;
    }

    public function setStatut(StatutCommande $statut): static
    {
        $this->statut = $statut;

        return $this;
    }

    public function estPayee(): bool
    {
        return StatutCommande::Payee === $this->statut;
    }

    public function estEnCoursDePreparation(): bool
    {
        return StatutCommande::EnCoursDePreparation === $this->statut;
    }
}
