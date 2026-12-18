<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

final class Tarification
{
    public function saison(string $date): array
    {
        $md = substr($date, 5, 5);
        if (($md >= '07-15' && $md <= '09-15') || $md >= '12-15' || $md <= '01-05') {
            return ['haute', 150];
        }
        if (($md >= '05-01' && $md <= '07-14') || ($md >= '09-16' && $md <= '11-30')) {
            return ['moyenne', 120];
        }
        return ['basse', 100];
    }

    public function estHaute(string $date): bool
    {
        return $this->saison($date)[0] === 'haute';
    }

    public function nuitPourcentage(array $bungalow, array $nuits): array
    {
        $base = (int) $bungalow['prix_base'];
        $detail = [];
        $sousTotal = 0;
        foreach ($nuits as $nuit) {
            [$nomSaison, $pourcentageSaison] = $this->saison($nuit);
            $jourSemaine = (int) Dates::lire($nuit)->format('N');
            $pourcentageWeekEnd = $jourSemaine === 5 || $jourSemaine === 6 ? 120 : 100;
            $prix = intdiv($base * $pourcentageSaison * $pourcentageWeekEnd + 5000, 10000);
            $detail[] = [$nuit, $prix];
            $sousTotal += $prix;
        }
        return [$detail, $sousTotal];
    }

    public function dureeMinimale(array $nuits): int
    {
        foreach ($nuits as $nuit) {
            $md = substr($nuit, 5, 5);
            if ($md >= '12-24' || $md <= '01-01') {
                return 5;
            }
        }
        foreach ($nuits as $nuit) {
            if ($this->estHaute($nuit)) {
                return 3;
            }
        }
        return 1;
    }

    public function nombreSejoursTermines(PDO $db, string $email, string $jour): int
    {
        $st = $db->prepare(
            'SELECT COUNT(*) FROM reservation
             WHERE LOWER(TRIM(email)) = LOWER(TRIM(?))
               AND statut = \'CONFIRMEE\'
               AND depart <= ?'
        );
        $st->execute([$email, $jour]);
        return (int) $st->fetchColumn();
    }

    public function calculer(PDO $db, array $bungalow, array $demande, string $jour): array
    {
        $nuits = Dates::nuits($demande['arrivee'], $demande['depart']);
        [$detail, $sousTotal] = $this->nuitPourcentage($bungalow, $nuits);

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
            if ($this->estHaute($nuit)) {
                $haute = true;
                break;
            }
        }
        $fid = 0;
        if (!$haute) {
            $termines = $this->nombreSejoursTermines($db, $demande['email'], $jour);
            if ($termines >= 5) {
                $fid = 8;
            } elseif ($termines >= 2) {
                $fid = 5;
            }
        }
        if ($fid > $remisePourcentage) {
            $remisePourcentage = $fid;
            $remiseType = 'fidélité';
        }

        $remise = $remisePourcentage === 0
            ? 0
            : intdiv($sousTotal * $remisePourcentage + 50, 100);
        $net = $sousTotal - $remise;
        $nuitesTaxees = min($nombreNuits, 7);
        $taxe = 2000 * (int) $demande['adultes'] * $nuitesTaxees;
        $total = $net + $taxe;

        if (Dates::ecartJours($jour, $demande['arrivee']) < 7) {
            $acompte = $net;
        } else {
            $trentePourCent = intdiv($net * 30 + 50, 100);
            $acompte = intdiv($trentePourCent + 999, 1000) * 1000;
            if ($acompte > $net) {
                $acompte = $net;
            }
        }

        return [
            'nombre_nuits' => $nombreNuits,
            'detail' => $detail,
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
