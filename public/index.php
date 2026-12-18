<?php
declare(strict_types=1);

// Lancer : php -S localhost:8000 -t public   (depuis le dossier du projet)
require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Base;
use Bungalows\Dates;
use Bungalows\Demande;
use Bungalows\Disponibilite;
use Bungalows\Tarification;
use Bungalows\Annulation;
use Bungalows\Reservation;

Flight::set('flight.views.path', __DIR__ . '/../app/views');

/**
 * Affiche la page. Variables transmises à la vue (toutes facultatives) :
 *   saisie    : tableau des champs du formulaire, pour les réafficher
 *   resultat  : ['erreurs' => [textes], 'lignes' => [[libellé, valeur], ...],
 *                'detail' => [[nuit, prix], ...], 'reservable' => true|false]
 *   message   : ['type' => 'ok' | 'erreur', 'texte' => '...']
 */
function page(array $extra = []): void
{
    $db = Base::ouvrir();
    Flight::render('accueil', $extra + [
        'bungalows' => $db->query('SELECT * FROM bungalow ORDER BY id')->fetchAll(),
        'reservations' => $db->query('SELECT r.*, b.nom AS bungalow FROM reservation r JOIN bungalow b ON b.id = r.id_bungalow ORDER BY r.arrivee, r.id')->fetchAll(),
        'jour' => jourDuFormulaire(),
        'saisie' => [],
        'resultat' => null,
        'message' => null,
    ]);
}

/** Lit les champs du formulaire de demande de séjour. */
function demande(): array
{
    $d = Flight::request()->data;
    return [
        'id_bungalow' => (int) $d->id_bungalow,
        'nom_client' => trim((string) $d->nom_client),
        'email' => trim((string) $d->email),
        'arrivee' => (string) $d->arrivee,
        'depart' => (string) $d->depart,
        'adultes' => (int) $d->adultes,
        'enfants' => (int) $d->enfants,
    ];
}

/** Date du jour du formulaire (simulation). */
function jourDuFormulaire(): string
{
    $jour = (string) (Flight::request()->data->jour ?: Flight::request()->query->jour);
    return $jour !== '' ? $jour : date('Y-m-d');
}

Flight::route('GET /', fn () => page());

Flight::route('POST /devis', function (): void {
    $saisie = demande();
    $jour = jourDuFormulaire();
    $db = Base::ouvrir();

    $erreurs = (new Demande($db))->valider($saisie, $jour);

    if ($erreurs === []) {
        $libre = (new Disponibilite($db))->estLibre(
            $saisie['id_bungalow'],
            $saisie['arrivee'],
            $saisie['depart']
        );
        if (!$libre) {
            $erreurs[] = 'Ce bungalow est occupé ou fermé sur les dates demandées.';
        }

        $nuits = Dates::nuits($saisie['arrivee'], $saisie['depart']);
        $minimum = (new Tarification())->dureeMinimale($nuits);
        if (count($nuits) < $minimum) {
            $erreurs[] = 'Séjour trop court : ' . $minimum . ' nuits minimum.';
        }
    }

    if ($erreurs === []) {
        $stmt = $db->prepare('SELECT prix_base FROM bungalow WHERE id = :id');
        $stmt->execute(['id' => $saisie['id_bungalow']]);
        $base = (int) $stmt->fetchColumn();

        $devis = (new Tarification())->devis($saisie, $jour, $base, $nuits, $db);
        $remiseTexte = $devis['remise_type'] === 'aucune'
            ? 'aucune'
            : $devis['remise_type'] . ' ' . $devis['remise_pourcentage'] . ' %';

        page([
            'saisie' => $saisie,
            'jour' => $jour,
            'resultat' => [
                'erreurs' => [],
                'lignes' => [
                    ['Nombre de nuits', (string) $devis['nuits']],
                    ['Sous-total', $devis['sous_total']],
                    ['Remise', $remiseTexte],
                    ['Net', $devis['net']],
                    ['Taxe de séjour', $devis['taxe']],
                    ['Total', $devis['total']],
                    ['Acompte', $devis['acompte']],
                ],
                'detail' => $devis['detail'],
                'reservable' => true,
            ],
            'message' => ['type' => 'ok', 'texte' => 'Demande acceptable.'],
        ]);
        return;
    }

    page([
        'saisie' => $saisie,
        'jour' => $jour,
        'resultat' => [
            'erreurs' => $erreurs,
            'lignes' => [],
            'detail' => [],
            'reservable' => false,
        ],
    ]);
});

Flight::route('POST /annuler/@id', function ($id): void {
    $jour = jourDuFormulaire();
    try {
        $resultat = (new Annulation(Base::ouvrir()))->annuler((int) $id, $jour);
    } catch (Throwable $e) {
        page([
            'jour' => $jour,
            'message' => ['type' => 'erreur', 'texte' => 'Erreur lors de l\'annulation : ' . $e->getMessage()],
        ]);
        return;
    }

    if (isset($resultat['erreur'])) {
        page([
            'jour' => $jour,
            'message' => ['type' => 'erreur', 'texte' => $resultat['erreur']],
        ]);
        return;
    }

    $calcul = $resultat['calcul'];
    page([
        'jour' => $jour,
        'message' => [
            'type' => 'ok',
            'texte' => 'Réservation annulée : pénalité ' . number_format($calcul['penalite'], 0, ',', ' ') .
                ' Ar, remboursement ' . number_format($calcul['remboursement'], 0, ',', ' ') .
                ' Ar, reste dû ' . number_format($calcul['reste_du'], 0, ',', ' ') . ' Ar.',
        ],
    ]);
});

Flight::route('POST /reserver', function (): void {
    $saisie = demande();
    $jour = jourDuFormulaire();

    try {
        $resultat = (new Reservation(Base::ouvrir()))->enregistrer($saisie, $jour);
    } catch (Throwable $e) {
        page([
            'saisie' => $saisie,
            'jour' => $jour,
            'message' => ['type' => 'erreur', 'texte' => 'Erreur lors de la réservation : ' . $e->getMessage()],
        ]);
        return;
    }

    if (isset($resultat['erreurs'])) {
        page([
            'saisie' => $saisie,
            'jour' => $jour,
            'resultat' => [
                'erreurs' => $resultat['erreurs'],
                'lignes' => [],
                'detail' => [],
                'reservable' => false,
            ],
        ]);
        return;
    }

    page([
        'saisie' => $saisie,
        'jour' => $jour,
        'message' => ['type' => 'ok', 'texte' => 'Réservation enregistrée sous le numéro ' . $resultat['id'] . '.'],
    ]);
});

Flight::start();
