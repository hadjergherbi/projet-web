<?php
require_once 'controllers/Controleur.php';
require_once 'views/NotificationsView.php';

// La page « Notifications » du chercheur
class NotificationsController extends Controleur
{
    public function index()
    {
        $this->exigerRole(['porteur']);
        $idPorteur = $_SESSION['id_utilisateur'];

        $modele = new NotificationModel();
        $notifications = $modele->getToutes($idPorteur);

        // Ouvrir la page suffit pour tout marquer comme lu : on note la visite dans le journal.
        // S'il n'y a rien de nouveau, on n'écrit rien.
        if ($_SESSION['nb_notifications'] > 0) {
            $this->noter('lecture_notifications', $idPorteur, 'utilisateur');
            $_SESSION['nb_notifications'] = 0;
        }

        $vue = new NotificationsView();
        $vue->afficher($notifications);
    }
}
