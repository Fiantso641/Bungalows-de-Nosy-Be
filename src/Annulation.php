<?php
declare(strict_types=1);
<<<<<<< Updated upstream
<<<<<<< Updated upstream

=======
>>>>>>> Stashed changes
=======
>>>>>>> Stashed changes
namespace Bungalows;

use PDO;

final class Annulation
{
    public function annuler(PDO $db, int $id, string $jour): array
    {
<<<<<<< Updated upstream
<<<<<<< Updated upstream
        if (Dates::lire($jour) === null) {
            return ['erreur' => 'Date d’annulation invalide.'];
        }
=======
>>>>>>> Stashed changes
=======
>>>>>>> Stashed changes
        $st = $db->prepare('SELECT * FROM reservation WHERE id = ?');
        $st->execute([$id]);
        $reservation = $st->fetch();
        if (!$reservation) {
            return ['erreur' => 'Réservation inconnue.'];
        }
        if ($reservation['statut'] === 'ANNULEE') {
            return ['erreur' => 'Cette réservation est déjà annulée.'];
        }
        if ($jour >= $reservation['depart']) {
            return ['erreur' => 'Impossible d’annuler un séjour terminé.'];
        }

<<<<<<< Updated upstream
<<<<<<< Updated upstream
        $joursAvant = Dates::ecartJours($jour, $reservation['arrivee']);
        $md = substr($reservation['arrivee'], 5);
        $haute = ($md >= '07-15' && $md <= '09-15') || $md >= '12-15' || $md <= '01-05';
        if ($haute) {
            $taux = $joursAvant >= 28 ? 0 : ($joursAvant >= 14 ? 30 : ($joursAvant >= 4 ? 70 : 100));
        } else {
            $taux = $joursAvant >= 14 ? 0 : ($joursAvant >= 7 ? 30 : ($joursAvant >= 2 ? 70 : 100));
        }
        $penalite = intdiv((int) $reservation['net'] * $taux + 50, 100);
        $remboursement = max(0, (int) $reservation['verse'] - $penalite);
        $reste = max(0, $penalite - (int) $reservation['verse']);
        $upd = $db->prepare(
            'UPDATE reservation
             SET statut = \'ANNULEE\', penalite = ?, remboursement = ?, annulee_le = ?
             WHERE id = ?'
=======
=======
>>>>>>> Stashed changes
        $jours = Dates::ecartJours($jour, $reservation['arrivee']);
        $haute = (new Tarification())->estHaute($reservation['arrivee']);
        $palier0 = $haute ? 28 : 14;
        $palier30 = $haute ? 14 : 7;
        $palier70 = $haute ? 4 : 2;

        $pourcentage = 100;
        if ($jours >= $palier0) {
            $pourcentage = 0;
        } elseif ($jours >= $palier30) {
            $pourcentage = 30;
        } elseif ($jours >= $palier70) {
            $pourcentage = 70;
        }

        $net = (int) $reservation['net'];
        $penalite = intdiv($net * $pourcentage + 50, 100);
        $verse = (int) $reservation['verse'];
        $remboursement = max(0, $verse - $penalite);
        $resteDu = max(0, $penalite - $verse);

        $upd = $db->prepare(
            'UPDATE reservation SET statut = \'ANNULEE\', penalite = ?, remboursement = ?, annulee_le = ? WHERE id = ?'
<<<<<<< Updated upstream
>>>>>>> Stashed changes
=======
>>>>>>> Stashed changes
        );
        $upd->execute([$penalite, $remboursement, $jour, $id]);

        return [
<<<<<<< Updated upstream
<<<<<<< Updated upstream
            'taux' => $taux,
            'penalite' => $penalite,
            'remboursement' => $remboursement,
            'reste_du' => $reste,
=======
=======
>>>>>>> Stashed changes
            'pourcentage' => $pourcentage,
            'penalite' => $penalite,
            'remboursement' => $remboursement,
            'reste_du' => $resteDu,
<<<<<<< Updated upstream
>>>>>>> Stashed changes
=======
>>>>>>> Stashed changes
        ];
    }
}
