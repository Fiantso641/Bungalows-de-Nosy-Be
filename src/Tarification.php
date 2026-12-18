<?php
declare(strict_types=1);

namespace Bungalows;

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
}
