<?php

namespace App\Tests\Api;

final class AuthentificationTest extends BarApiTestCase
{
    public function testLoginRenvoieUnTokenJwt(): void
    {
        $reponse = $this->client->request('POST', '/api/login_check', [
            'json' => ['username' => 'serveur', 'password' => 'serveur123'],
        ]);

        self::assertResponseIsSuccessful();
        self::assertCount(3, explode('.', $reponse->toArray()['token']));
    }

    public function testLeTokenContientIdEtRole(): void
    {
        $token = $this->client->request('POST', '/api/login_check', [
            'json' => ['username' => 'barman', 'password' => 'barman123'],
        ])->toArray()['token'];

        $payload = json_decode(base64_decode(strtr(explode('.', $token)[1], '-_', '+/')), true);

        self::assertSame('barman', $payload['username']);
        self::assertSame('ROLE_BARMAN', $payload['role']);
        self::assertSame(2, $payload['id']);
        self::assertArrayHasKey('exp', $payload);
    }

    public function testLoginAvecMauvaisMotDePasse(): void
    {
        $this->client->request('POST', '/api/login_check', [
            'json' => ['username' => 'serveur', 'password' => 'faux'],
        ]);

        self::assertResponseStatusCodeSame(401);
    }

    public function testLaDocumentationEstPublique(): void
    {
        $this->client->request('GET', '/api/docs', ['headers' => ['Accept' => 'text/html']]);

        self::assertResponseIsSuccessful();
    }
}
