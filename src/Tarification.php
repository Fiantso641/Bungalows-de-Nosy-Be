<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

final class Tarification
{
    /** Coefficient de saison en pourcentage pour une date donnée. */
    public function saison(string $date): int
    {
        $md = substr($date, 5, 5);

        if (($md >= '07-15' && $md <= '09-15') ||
            ($md >= '12-15' && $md <= '12-31') ||
            ($md >= '01-01' && $md <= '01-05')) {
            return 150;
        }

        if (($md >= '05-01' && $md <= '07-14') ||
            ($md >= '09-16' && $md <= '11-30')) {
            return 120;
        }

        return 100;
    }

    public function estHauteSaison(string $date): bool
    {
        return $this->saison($date) === 150;
    }

    public function estWeekEnd(string $date): bool
    {
        $jour = (int) Dates::lire($date)->format('N');
        return $jour === 5 || $jour === 6;
    }

    /** Prix d'une nuit arrondi à l'ariary le plus proche. */
    public function prixNuit(int $base, string $date): int
    {
        $weekEnd = $this->estWeekEnd($date) ? 120 : 100;
        $numerateur = $base * $this->saison($date) * $weekEnd;
        return intdiv($numerateur + 5000, 10000);
    }

    /** Detail nuit par prix et sous-total. */
    public function calculer(int $base, array $nuits): array
    {
        $detail = [];
        $sousTotal = 0;
        foreach ($nuits as $nuit) {
            $prix = $this->prixNuit($base, $nuit);
            $detail[] = [$nuit, $prix];
            $sousTotal += $prix;
        }
        return [$detail, $sousTotal];
    }

    public function dureeMinimale(array $nuits): int
    {
        $noel = false;
        $haute = false;

        foreach ($nuits as $nuit) {
            $md = substr($nuit, 5, 5);
            if ($md >= '12-24' || $md <= '01-01') {
                $noel = true;
            }
            if ($this->estHauteSaison($nuit)) {
                $haute = true;
            }
        }

        if ($noel) return 5;
        if ($haute) return 3;
        return 1;
    }

    public function pourcentage(int $valeur, int $pourcentage): int
    {
        return intdiv($valeur * $pourcentage + 50, 100);
    }

    public function sejoursTermines(PDO $db, string $email, string $jour): int
    {
        $stmt = $db->prepare("SELECT COUNT(*) FROM reservation
                              WHERE LOWER(TRIM(email)) = LOWER(TRIM(:email))
                                AND statut = 'CONFIRMEE'
                                AND depart <= :jour");
        $stmt->execute(['email' => $email, 'jour' => $jour]);
        return (int) $stmt->fetchColumn();
    }

    public function devis(array $demande, string $jour, int $base, array $nuits, PDO $db): array
    {
        [$detail, $sousTotal] = $this->calculer($base, $nuits);

        $remisePourcentage = 0;
        $remiseType = 'aucune';

        $nombreNuits = count($nuits);
        if ($nombreNuits >= 14) {
            $remisePourcentage = 15;
            $remiseType = 'longue durée';
        } elseif ($nombreNuits >= 7) {
            $remisePourcentage = 10;
            $remiseType = 'longue durée';
        }

        $haute = false;
        foreach ($nuits as $nuit) {
            if ($this->estHauteSaison($nuit)) {
                $haute = true;
                break;
            }
        }

        if (!$haute) {
            $termines = $this->sejoursTermines($db, (string) $demande['email'], $jour);
            $fidélité = 0;
            if ($termines >= 5) {
                $fidélité = 8;
            } elseif ($termines >= 2) {
                $fidélité = 5;
            }

            if ($fidélité > 0 && ($fidélité > $remisePourcentage ||
                ($fidélité === $remisePourcentage && $remiseType === 'aucune'))) {
                $remisePourcentage = $fidélité;
                $remiseType = 'fidélité';
            }
        }

        $remise = $remisePourcentage > 0
            ? $this->pourcentage($sousTotal, $remisePourcentage)
            : 0;
        $net = $sousTotal - $remise;

        $taxe = (int) $demande['adultes'] * 2000 * min($nombreNuits, 7);
        $total = $net + $taxe;

        $joursAvant = Dates::ecartJours($jour, (string) $demande['arrivee']);
        if ($joursAvant >= 0 && $joursAvant < 7) {
            $acompte = $net;
        } else {
            $acompte = $this->pourcentage($net, 30);
            $acompte = intdiv($acompte + 999, 1000) * 1000;
            $acompte = min($acompte, $net);
        }

        return [
            'detail' => $detail,
            'nuits' => $nombreNuits,
            'sous_total' => $sousTotal,
            'remise_type' => $remiseType,
            'remise_pourcentage' => $remisePourcentage,
            'remise' => $remise,
            'net' => $net,
            'taxe' => $taxe,
            'total' => $total,
            'acompte' => $acompte,
        ];
    }
}
