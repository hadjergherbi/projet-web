<?php
require_once 'controllers/Controleur.php';
require_once 'models/StatistiquesModel.php';
require_once 'models/NationalModel.php';
require_once 'models/ProjetModel.php';
require_once 'views/AdminView.php';

// Le tableau de bord national (l'accueil du ministère)
class AdminController extends Controleur
{
    public function index()
    {
        $this->exigerMinistere();

        // Les projets soumis dont l'appel est clos passent en évaluation
        $modeleProjet = new ProjetModel();
        $modeleProjet->mettreAJourEvaluations();

        $modeleNational = new NationalModel();
        $vue = new AdminView();
        $listes = [
            'annee' => $this->dernieresAnnees(),
            'region' => $this->enListe($modeleNational->getRegions()),
            'par' => $vue->choixRepartition
        ];
        $f = $this->lireChoix($listes);
        $f['par'] = $f['par'] ?: 'programme';   // ?: donne la valeur de droite si celle de gauche est vide

        $modele = new StatistiquesModel();
        $anneeCourante = (int) date('Y');
        $donnees = [
            'filtres' => $f,
            'listes' => $listes,
            'chiffres' => $modele->getChiffres($f['annee'], $f['region']),
            'repartition' => $modele->getRepartition($f['par'], $f['annee'], $f['region']),
            'evolution' => $modele->getEvolution($anneeCourante - 4, $anneeCourante, $f['region']),
            'parPays' => $modele->getPartenaires('pays', $f['annee'], $f['region']),
            'parRegion' => $modele->getPartenaires('region', $f['annee'], $f['region'])
        ];

        // Appel Ajax (&partiel=1) : on renvoie seulement le contenu, sans le menu
        if (isset($_GET['partiel'])) {
            $vue->afficherContenu($donnees);
        } else {
            $vue->afficher($donnees);
        }
    }
}
