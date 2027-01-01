<?php
require_once 'controllers/GererController.php';
require_once 'models/ProgrammeModel.php';
require_once 'views/ProgrammesView.php';

// La page « Programmes et appels » du ministère
class ProgrammesController extends GererController
{
    public $page = 'programmes';
    public $champs = ['nom', 'organisme', 'annee', 'date_ouverture', 'date_cloture', 'date_resultats', 'description'];

    public function index()
    {
        $this->exigerMinistere();
        $this->modele = new ProgrammeModel();
        $this->vue = new ProgrammesView();

        $etats = ['Ouvert', 'À venir', 'Clos'];
        $annees = $this->modele->getAnnees();
        $this->gerer([
            'etat' => array_combine($etats, $etats),
            'annee' => array_combine($annees, $annees)
        ]);
    }

    // Renvoie le message d'erreur, ou '' si tout va bien
    public function verifier($s, $id)
    {
        if ($s['nom'] == '' || $s['organisme'] == '' || mb_strlen($s['nom']) > 150 || mb_strlen($s['organisme']) > 150) {
            return 'Écrivez le programme et l\'organisme (150 caractères au maximum).';
        }
        // ctype_digit : seulement des chiffres
        if (!ctype_digit($s['annee']) || $s['annee'] < 2000 || $s['annee'] > 2100) {
            return 'Écrivez une année, par exemple ' . date('Y') . '.';
        }
        if (!$this->estUneDate($s['date_ouverture']) || !$this->estUneDate($s['date_cloture'])) {
            return 'Indiquez la date d\'ouverture et la date de clôture.';
        }
        if ($s['date_cloture'] < $s['date_ouverture']) {
            return 'La clôture doit être après l\'ouverture.';
        }
        if ($s['date_resultats'] != '' && (!$this->estUneDate($s['date_resultats']) || $s['date_resultats'] < $s['date_cloture'])) {
            return 'Les résultats doivent être après la clôture.';
        }
        if ($this->modele->existe($s['nom'], $s['annee'], $id)) {
            return 'Cet appel existe déjà pour ' . $s['annee'] . ' (il est peut-être dans la corbeille).';
        }
        return '';
    }

    public function enregistrer($s, $id)
    {
        $nouvelId = $this->modele->enregistrer($s, $id);
        $this->noter($id > 0 ? 'modification' : 'ajout', $nouvelId, 'programme', $s['nom'] . ' ' . $s['annee']);
        $this->reussite('L\'appel ' . $s['nom'] . ' ' . $s['annee'] . ($id > 0 ? ' est modifié.' : ' est ajouté.'), $this->page);
    }
}
