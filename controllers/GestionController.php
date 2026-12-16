<?php
require_once 'models/GestionModel.php';
require_once 'views/GestionTableauView.php';

// L'espace du gestionnaire d'établissement
class GestionController
{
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
}