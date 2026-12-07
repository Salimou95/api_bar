<?php

namespace App\Enum;

enum StatutCommande: string
{
    case EnCoursDePreparation = 'en_cours_de_preparation';
    case Prete = 'prete';
    case Payee = 'payee';
}
