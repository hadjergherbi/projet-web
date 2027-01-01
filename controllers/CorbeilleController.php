<?php
require_once 'controllers/Controleur.php';
require_once 'models/CorbeilleModel.php';
require_once 'views/CorbeilleView.php';

// La corbeille : seul le super administrateur peut restaurer ou effacer vraiment
class CorbeilleController extends Controleur
{
    public function index()
    {
        $this->exigerRole(['super_admin']);
        $modele = new CorbeilleModel();
        $types = array_column($modele->types, 'nom', 'table');

        if ($this->formulaireEnvoye()) {
            $this->traiter($modele, $types);
        }

        $filtres = $this->lireChoix(['type' => $types]);
        $vue = new CorbeilleView();
        $vue->afficher([
            'filtres' => $filtres,
            'types' => $types,
            'lignes' => $modele->lister($filtres['type']),
            'message' => $this->lireMessage(),
            'erreur' => $this->lireMessage('erreur')
        ]);
    }

    public function traiter($modele, $types)
    {
        $c = $this->lireChamps($_POST, ['type', 'id', 'action']);

        // Le type sert à écrire le nom de la table : il doit être dans notre liste
        $element = isset($types[$c['type']]) ? $modele->trouver($c['type'], (int) $c['id']) : false;
        if (!$element) {
            $this->aller('corbeille');
        }

        if ($c['action'] == 'restaurer') {
            $erreur = $modele->restaurer($element);
            $journal = 'restauration';
            $message = '« ' . $element['nom'] . ' » est restauré.';
        } else {
            $erreur = $modele->effacer($element);
            $journal = 'suppression_definitive';
            $message = '« ' . $element['nom'] . ' » est supprimé définitivement.';
        }

        if ($erreur != '') {
            $_SESSION['erreur'] = $erreur;
            $this->aller('corbeille');
        }
        $this->noter($journal, $element['id'], $element['type'], $element['nom']);
        $this->reussite($message, 'corbeille');
    }
}
