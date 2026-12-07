<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\Post;
use ApiPlatform\OpenApi\Model\Operation as OpenApiOperation;
use ApiPlatform\OpenApi\Model\RequestBody;
use App\Repository\MediaRepository;
use App\State\MediaUploadProcessor;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity(repositoryClass: MediaRepository::class)]
#[ApiResource(
    normalizationContext: ['groups' => ['media:read']],
    operations: [
        new Get(security: "is_granted('ROLE_BARMAN')"),
        new Post(
            security: "is_granted('ROLE_BARMAN')",
            inputFormats: ['multipart' => ['multipart/form-data']],
            deserialize: false,
            validate: false,
            processor: MediaUploadProcessor::class,
            openapi: new OpenApiOperation(
                summary: 'Upload d\'une photo (champ "file" en multipart/form-data)',
                requestBody: new RequestBody(content: new \ArrayObject([
                    'multipart/form-data' => [
                        'schema' => [
                            'type' => 'object',
                            'properties' => ['file' => ['type' => 'string', 'format' => 'binary']],
                        ],
                    ],
                ])),
            ),
        ),
    ],
)]
class Media
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['media:read', 'boisson:read'])]
    private ?int $id = null;

    /** Chemin public du fichier, ex: /media/mojito-6560f1a2.jpg */
    #[ORM\Column(length: 255)]
    #[ApiProperty(writable: false)]
    #[Groups(['media:read', 'boisson:read'])]
    private ?string $chemin = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getChemin(): ?string
    {
        return $this->chemin;
    }

    public function setChemin(string $chemin): static
    {
        $this->chemin = $chemin;

        return $this;
    }
}
