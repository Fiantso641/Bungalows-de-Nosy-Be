<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

final class Sejour
{
    public function valider(PDO $db, array $demande, string $jour): array
    {
        $arrivee = (string) ($demande['arrivee'] ?? '');
        $depart = (string) ($demande['depart'] ?? '');
        $erreurs = [];

        if (Dates::lire($arrivee) === null || Dates::lire($depart) === null || Dates::lire($jour) === null) {
            return ['Les dates doivent être valides et au format AAAA-MM-JJ.'];
        }

        if ($arrivee < $jour) {
            $erreurs[] = 'L’arrivée ne peut pas être dans le passé.';
        }
        if ($depart <= $arrivee) {
            $erreurs[] = 'Le départ doit être strictement après l’arrivée.';
        }
        if ((int) $demande['adultes'] < 1) {
            $erreurs[] = 'Il faut au moins un adulte.';
        }
        if ((int) $demande['enfants'] < 0) {
            $erreurs[] = 'Le nombre d’enfants ne peut pas être négatif.';
        }

        $nuits = $depart > $arrivee ? Dates::nuits($arrivee, $depart) : [];
        if (count($nuits) > 30) {
            $erreurs[] = 'Le séjour ne peut pas dépasser 30 nuits.';
        }

        $st = $db->prepare('SELECT * FROM bungalow WHERE id = ?');
        $st->execute([(int) $demande['id_bungalow']]);
        $bungalow = $st->fetch();
        if (!$bungalow) {
            $erreurs[] = 'Numéro de bungalow inexistant.';
        } else {
            $places = (int) $demande['adultes'] + intdiv((int) $demande['enfants'] + 1, 2);
            if ($places > (int) $bungalow['capacite']) {
                $erreurs[] = 'La capacité du bungalow est insuffisante.';
            }
        }

        return $erreurs;
    }

    public function indisponible(PDO $db, int $idBungalow, string $arrivee, string $depart, ?int $ignorerId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM (
                    SELECT id FROM reservation
                    WHERE id_bungalow = :id_res
                      AND statut = \'CONFIRMEE\'
                      AND arrivee < :depart_res AND depart > :arrivee_res';
        $params = [
            ':id_res' => $idBungalow,
            ':arrivee_res' => $arrivee,
            ':depart_res' => $depart,
        ];
        if ($ignorerId !== null) {
            $sql .= ' AND id <> :ignorer';
            $params[':ignorer'] = $ignorerId;
        }
        $sql .= ' UNION ALL
                    SELECT id FROM fermeture
                    WHERE id_bungalow = :id_fer
                      AND debut < :depart_fer AND fin > :arrivee_fer
                )';
        $params[':id_fer'] = $idBungalow;
        $params[':arrivee_fer'] = $arrivee;
        $params[':depart_fer'] = $depart;
        $st = $db->prepare($sql);
        $st->execute($params);
        return (int) $st->fetchColumn() > 0;
    }

