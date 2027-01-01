<?php
require_once 'controllers/Controleur.php';
require_once 'models/CausesModel.php';
require_once 'models/NationalModel.php';
require_once 'views/CausesView.php';

// La page « Causes d'échec » du ministère
class CausesController extends Controleur
{
    public function index()
    {
        $this->exigerMinistere();

        $modele = new CausesModel();
        $modeleNational = new NationalModel();
        $vue = new CausesView();

        // Les choix des listes déroulantes : [valeur => texte]
        $programmes = $modele->getNomsProgrammes();
        $listes = [
            'annee' => $this->dernieresAnnees(),
            'programme' => array_combine($programmes, $programmes),
            'etablissement' => $this->enListe($modeleNational->getEtablissements()),
            'sujet' => $vue->sujets,
            'par' => ['programme' => 'Programmes', 'etablissement' => 'Établissements']
        ];
        $f = $this->lireChoix($listes);
        $f['par'] = $f['par'] ?: 'programme';

        $donnees = [
            'filtres' => $f,
            'listes' => $listes,
            'chiffres' => $modele->getChiffres($f),
            'causes' => $modele->getCauses($f),
            'arrets' => $modele->getArrets($f),
            'comparaison' => $modele->getComparaison($f['par'], $f),
            'avis' => $modele->getAvis($f, $f['sujet'])
        ];

        // Appel Ajax (&partiel=1) : seulement le contenu
        if (isset($_GET['partiel'])) {
            $vue->afficherContenu($donnees);
        } else {
            $vue->afficher($donnees);
        }
    }
}
