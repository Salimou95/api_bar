<?php

namespace App\Doctrine;

use ApiPlatform\Doctrine\Orm\Extension\QueryCollectionExtensionInterface;
use ApiPlatform\Doctrine\Orm\Util\QueryNameGeneratorInterface;
use ApiPlatform\Metadata\Operation;
use App\Entity\Commande;
use App\Enum\StatutCommande;
use Doctrine\ORM\QueryBuilder;

/**
 * Restreint GET /api/commandes/en-cours aux commandes "en cours de préparation".
 */
final class CommandesEnCoursExtension implements QueryCollectionExtensionInterface
{
    public function applyToCollection(QueryBuilder $queryBuilder, QueryNameGeneratorInterface $queryNameGenerator, string $resourceClass, ?Operation $operation = null, array $context = []): void
    {
        if (Commande::class !== $resourceClass || Commande::OPERATION_EN_COURS !== $operation?->getName()) {
            return;
        }

        $alias = $queryBuilder->getRootAliases()[0];
        $parametre = $queryNameGenerator->generateParameterName('statut');
        $queryBuilder
            ->andWhere(\sprintf('%s.statut = :%s', $alias, $parametre))
            ->setParameter($parametre, StatutCommande::EnCoursDePreparation);
    }
}
