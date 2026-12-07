<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Routing\Attribute\Route;

final class SecurityController extends AbstractController
{
    /**
     * Point d'entrée du login JWT : la requête est interceptée par le firewall
     * (json_login + lexik), cette méthode n'est donc jamais exécutée.
     */
    #[Route('/api/login_check', name: 'api_login_check', methods: ['POST'])]
    public function loginCheck(): never
    {
        throw new \LogicException('Cette route est gérée par le firewall "main".');
    }
}
