// SenTransport — interactions
(function () {
    var $ = function (s, r) { return (r || document).querySelector(s); };
    var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
    var stocke = {
        lire: function (k) { try { return localStorage.getItem(k); } catch (e) { return null; } },
        ecrire: function (k, v) { try { localStorage.setItem(k, v); } catch (e) { /* navigation privée */ } }
    };

    // ---------- En-tête : ombre au défilement ----------
    var entete = $('[data-entete]');
    if (entete) {
        var ombre = function () { entete.classList.toggle('defile', window.scrollY > 8); };
        ombre();
        window.addEventListener('scroll', ombre, { passive: true });
    }

    // ---------- Menu mobile ----------
    var btn = $('.menu-btn');
    var nav = document.getElementById('menu');
    if (btn && nav) {
        btn.addEventListener('click', function () {
            var ouvert = nav.classList.toggle('ouvert');
            btn.setAttribute('aria-expanded', ouvert ? 'true' : 'false');
            document.body.classList.toggle('menu-ouvert', ouvert);
        });
    }

    // ---------- Menu du compte : fermer en cliquant ailleurs ----------
    var moi = $('[data-moi]');
    if (moi) {
        document.addEventListener('click', function (ev) { if (!moi.contains(ev.target)) moi.removeAttribute('open'); });
        document.addEventListener('keydown', function (ev) { if (ev.key === 'Escape') moi.removeAttribute('open'); });
    }

    // ---------- Notifications (toasts) ----------
    $$('[data-toast]').forEach(function (t, i) {
        var fermer = function () {
            t.classList.add('sortie');
            setTimeout(function () { t.remove(); }, 300);
        };
        t.querySelector('.toast-x').addEventListener('click', fermer);
        var duree = t.classList.contains('toast-erreur') ? 9000 : 6000;
        var minuteur = setTimeout(fermer, duree + i * 400);
        t.addEventListener('mouseenter', function () { clearTimeout(minuteur); });
    });

    // ---------- Fenêtres (dialog) ----------
    var ouvrir = function (id) {
        var d = document.getElementById(id);
        if (!d || d.open) return null;
        d.showModal();
        var v = $('video', d);
        if (v) { v.currentTime = 0; var p = v.play(); if (p && p.catch) p.catch(function () {}); }
        return d;
    };
    $$('dialog.modal').forEach(function (d) {
        // clic sur le fond = fermer
        d.addEventListener('click', function (ev) { if (ev.target === d) d.close(); });
        d.addEventListener('close', function () { var v = $('video', d); if (v) v.pause(); });
    });
    document.addEventListener('click', function (ev) {
        var f = ev.target.closest('[data-fermer]');
        if (f) {
            var d = f.closest('dialog');
            if (d) d.close();
            if (f.dataset.focus) { var cible = $(f.dataset.focus); if (cible) setTimeout(function () { cible.focus(); }, 60); }
        }
        var o = ev.target.closest('[data-ouvrir]');
        if (o) { setTimeout(function () { ouvrir(o.dataset.ouvrir); }, f ? 180 : 0); }
    });

    // Bienvenue : une seule fois par navigateur, sur l'accueil
    var bienvenue = document.getElementById('modal-bienvenue');
    if (bienvenue && !stocke.lire('st-bienvenue')) {
        setTimeout(function () {
            if (document.querySelector('dialog[open]')) return;
            ouvrir('modal-bienvenue');
            stocke.ecrire('st-bienvenue', '1');
        }, 1200);
    }

    // ---------- Bouton d'aide ----------
    var aide = $('[data-aide]');
    if (aide) {
        var ab = $('.aide-btn', aide), ap = $('.aide-panneau', aide);
        var basculer = function (ouvert) {
            ap.hidden = !ouvert;
            ab.setAttribute('aria-expanded', ouvert ? 'true' : 'false');
            aide.classList.toggle('ouvert', ouvert);
        };
        ab.addEventListener('click', function () { basculer(ap.hidden); });
        document.addEventListener('click', function (ev) { if (!aide.contains(ev.target)) basculer(false); });
        document.addEventListener('keydown', function (ev) { if (ev.key === 'Escape') basculer(false); });
    }

    // ---------- Horloge du tableau des départs (heure de Dakar = UTC) ----------
    var horloge = $('[data-horloge]');
    if (horloge) {
        var maj = function () {
            var d = new Date();
            horloge.textContent = String(d.getUTCHours()).padStart(2, '0') + 'h' + String(d.getUTCMinutes()).padStart(2, '0');
        };
        maj();
        setInterval(maj, 15000);
    }

    // Effet « volet » sur les heures du tableau, joué une seule fois au chargement
    $$('[data-volet]').forEach(function (el, i) {
        var txt = el.textContent;
        el.textContent = '';
        el.setAttribute('aria-label', txt);
        txt.split('').forEach(function (c, j) {
            var s = document.createElement('span');
            s.className = 'lettre';
            s.setAttribute('aria-hidden', 'true');
            s.textContent = c;
            s.style.animationDelay = (i * 90 + j * 45) + 'ms';
            el.appendChild(s);
        });
    });

    // Lignes du tableau cliquables
    $$('tr[data-href]').forEach(function (tr) {
        tr.addEventListener('click', function (ev) {
            if (ev.target.closest('a')) return;
            window.location = tr.dataset.href;
        });
    });

    // Inverser départ / arrivée
    var inv = $('[data-inverser]');
    if (inv) {
        inv.addEventListener('click', function () {
            var a = document.getElementById('depart');
            var b = document.getElementById('arrivee');
            var t = a.value; a.value = b.value; b.value = t;
            inv.classList.remove('tourne'); void inv.offsetWidth; inv.classList.add('tourne');
        });
    }

    // ---------- Choix du siège ----------
    var plan = $('[data-plan]');
    var cote = function (n) { var p = (n - 1) % 4; return (p === 0 || p === 3) ? 'côté fenêtre' : 'côté couloir'; };
    if (plan) {
        var champ = document.getElementById('numSiege');
        var affiche = $('[data-siege-choisi]');
        var envoyer = $('[data-reserver]');
        plan.addEventListener('click', function (ev) {
            var b = ev.target.closest('.siege');
            if (!b || b.disabled) return;
            $$('.siege[aria-pressed="true"]', plan).forEach(function (x) { x.setAttribute('aria-pressed', 'false'); });
            b.setAttribute('aria-pressed', 'true');
            champ.value = b.dataset.siege;
            affiche.textContent = 'Siège ' + b.dataset.siege + ' (' + cote(+b.dataset.siege) + ')';
            if (envoyer) envoyer.disabled = false;
        });
    }

    // Récapitulatif avant de réserver
    $$('form[data-resa]').forEach(function (f) {
        var d = document.getElementById(f.dataset.resa);
        if (!d) return;
        var ok = false;
        f.addEventListener('submit', function (ev) {
            if (ok) return;
            ev.preventDefault();
            var n = +document.getElementById('numSiege').value;
            if (!n) return;
            $('[data-resa-siege]', d).textContent = n;
            $('[data-resa-cote]', d).textContent = '(' + cote(n) + ')';
            d.showModal();
        });
        $('[data-resa-ok]', d).addEventListener('click', function (ev) {
            ok = true;
            ev.currentTarget.disabled = true;
            ev.currentTarget.textContent = 'Réservation…';
            f.submit();
        });
    });

    // ---------- Compte à rebours du prochain voyage ----------
    var rebours = $('[data-rebours]');
    if (rebours) {
        var depart = new Date(rebours.closest('[data-depart]').dataset.depart).getTime();
        var tic = function () {
            var s = Math.max(0, Math.floor((depart - Date.now()) / 1000));
            var j = Math.floor(s / 86400), h = Math.floor(s % 86400 / 3600), m = Math.floor(s % 3600 / 60);
            rebours.textContent = s === 0 ? 'C\'est l\'heure' : (j ? j + ' j ' : '') + h + ' h ' + String(m).padStart(2, '0') + ' min';
        };
        tic();
        setInterval(tic, 30000);
    }

    // ---------- Confirmation avant action sensible ----------
    var conf = document.getElementById('modal-confirmer');
    $$('form[data-confirmer]').forEach(function (f) {
        var valide = false;
        f.addEventListener('submit', function (ev) {
            if (valide) return;
            ev.preventDefault();
            if (!conf || !conf.showModal) { if (confirm(f.dataset.confirmer)) { valide = true; f.submit(); } return; }
            $('[data-confirmer-texte]', conf).textContent = f.dataset.confirmer;
            $('[data-confirmer-ok]', conf).textContent = f.dataset.confirmerBouton || 'Confirmer';
            conf.returnValue = '';
            conf.showModal();
            conf.addEventListener('close', function surFermeture() {
                conf.removeEventListener('close', surFermeture);
                if (conf.returnValue === 'oui') { valide = true; f.submit(); }
            });
        });
    });
})();
