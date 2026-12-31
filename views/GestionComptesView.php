<?php
class GestionComptesView
{
    public function afficher($d)
    {
        $titre = 'Comptes à valider';
        $styles = ['public/css/gestion.css'];
        $scripts = ['public/js/gestion-comptes.js'];

        require 'views/gabarit/entete.php';
?>

<main class="page-chercheur gestion">

    <div class="page-haut">
        <div>
            <h1>Comptes à valider</h1>
            <p class="page-sous-titre">Les chercheurs de votre établissement qui demandent un accès à la plateforme.</p>
        </div>
    </div>

    <?php if ($d['message'] != ''): ?>
        <p class="g-message" role="status"><?= htmlspecialchars($d['message']) ?></p>
    <?php endif; ?>

    <?php $this->afficherOnglets($d['onglet'], $d['compteurs']); ?>

    <?php
    if ($d['onglet'] == 'attente') {
        $this->afficherEnAttente($d['comptes'], $d['etablissement']['domaine_email'], $d['motifs']);
    } else {
        $this->afficherListe($d['comptes'], $d['onglet']);
    }
    ?>

</main>

<?php
        require 'views/gabarit/pied.php';
    }

    // ==================== Les onglets ====================

    // Les trois onglets sont de simples liens : &onglet=attente, valides ou refuses
    public function afficherOnglets($actif, $compteurs)
    {
?>
    <nav class="g-onglets" aria-label="Comptes">
        <?php $this->afficherOnglet('attente', 'En attente', $compteurs['en_attente'], $actif); ?>
        <?php $this->afficherOnglet('valides', 'Validés', $compteurs['valide'], $actif); ?>
        <?php $this->afficherOnglet('refuses', 'Refusés', $compteurs['refuse'], $actif); ?>
    </nav>
<?php
    }

    // Un onglet (sert 3 fois)
    public function afficherOnglet($cle, $nom, $nombre, $actif)
    {
?>
        <a href="index.php?page=gestion-comptes&onglet=<?= $cle ?>" <?php if ($cle == $actif): ?>aria-current="page"<?php endif; ?>>
            <?= $nom ?> <span class="g-onglet-nombre"><?= $nombre ?></span>
        </a>
<?php
    }

    // ==================== Onglet « En attente » ====================

    public function afficherEnAttente($comptes, $domaine, $motifs)
    {
        if (empty($comptes)) {
            $this->afficherVide('Aucune inscription en attente', 'Les nouvelles demandes de vos chercheurs apparaîtront ici.');
            return;
        }
?>
    <?php $this->afficherValidationGroupee(); ?>

    <p class="g-aide">
        Le badge vérifie que l'adresse e-mail se termine par <strong>@<?= htmlspecialchars($domaine) ?></strong>,
        le domaine de votre établissement. Un compte ne peut être validé qu'après la confirmation de son e-mail.
    </p>

    <ul class="g-demandes">
        <?php foreach ($comptes as $compte): ?>
            <?php $this->afficherDemande($compte, $domaine, $motifs); ?>
        <?php endforeach; ?>
    </ul>
<?php
    }

    // La barre « Tout sélectionner / Valider la sélection ».
    // Le formulaire est vide : les cases à cocher de chaque demande s'y rattachent avec form="form-groupe".
    public function afficherValidationGroupee()
    {
?>
    <form method="post" action="index.php?page=gestion-comptes" id="form-groupe" class="carte g-groupe">
        <input type="hidden" name="action" value="valider_selection">
        <label class="g-tout">
            <input type="checkbox" id="tout-cocher"> Tout sélectionner
        </label>
        <span class="g-groupe-droite">
            <span id="nb-coches">0 sélectionné(s)</span>
            <button type="submit" class="bouton-vert">Valider la sélection</button>
        </span>
    </form>
<?php
    }

    // Une demande d'inscription : nom, e-mail, badges, puis les boutons
    public function afficherDemande($compte, $domaine, $motifs)
    {
        $institutionnel = $this->estInstitutionnel($compte['email'], $domaine);
        $confirme = ($compte['email_verifie'] == 1);
        $initiales = mb_strtoupper(mb_substr($compte['prenom'], 0, 1) . mb_substr($compte['nom'], 0, 1));
        $nomComplet = htmlspecialchars($compte['prenom'] . ' ' . $compte['nom']);
?>
        <li class="carte g-demande">
            <div class="g-demande-haut">
                <span class="g-case">
                    <?php if ($confirme): ?>
                        <input type="checkbox" name="ids[]" value="<?= $compte['id_utilisateur'] ?>" form="form-groupe"
                               class="case-compte" aria-label="Sélectionner <?= $nomComplet ?>">
                    <?php endif; ?>
                </span>
                <span class="g-initiales g-initiales-grand" aria-hidden="true"><?= $initiales ?></span>
                <span class="g-demande-nom">
                    <strong><?= $nomComplet ?></strong>
                    <span class="g-petit"><?= htmlspecialchars($compte['email']) ?> · identifiant : <?= htmlspecialchars($compte['login']) ?></span>
                </span>
                <span class="g-badges">
                    <?php $this->afficherBadges($institutionnel, $confirme); ?>
                </span>
            </div>

            <?php $this->afficherAlerte($institutionnel, $confirme); ?>

            <div class="g-demande-actions">
                <?php $this->afficherBoutonValider($compte, $confirme); ?>
                <?php $this->afficherRefus($compte, $motifs); ?>
            </div>
        </li>
<?php
    }

