<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

final class Demande
{
    public function __construct(private PDO $db) {}

    public function valider(array $demande, string $jour): array
    {
        $arrivee = (string) ($demande['arrivee'] ?? '');
        $depart = (string) ($demande['depart'] ?? '');

        if (Dates::lire($arrivee) === null || Dates::lire($depart) === null) {
            return ['Date invalide : les deux dates doivent être des dates réelles au format AAAA-MM-JJ.'];
        }

        $erreurs = [];

        $stmt = $this->db->prepare('SELECT capacite FROM bungalow WHERE id = :id');
        $stmt->execute(['id' => (int) ($demande['id_bungalow'] ?? 0)]);
        $bungalow = $stmt->fetch();

        if (!$bungalow) {
            $erreurs[] = 'Le numéro de bungalow n’existe pas.';
        }

        if (Dates::lire($jour) === null) {
            $erreurs[] = 'La date du jour est invalide.';
        } elseif ($arrivee < $jour) {
            $erreurs[] = 'L’arrivée est dans le passé.';
        }

        if ($depart <= $arrivee) {
            $erreurs[] = 'Le départ doit être strictement après l’arrivée.';
        } elseif (count(Dates::nuits($arrivee, $depart)) > 30) {
            $erreurs[] = 'Un séjour dure 30 nuits au plus.';
        }

        $adultes = (int) ($demande['adultes'] ?? 0);
        $enfants = (int) ($demande['enfants'] ?? 0);

        if ($adultes < 1) {
            $erreurs[] = 'Il faut au moins un adulte.';
        }
        if ($enfants < 0) {
            $erreurs[] = 'Le nombre d’enfants ne peut pas être négatif.';
        }

        if ($bungalow && $adultes >= 0 && $enfants >= 0) {
            $places = $adultes + intdiv($enfants + 1, 2);
            $capacite = (int) $bungalow['capacite'];
            if ($places > $capacite) {
                $erreurs[] = 'Capacité dépassée : ' . $places . ' place(s) occupée(s) pour ' . $capacite . ' place(s).';
            }
        }

        return $erreurs;
    }
}
