<?php
require_once 'views/Composants.php';
class IntentionView
{
    public function afficher($programmes, $titreProjet, $idProgramme, $erreurs, $pays, $partenaires, $partenairesChoisis, $nouveaux = [])
    {
        $titre = 'Nouvelle intention';
        $styles = ['public/css/intention.css'];
        $scripts = ['public/js/intention.js'];

        // Après une erreur du serveur, on revient à l'étape concernée
        $etapeDepart = 0;
        if (isset($erreurs['titre']) && !isset($erreurs['programme'])) {
            $etapeDepart = 1;
        }
        if (isset($erreurs['partenaire']) && !isset($erreurs['programme']) && !isset($erreurs['titre'])) {
            $etapeDepart = 2;
        }

        require 'views/gabarit/entete.php';
?>

<main class="intention" data-etape-depart="<?= $etapeDepart ?>">

    <?php $this->afficherEntete(); ?>

    <form method="post" action="index.php?page=intention" id="formulaire-intention" novalidate>

        <?php $this->afficherEtapes(['Programme', 'Projet', 'Partenaires']); ?>

        <section class="carte">
            <?php $this->afficherEtapeProgramme($programmes, $idProgramme); ?>
            <?php $this->afficherEtapeProjet($titreProjet); ?>
            <?php $this->afficherEtapePartenaires($pays, $partenaires, $partenairesChoisis, $nouveaux); ?>
            <?php $this->afficherErreur($erreurs); ?>
        </section>

        <?php $this->afficherBarreBas(); ?>
    </form>
</main>

<?php
        require 'views/gabarit/pied.php';
    }

    // Titre de la page et indicateur d'étape
    public function afficherEntete()
    {
?>
    <div class="intention-haut">
        <div>
            <h1>Déclarer une intention</h1>
            <p class="intention-intro">Annoncez votre projet en 3 étapes. Vous pourrez le compléter ensuite.</p>
        </div>
        <span class="intention-etat" role="status" id="etat-etape">Étape 1 sur 3</span>
    </div>
<?php
    }

    // La barre de progression cliquable
    public function afficherEtapes($etapes)
    {
?>
        <ol class="ass-etapes" aria-label="Étapes du formulaire">
            <?php foreach ($etapes as $i => $nom): ?>
                <li>
                    <button type="button" class="ass-etape" data-etape="<?= $i ?>">
                        <span class="ass-rond" aria-hidden="true"><?= $i + 1 ?></span>
                        <span class="ass-texte">
                            <span class="ass-num">Étape <?= $i + 1 ?></span>
                            <span class="ass-nom"><?= $nom ?></span>
                        </span>
                    </button>
                </li>
            <?php endforeach; ?>
        </ol>
<?php
    }

    // Étape 1 : le programme
    public function afficherEtapeProgramme($programmes, $idProgramme)
    {
?>
            <div class="panneau" data-panneau="0">
                <h2>Choisissez un appel</h2>
                <p class="aide">Seuls les appels ouverts sont proposés.</p>

                <?php if (count($programmes) == 0): ?>
                    <p class="vide">Aucun appel n'est ouvert pour le moment.</p>
                <?php endif; ?>

                <div class="programmes">
                    <?php foreach ($programmes as $programme): ?>
                        <label class="programme">
                            <input type="radio" name="programme" value="<?= $programme['id_programme'] ?>"
                                   data-nom="<?= htmlspecialchars($programme['nom']) ?> <?= $programme['annee'] ?>"
                                   <?php if ($programme['id_programme'] == $idProgramme): ?>checked<?php endif; ?>>
                            <span>
                                <strong><?= htmlspecialchars($programme['nom']) ?> <?= $programme['annee'] ?></strong>
                                <span class="programme-dates">
                                    Ouvert du <?= Composants::date($programme['date_ouverture']) ?>
                                    au <?= Composants::date($programme['date_cloture']) ?>
                                </span>
                            </span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>
<?php
    }

