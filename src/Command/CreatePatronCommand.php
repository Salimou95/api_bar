<?php

namespace App\Command;

use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(name: 'app:create-patron', description: 'Crée (ou réinitialise) le compte du patron')]
final readonly class CreatePatronCommand
{
    public function __construct(
        private UserRepository $users,
        private EntityManagerInterface $em,
        private UserPasswordHasherInterface $passwordHasher,
    ) {
    }

    public function __invoke(
        SymfonyStyle $io,
        #[Argument('Identifiant du patron')] string $username,
        #[Argument('Mot de passe du patron')] string $password,
    ): int {
        $patron = $this->users->findOneBy(['username' => $username]) ?? (new User())->setUsername($username);

        if (null !== $patron->getId() && User::ROLE_PATRON !== $patron->getRole()) {
            $io->error(\sprintf('"%s" existe déjà et n\'est pas le patron.', $username));

            return Command::FAILURE;
        }

        $patron->setRole(User::ROLE_PATRON);
        $patron->setPassword($this->passwordHasher->hashPassword($patron, $password));
        $this->em->persist($patron);
        $this->em->flush();

        $io->success(\sprintf('Patron "%s" prêt.', $username));

        return Command::SUCCESS;
    }
}
