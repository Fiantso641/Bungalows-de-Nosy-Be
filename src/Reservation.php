<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;
use Throwable;

final class Reservation
{
    public function enregistrer(PDO $db, array $demande, array $devis): array
    {
        try {
            $db->exec('BEGIN IMMEDIATE');
            $disponibilite = new Disponibilite();
            if ($disponibilite->conflit($db, $demande['id_bungalow'], $demande['arrivee'], $demande['depart'])) {
                $db->exec('ROLLBACK');
                return ['erreur' => 'Le bungalow est déjà occupé sur une partie du séjour.'];
            }

            $st = $db->prepare(
                'INSERT INTO reservation
                 (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants, statut, net, taxe, verse, cree_le)
                 VALUES (?, ?, ?, ?, ?, ?, ?, \'CONFIRMEE\', ?, ?, ?, ?)'
            );
            $st->execute([
                $demande['id_bungalow'],
                $demande['nom_client'],
                strtolower($demande['email']),
                $demande['arrivee'],
                $demande['depart'],
                $demande['adultes'],
                $demande['enfants'],
                $devis['net'],
                $devis['taxe'],
                $devis['acompte'],
                $demande['jour'],
            ]);
            $id = (int) $db->lastInsertId();
            $db->exec('COMMIT');
            return ['id' => $id];
        } catch (Throwable $e) {
            if ($db->inTransaction()) {
                $db->exec('ROLLBACK');
            }
            return ['erreur' => 'La réservation n’a pas pu être enregistrée : ' . $e->getMessage()];
        }
    }
}
