<?php

namespace App\Tests\Api;

use ApiPlatform\Test\ApiTestCase;
use ApiPlatform\Test\Client;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Base commune : base de test vidée avant chaque test, avec un patron,
 * un barman et un serveur ; helpers pour se connecter en JWT.
 */
abstract class BarApiTestCase extends ApiTestCase
{
    protected static ?bool $alwaysBootKernel = true;

    protected Client $client;

    /** @var array<string, string> */
    private array $tokens = [];

    protected function setUp(): void
    {
        $this->client = static::createClient();

        $em = static::getContainer()->get(EntityManagerInterface::class);
        $connection = $em->getConnection();
        $connection->executeStatement('SET FOREIGN_KEY_CHECKS = 0');
        foreach (['commande_boisson', 'commande', 'boisson', 'media', '`user`'] as $table) {
            $connection->executeStatement('TRUNCATE TABLE '.$table);
        }
        $connection->executeStatement('SET FOREIGN_KEY_CHECKS = 1');

        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        foreach (['patron' => User::ROLE_PATRON, 'barman' => User::ROLE_BARMAN, 'serveur' => User::ROLE_SERVEUR] as $username => $role) {
            $user = (new User())->setUsername($username)->setRole($role);
            $user->setPassword($hasher->hashPassword($user, $username.'123'));
            $em->persist($user);
        }
        $em->flush();
        $em->clear();
    }

    protected function tearDown(): void
    {
        // Supprime les images uploadées pendant le test
        $public = static::getContainer()->getParameter('kernel.project_dir').'/public';
        $chemins = static::getContainer()->get(EntityManagerInterface::class)
            ->getConnection()->fetchFirstColumn('SELECT chemin FROM media');
        foreach ($chemins as $chemin) {
            @unlink($public.$chemin);
        }

        parent::tearDown();
    }

    protected function token(string $username): string
    {
        return $this->tokens[$username] ??= $this->client->request('POST', '/api/login_check', [
            'json' => ['username' => $username, 'password' => $username.'123'],
        ])->toArray()['token'];
    }

    /**
     * @param array<string, mixed> $options
     */
    protected function requestAs(?string $username, string $method, string $url, array $options = []): \ApiPlatform\Test\Response
    {
        if (null !== $username) {
            $options['auth_bearer'] = $this->token($username);
        }
        if ('PATCH' === $method) {
            $options['headers']['Content-Type'] ??= 'application/merge-patch+json';
        }

        return $this->client->request($method, $url, $options);
    }

    /** Upload d'une image 1x1 en tant que barman, renvoie l'IRI du Media. */
    protected function uploaderPhoto(): string
    {
        $chemin = tempnam(sys_get_temp_dir(), 'png');
        file_put_contents($chemin, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='));

        return $this->requestAs('barman', 'POST', '/api/media', [
            'headers' => ['Content-Type' => 'multipart/form-data'],
            'extra' => ['files' => ['file' => new UploadedFile($chemin, 'mojito.png', 'image/png', null, true)]],
        ])->toArray()['@id'];
    }

    /** Crée une boisson en tant que barman, renvoie son IRI. */
    protected function creerBoisson(string $nom = 'Mojito', float $prix = 8.5): string
    {
        return $this->requestAs('barman', 'POST', '/api/boissons', [
            'json' => ['nom' => $nom, 'prix' => $prix, 'photo' => $this->uploaderPhoto()],
        ])->toArray()['@id'];
    }
}
