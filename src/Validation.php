<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

final class Validation
{
    public function demander(PDO $db, array $demande, string $jour): array
    {
        $erreurs = [];
        $arrivee = $demande['arrivee'];
        $depart = $demande['depart'];
        $da = Dates::lire($arrivee);
        $dd = Dates::lire($depart);
        $dj = Dates::lire($jour);

        if ($da === null || $dd === null || $dj === null) {
            $erreurs[] = 'Date invalide : utilisez le format AAAA-MM-JJ.';
            return $erreurs;
        }

        $bungalow = $db->prepare('SELECT * FROM bungalow WHERE id = ?');
        $bungalow->execute([$demande['id_bungalow']]);
        $b = $bungalow->fetch();
        if (!$b) {
            $erreurs[] = 'Numéro de bungalow inexistant.';
        }
        if ($arrivee < $jour) {
            $erreurs[] = 'L’arrivée est dans le passé.';
        }
        if ($depart <= $arrivee) {
            $erreurs[] = 'Le départ doit être strictement après l’arrivée.';
        }

        $adultes = $demande['adultes'];
        $enfants = $demande['enfants'];
        if ($adultes < 1) {
            $erreurs[] = 'Il faut au moins un adulte.';
        }

        $nuites = $depart > $arrivee ? count(Dates::nuits($arrivee, $depart)) : 0;
        if ($nuites > 30) {
            $erreurs[] = 'Le séjour ne peut pas dépasser 30 nuits.';
        }

        if ($b) {
            $places = $adultes + (int) intdiv($enfants + 1, 2);
            if ($places > (int) $b['capacite']) {
                $erreurs[] = 'Capacité insuffisante : ' . $adultes . ' adulte(s) et ' . $enfants . ' enfant(s), pour ' . $b['capacite'] . ' places.';
            }
        }

        return $erreurs;
    }
}
