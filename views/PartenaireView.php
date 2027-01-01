<?php
require_once 'views/Composants.php';
require_once 'views/PartenairesView.php';

// La fiche d'un partenaire.
// « extends PartenairesView » : on récupère afficherStatut() (qui vient de NationalView).
class PartenaireView extends PartenairesView
{
    public function afficherPartenaire($d)
    {
        $titre = $d['partenaire']['nom'];
        $styles = ['public/css/national.css', 'public/css/partenaire.css'];
        $scripts = ['public/js/partenaire.js'];
        require 'views/gabarit/entete.php';
?>
<main class="page-chercheur n-page">
    <a href="index.php?page=partenaires" class="n-retour">Retour aux partenaires</a>
    <?php $this->afficherHaut($d['partenaire']); ?>

    <?php Composants::reussite($d['message']); ?>

    <?php if ($d['ministere'] && !$d['partenaire']['verifie']): ?>
        <?php $this->afficherVerification($d); ?>
    <?php endif; ?>

    <?php $this->afficherChiffres($d['projets']); ?>
    <?php $this->afficherProjets($d['projets'], $d['ministere']); ?>

    <?php if ($d['ministere'] && $d['partenaire']['verifie']): ?>
        <?php $this->afficherCorrection($d); ?>
    <?php endif; ?>
    <?php if (!$d['ministere']): ?>
        <p class="n-note">Ces chiffres concernent seulement les projets de votre établissement.</p>
    <?php endif; ?>
</main>
<?php
        require 'views/gabarit/pied.php';
    }

    // ---------- Le nom, la ville, le pays ----------

    public function afficherHaut($p)
    {
?>
<div class="page-haut">
    <div>
        <h1><?= htmlspecialchars($p['nom']) ?></h1>
        <p class="page-sous-titre"><?= htmlspecialchars($p['ville'] . ', ' . $p['pays']) ?> (<?= Listes::CONTINENTS[$p['continent']] ?>)</p>
    </div>
    <?php if ($p['verifie']): ?>
        <?php Composants::pastilleEtat('Vérifié', '#059669'); ?>
    <?php else: ?>
        <?php Composants::pastilleEtat('À vérifier', '#D97706'); ?>
    <?php endif; ?>
</div>
<?php
    }

    // ---------- Les 4 chiffres ----------

    public function afficherChiffres($projets)
    {
        $etapes = array_column($projets, 'etape_actuelle');
        $soumis = count(array_intersect($etapes, Listes::APRES_SOUMISSION));
        $acceptes = count(array_keys($etapes, 'accepte'));
        // Les projets vont du plus récent au plus ancien : end() donne le dernier, donc le premier projet commun
        $premiere = (count($projets) > 0) ? date('Y', strtotime(end($projets)['date_creation'])) : '—';
?>
<div class="f-chiffres">
    <?php $this->afficherChiffre('Projets communs', count($projets)); ?>
    <?php $this->afficherChiffre('Soumis', $soumis); ?>
    <?php $this->afficherChiffre('Acceptés', $acceptes); ?>
    <?php $this->afficherChiffre('Première collaboration', $premiere); ?>
</div>
<?php
    }

    public function afficherChiffre($nom, $valeur)
    {
?>
<div class="carte f-chiffre">
    <span class="n-petit"><?= $nom ?></span>
    <strong><?= $valeur ?></strong>
</div>
<?php
    }

    // ---------- Les projets communs ----------

    public function afficherProjets($projets, $ministere)
    {
        // Chaque rôle a sa propre fiche projet
        $pageFiche = $ministere ? 'national-projet' : 'gestion-projet';

        if (count($projets) == 0) {
?>
<p class="n-vide">Aucun projet avec ce partenaire.</p>
<?php
            return;
        }
?>
<section class="carte">
    <h2 class="f-titre">Projets communs</h2>
    <div class="n-cadre">
        <table class="n-tableau">
            <?php Composants::enTetes(['Projet', 'Établissement algérien', 'Programme', 'État']); ?>
            <tbody>
                <?php foreach ($projets as $projet): ?>
                    <tr>
                        <td>
                            <a href="index.php?page=<?= $pageFiche ?>&id=<?= $projet['id_projet'] ?>" class="n-titre"><?= htmlspecialchars($projet['titre']) ?></a>
                            <span class="n-petit"><?= htmlspecialchars($projet['porteur']) ?></span>
                        </td>
                        <td><?= htmlspecialchars($projet['etablissement']) ?></td>
                        <td><?= htmlspecialchars($projet['programme']) ?> <?= $projet['annee'] ?></td>
                        <td><?php $this->afficherStatut($projet); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php
    }

    // ---------- La vérification (partenaire pas encore vérifié) ----------

