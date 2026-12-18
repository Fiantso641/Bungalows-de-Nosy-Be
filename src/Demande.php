<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

<<<<<<< Updated upstream
<<<<<<< Updated upstream
<<<<<<< Updated upstream
=======
/** Validation des règles du niveau 1 pour une demande de séjour. */
>>>>>>> Stashed changes
=======
/** Validation des règles du niveau 1 pour une demande de séjour. */
>>>>>>> Stashed changes
=======
/** Validation des règles du niveau 1 pour une demande de séjour. */
>>>>>>> Stashed changes
final class Demande
{
    public function __construct(private PDO $db) {}

<<<<<<< Updated upstream
<<<<<<< Updated upstream
<<<<<<< Updated upstream
=======
    /** Retourne les refus applicables à une demande. */
>>>>>>> Stashed changes
=======
    /** Retourne les refus applicables à une demande. */
>>>>>>> Stashed changes
=======
    /** Retourne les refus applicables à une demande. */
>>>>>>> Stashed changes
    public function valider(array $demande, string $jour): array
    {
        $arrivee = (string) ($demande['arrivee'] ?? '');
        $depart = (string) ($demande['depart'] ?? '');

<<<<<<< Updated upstream
<<<<<<< Updated upstream
<<<<<<< Updated upstream
        if (Dates::lire($arrivee) === null || Dates::lire($depart) === null) {
            return ['Date invalide : les deux dates doivent être des dates réelles au format AAAA-MM-JJ.'];
=======
=======
>>>>>>> Stashed changes
=======
>>>>>>> Stashed changes
        $dateArrivee = Dates::lire($arrivee);
        $dateDepart = Dates::lire($depart);
        if ($dateArrivee === null || $dateDepart === null) {
            return ["Date invalide : les deux dates doivent être des dates réelles au format AAAA-MM-JJ."];
<<<<<<< Updated upstream
<<<<<<< Updated upstream
>>>>>>> Stashed changes
=======
>>>>>>> Stashed changes
=======
>>>>>>> Stashed changes
        }

        $erreurs = [];

<<<<<<< Updated upstream
<<<<<<< Updated upstream
<<<<<<< Updated upstream
        $stmt = $this->db->prepare('SELECT capacite FROM bungalow WHERE id = :id');
        $stmt->execute(['id' => (int) ($demande['id_bungalow'] ?? 0)]);
        $bungalow = $stmt->fetch();

=======
        $stmt = $this->db->prepare('SELECT id, nom, capacite, prix_base FROM bungalow WHERE id = :id');
        $stmt->execute(['id' => (int) ($demande['id_bungalow'] ?? 0)]);
        $bungalow = $stmt->fetch();
>>>>>>> Stashed changes
=======
        $stmt = $this->db->prepare('SELECT id, nom, capacite, prix_base FROM bungalow WHERE id = :id');
        $stmt->execute(['id' => (int) ($demande['id_bungalow'] ?? 0)]);
        $bungalow = $stmt->fetch();
>>>>>>> Stashed changes
=======
        $stmt = $this->db->prepare('SELECT id, nom, capacite, prix_base FROM bungalow WHERE id = :id');
        $stmt->execute(['id' => (int) ($demande['id_bungalow'] ?? 0)]);
        $bungalow = $stmt->fetch();
>>>>>>> Stashed changes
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
<<<<<<< Updated upstream
<<<<<<< Updated upstream
<<<<<<< Updated upstream
        } elseif (count(Dates::nuits($arrivee, $depart)) > 30) {
            $erreurs[] = 'Un séjour dure 30 nuits au plus.';
=======
>>>>>>> Stashed changes
=======
>>>>>>> Stashed changes
=======
>>>>>>> Stashed changes
        }

        $adultes = (int) ($demande['adultes'] ?? 0);
        $enfants = (int) ($demande['enfants'] ?? 0);

        if ($adultes < 1) {
            $erreurs[] = 'Il faut au moins un adulte.';
        }
        if ($enfants < 0) {
            $erreurs[] = 'Le nombre d’enfants ne peut pas être négatif.';
        }

<<<<<<< Updated upstream
<<<<<<< Updated upstream
<<<<<<< Updated upstream
        if ($bungalow && $adultes >= 0 && $enfants >= 0) {
            $places = $adultes + intdiv($enfants + 1, 2);
            $capacite = (int) $bungalow['capacite'];
            if ($places > $capacite) {
                $erreurs[] = 'Capacité dépassée : ' . $places . ' place(s) occupée(s) pour ' . $capacite . ' place(s).';
=======
=======
>>>>>>> Stashed changes
=======
>>>>>>> Stashed changes
        if ($depart > $arrivee) {
            $nuits = count(Dates::nuits($arrivee, $depart));
            if ($nuits > 30) {
                $erreurs[] = 'Un séjour dure 30 nuits au plus.';
            }
        }

        if ($bungalow && $enfants >= 0) {
            $placesEnfants = intdiv($enfants + 1, 2);
            $places = $adultes + $placesEnfants;
            if ($places > (int) $bungalow['capacite']) {
                $erreurs[] = 'Capacité dépassée : ' . $adultes . ' adulte(s) et ' . $enfants . ' enfant(s) occupent ' . $places . ' place(s) pour ' . $bungalow['capacite'] . ' place(s).';
<<<<<<< Updated upstream
<<<<<<< Updated upstream
>>>>>>> Stashed changes
=======
>>>>>>> Stashed changes
=======
>>>>>>> Stashed changes
            }
        }

        return $erreurs;
    }
}
