<?php
require_once 'views/Composants.php';

class NotificationsView
{
    // Pour chaque type : la couleur du point, et le titre
    public $types = [
        'ajoute' => ['#64748B', 'Projet mis à jour par votre établissement'],
        'evaluation' => ['#7C3AED', 'Projet en évaluation'],
        'accepte' => ['#059669', 'Projet accepté'],
        'refuse' => ['#DC2626', 'Projet refusé'],
        'reponse' => ['#059669', 'Le ministère a répondu'],
        'rappel' => ['#D97706', 'Clôture bientôt'],
        'clos' => ['#DC2626', 'Appel clos sans soumission'],
        'resultats' => ['#7C3AED', 'Résultats annoncés'],
        'appel' => ['#2563EB', 'Appel ouvert']
    ];

    public function afficher($notifications)
    {
        $titre = 'Notifications';
        $styles = ['public/css/notifications.css'];
        $groupes = $this->grouper($notifications);
        require 'views/gabarit/entete.php';
?>
<main class="page-chercheur">
    <?php Composants::enTetePage($titre, 'Ce qui s\'est passé sur vos projets et dans les appels.'); ?>

    <?php if (count($notifications) == 0): ?>
        <p class="carte o-vide">Aucune notification pour le moment.</p>
    <?php endif; ?>
    <?php foreach ($groupes as $nom => $liste): ?>
        <section class="o-groupe">
            <h2><?= $nom ?></h2>
            <ul class="carte o-liste">
                <?php foreach ($liste as $notification): ?>
                    <?php $this->afficherUne($notification); ?>
                <?php endforeach; ?>
            </ul>
        </section>
    <?php endforeach; ?>
</main>
<?php
        require 'views/gabarit/pied.php';
    }

    // Range les notifications : ['Aujourd'hui' => [...], 'Cette semaine' => [...], 'Plus ancien' => [...]]
    public function grouper($notifications)
    {
        $groupes = [];
        foreach ($notifications as $n) {
            $jours = -Composants::joursRestants(substr($n['date_notif'], 0, 10));
            if ($jours <= 0) {
                $nom = 'Aujourd\'hui';
            } elseif ($jours < 7) {
                $nom = 'Cette semaine';
            } else {
                $nom = 'Plus ancien';
            }
            $groupes[$nom][] = $n;
        }
        return $groupes;
    }

    // Toute la ligne est un lien vers le projet (ou vers la déclaration d'une intention pour un appel)
    public function afficherUne($n)
    {
        [$couleur, $nomType] = $this->types[$n['type']];
        $lien = ($n['type'] == 'appel') ? 'intention' : 'projet&id=' . $n['id_projet'];
?>
<li>
    <a href="index.php?page=<?= $lien ?>" class="o-une <?= $n['nouvelle'] ? 'o-nouvelle' : '' ?>">
        <span class="pastille-point" style="background: <?= $couleur ?>"></span>
        <span class="o-texte">
            <strong><?= $nomType ?></strong>
            <?php if ($n['nouvelle']): ?><span class="o-badge">Nouveau</span><?php endif; ?>
            <span class="o-detail"><?= htmlspecialchars($this->texte($n)) ?></span>
        </span>
        <span class="o-date"><?= Composants::date($n['date_notif']) ?></span>
    </a>
</li>
<?php
    }

    // La phrase sous le titre
    public function texte($n)
    {
        $projet = '« ' . $n['titre'] . ' »';
        switch ($n['type']) {
            case 'evaluation': return $projet . ' est passé en évaluation (' . $n['info'] . ').';
            case 'accepte': return $projet . ' est accepté par ' . $n['info'] . '. Félicitations !';
            case 'refuse': return $projet . ' n\'est pas retenu par ' . $n['info'] . '. La cause est sur la fiche du projet.';
            case 'reponse': return 'Votre demande « ' . Listes::BESOINS[$n['info']] . ' » pour ' . $projet . ' a une réponse.';
            case 'rappel': return $projet . ' n\'est pas encore soumis. L\'appel ferme le ' . Composants::date($n['info']) . '.';
            case 'clos': return $projet . ' n\'a pas été soumis avant le ' . Composants::date($n['info']) . '. Expliquez pourquoi.';
            case 'resultats': return 'Les résultats de ' . $n['info'] . ' sont annoncés. Enregistrez la décision pour ' . $projet . '.';
            case 'appel': return $n['titre'] . ' accepte les projets jusqu\'au ' . Composants::date($n['info']) . '.';
            default: return $projet . ', ' . $n['info'] . '.';
        }
    }
}
