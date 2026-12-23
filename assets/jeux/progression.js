/*
 * Espace enfants : explorateurs (un par enfant) et progression, gardés dans ce navigateur.
 * Rien n'est envoyé au parc et aucun prénom n'est demandé : un explorateur = un animal + une couleur.
 *
 * localStorage « q4m_profils »          : [{ id, animal, couleur }]
 * sessionStorage « q4m_explorateur »    : id de l'explorateur qui joue (on redemande à chaque visite)
 * localStorage « q4m_aventure_<id> »    : { niveaux: { "plaine-3": { etoiles: 2, points: 80 } } }
 * Un niveau est ouvert si c'est le 1er du monde ou si le précédent est gagné (au moins 1 étoile).
 */
window.Q4MProgression = (() => {
    const MONDES = ['plaine', 'sentiers', 'abysses', 'canopee'];
    const ANIMAUX = [['tortue', '🐢', 'Tortue'], ['bouquetin', '🐐', 'Bouquetin'], ['leopard', '🐆', 'Léopard'], ['papillon', '🦋', 'Papillon'],
                     ['renard', '🦊', 'Renard'], ['manchot', '🐧', 'Manchot'], ['hibou', '🦉', 'Hibou'], ['dauphin', '🐬', 'Dauphin']];
    const COULEURS = [['soleil', '#FBDB69', 'Soleil'], ['ocean', '#8FD6F2', 'Océan'], ['foret', '#A5DC86', 'Forêt'],
                      ['fleur', '#F6B3EC', 'Fleur'], ['braise', '#F7A26B', 'Braise'], ['nuage', '#D5D9F2', 'Nuage']];
    const MAX = 6;
    const json = (store, cle, defaut) => { try { return JSON.parse(store.getItem(cle) || 'null') ?? defaut; } catch (e) { return defaut; } };
    const poser = (store, cle, v) => { try { store.setItem(cle, JSON.stringify(v)); } catch (e) { /* navigation privée */ } };

    // --- Explorateurs ---
    const profils = () => json(localStorage, 'q4m_profils', []);
    const actif = () => { let id = null; try { id = sessionStorage.getItem('q4m_explorateur'); } catch (e) {} return profils().find((p) => p.id === id) || null; };
    const choisir = (id) => { try { sessionStorage.setItem('q4m_explorateur', id); } catch (e) {} };
    const animal = (p) => ANIMAUX.find((a) => a[0] === p.animal) || ANIMAUX[0];
    const couleur = (p) => COULEURS.find((c) => c[0] === p.couleur) || COULEURS[0];
    const nom = (p) => animal(p)[2] + ' ' + couleur(p)[2];
    const creer = (a, c) => {
        const liste = profils(), p = { id: 'e' + Date.now().toString(36), animal: a, couleur: c };
        const ancienne = localStorage.getItem('q4m_aventure');   // progression d'avant les profils : donnée au 1er explorateur
        if (!liste.length && ancienne) { try { localStorage.setItem('q4m_aventure_' + p.id, ancienne); localStorage.removeItem('q4m_aventure'); } catch (e) {} }
        liste.push(p); poser(localStorage, 'q4m_profils', liste); choisir(p.id); return p;
    };
    const supprimer = (id) => { poser(localStorage, 'q4m_profils', profils().filter((p) => p.id !== id)); try { localStorage.removeItem('q4m_aventure_' + id); } catch (e) {} };

    // --- Progression de l'explorateur qui joue ---
    const cle = () => 'q4m_aventure_' + (actif()?.id || 'invite');
    const lire = () => json(localStorage, cle(), {});
    const niveau = (m, n) => (lire().niveaux || {})[m + '-' + n] || null;
    const gagne = (m, n) => (niveau(m, n)?.etoiles || 0) > 0;
    const ouvert = (m, n) => n === 1 || gagne(m, n - 1);
    const nbGagnes = (m) => { let c = 0; for (let i = 1; i <= 10; i++) if (gagne(m, i)) c++; return c; };
    const prochain = (m) => { let n = 1; while (n <= 10 && gagne(m, n)) n++; return n; };
    const carte = (m) => nbGagnes(m) === 10;
    const enregistrer = (m, n, etoiles, points) => {
        const e = lire(); e.niveaux = e.niveaux || {};
        const avant = e.niveaux[m + '-' + n] || { etoiles: 0, points: 0 };
        e.niveaux[m + '-' + n] = { etoiles: Math.max(avant.etoiles, etoiles), points: Math.max(avant.points, points) };
        poser(localStorage, cle(), e);
    };
    const effacer = (id) => { try { localStorage.removeItem('q4m_aventure_' + (id || actif()?.id || 'invite')); } catch (e) {} };

    // --- « Qui joue ? » ---
    const quiJoue = () => {
        const boite = document.querySelector('[data-qui-joue]');
        if (!boite) return;
        const $ = (s) => boite.querySelector(s);
        let choixAnimal = null, choixCouleur = null, reponse = null;
        const avatar = (p) => `<span class="qj-av" style="--av: ${couleur(p)[1]}">${animal(p)[1]}</span>`;
        const etape = (e) => {
            boite.querySelectorAll('[data-etape]').forEach((s) => { s.hidden = s.dataset.etape !== e; });
            if (e === 'liste') liste();
            if (e === 'animal') animaux();
            if (e === 'couleur') couleurs();
            if (e === 'gerer') question();
            (boite.querySelector(`[data-etape="${e}"] button, [data-etape="${e}"] input`))?.focus({ preventScroll: true });
        };
        const ouvrir = (e = 'liste') => { boite.hidden = false; document.body.classList.add('qj-ouvert'); etape(e); };
        const liste = () => {
            const l = profils(), a = actif();
            $('[data-liste]').innerHTML = l.map((p) => `<button type="button" class="qj-profil${a && a.id === p.id ? ' est-actif' : ''}" data-id="${p.id}">${avatar(p)}<strong>${nom(p)}</strong></button>`).join('')
                + (l.length < MAX ? `<button type="button" class="qj-profil qj-nouveau" data-nouveau><span class="qj-av">+</span><strong>Nouvel explorateur</strong></button>` : '');
        };
        const animaux = () => {
            $('[data-animaux]').innerHTML = ANIMAUX.map(([k, e, n]) => `<button type="button" class="qj-case${choixAnimal === k ? ' est-choisi' : ''}" data-animal="${k}"><span class="qj-emoji">${e}</span>${n}</button>`).join('');
        };
        const couleurs = () => {
            const pris = profils().filter((p) => p.animal === choixAnimal).map((p) => p.couleur);
            $('[data-couleurs]').innerHTML = COULEURS.map(([k, c, n]) => `<button type="button" class="qj-case${choixCouleur === k ? ' est-choisi' : ''}" data-couleur="${k}" style="--av: ${c}" ${pris.includes(k) ? 'disabled' : ''}><span class="qj-pastille"></span>${n}</button>`).join('');
            const p = { animal: choixAnimal, couleur: choixCouleur || 'nuage' };
            $('[data-apercu-av]').outerHTML = `<span class="qj-av" data-apercu-av style="--av: ${couleur(p)[1]}">${animal(p)[1]}</span>`;
            $('[data-apercu-nom]').textContent = choixCouleur ? nom(p) : animal(p)[2] + ' …';
            $('[data-creer]').disabled = !choixCouleur;
        };
        const question = () => {
            const a = 13 + Math.floor(Math.random() * 12), b = 6 + Math.floor(Math.random() * 4);
            reponse = a * b; $('[data-calcul]').textContent = a + ' × ' + b + ' = ?';
            $('[data-gerer-question]').hidden = false; $('[data-gestion]').hidden = true; $('[data-gerer-erreur]').hidden = true; $('[data-gerer-reponse]').value = '';
        };
        const gestion = () => {
            const l = profils();
            $('[data-gestion]').innerHTML = l.length ? l.map((p) => `<li>${avatar(p)}<strong>${nom(p)}</strong><span>${Object.values(json(localStorage, 'q4m_aventure_' + p.id, {}).niveaux || {}).filter((x) => x.etoiles > 0).length} / 40 niveaux</span>
                <button type="button" class="btn secondaire" data-remettre="${p.id}">Remettre à zéro</button><button type="button" class="btn secondaire" data-supprimer="${p.id}">Supprimer</button></li>`).join('') : '<li>Aucun explorateur pour l’instant.</li>';
        };
        boite.addEventListener('click', (ev) => {
            const t = ev.target.closest('button'); if (!t) return;
            if (t.dataset.aller) { if (t.dataset.aller === 'liste' && !actif() && !profils().length) choixAnimal = choixCouleur = null; etape(t.dataset.aller); }
            else if (t.dataset.id) { choisir(t.dataset.id); location.reload(); }
            else if ('nouveau' in t.dataset) { choixAnimal = choixCouleur = null; etape('animal'); }
            else if (t.dataset.animal) { choixAnimal = t.dataset.animal; choixCouleur = null; etape('couleur'); }
            else if (t.dataset.couleur) { choixCouleur = t.dataset.couleur; couleurs(); }
            else if ('creer' in t.dataset && choixAnimal && choixCouleur) { creer(choixAnimal, choixCouleur); location.reload(); }
            else if (t.dataset.remettre) { if (confirm('Remettre à zéro les niveaux de cet explorateur ?')) { effacer(t.dataset.remettre); gestion(); } }
            else if (t.dataset.supprimer) { if (confirm('Supprimer cet explorateur et ses niveaux ?')) { supprimer(t.dataset.supprimer); gestion(); } }
        });
        $('[data-gerer-form]').addEventListener('submit', (ev) => {
            ev.preventDefault();
            if (+$('[data-gerer-reponse]').value.trim() === reponse) { $('[data-gerer-question]').hidden = true; $('[data-gestion]').hidden = false; gestion(); }
            else { $('[data-gerer-erreur]').hidden = false; question(); $('[data-gerer-erreur]').hidden = false; }
        });
        // On ne peut fermer « Qui joue ? » qu'en choisissant un explorateur (sauf s'il y en a déjà un).
        boite.addEventListener('keydown', (ev) => { if (ev.key === 'Escape' && actif()) { boite.hidden = true; document.body.classList.remove('qj-ouvert'); } });
        document.querySelectorAll('[data-changer-explorateur]').forEach((b) => b.addEventListener('click', () => ouvrir()));
        // Entrée dans le mode explorateur : on oublie le joueur d'avant, chacun choisit son explorateur.
        if (document.querySelector('[data-entree-explorateur]')) { try { sessionStorage.removeItem('q4m_explorateur'); } catch (e) {} }
        const a = actif();
        document.querySelectorAll('[data-explorateur-avatar]').forEach((el) => { if (a) { el.textContent = animal(a)[1]; el.style.setProperty('--av', couleur(a)[1]); } });
        document.querySelectorAll('[data-explorateur-nom]').forEach((el) => { if (a) el.textContent = nom(a); });
        if (!a) ouvrir();
    };

    // --- Habillage des pages ---
    const habiller = () => {
        quiJoue();
        document.querySelectorAll('[data-niveau][data-monde]').forEach((el) => {
            const m = el.dataset.monde, n = +el.dataset.niveau, p = niveau(m, n);
            el.classList.toggle('est-fait', !!(p && p.etoiles));
            el.classList.toggle('est-ouvert', ouvert(m, n) && !(p && p.etoiles));
            if (!ouvert(m, n)) { el.classList.add('est-ferme'); el.setAttribute('aria-disabled', 'true'); el.addEventListener('click', (ev) => ev.preventDefault()); }
            const et = el.querySelector('[data-etoiles]');
            if (et) { const k = p?.etoiles || 0; et.textContent = '★'.repeat(k) + '☆'.repeat(3 - k); et.setAttribute('aria-label', k ? k + ' étoile' + (k > 1 ? 's' : '') : 'Pas encore joué'); }
            if (el.classList.contains('point') && p?.etoiles) el.textContent = '★';
        });
        document.querySelectorAll('[data-compte]').forEach((el) => { el.textContent = nbGagnes(el.dataset.compte) + ' / 10'; });
        document.querySelectorAll('[data-barre]').forEach((el) => el.style.setProperty('--fait', nbGagnes(el.dataset.barre) * 10 + '%'));
        const cartes = MONDES.filter(carte).length;
        document.querySelectorAll('[data-cartes]').forEach((el) => { el.textContent = cartes + ' / 4 cartes'; });
        document.querySelectorAll('[data-tampon-final]').forEach((el) => el.classList.toggle('gagne', cartes === 4));
        // Bouton « Jouer au niveau N » d'un monde
        document.querySelectorAll('[data-prochain-niveau]').forEach((b) => {
            const m = b.dataset.prochainNiveau, n = prochain(m);
            if (n > 10) { b.textContent = 'Monde terminé ! Rejouer'; b.href = b.href.replace(/\/niveau\/\d+$/, '/niveau/1'); }
            else { b.textContent = (n === 1 ? 'Commencer : niveau 1' : 'Continuer : niveau ' + n); b.href = b.href.replace(/\/niveau\/\d+$/, '/niveau/' + n); }
        });
        // Morceaux du monde (collection) : « plaine-3 » visible si le niveau 3 est gagné
        document.querySelectorAll('[data-morceau]').forEach((el) => { const [m, n] = el.dataset.morceau.split('-'); el.classList.toggle('visible', gagne(m, +n)); });
        document.querySelectorAll('[data-carte-monde]').forEach((c) => c.classList.toggle('gagnee', carte(c.dataset.carteMonde)));
        document.querySelectorAll('[data-tampon-monde]').forEach((t) => t.classList.toggle('gagne', carte(t.dataset.tamponMonde)));
        const zone = document.querySelector('[data-tampon-zone]');
        if (zone && cartes === 4) {
            zone.classList.add('gagne');
            zone.querySelector('[data-tampon-titre]').textContent = 'Bravo, grand explorateur !';
            zone.querySelector('[data-tampon-texte]').textContent = 'Tu as les 4 tampons : le tampon final est à toi !';
        }
        // La mascotte qui raconte : on touche sa tête, elle parle, puis on entend un animal du monde.
        document.querySelectorAll('[data-raconter]').forEach((b) => b.addEventListener('click', () => {
            b.classList.remove('saute'); void b.offsetWidth; b.classList.add('saute');
            let sons = []; try { sons = JSON.parse(b.dataset.sons || '[]'); } catch (e) {}
            const an = sons.length ? sons[Math.floor(Math.random() * sons.length)] : null;
            const parler = (t, fin) => { if (!('speechSynthesis' in window)) { fin && fin(); return; } speechSynthesis.cancel(); const u = new SpeechSynthesisUtterance(t); u.lang = 'fr-FR'; u.rate = 0.95; u.pitch = 1.2; u.onend = () => fin && fin(); speechSynthesis.speak(u); };
            parler(b.dataset.texte, () => {
                if (!an) return;
                if (an.son) { const a = new Audio(an.son); a.play().catch(() => parler(an.cri || an.nom)); } else parler('Écoute ' + an.nom + ' : ' + an.cri);
            });
        }));
    };
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', habiller); else habiller();
    return { lire, niveau, gagne, ouvert, nbGagnes, prochain, enregistrer, effacer, profils, actif, creer, choisir };
})();