    // Étape 2 : le titre du projet
    public function afficherEtapeProjet($titreProjet)
    {
?>
            <div class="panneau" data-panneau="1" hidden>
                <h2>Décrivez votre projet</h2>
                <p class="aide">Seul le titre est obligatoire. Le reste peut être complété plus tard.</p>

                <label for="titre" class="champ-label">Titre du projet</label>
                <input type="text" id="titre" name="titre" maxlength="255"
                       placeholder="Ex. : Irrigation intelligente en zone semi-aride"
                       value="<?= htmlspecialchars($titreProjet) ?>">
                <p class="compteur" aria-live="polite"><span id="nb-caracteres">0</span> / 255 caractères</p>
            </div>
<?php
    }

    // Étape 3 : les partenaires et le récapitulatif
    public function afficherEtapePartenaires($pays, $partenaires, $partenairesChoisis, $nouveaux)
    {
?>
            <div class="panneau" data-panneau="2" hidden>
                <h2>Partenaires et confirmation</h2>
                <p class="aide">Choisissez un pays pour voir ses partenaires. Si le vôtre n'est pas dans la liste, ajoutez-le (facultatif).</p>

                <?php $this->afficherListePays($pays, $partenaires); ?>

                <?php foreach ($pays as $p): ?>
                    <?php $this->afficherPartenairesDuPays($p, $partenaires, $partenairesChoisis, $nouveaux); ?>
                <?php endforeach; ?>

                <?php $this->afficherAjout(); ?>

                <p class="partenaires-total" role="status">
                    <strong id="nb-choisis">0</strong> partenaire(s) choisi(s) au total
                </p>

                <?php $this->afficherRecap(); ?>
            </div>
<?php
    }

