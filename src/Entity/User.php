<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use App\Repository\UserRepository;
use App\State\UserPasswordHasherProcessor;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Personnel du bar : patron, barmans et serveurs.
 * Seul le patron peut gérer (CRUD) les barmans et serveurs ; le compte patron
 * lui-même n'est pas exposé par l'API (il se crée avec `app:create-patron`).
 */
#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\Table(name: '`user`')]
#[UniqueEntity('username', message: 'Cet identifiant est déjà utilisé.')]
#[ApiResource(
    normalizationContext: ['groups' => ['user:read']],
    denormalizationContext: ['groups' => ['user:write']],
    operations: [
        new GetCollection(security: "is_granted('ROLE_PATRON')"),
        new Get(security: "is_granted('ROLE_PATRON') and object.getRole() != 'ROLE_PATRON'"),
        new Post(
            security: "is_granted('ROLE_PATRON')",
            validationContext: ['groups' => ['Default', 'user:create']],
            processor: UserPasswordHasherProcessor::class,
        ),
        new Patch(
            security: "is_granted('ROLE_PATRON') and object.getRole() != 'ROLE_PATRON'",
            processor: UserPasswordHasherProcessor::class,
        ),
        new Delete(security: "is_granted('ROLE_PATRON') and object.getRole() != 'ROLE_PATRON'"),
    ],
)]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    public const string ROLE_PATRON = 'ROLE_PATRON';
    public const string ROLE_BARMAN = 'ROLE_BARMAN';
    public const string ROLE_SERVEUR = 'ROLE_SERVEUR';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['user:read', 'commande:read'])]
    private ?int $id = null;

    #[ORM\Column(length: 180, unique: true)]
    #[Assert\NotBlank]
    #[Assert\Length(min: 3, max: 180)]
    #[Groups(['user:read', 'user:write', 'commande:read'])]
    private ?string $username = null;

    #[ORM\Column(length: 20)]
    #[Assert\NotBlank]
    #[Assert\Choice(
        choices: [self::ROLE_BARMAN, self::ROLE_SERVEUR],
        message: 'Le rôle doit être ROLE_BARMAN ou ROLE_SERVEUR.',
    )]
    #[Groups(['user:read', 'user:write'])]
    private ?string $role = null;

    /** Mot de passe hashé. */
    #[ORM\Column]
    private ?string $password = null;

    #[Assert\NotBlank(groups: ['user:create'])]
    #[Assert\Length(min: 6)]
    #[Groups(['user:write'])]
    private ?string $plainPassword = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUsername(): ?string
    {
        return $this->username;
    }

    public function setUsername(string $username): static
    {
        $this->username = $username;

        return $this;
    }

    public function getUserIdentifier(): string
    {
        return (string) $this->username;
    }

    public function getRole(): ?string
    {
        return $this->role;
    }

    public function setRole(string $role): static
    {
        $this->role = $role;

        return $this;
    }

    public function getRoles(): array
    {
        return array_values(array_unique([(string) $this->role, 'ROLE_USER']));
    }

    public function getPassword(): ?string
    {
        return $this->password;
    }

    public function setPassword(string $password): static
    {
        $this->password = $password;

        return $this;
    }

    public function getPlainPassword(): ?string
    {
        return $this->plainPassword;
    }

    public function setPlainPassword(?string $plainPassword): static
    {
        $this->plainPassword = $plainPassword;

        return $this;
    }
}
