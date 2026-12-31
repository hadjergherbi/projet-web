<?php
require_once 'models/GestionModel.php';
require_once 'views/GestionTableauView.php';
require_once 'views/GestionComptesView.php';

// L'espace du gestionnaire d'établissement
class GestionController
{
    // Les motifs possibles d'un refus d'inscription
    public $motifs = [
        'hors_etablissement' => 'Ne fait pas partie de l\'établissement',
        'email_non_institutionnel' => 'Adresse e-mail non institutionnelle',
        'doublon' => 'Compte en double',
        'autre' => 'Autre'
    ];

    // Vérifie que c'est bien un gestionnaire, et renvoie son établissement.
    // Toutes les pages de l'espace commenceront par cette vérification.
    public function verifierGestionnaire()
    {
        if (($_SESSION['role'] ?? '') != 'gestionnaire') {
            header('Location: index.php?page=connexion');
            exit;
        }

        $modele = new GestionModel();
        $etablissement = $modele->getEtablissement($_SESSION['id_utilisateur']);

        // Un gestionnaire sans établissement ne peut rien voir
        if (!$etablissement) {
            header('Location: index.php');
            exit;
        }
        return $etablissement;
    }

    //  Le tableau de bord 
    public function tableau()
    {
        $etablissement = $this->verifierGestionnaire();
        $idEtab = $etablissement['id_etablissement'];
        $modele = new GestionModel();

        // La période choisie : cette année, l'année dernière, ou « tout » (= 0)
        $anneeCourante = (int) date('Y');
        $periode = $_GET['periode'] ?? $anneeCourante;
        if ($periode == 'tout') {
            $annee = 0;
        } elseif ($periode == $anneeCourante - 1) {
            $annee = $anneeCourante - 1;
        } else {
            $annee = $anneeCourante;
        }

        // Les chiffres de la période, et ceux de l'année d'avant pour les flèches ▲ ▼
        $chiffres = $modele->getChiffres($idEtab, $annee);
        $avant = null;
        if ($annee != 0) {
            $avant = $modele->getChiffres($idEtab, $annee - 1);
        }

        // Le graphique par mois montre toujours une année précise
        $anneeGraphique = ($annee == 0) ? $anneeCourante : $annee;

        $donnees = [
            'etablissement' => $etablissement,
            'annee' => $annee,
            'anneeCourante' => $anneeCourante,
            'anneeGraphique' => $anneeGraphique,
            'chiffres' => $chiffres,
            'avant' => $avant,
            'chercheurs' => $modele->compterChercheurs($idEtab),
            'tauxNational' => $modele->getTauxNational(),
            'enAttente' => $modele->compterInscriptionsEnAttente($idEtab),
            'pasPrets' => $modele->compterPasPrets($idEtab),
            'bloques' => $modele->compterBloques($idEtab),
            'mois' => $modele->getSoumisParMois($idEtab, $anneeGraphique),
            'causes' => $modele->getCauses($idEtab, $annee),
            'appels' => $modele->getAppelsOuverts($idEtab),
            'echeances' => $this->preparerEcheances($modele->getAppelsOuverts($idEtab), $modele->getResultatsAVenir($idEtab)),
            'chercheursActifs' => $modele->getChercheursActifs($idEtab)
        ];

        $vue = new GestionTableauView();
        $vue->afficher($donnees);
    }

    // Les échéances : les clôtures d'appels et les dates de résultats, triées par date
    public function preparerEcheances($appels, $resultats)
    {
        $echeances = [];

        foreach ($appels as $appel) {
            $pasPrets = $appel['nb_projets'] - $appel['nb_preparation'] - $appel['nb_soumis'];
            $echeances[] = [
                'date' => $appel['date_cloture'],
                'type' => 'cloture',
                'titre' => 'Clôture ' . $appel['nom'] . ' ' . $appel['annee'],
                'texte' => $appel['nb_projets'] . ' projet(s), dont ' . $pasPrets . ' pas encore prêt(s)'
            ];
        }

        foreach ($resultats as $resultat) {
            $echeances[] = [
                'date' => $resultat['date_resultats'],
                'type' => 'resultats',
                'titre' => 'Résultats ' . $resultat['nom'] . ' ' . $resultat['annee'],
                'texte' => $resultat['nb_evaluation'] . ' projet(s) en évaluation'
            ];
        }

        // usort trie le tableau ; la fonction compare deux échéances par leur date
        usort($echeances, function ($a, $b) {
            return strcmp($a['date'], $b['date']);
        });

        // On garde les 4 premières
        return array_slice($echeances, 0, 4);
    }

    //  Les comptes à valider 
    public function comptes()
    {
        $etablissement = $this->verifierGestionnaire();
        $idEtab = $etablissement['id_etablissement'];
        $modele = new GestionModel();
        $retour = 'Location: index.php?page=gestion-comptes';

        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $action = $_POST['action'] ?? '';

            // 1. Valider un seul compte
            if ($action == 'valider') {
                $id = $_POST['id'] ?? 0;
                if ($modele->validerCompte($id, $idEtab, $_SESSION['id_utilisateur'])) {
                    $_SESSION['message'] = 'Compte validé. Le chercheur peut maintenant se connecter.';
                } else {
                    $_SESSION['message'] = 'Ce compte ne peut pas être validé (e-mail non confirmé ou déjà traité).';
                }
                header($retour);
                exit;
            }

            // 2. Valider tous les comptes cochés
            if ($action == 'valider_selection') {
                $ids = $_POST['ids'] ?? [];
                $nombre = 0;
                if (is_array($ids)) {
                    foreach ($ids as $id) {
                        if ($modele->validerCompte($id, $idEtab, $_SESSION['id_utilisateur'])) {
                            $nombre++;
                        }
                    }
                }
                $_SESSION['message'] = $nombre . ' compte(s) validé(s).';
                header($retour);
                exit;
            }

            // 3. Refuser un compte, avec un motif
            if ($action == 'refuser') {
                $id = $_POST['id'] ?? 0;
                $motif = $_POST['motif'] ?? '';
                $precision = trim($_POST['precision'] ?? '');

                if (!isset($this->motifs[$motif])) {
                    $_SESSION['message'] = 'Choisissez le motif du refus.';
                } else {
                    // Ce texte est rangé dans journal.details
                    $details = $this->motifs[$motif];
                    if ($precision != '') {
                        $details .= ' — ' . mb_substr($precision, 0, 500);
                    }
                    if ($modele->refuserCompte($id, $idEtab, $_SESSION['id_utilisateur'], $details)) {
                        $_SESSION['message'] = 'Inscription refusée.';
                    } else {
                        $_SESSION['message'] = 'Ce compte a déjà été traité.';
                    }
                }
                header($retour);
                exit;
            }
        }

        // L'onglet ouvert : attente (par défaut), valides ou refuses
        $onglets = ['attente' => 'en_attente', 'valides' => 'valide', 'refuses' => 'refuse'];
        $onglet = $_GET['onglet'] ?? 'attente';
        if (!isset($onglets[$onglet])) {
            $onglet = 'attente';
        }

        // Le message est affiché une seule fois
        $message = $_SESSION['message'] ?? '';
        unset($_SESSION['message']);

        $donnees = [
            'etablissement' => $etablissement,
            'onglet' => $onglet,
            'compteurs' => $modele->compterComptes($idEtab),
            'comptes' => $modele->getComptes($idEtab, $onglets[$onglet]),
            'motifs' => $this->motifs,
            'message' => $message
        ];

        $vue = new GestionComptesView();
        $vue->afficher($donnees);
    }
}