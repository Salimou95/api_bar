<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\Metadata\Post;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\Commande;
use App\Entity\User;
use App\Enum\StatutCommande;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Règles métier des commandes :
 *  - création : le serveur connecté est attribué automatiquement (date et statut via le constructeur) ;
 *  - paiement : statut "payée" ;
 *  - attribution : le barman connecté devient le barman de la commande ;
 *  - prête : statut "prête" (et attribution au barman si personne ne l'avait prise).
 *
 * @implements ProcessorInterface<Commande, Commande>
 */
final readonly class CommandeProcessor implements ProcessorInterface
{
    public function __construct(
        #[Autowire(service: 'api_platform.doctrine.orm.state.persist_processor')]
        private ProcessorInterface $persistProcessor,
        private Security $security,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): Commande
    {
        \assert($data instanceof Commande);
        $user = $this->security->getUser();
        \assert($user instanceof User);

        match (true) {
            $operation instanceof Post => $data->setServeur($user),
            Commande::OPERATION_PAIEMENT === $operation->getName() => $data->setStatut(StatutCommande::Payee),
            Commande::OPERATION_ATTRIBUTION === $operation->getName() => $data->setBarman($user),
            Commande::OPERATION_PRETE === $operation->getName() => $data
                ->setBarman($data->getBarman() ?? $user)
                ->setStatut(StatutCommande::Prete),
            default => null,
        };

        return $this->persistProcessor->process($data, $operation, $uriVariables, $context);
    }
}