    // L'e-mail se termine-t-il par « @domaine de l'établissement » ?
    public function estInstitutionnel($email, $domaine)
    {
        if ($domaine == '') {
            return false;
        }
        $fin = '@' . strtolower($domaine);
        // On compare la fin de l'e-mail avec « @domaine »
        return substr(strtolower($email), -strlen($fin)) === $fin;
    }

    // Les deux badges : domaine de l'e-mail, et e-mail confirmé ou non
    public function afficherBadges($institutionnel, $confirme)
    {
?>
                    <?php if ($institutionnel): ?>
                        <span class="g-badge g-badge-ok">E-mail institutionnel ✓</span>
                    <?php else: ?>
                        <span class="g-badge g-badge-attention">⚠ Domaine différent</span>
                    <?php endif; ?>

                    <?php if ($confirme): ?>
                        <span class="g-badge">E-mail confirmé</span>
                    <?php else: ?>
                        <span class="g-badge g-badge-erreur">E-mail non confirmé</span>
                    <?php endif; ?>
<?php
    }

    // Un message d'explication quand quelque chose demande de l'attention
    public function afficherAlerte($institutionnel, $confirme)
    {
        if (!$confirme) {
            $texte = 'Le chercheur n\'a pas encore cliqué sur le lien de confirmation reçu par e-mail. La validation sera possible ensuite.';
        } elseif (!$institutionnel) {
            $texte = 'Cette adresse n\'est pas celle de l\'établissement. Vérifiez que cette personne fait bien partie de vos chercheurs avant de valider.';
        } else {
            return; // tout va bien : pas de message
        }
?>
            <p class="g-alerte"><?= $texte ?></p>
<?php
    }

    // Le bouton « Valider le compte » (grisé si l'e-mail n'est pas confirmé)
    public function afficherBoutonValider($compte, $confirme)
    {
        if (!$confirme):
?>
                <button type="button" class="bouton-vert" disabled>Valider le compte</button>
<?php
        else:
?>
                <form method="post" action="index.php?page=gestion-comptes">
                    <input type="hidden" name="action" value="valider">
                    <input type="hidden" name="id" value="<?= $compte['id_utilisateur'] ?>">
                    <button type="submit" class="bouton-vert">Valider le compte</button>
                </form>
<?php
        endif;
    }

    // « Refuser » : <details> ouvre et ferme le formulaire tout seul, sans JavaScript
    public function afficherRefus($compte, $motifs)
    {
        $id = $compte['id_utilisateur'];
?>
                <details class="g-refus">
                    <summary class="bouton-clair">Refuser</summary>
                    <form method="post" action="index.php?page=gestion-comptes" class="g-refus-form">
                        <input type="hidden" name="action" value="refuser">
                        <input type="hidden" name="id" value="<?= $id ?>">

                        <label for="motif-<?= $id ?>">Motif du refus</label>
                        <select id="motif-<?= $id ?>" name="motif">
                            <option value="">Choisir un motif</option>
                            <?php foreach ($motifs as $cle => $nom): ?>
                                <option value="<?= $cle ?>"><?= $nom ?></option>
                            <?php endforeach; ?>
                        </select>

                        <label for="precision-<?= $id ?>">Précision (facultatif)</label>
                        <textarea id="precision-<?= $id ?>" name="precision" rows="2" maxlength="500"></textarea>

                        <button type="submit" class="bouton-fonce">Confirmer le refus</button>
                    </form>
                </details>
<?php
    }

    // ==================== Onglets « Validés » et « Refusés » ====================

    public function afficherListe($comptes, $onglet)
    {
        if (empty($comptes)) {
            if ($onglet == 'valides') {
                $this->afficherVide('Aucun compte validé', 'Les chercheurs que vous validez apparaîtront ici.');
            } else {
                $this->afficherVide('Aucun compte refusé', 'Les inscriptions refusées apparaîtront ici, avec leur motif.');
            }
            return;
        }
?>
    <section class="carte g-tableau">
        <table>
            <thead>
                <tr>
                    <th scope="col">Chercheur</th>
                    <th scope="col">E-mail</th>
                    <th scope="col"><?= $onglet == 'valides' ? 'Validé le' : 'Refusé le' ?></th>
                    <th scope="col"><?= $onglet == 'valides' ? 'Projets' : 'Motif' ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($comptes as $compte): ?>
                    <?php $this->afficherLigne($compte, $onglet); ?>
                <?php endforeach; ?>
            </tbody>
        </table>
    </section>
<?php
    }

    // Une ligne du tableau (validés ou refusés)
    public function afficherLigne($compte, $onglet)
    {
        if ($onglet == 'valides') {
            $date = $compte['date_validation'];
            $info = $compte['nb_projets'] . ' projet(s)';
        } else {
            $date = $compte['date_refus'];
            $info = $compte['motif_refus'] ?? '—';
        }
?>
                <tr>
                    <th scope="row"><?= htmlspecialchars($compte['prenom'] . ' ' . $compte['nom']) ?></th>
                    <td><?= htmlspecialchars($compte['email']) ?></td>
                    <td><?= $date ? date('d/m/Y', strtotime($date)) : '—' ?></td>
                    <td><?= htmlspecialchars($info) ?></td>
                </tr>
<?php
    }

    // Le message d'une liste vide (sert 3 fois)
    public function afficherVide($titreVide, $texte)
    {
?>
    <div class="carte g-liste-vide">
        <p><strong><?= $titreVide ?></strong></p>
        <p><?= $texte ?></p>
    </div>
<?php
    }
}