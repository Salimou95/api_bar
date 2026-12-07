<?php

namespace App\EventListener;

use App\Entity\User;
use Lexik\Bundle\JWTAuthenticationBundle\Event\JWTCreatedEvent;
use Lexik\Bundle\JWTAuthenticationBundle\Events;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

/**
 * Enrichit le payload du token JWT avec l'id et le rôle de l'utilisateur,
 * pour qu'un front sache qui est connecté sans rappeler l'API.
 *
 * Payload obtenu : { iat, exp, roles, username, id, role }
 */
#[AsEventListener(event: Events::JWT_CREATED)]
final class JWTCreatedListener
{
    public function __invoke(JWTCreatedEvent $event): void
    {
        // L'utilisateur qui vient de se connecter (pas besoin du repository)
        $user = $event->getUser();
        if (!$user instanceof User) {
            return;
        }

        $payload = $event->getData();
        $payload['id'] = $user->getId();
        $payload['role'] = $user->getRole();

        $event->setData($payload);
    }
}
