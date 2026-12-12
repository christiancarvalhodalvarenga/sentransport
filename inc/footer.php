</main>
<footer class="site-footer">
    <div class="footer-route" aria-hidden="true"></div>
    <div class="wrap footer-in">
        <div>
            <p class="footer-logo">SenTransport</p>
            <p>Cars interurbains au départ de Dakar.<br>Gare routière des Baux Maraîchers, Pikine.</p>
            <a class="btn btn-petit" href="<?= url('voyages.php') ?>">Réserver une place</a>
        </div>
        <div>
            <p class="footer-titre">Service client</p>
            <p><a href="tel:+221338001010">33 800 10 10</a><br>Tous les jours, de 5h à 22h</p>
        </div>
        <div>
            <p class="footer-titre">Paiement accepté</p>
            <p>Wave, Orange Money<br>ou espèces au guichet</p>
        </div>
        <div>
            <p class="footer-titre">Nos lignes</p>
            <p><a href="<?= url('voyages.php?arrivee=Saint-Louis') ?>">Saint-Louis</a>, <a href="<?= url('voyages.php?arrivee=Touba') ?>">Touba</a>, <a href="<?= url('voyages.php?arrivee=Kaolack') ?>">Kaolack</a>, <a href="<?= url('voyages.php?arrivee=Thi%C3%A8s') ?>">Thiès</a>, <a href="<?= url('voyages.php?arrivee=Ziguinchor') ?>">Ziguinchor</a></p>
        </div>
    </div>
    <div class="wrap footer-bas">© <?= date('Y') ?> SenTransport</div>
</footer>

<div class="aide-flottant" data-aide>
    <button type="button" class="aide-btn" aria-expanded="false" aria-controls="aide-panneau">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5.5A2.5 2.5 0 0 1 6.5 3h11A2.5 2.5 0 0 1 20 5.5v8a2.5 2.5 0 0 1-2.5 2.5H10l-4.5 4v-4h0A1.5 1.5 0 0 1 4 14.5z" fill="currentColor"/></svg>
        <span>Besoin d'aide ?</span>
    </button>
    <div class="aide-panneau" id="aide-panneau" role="dialog" aria-label="Aide" hidden>
        <p class="aide-titre">On vous répond</p>
        <p class="muet petit">Tous les jours, de 5h à 22h.</p>
        <a class="aide-ligne" href="tel:+221338001010"><span>Appeler le service client</span><strong>33 800 10 10</strong></a>
        <a class="aide-ligne" href="<?= url('index.php#faq') ?>"><span>Questions fréquentes</span><strong>Paiement, annulation, billet</strong></a>
        <a class="aide-ligne" href="<?= url('compte.php') ?>"><span>Retrouver mes billets</span><strong>Mes billets</strong></a>
    </div>
</div>

<dialog class="modal modal-petit" id="modal-confirmer" aria-labelledby="confirmer-titre">
    <form method="dialog">
        <h2 id="confirmer-titre">Confirmer</h2>
        <p data-confirmer-texte></p>
        <div class="modal-actions">
            <button class="btn btn-ligne" value="non">Retour</button>
            <button class="btn btn-danger-plein" value="oui" data-confirmer-ok>Confirmer</button>
        </div>
    </form>
</dialog>
<script src="<?= url('assets/app.js') ?>?v=4" defer></script>
</body>
</html>
