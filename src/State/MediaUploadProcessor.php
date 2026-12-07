<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use ApiPlatform\Validator\Exception\ValidationException;
use App\Entity\Media;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\String\Slugger\SluggerInterface;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * Reçoit un fichier image (champ "file" en multipart/form-data),
 * l'enregistre dans public/media et crée le Media avec son chemin public.
 *
 * @implements ProcessorInterface<null, Media>
 */
final readonly class MediaUploadProcessor implements ProcessorInterface
{
    public const string PUBLIC_DIR = '/media';

    public function __construct(
        #[Autowire(service: 'api_platform.doctrine.orm.state.persist_processor')]
        private ProcessorInterface $persistProcessor,
        private ValidatorInterface $validator,
        private SluggerInterface $slugger,
        #[Autowire('%kernel.project_dir%/public'.self::PUBLIC_DIR)]
        private string $uploadDir,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): Media
    {
        $file = $context['request']?->files->get('file');

        $violations = $this->validator->validate($file, [
            new Assert\NotNull(message: 'Envoyez une image dans le champ "file" (multipart/form-data).'),
            new Assert\Image(maxSize: '5M', mimeTypesMessage: 'Le fichier doit être une image (jpg, png, webp...).'),
        ]);
        if (\count($violations) > 0) {
            throw new ValidationException($violations);
        }
        \assert($file instanceof UploadedFile);

        $nom = \sprintf(
            '%s-%s.%s',
            $this->slugger->slug(pathinfo($file->getClientOriginalName(), \PATHINFO_FILENAME))->lower(),
            bin2hex(random_bytes(6)),
            $file->guessExtension() ?? 'bin',
        );
        $file->move($this->uploadDir, $nom);

        $media = (new Media())->setChemin(self::PUBLIC_DIR.'/'.$nom);

        return $this->persistProcessor->process($media, $operation, $uriVariables, $context);
    }
}