    // La liste déroulante des pays, avec le nombre de partenaires de chacun
    public function afficherListePays($pays, $partenaires)
    {
?>
                <label for="pays-partenaire" class="champ-label">Pays du partenaire</label>
                <select id="pays-partenaire" class="liste-pays">
                    <option value="">Choisissez un pays</option>
                    <?php foreach ($pays as $p): ?>
                        <option value="<?= $p['id_pays'] ?>" data-nom="<?= htmlspecialchars($p['nom']) ?>">
                            <?= htmlspecialchars($p['nom']) ?> (<?= $this->compterDuPays($p['id_pays'], $partenaires) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
<?php
    }

    // Nombre de partenaires d'un pays
    public function compterDuPays($idPays, $partenaires)
    {
        $nombre = 0;
        foreach ($partenaires as $partenaire) {
            if ($partenaire['id_pays'] == $idPays) {
                $nombre++;
            }
        }
        return $nombre;
    }

    // Les partenaires d'UN pays (cette fonction sert pour chaque pays)
    public function afficherPartenairesDuPays($p, $partenaires, $partenairesChoisis, $nouveaux)
    {
        // On garde seulement les partenaires de ce pays
        $deCePays = [];
        foreach ($partenaires as $partenaire) {
            if ($partenaire['id_pays'] == $p['id_pays']) {
                $deCePays[] = $partenaire;
            }
        }
?>
                <div class="partenaires-pays" data-pays="<?= $p['id_pays'] ?>" hidden>
                    <span class="champ-label">Partenaires en <?= htmlspecialchars($p['nom']) ?></span>

                    <div class="partenaires-liste">
                        <?php foreach ($deCePays as $partenaire): ?>
                            <?php $this->afficherPartenaire($partenaire, in_array($partenaire['id_partenaire'], $partenairesChoisis)); ?>
                        <?php endforeach; ?>

                        <?php foreach ($nouveaux as $nouveau): ?>
                            <?php if ($nouveau['id_pays'] == $p['id_pays']): ?>
                                <?php $this->afficherNouveau($nouveau); ?>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>

                    <?php if (count($deCePays) == 0): ?>
                        <p class="pays-vide">Aucun partenaire enregistré dans ce pays pour le moment.</p>
                    <?php endif; ?>
                </div>
<?php
    }

    // Une case à cocher pour un partenaire existant
    public function afficherPartenaire($partenaire, $coche)
    {
?>
                        <label class="partenaire">
                            <input type="checkbox" name="partenaires[]" value="<?= $partenaire['id_partenaire'] ?>"
                                   data-nom="<?= htmlspecialchars($partenaire['nom']) ?>"
                                   <?php if ($coche): ?>checked<?php endif; ?>>
                            <span class="partenaire-nom"><?= htmlspecialchars($partenaire['nom']) ?></span>
                            <span class="partenaire-ville"><?= htmlspecialchars($partenaire['ville']) ?></span>
                            <?php if ($partenaire['verifie'] == 0): ?>
                                <span class="partenaire-badge">À vérifier</span>
                            <?php endif; ?>
                        </label>
<?php
    }

    // Un partenaire ajouté par le chercheur, réaffiché après une erreur du serveur
    // (même forme que celle créée par le JavaScript)
    public function afficherNouveau($nouveau)
    {
?>
                        <label class="partenaire">
                            <input type="checkbox" class="case-nouveau" checked data-nom="<?= htmlspecialchars($nouveau['nom']) ?>">
                            <span class="partenaire-nom"><?= htmlspecialchars($nouveau['nom']) ?></span>
                            <span class="partenaire-ville"><?= htmlspecialchars($nouveau['ville']) ?></span>
                            <span class="partenaire-badge">Nouveau</span>
                            <input type="hidden" name="nouveaux_noms[]" value="<?= htmlspecialchars($nouveau['nom']) ?>">
                            <input type="hidden" name="nouveaux_villes[]" value="<?= htmlspecialchars($nouveau['ville']) ?>">
                            <input type="hidden" name="nouveaux_pays[]" value="<?= htmlspecialchars($nouveau['id_pays']) ?>">
                        </label>
<?php
    }

    // Le petit formulaire « Ajouter un partenaire » (caché tant qu'aucun pays n'est choisi)
    public function afficherAjout()
    {
?>
                <div class="ajout" id="zone-ajout" hidden>
                    <p class="ajout-question">
                        Votre partenaire n'est pas dans la liste ?
                        <button type="button" class="bouton-lien" id="ouvrir-ajout">+ Ajouter un partenaire</button>
                    </p>

                    <div class="ajout-formulaire" id="formulaire-ajout" hidden>
                        <p class="ajout-titre">Nouveau partenaire en <span id="ajout-pays"></span></p>
                        <div class="ajout-champs">
                            <div>
                                <label for="nouveau-nom" class="champ-label">Nom de l'organisme</label>
                                <input type="text" id="nouveau-nom" maxlength="200" placeholder="Ex. : Université de Sfax">
                            </div>
                            <div>
                                <label for="nouveau-ville" class="champ-label">Ville</label>
                                <input type="text" id="nouveau-ville" maxlength="100" placeholder="Ex. : Sfax">
                            </div>
                        </div>
                        <p class="ajout-erreur" id="erreur-ajout" role="alert" hidden></p>
                        <div class="ajout-boutons">
                            <button type="button" class="bouton-clair" id="annuler-ajout">Annuler</button>
                            <button type="button" class="bouton-fonce" id="valider-ajout">Ajouter ce partenaire</button>
                        </div>
                    </div>
                </div>
<?php
    }

    // Le récapitulatif (rempli par le JavaScript)
    public function afficherRecap()
    {
?>
                <div class="recap">
                    <p class="recap-titre">Récapitulatif</p>
                    <dl>
                        <dt>Programme</dt>
                        <dd id="recap-programme">Non choisi</dd>
                        <dt>Titre</dt>
                        <dd id="recap-titre">Non renseigné</dd>
                        <dt>Partenaires</dt>
                        <dd id="recap-partenaires">Aucun</dd>
                    </dl>
                </div>
<?php
    }

    // Message d'erreur envoyé par le serveur
    public function afficherErreur($erreurs)
    {
        $texte = $erreurs['programme'] ?? $erreurs['titre'] ?? $erreurs['partenaire'] ?? '';
?>
            <p class="erreur" role="alert" id="erreur-etape" <?php if ($texte == ''): ?>hidden<?php endif; ?>><?= $texte ?></p>
<?php
    }

    // Barre du bas : reste visible quand on défile
    public function afficherBarreBas()
    {
?>
        <div class="barre-bas">
            <button type="button" class="bouton-clair" id="bouton-precedent">Précédent</button>
            <span class="barre-droite">
                <a href="index.php?page=mes-projets" class="bouton-clair">Annuler</a>
                <button type="button" class="bouton-vert" id="bouton-suivant">Suivant</button>
            </span>
        </div>
<?php
    }
}
