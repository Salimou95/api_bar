<?php

namespace App\Tests\Api;

use PHPUnit\Framework\Attributes\DataProvider;

final class CommandeTest extends BarApiTestCase
{
    public function testCycleDeVieCompletDUneCommande(): void
    {
        $mojito = $this->creerBoisson('Mojito', 8.5);
        $biere = $this->creerBoisson('Bière', 5);

        // Serveur : nouvelle commande -> date, statut et serveur automatiques
        $avant = new \DateTimeImmutable('-1 minute');
        $reponse = $this->requestAs('serveur', 'POST', '/api/commandes', [
            'json' => ['numeroTable' => 4, 'boissons' => [$mojito]],
        ]);
        self::assertResponseStatusCodeSame(201);
        $commande = $reponse->toArray();
        $iri = $commande['@id'];
        self::assertSame('en_cours_de_preparation', $commande['statut']);
        self::assertSame('serveur', $commande['serveur']['username']);
        self::assertArrayNotHasKey('barman', $commande);
        self::assertGreaterThanOrEqual($avant, new \DateTimeImmutable($commande['dateCreation']));

        // Barman : liste des commandes en cours, puis détail
        $this->requestAs('barman', 'GET', '/api/commandes/en-cours');
        self::assertJsonContains(['totalItems' => 1, 'member' => [['@id' => $iri]]]);
        $this->requestAs('barman', 'GET', $iri);
        self::assertResponseIsSuccessful();

        // Barman : s'attribuer la commande
        $this->requestAs('barman', 'PATCH', $iri.'/attribution');
        self::assertResponseIsSuccessful();
        self::assertJsonContains(['barman' => ['username' => 'barman']]);

        // Serveur : modifier les boissons (commande non payée)
        $this->requestAs('serveur', 'PATCH', $iri.'/boissons', ['json' => ['boissons' => [$mojito, $biere]]]);
        self::assertResponseIsSuccessful();
        self::assertCount(2, $this->requestAs('serveur', 'GET', $iri)->toArray()['boissons']);

        // Barman : commande prête -> elle sort de la liste "en cours"
        $this->requestAs('barman', 'PATCH', $iri.'/prete');
        self::assertResponseIsSuccessful();
        self::assertJsonContains(['statut' => 'prete']);
        $this->requestAs('barman', 'GET', '/api/commandes/en-cours');
        self::assertJsonContains(['totalItems' => 0]);

        // Serveur : paiement
        $this->requestAs('serveur', 'PATCH', $iri.'/paiement');
        self::assertResponseIsSuccessful();
        self::assertJsonContains(['statut' => 'payee']);

        // Une commande payée ne peut plus être modifiée ni payée à nouveau
        $this->requestAs('serveur', 'PATCH', $iri.'/boissons', ['json' => ['boissons' => [$biere]]]);
        self::assertResponseStatusCodeSame(403);
        $this->requestAs('serveur', 'PATCH', $iri.'/paiement');
        self::assertResponseStatusCodeSame(403);
    }

    public function testUneCommandeExigeTableEtBoissons(): void
    {
        $this->requestAs('serveur', 'POST', '/api/commandes', ['json' => ['boissons' => []]]);

        self::assertResponseStatusCodeSame(422);
        self::assertJsonContains(['violations' => [['propertyPath' => 'boissons'], ['propertyPath' => 'numeroTable']]]);
    }

    public function testLeServeurNePeutPasForcerStatutNiDate(): void
    {
        $commande = $this->requestAs('serveur', 'POST', '/api/commandes', [
            'json' => ['numeroTable' => 2, 'boissons' => [$this->creerBoisson()], 'statut' => 'payee', 'dateCreation' => '2000-01-01'],
        ])->toArray();

        self::assertSame('en_cours_de_preparation', $commande['statut']);
        self::assertStringStartsWith(date('Y'), $commande['dateCreation']);
    }

    #[DataProvider('personnel')]
    public function testCommandesSurUnePeriode(string $qui): void
    {
        $this->requestAs('serveur', 'POST', '/api/commandes', ['json' => ['numeroTable' => 1, 'boissons' => [$this->creerBoisson()]]]);

        $hier = (new \DateTimeImmutable('-1 day'))->format('Y-m-d');
        $demain = (new \DateTimeImmutable('+1 day'))->format('Y-m-d');

        $this->requestAs($qui, 'GET', "/api/commandes?dateCreation[after]=$hier&dateCreation[before]=$demain");
        self::assertResponseIsSuccessful();
        self::assertJsonContains(['totalItems' => 1]);

        $this->requestAs($qui, 'GET', "/api/commandes?dateCreation[after]=$demain");
        self::assertJsonContains(['totalItems' => 0]);
    }

    public static function personnel(): iterable
    {
        yield 'serveur' => ['serveur'];
        yield 'barman' => ['barman'];
        yield 'patron' => ['patron'];
    }

    public function testLeClientAnonymeNAccedeAAucuneCommande(): void
    {
        foreach ([['GET', '/api/commandes'], ['GET', '/api/commandes/en-cours'], ['POST', '/api/commandes']] as [$methode, $url]) {
            $this->requestAs(null, $methode, $url, ['json' => []]);
            self::assertResponseStatusCodeSame(401, "$methode $url");
        }
    }

    public function testChaqueRoleNAccedeQuASesActions(): void
    {
        $boisson = $this->creerBoisson();
        $iri = $this->requestAs('serveur', 'POST', '/api/commandes', ['json' => ['numeroTable' => 3, 'boissons' => [$boisson]]])->toArray()['@id'];

        $interdits = [
            // Actions de serveur refusées au barman et au patron
            ['barman', 'POST', '/api/commandes'],
            ['barman', 'PATCH', $iri.'/boissons'],
            ['barman', 'PATCH', $iri.'/paiement'],
            ['patron', 'POST', '/api/commandes'],
            ['patron', 'PATCH', $iri.'/paiement'],
            // Actions de barman refusées au serveur et au patron
            ['serveur', 'GET', '/api/commandes/en-cours'],
            ['serveur', 'PATCH', $iri.'/attribution'],
            ['serveur', 'PATCH', $iri.'/prete'],
            ['patron', 'GET', '/api/commandes/en-cours'],
            ['patron', 'PATCH', $iri.'/prete'],
            // Détail d'une commande : serveur et barman uniquement
            ['patron', 'GET', $iri],
        ];

        foreach ($interdits as [$qui, $methode, $url]) {
            $this->requestAs($qui, $methode, $url, ['json' => ['numeroTable' => 1, 'boissons' => [$boisson]]]);
            self::assertResponseStatusCodeSame(403, "$qui $methode $url");
        }
    }
}
