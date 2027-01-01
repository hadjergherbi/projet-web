<?php
require_once 'controllers/FicheController.php';
require_once 'models/NationalModel.php';
require_once 'views/NationalView.php';
require_once 'views/FicheNationaleView.php';

// L'espace du ministère : consulter les projets de tous les établissements
class NationalController extends FicheController
{
    // Nombre de projets par page du tableau
    public $parPage = 10;

    public $resultats = [
        'accepte' => 'Accepté', 'refuse' => 'Refusé',
        'attente' => 'En attente de décision', 'non_concretise' => 'Non concrétisé'
    ];

    //  Le tableau national 
    public function index()
    {
        $this->exigerMinistere();
        $modele = new NationalModel();
        $modeleProjet = new ProjetModel();
        $modeleProjet->mettreAJourEvaluations();

        $filtres = $this->lireFiltres();
        $resume = $modele->getResume($filtres);

        // L'export contient tous les projets trouvés, pas seulement la page affichée
        if (isset($_GET['export'])) {
            $this->exporter($modele->getProjets($filtres, 1, max(1, $resume['total'])));
        }

        // Combien de pages ? ceil arrondit vers le haut : 23 projets = 3 pages
        $nbPages = max(1, (int) ceil($resume['total'] / $this->parPage));
        // La page demandée doit être entre 1 et la dernière
        $page = min(max(1, (int) ($_GET['p'] ?? 1)), $nbPages);

        // Combien de projets d'anciens appels sont cachés avec ces mêmes filtres ?
        $caches = 0;
        if ($filtres['anciens'] != '1') {
            $avecAnciens = $filtres;
            $avecAnciens['anciens'] = '1';
            $caches = $modele->getResume($avecAnciens)['total'] - $resume['total'];
        }

        // On garde l'adresse en session : la fiche s'en sert pour son lien « Retour »
        $_SESSION['retour_national'] = 'index.php?' . http_build_query(['page' => 'national', 'p' => $page] + $filtres);

        $donnees = [
            'filtres' => $filtres,
            'resume' => $resume,
            'caches' => $caches,
            'projets' => $modele->getProjets($filtres, $page, $this->parPage),
            'page' => $page,
            'nbPages' => $nbPages
        ];

        $vue = new NationalView();

        // Appel Ajax (&partiel=1) : on renvoie seulement les résultats, pas toute la page
        if (isset($_GET['partiel'])) {
            $vue->afficherResultats($donnees);
            return;
        }

        $donnees['listes'] = [
            'region' => $this->enListe($modele->getRegions()),
            'etablissement' => $this->enListe($modele->getEtablissements()),
            'programme' => $this->enListe($modele->getProgrammes()),
            'portee' => Listes::PORTEES,
            'type' => Listes::TYPES,
            'etape' => Listes::ETAPES,
            'resultat' => $this->resultats
        ];
        $vue->afficher($donnees);
    }

    public function exporter($projets)
    {
        $lignes = [];
        foreach ($projets as $p) {
            $lignes[] = [
                $p['titre'], $p['prenom'] . ' ' . $p['nom'], $p['etablissement'], $p['region'],
                $p['programme'], $p['annee'],
                Listes::PORTEES[$p['portee']] ?? '', Listes::TYPES[$p['type']] ?? '', $p['budget'] === null ? '' : (int) $p['budget'],
                Composants::statutProjet($p)[0],
                $p['date_soumission'] ? Composants::date($p['date_soumission']) : ''
            ];
        }
        $this->exporterCsv('projets-nationaux',
            ['Titre', 'Porteur', 'Établissement', 'Région', 'Programme', 'Année', 'National ou international',
             'Type', 'Budget (DA)', 'Statut', 'Soumis le'], $lignes);
    }

    // Lit les filtres dans l'adresse. Un filtre absent vaut '' (= pas de filtre).
    public function lireFiltres()
    {
        $noms = ['recherche', 'region', 'etablissement', 'programme', 'portee', 'type',
                 'etape', 'resultat', 'du', 'au', 'anciens'];
        $filtres = $this->lireChamps($_GET, $noms);

        // Une date mal écrite est ignorée
        foreach (['du', 'au'] as $date) {
            if (!$this->estUneDate($filtres[$date])) {
                $filtres[$date] = '';
            }
        }
        return $filtres;
    }

    //  La fiche d'un projet (lecture seule) 
    public function fiche()
    {
        $this->exigerMinistere();
        $modele = new NationalModel();
        $idProjet = $_GET['id'] ?? 0;

        $projet = $modele->getProjet($idProjet);
        if (!$projet) {
            $this->aller('national');
        }

        $this->telecharger($idProjet, 'national-projet');

        $vue = new FicheNationaleView();
        $retour = $_SESSION['retour_national'] ?? 'index.php?page=national';
        $vue->afficherFiche($projet, $this->lireDetails($idProjet), $retour);
    }
}
