<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

final class Recherche
{
    public function __construct(private PDO $db) {}

    /** Retourne les bungalows disponibles sur un séjour. */
    public function disponibles(string $arrivee, string $depart, int $adultes = 1, int $enfants = 0): array
    {
        $places = $adultes + intdiv($enfants + 1, 2);
        $stmt = $this->db->prepare('SELECT * FROM bungalow WHERE capacite >= :places ORDER BY nom');
        $stmt->execute(['places' => $places]);
        $bungalows = $stmt->fetchAll();

        $disponibilite = new Disponibilite($this->db);
        $resultat = [];
        foreach ($bungalows as $bungalow) {
            if ($disponibilite->estLibre((int) $bungalow['id'], $arrivee, $depart)) {
                $resultat[] = $bungalow;
            }
        }
        return $resultat;
    }

    public function historique(string $email): array
    {
        $stmt = $this->db->prepare('SELECT r.*, b.nom AS bungalow
                                    FROM reservation r
                                    JOIN bungalow b ON b.id = r.id_bungalow
                                    WHERE LOWER(TRIM(r.email)) = LOWER(TRIM(:email))
                                    ORDER BY r.arrivee DESC, r.id DESC');
        $stmt->execute(['email' => trim($email)]);
        return $stmt->fetchAll();
    }
}
