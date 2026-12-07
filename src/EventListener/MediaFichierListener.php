<?php

namespace App\EventListener;

use App\Entity\Media;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsEntityListener;
use Doctrine\ORM\Events;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;

/**
 * Supprime le fichier image du disque quand un Media est supprimé
 * (par exemple en cascade lors de la suppression d'une boisson).
 */
#[AsEntityListener(event: Events::postRemove, entity: Media::class)]
final readonly class MediaFichierListener
{
    public function __construct(
        #[Autowire('%kernel.project_dir%/public')]
        private string $publicDir,
        private Filesystem $filesystem = new Filesystem(),
    ) {
    }

    public function postRemove(Media $media): void
    {
        if ($media->getChemin()) {
            $this->filesystem->remove($this->publicDir.$media->getChemin());
        }
    }
}
