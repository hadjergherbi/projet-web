<?php if (isset($_SESSION['id_utilisateur']) && ($_SESSION['role'] === 'porteur' || $_SESSION['role'] === 'gestionnaire')): ?>

        </div><!-- fin de .espace-contenu -->
    </div><!-- fin de .espace -->

<?php else: ?>

<footer class="pied">
    <div class="conteneur">
        <div class="pied-colonnes">

            <div class="pied-colonne">
                <h3>PNSPU</h3>
                <p>Plateforme nationale de suivi des projets universitaires.</p>
            </div>

            <div class="pied-colonne">
                <h3>Accès rapide</h3>
                <ul>
                    <li><a href="index.php#appels">Appels ouverts</a></li>
                    <li><a href="index.php#parcours">Parcours d'un projet</a></li>
                    <li><a href="index.php#projets">Projets acceptés</a></li>
                    <li><a href="index.php#faq">Questions fréquentes</a></li>
                </ul>
            </div>

            <div class="pied-colonne">
                <h3>Contact</h3>
                <p>contact@exemple.dz</p>
                <p>Alger, Algérie</p>
            </div>

        </div>

        <p class="pied-bas">© <?= date('Y') ?> PNSPU. Tous droits réservés.</p>
    </div>
</footer>

<?php endif; ?>

<?php foreach ($scripts ?? [] as $script): ?>
    <script src="<?= $script ?>"></script>
<?php endforeach; ?>
</body>
</html>