    public function afficherVerification($d)
    {
?>
<section class="carte n-bloc f-verifier">
    <div>
        <h2>Ce partenaire est-il nouveau ?</h2>
        <?php if (count($d['projets']) > 0): ?>
            <?php $premier = end($d['projets']); ?>
            <p class="n-petit">Ajouté avec le projet de <?= htmlspecialchars($premier['porteur']) ?>, <?= htmlspecialchars($premier['etablissement']) ?>.</p>
        <?php endif; ?>
    </div>
    <div class="f-choix">
        <?php $this->afficherChoix('enregistrer', 'Oui, il est nouveau', 'Je vérifie son nom et je le valide', $d['ouvert']); ?>
        <?php $this->afficherChoix('remplacer', 'Non, il existe déjà', 'Il a été écrit autrement', $d['ouvert']); ?>
    </div>
    <?php $this->afficherFormulaire($d, 'Valider ce partenaire'); ?>
    <?php $this->afficherRemplacement($d); ?>
</section>
<?php
    }

    // Un grand bouton. data-ouvre contient l'identifiant du formulaire à montrer (voir partenaire.js)
    public function afficherChoix($formulaire, $texte, $aide, $ouvert)
    {
?>
<button type="button" class="f-bouton" data-ouvre="<?= $formulaire ?>" aria-pressed="<?= $formulaire == $ouvert ? 'true' : 'false' ?>">
    <strong><?= $texte ?></strong>
    <span class="n-petit"><?= $aide ?></span>
</button>
<?php
    }

    // ---------- La correction (partenaire déjà vérifié) ----------

    public function afficherCorrection($d)
    {
?>
<section class="carte n-bloc">
    <div class="f-ligne">
        <div>
            <h2>Une erreur dans le nom, la ville ou le pays ?</h2>
            <p class="n-petit">La correction s'applique à tous les projets.</p>
        </div>
        <button type="button" class="bouton-clair" data-ouvre="enregistrer" aria-pressed="<?= $d['ouvert'] != '' ? 'true' : 'false' ?>">Corriger</button>
    </div>
    <?php $this->afficherFormulaire($d, 'Enregistrer'); ?>
</section>
<?php
    }

    // ---------- Les deux formulaires ----------

    // Nom, ville, pays : sert à valider ET à corriger. Il est caché tant qu'on n'a pas cliqué.
    public function afficherFormulaire($d, $texteBouton)
    {
        $s = $d['saisie'];
        $visible = ($d['ouvert'] == 'enregistrer');
?>
<form method="post" action="index.php?page=partenaire&id=<?= $d['partenaire']['id_partenaire'] ?>" class="f-form" id="enregistrer" <?php if (!$visible): ?>hidden<?php endif; ?>>
    <input type="hidden" name="action" value="enregistrer">
    <div class="f-champs">
        <div class="n-champ">
            <label for="nom">Nom</label>
            <input type="text" id="nom" name="nom" maxlength="200" required value="<?= htmlspecialchars($s['nom']) ?>">
        </div>
        <div class="n-champ">
            <label for="ville">Ville</label>
            <input type="text" id="ville" name="ville" maxlength="100" required value="<?= htmlspecialchars($s['ville']) ?>">
        </div>
        <div class="n-champ">
            <label for="id_pays">Pays</label>
            <select id="id_pays" name="id_pays">
                <?php Composants::options($d['pays'], $s['id_pays']); ?>
            </select>
        </div>
    </div>
    <?php $this->afficherErreur($visible, $d['erreur']); ?>
    <div class="f-boutons">
        <button type="submit" class="bouton-vert"><?= $texteBouton ?></button>
        <a href="index.php?page=partenaire&id=<?= $d['partenaire']['id_partenaire'] ?>" class="bouton-clair">Annuler</a>
    </div>
</form>
<?php
    }

    // Choisir le bon partenaire parmi ceux qui sont déjà vérifiés
    public function afficherRemplacement($d)
    {
        $visible = ($d['ouvert'] == 'remplacer');
?>
<form method="post" action="index.php?page=partenaire&id=<?= $d['partenaire']['id_partenaire'] ?>" class="f-form" id="remplacer" <?php if (!$visible): ?>hidden<?php endif; ?>>
    <input type="hidden" name="action" value="remplacer">
    <?php if (count($d['verifies']) == 0): ?>
        <p>Aucun partenaire n'est encore vérifié. Validez d'abord le bon partenaire, puis revenez ici.</p>
    <?php else: ?>
        <div class="n-champ f-bon">
            <label for="id_bon">Le bon partenaire</label>
            <select id="id_bon" name="id_bon">
                <?php Composants::options($d['verifies'], $d['saisie']['id_bon'], 'Choisir un partenaire'); ?>
            </select>
        </div>
        <p>Ses projets seront rattachés au bon partenaire, et « <?= htmlspecialchars($d['partenaire']['nom']) ?> » disparaîtra de la liste.</p>
        <?php $this->afficherErreur($visible, $d['erreur']); ?>
        <button type="submit" class="bouton-vert">Remplacer par ce partenaire</button>
    <?php endif; ?>
</form>
<?php
    }

    public function afficherErreur($visible, $erreur)
    {
        if (!$visible || $erreur == '') {
            return;
        }
?>
<p class="f-erreur" role="alert"><?= $erreur ?></p>
<?php
    }
}
