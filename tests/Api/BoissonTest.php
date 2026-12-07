<?php

namespace App\Tests\Api;

use PHPUnit\Framework\Attributes\DataProvider;

final class BoissonTest extends BarApiTestCase
{
    public function testLeBarmanGereLesBoissons(): void
    {
        // Upload de la photo
        $photo = $this->uploaderPhoto();
        self::assertResponseStatusCodeSame(201);
        $chemin = $this->requestAs('barman', 'GET', $photo)->toArray()['chemin'];
        self::assertMatchesRegularExpression('#^/media/mojito-[0-9a-f]{12}\.png$#', $chemin);
        self::assertFileExists(static::getContainer()->getParameter('kernel.project_dir').'/public'.$chemin);

        // Créer
        $iri = $this->requestAs('barman', 'POST', '/api/boissons', [
            'json' => ['nom' => 'Mojito', 'prix' => 8.5, 'photo' => $photo],
        ])->toArray()['@id'];
        self::assertResponseStatusCodeSame(201);

        // Lister
        $this->requestAs('barman', 'GET', '/api/boissons');
        self::assertJsonContains(['totalItems' => 1, 'member' => [['nom' => 'Mojito', 'prix' => 8.5]]]);

        // Détail (avec la photo)
        $this->requestAs('barman', 'GET', $iri);
        self::assertJsonContains(['nom' => 'Mojito', 'photo' => ['@id' => $photo, 'chemin' => $chemin]]);

        // Modifier
        $this->requestAs('barman', 'PATCH', $iri, ['json' => ['prix' => 9]]);
        self::assertResponseIsSuccessful();
        self::assertJsonContains(['prix' => 9]);

        // Supprimer
        $this->requestAs('barman', 'DELETE', $iri);
        self::assertResponseStatusCodeSame(204);
        // La photo (ligne Media + fichier) est supprimée avec la boisson
        $this->requestAs('barman', 'GET', $photo);
        self::assertResponseStatusCodeSame(404);
        self::assertFileDoesNotExist(static::getContainer()->getParameter('kernel.project_dir').'/public'.$chemin);
    }

    public function testValidationDUneBoisson(): void
    {
        $this->requestAs('barman', 'POST', '/api/boissons', ['json' => ['nom' => '', 'prix' => -2]]);

        self::assertResponseStatusCodeSame(422);
        self::assertJsonContains(['violations' => [['propertyPath' => 'nom'], ['propertyPath' => 'prix'], ['propertyPath' => 'photo']]]);
    }

    public function testUnePhotoNeSertQuAUneBoisson(): void
    {
        $photo = $this->uploaderPhoto();
        $this->requestAs('barman', 'POST', '/api/boissons', ['json' => ['nom' => 'Mojito', 'prix' => 8, 'photo' => $photo]]);
        self::assertResponseStatusCodeSame(201);

        $this->requestAs('barman', 'POST', '/api/boissons', ['json' => ['nom' => 'Copie', 'prix' => 3, 'photo' => $photo]]);
        self::assertResponseStatusCodeSame(422);
        self::assertJsonContains(['violations' => [['propertyPath' => 'photo']]]);
    }

    public function testLUploadExigeUneImage(): void
    {
        $this->requestAs('barman', 'POST', '/api/media', ['headers' => ['Content-Type' => 'multipart/form-data']]);

        self::assertResponseStatusCodeSame(422);
    }

    #[DataProvider('nonBarmans')]
    public function testSeulLeBarmanAccedeAuxBoissons(?string $qui, int $statutAttendu): void
    {
        $iri = $this->creerBoisson();

        $this->requestAs($qui, 'GET', '/api/boissons');
        self::assertResponseStatusCodeSame($statutAttendu);

        $this->requestAs($qui, 'GET', $iri);
        self::assertResponseStatusCodeSame($statutAttendu);

        $this->requestAs($qui, 'POST', '/api/boissons', ['json' => ['nom' => 'Bière', 'prix' => 5]]);
        self::assertResponseStatusCodeSame($statutAttendu);

        $this->requestAs($qui, 'PATCH', $iri, ['json' => ['prix' => 1]]);
        self::assertResponseStatusCodeSame($statutAttendu);

        $this->requestAs($qui, 'DELETE', $iri);
        self::assertResponseStatusCodeSame($statutAttendu);

        $this->requestAs($qui, 'POST', '/api/media', ['headers' => ['Content-Type' => 'multipart/form-data']]);
        self::assertResponseStatusCodeSame($statutAttendu);
    }

    public static function nonBarmans(): iterable
    {
        yield 'patron' => ['patron', 403];
        yield 'serveur' => ['serveur', 403];
        yield 'client (anonyme)' => [null, 401];
    }
}
