</main>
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
