<?php
require_once 'controllers/Controleur.php';
require_once 'models/JournalModel.php';
require_once 'views/JournalView.php';

// La page « Journal » du ministère (lecture seule)
class JournalController extends Controleur
{
    public $parPage = 20;
    public $roles = ['admin' => 'Ministère', 'gestionnaire' => 'Gestionnaire', 'porteur' => 'Chercheur'];

    public function index()
    {
        $this->exigerMinistere();
        $modele = new JournalModel();
        $listes = ['action' => Listes::ACTIONS, 'role' => $this->roles];
        $filtres = $this->lireChoix($listes);

        // ceil arrondit vers le haut : 45 actions = 3 pages de 20
        $nbPages = max(1, (int) ceil($modele->compter($filtres) / $this->parPage));
        $page = min(max(1, (int) ($_GET['p'] ?? 1)), $nbPages);

        $vue = new JournalView();
        $vue->afficher([
            'filtres' => $filtres,
            'listes' => $listes,
            'lignes' => $modele->lister($filtres, $page, $this->parPage),
            'page' => $page,
            'nbPages' => $nbPages
        ]);
    }
}
