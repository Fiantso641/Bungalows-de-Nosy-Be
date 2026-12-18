<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;
use Throwable;

final class Reservation
{
    public function __construct(private PDO $db) {}

    public function enregistrer(array $demande, string $jour): array
    {
        $this->db->exec('BEGIN IMMEDIATE');

        try {
            $erreurs = (new Demande($this->db))->valider($demande, $jour);

            if ($erreurs === []) {
                $libre = (new Disponibilite($this->db))->estLibre(
                    (int) $demande['id_bungalow'],
                    (string) $demande['arrivee'],
                    (string) $demande['depart']
                );
                if (!$libre) {
                    $erreurs[] = 'Ce bungalow est occupé ou fermé sur les dates demandées.';
                }
            }

            if ($erreurs === []) {
                $nuits = Dates::nuits((string) $demande['arrivee'], (string) $demande['depart']);
                $minimum = (new Tarification())->dureeMinimale($nuits);
                if (count($nuits) < $minimum) {
                    $erreurs[] = 'Séjour trop court : ' . $minimum . ' nuits minimum.';
                }
            }

            if ($erreurs !== []) {
                $this->db->exec('ROLLBACK');
                return ['erreurs' => $erreurs];
            }

            $stmt = $this->db->prepare('SELECT prix_base FROM bungalow WHERE id = :id');
            $stmt->execute(['id' => (int) $demande['id_bungalow']]);
            $base = (int) $stmt->fetchColumn();

            $devis = (new Tarification())->devis($demande, $jour, $base, $nuits, $this->db);

            $stmt = $this->db->prepare('INSERT INTO reservation
                (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants,
                 statut, net, taxe, verse, cree_le)
                VALUES
                (:id_bungalow, :nom_client, :email, :arrivee, :depart, :adultes, :enfants,
                 \'CONFIRMEE\', :net, :taxe, :verse, :cree_le)');
            $stmt->execute([
                'id_bungalow' => (int) $demande['id_bungalow'],
                'nom_client' => (string) $demande['nom_client'],
                'email' => trim((string) $demande['email']),
                'arrivee' => (string) $demande['arrivee'],
                'depart' => (string) $demande['depart'],
                'adultes' => (int) $demande['adultes'],
                'enfants' => (int) $demande['enfants'],
                'net' => $devis['net'],
                'taxe' => $devis['taxe'],
                'verse' => $devis['acompte'],
                'cree_le' => $jour,
            ]);

            $id = (int) $this->db->lastInsertId();
            $this->db->exec('COMMIT');

            return ['id' => $id, 'devis' => $devis];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->exec('ROLLBACK');
            }
            throw $e;
        }
    }
}