    public function devis(PDO $db, array $demande, string $jour): array
    {
        $st = $db->prepare('SELECT * FROM bungalow WHERE id = ?');
        $st->execute([(int) $demande['id_bungalow']]);
        $bungalow = $st->fetch();
        $nuits = Dates::nuits($demande['arrivee'], $demande['depart']);

        $minimum = 1;
        foreach ($nuits as $nuit) {
            $md = substr($nuit, 5);
            if ($md >= '12-24' || $md <= '01-01') {
                $minimum = 5;
                break;
            }
            if ($this->estHauteSaison($nuit)) {
                $minimum = 3;
            }
        }
        if (count($nuits) < $minimum) {
            return ['erreur' => 'Séjour minimal : ' . $minimum . ' nuits.'];
        }

        $detail = [];
        $sousTotal = 0;
        $hauteSaison = false;
        foreach ($nuits as $nuit) {
            $md = substr($nuit, 5);
            $saison = $this->estHauteSaison($nuit) ? 150
                : ((($md >= '05-01' && $md <= '07-14') || ($md >= '09-16' && $md <= '11-30')) ? 120 : 100);
            $hauteSaison = $hauteSaison || $saison === 150;
            $jourSemaine = (int) Dates::lire($nuit)->format('N');
            $weekEnd = ($jourSemaine === 5 || $jourSemaine === 6) ? 120 : 100;
            $prix = intdiv((int) $bungalow['prix_base'] * $saison * $weekEnd + 5000, 10000);
            $detail[] = [$nuit, $prix];
            $sousTotal += $prix;
        }

        $nbNuits = count($nuits);
        $remiseLongue = $nbNuits >= 14 ? 15 : ($nbNuits >= 7 ? 10 : 0);
        $st = $db->prepare(
            'SELECT COUNT(*) FROM reservation
             WHERE LOWER(TRIM(email)) = LOWER(TRIM(?))
               AND statut = \'CONFIRMEE\' AND depart <= ?'
        );
        $st->execute([$demande['email'], $jour]);
        $sejoursTermines = (int) $st->fetchColumn();
        $remiseFidelite = $hauteSaison ? 0 : ($sejoursTermines >= 5 ? 8 : ($sejoursTermines >= 2 ? 5 : 0));

        $typeRemise = 'aucune';
        $tauxRemise = $remiseLongue;
        if ($remiseLongue > 0) {
            $typeRemise = 'longue durée';
        }
        if ($remiseFidelite > $remiseLongue) {
            $tauxRemise = $remiseFidelite;
            $typeRemise = 'fidélité';
        }
        $remise = intdiv($sousTotal * $tauxRemise + 50, 100);
        $net = $sousTotal - $remise;
        $taxe = 2000 * (int) $demande['adultes'] * min($nbNuits, 7);
        $acompte = Dates::ecartJours($jour, $demande['arrivee']) < 7
            ? $net
            : min($net, intdiv(intdiv($net * 30 + 50, 100) + 999, 1000) * 1000);

        return [
            'nombre_nuits' => $nbNuits,
            'detail' => $detail,
            'sous_total' => $sousTotal,
            'remise_type' => $typeRemise,
            'remise_pourcentage' => $tauxRemise,
            'remise' => $remise,
            'net' => $net,
            'taxe' => $taxe,
            'total' => $net + $taxe,
            'acompte' => $acompte,
        ];
    }

    public function reserver(PDO $db, array $demande, string $jour): array
    {
        try {
            $db->exec('BEGIN IMMEDIATE');
            $erreurs = $this->valider($db, $demande, $jour);
            if ($erreurs !== []) {
                $db->exec('ROLLBACK');
                return ['erreurs' => $erreurs];
            }
            if ($this->indisponible($db, (int) $demande['id_bungalow'], $demande['arrivee'], $demande['depart'])) {
                $db->exec('ROLLBACK');
                return ['erreurs' => ['Le bungalow est occupé sur une partie du séjour.']];
            }
            $devis = $this->devis($db, $demande, $jour);
            if (isset($devis['erreur'])) {
                $db->exec('ROLLBACK');
                return ['erreurs' => [$devis['erreur']]];
            }

            $st = $db->prepare(
                'INSERT INTO reservation
                 (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants, statut, net, taxe, verse, cree_le)
                 VALUES (?, ?, ?, ?, ?, ?, ?, \'CONFIRMEE\', ?, ?, ?, ?)'
            );
            $st->execute([
                $demande['id_bungalow'], $demande['nom_client'], $demande['email'],
                $demande['arrivee'], $demande['depart'], $demande['adultes'], $demande['enfants'],
                $devis['net'], $devis['taxe'], $devis['acompte'], $jour,
            ]);
            $id = (int) $db->lastInsertId();
            $db->exec('COMMIT');
            return ['id' => $id];
        } catch (\Throwable $e) {
            if ($db->inTransaction()) {
                $db->exec('ROLLBACK');
            }
            throw $e;
        }
    }

    private function estHauteSaison(string $date): bool
    {
        $md = substr($date, 5);
        return ($md >= '07-15' && $md <= '09-15') || $md >= '12-15' || $md <= '01-05';
    }
}
