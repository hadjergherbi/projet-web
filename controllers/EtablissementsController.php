<?php
require_once 'controllers/GererController.php';
require_once 'models/EtablissementModel.php';
require_once 'models/NationalModel.php';
require_once 'views/EtablissementsView.php';

// La page « Établissements » du ministère
class EtablissementsController extends GererController
{
    public $page = 'etablissements';
    public $champs = ['nom', 'ville', 'id_wilaya', 'domaine_email'];

    public function index()
    {
        $this->exigerMinistere();
        $this->modele = new EtablissementModel();
        $this->vue = new EtablissementsView();
        $modeleNational = new NationalModel();

        $this->gerer(
            ['region' => $this->enListe($modeleNational->getRegions())],
            ['wilaya' => array_column($this->modele->getWilayas(), 'nom', 'id_wilaya')]
        );
    }

    public function verifier($s, $id)
    {
        if ($s['nom'] == '' || $s['ville'] == '' || mb_strlen($s['nom']) > 150 || mb_strlen($s['ville']) > 100) {
            return 'Écrivez le nom (150 caractères au maximum) et la ville (100 au maximum).';
        }
        if (!in_array($s['id_wilaya'], array_column($this->modele->getWilayas(), 'id_wilaya'))) {
            return 'Choisissez une wilaya dans la liste.';
        }
        // Un domaine : des lettres, des chiffres, des points et des tirets, par exemple usthb.dz
        if (!preg_match('/^[a-z0-9.-]+\.[a-z]{2,}$/i', $s['domaine_email']) || strlen($s['domaine_email']) > 100) {
            return 'Écrivez le domaine sans le signe @, par exemple usthb.dz.';
        }
        if ($this->modele->existe($s['nom'], $id)) {
            return 'Cet établissement existe déjà (il est peut-être dans la corbeille).';
        }
        return $this->verifierLogo($_FILES['logo'] ?? null);
    }

    // Le logo est facultatif. getimagesize() regarde le contenu : un faux fichier image est refusé.
    public function verifierLogo($fichier)
    {
        if ($fichier == null || $fichier['error'] == UPLOAD_ERR_NO_FILE) {
            return '';
        }
        if ($fichier['error'] != UPLOAD_ERR_OK || $fichier['size'] > 500 * 1024) {
            return 'Le logo est trop lourd (500 Ko au maximum).';
        }
        $image = getimagesize($fichier['tmp_name']);
        if (!$image || !in_array($image['mime'], ['image/png', 'image/jpeg'])) {
            return 'Le logo doit être une image PNG ou JPG.';
        }
        return '';
    }

    public function enregistrer($s, $id)
    {
        $s['domaine_email'] = strtolower($s['domaine_email']);
        $nouvelId = $this->modele->enregistrer($s, $id);

        // verifierLogo() a déjà contrôlé le fichier
        $logo = $_FILES['logo'] ?? null;
        if ($logo && $logo['error'] == UPLOAD_ERR_OK) {
            $type = getimagesize($logo['tmp_name'])['mime'];
            $this->modele->changerLogo($nouvelId, file_get_contents($logo['tmp_name']), $type);
        }

        $this->noter($id > 0 ? 'modification' : 'ajout', $nouvelId, 'etablissement', $s['nom']);
        $this->reussite($s['nom'] . ($id > 0 ? ' est modifié.' : ' est ajouté. Créez maintenant son gestionnaire.'), $this->page);
    }

    // index.php?page=logo&id=3 renvoie l'image (elle est rangée dans la base)
    public function logo()
    {
        $modele = new EtablissementModel();
        $logo = $modele->getLogo((int) ($_GET['id'] ?? 0));
        if (!$logo) {
            http_response_code(404);
            exit;
        }
        header('Content-Type: ' . $logo['logo_type']);
        print $logo['logo'];   // le contenu brut de l'image, pas du HTML
        exit;
    }
}
