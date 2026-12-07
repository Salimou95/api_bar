<?php

namespace App\Tests\Api;

use PHPUnit\Framework\Attributes\DataProvider;

final class UserTest extends BarApiTestCase
{
    public function testLePatronGereLesBarmansEtServeurs(): void
    {
        // Créer
        $reponse = $this->requestAs('patron', 'POST', '/api/users', [
            'json' => ['username' => 'julie', 'plainPassword' => 'julie123', 'role' => 'ROLE_SERVEUR'],
        ]);
        self::assertResponseStatusCodeSame(201);
        $iri = $reponse->toArray()['@id'];
        self::assertArrayNotHasKey('password', $reponse->toArray());
        self::assertArrayNotHasKey('plainPassword', $reponse->toArray());

        // Le nouveau serveur peut se connecter
        self::assertNotEmpty($this->token('julie'));

        // Lister : barmans et serveurs uniquement, jamais le patron
        $membres = $this->requestAs('patron', 'GET', '/api/users')->toArray()['member'];
        self::assertEqualsCanonicalizing(['barman', 'serveur', 'julie'], array_column($membres, 'username'));

        // Détail
        $this->requestAs('patron', 'GET', $iri);
        self::assertJsonContains(['username' => 'julie', 'role' => 'ROLE_SERVEUR']);

        // Modifier
        $this->requestAs('patron', 'PATCH', $iri, ['json' => ['role' => 'ROLE_BARMAN']]);
        self::assertResponseIsSuccessful();
        self::assertJsonContains(['role' => 'ROLE_BARMAN']);

        // Supprimer
        $this->requestAs('patron', 'DELETE', $iri);
        self::assertResponseStatusCodeSame(204);
    }

    public function testOnNePeutPasCreerUnSecondPatron(): void
    {
        $this->requestAs('patron', 'POST', '/api/users', [
            'json' => ['username' => 'boss2', 'plainPassword' => 'secret123', 'role' => 'ROLE_PATRON'],
        ]);

        self::assertResponseStatusCodeSame(422);
    }

    public function testLeMotDePasseEstObligatoireALaCreation(): void
    {
        $this->requestAs('patron', 'POST', '/api/users', [
            'json' => ['username' => 'sanspass', 'role' => 'ROLE_BARMAN'],
        ]);

        self::assertResponseStatusCodeSame(422);
    }

    public function testLeComptePatronNestPasExposeParLApi(): void
    {
        $this->requestAs('patron', 'GET', '/api/users/1');

        self::assertResponseStatusCodeSame(403);
    }

    #[DataProvider('nonPatrons')]
    public function testSeulLePatronAccedeAuxUsers(?string $qui, int $statutAttendu): void
    {
        $this->requestAs($qui, 'GET', '/api/users');
        self::assertResponseStatusCodeSame($statutAttendu);

        $this->requestAs($qui, 'POST', '/api/users', [
            'json' => ['username' => 'pirate', 'plainPassword' => 'secret123', 'role' => 'ROLE_BARMAN'],
        ]);
        self::assertResponseStatusCodeSame($statutAttendu);

        $this->requestAs($qui, 'GET', '/api/users/2');
        self::assertResponseStatusCodeSame($statutAttendu);

        $this->requestAs($qui, 'DELETE', '/api/users/2');
        self::assertResponseStatusCodeSame($statutAttendu);
    }

    public static function nonPatrons(): iterable
    {
        yield 'barman' => ['barman', 403];
        yield 'serveur' => ['serveur', 403];
        yield 'client (anonyme)' => [null, 401];
    }
}
