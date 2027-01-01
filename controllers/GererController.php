<?php
require_once 'controllers/Controleur.php';

// La classe mère des pages « une liste + un formulaire » :
// programmes, établissements, gestionnaires et administrateurs.
// Chaque page donne ses champs, et écrit seulement verifier() et enregistrer().
class GererController extends Controleur
{
    public $page;            // la page dans l'adresse, par exemple 'programmes'
    public $champs;          // les champs du formulaire
    public $modele;
    public $vue;

    // $listes : les choix des filtres et des listes déroulantes du formulaire
    public function gerer($listesFiltres, $listes = [])
    {
        // &modifier=5 : modifier la ligne 5. &modifier=0 : ajouter. Rien : le formulaire est fermé.
        $id = isset($_GET['modifier']) ? (int) $_GET['modifier'] : -1;
        $saisie = $this->lireDepart($id);
        $erreur = '';

        if ($this->formulaireEnvoye()) {
            if (($_POST['action'] ?? '') == 'supprimer') {
                $this->supprimer((int) ($_POST['id'] ?? 0));
            }
            $saisie = $this->lireChamps($_POST, $this->champs);
            $erreur = $this->verifier($saisie, $id);
            if ($erreur == '') {
                $this->enregistrer($saisie, $id);
            }
        }

        $filtres = $this->lireChoix($listesFiltres);
        $this->vue->afficher([
            'page' => $this->page,
            'id' => $id,
            'saisie' => $saisie,
            'erreur' => $erreur,
            'filtres' => $filtres,
            'listes' => $listesFiltres + $listes,
            'lignes' => $this->modele->lister($filtres),
            'message' => $this->lireMessage(),
            'lien' => $this->lireMessage('lien')
        ]);
    }

    // Les valeurs du formulaire quand on l'ouvre : vides, ou celles de la base
    public function lireDepart($id)
    {
        $vides = array_fill_keys($this->champs, '');
        if ($id <= 0) {
            return $vides;
        }
        $ligne = $this->modele->trouver($id);
        if (!$ligne) {
            $this->aller($this->page);
        }
        // On garde seulement les colonnes qui sont dans le formulaire
        return array_intersect_key($ligne, $vides);
    }

    // Suppression logique : la ligne reste dans la base, et le super admin la voit dans la corbeille
    public function supprimer($id)
    {
        $ligne = $this->modele->trouver($id);
        if ($ligne) {
            // « PRIMA 2026 » pour un appel, seulement le nom pour un établissement
            $nom = trim($ligne['nom'] . ' ' . ($ligne['annee'] ?? ''));
            $this->modele->supprimer($id);
            $this->noter('suppression', $id, $this->modele->table, $nom);
            $this->reussite('« ' . $nom . ' » est supprimé.', $this->page);
        }
        $this->aller($this->page);
    }
}
