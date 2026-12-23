/*
 * Moteur des jeux de l'espace enfants (un jeu par niveau, voir AventureController::JEUX).
 * Chaque jeu reçoit la zone, les données et le niveau (1 à 10) et appelle fin(points, max) quand il est terminé.
 * Temps limité, points maximum : ≥ 50 % = 1 étoile (niveau gagné), ≥ 75 % = 2, ≥ 90 % = 3.
 */
(() => {
    const D = JSON.parse(document.getElementById('donnees-jeu').textContent);
    const zone = document.getElementById('jeu');
    const $ = (s, r = document) => r.querySelector(s);
    const N = D.niveau;
    const melange = (t) => { const a = [...t]; for (let i = a.length - 1; i > 0; i--) { const j = Math.floor(Math.random() * (i + 1)); [a[i], a[j]] = [a[j], a[i]]; } return a; };
    const el = (tag, cls, html) => { const e = document.createElement(tag); if (cls) e.className = cls; if (html != null) e.innerHTML = html; return e; };
    const esc = (s) => String(s ?? '').replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
    const parler = (t) => { if (!('speechSynthesis' in window) || !t) return; speechSynthesis.cancel(); const u = new SpeechSynthesisUtterance(t); u.lang = 'fr-FR'; u.rate = 0.95; speechSynthesis.speak(u); };
    const visuel = (a, cls = 'vis') => a.photo ? `<span class="${cls}"><img src="${esc(a.photo)}" alt=""></span>` : `<span class="${cls} vis-emoji">${esc(a.emoji || '🐾')}</span>`;

    // ---------- Chrono, score, écrans ----------
    let chrono = null, reste = 0, total = 0, score = 0, max = 0, finJeu = null, actif = false;
    const afficher = () => { $('[data-score]').textContent = score; $('[data-max]').textContent = max; $('[data-chrono]').textContent = reste + ' s'; $('[data-barre-temps]').style.width = (total ? reste / total * 100 : 0) + '%'; };
    const demarrerChrono = (secondes, auBout) => {
        total = reste = secondes; afficher(); clearInterval(chrono);
        chrono = setInterval(() => { reste--; afficher(); if (reste <= 5) $('.niveau-chrono').classList.add('alerte'); if (reste <= 0) { clearInterval(chrono); auBout(); } }, 1000);
    };
    const points = (p) => { score = Math.max(0, score + p); afficher(); const s = $('.niveau-score'); s.classList.remove('pop'); void s.offsetWidth; s.classList.add('pop'); };
    const fin = () => {
        if (!actif) return; actif = false; clearInterval(chrono); finJeu && finJeu();
        const r = max ? score / max : 0, etoiles = r >= 0.9 ? 3 : r >= 0.75 ? 2 : r >= 0.5 ? 1 : 0;
        Q4MProgression.enregistrer(D.monde, N, etoiles, score);
        $('[data-fin-etoiles]').textContent = '★'.repeat(etoiles) + '☆'.repeat(3 - etoiles);
        $('[data-fin-titre]').textContent = etoiles ? (etoiles === 3 ? 'Incroyable !' : 'Bravo !') : 'Presque !';
        $('[data-fin-texte]').textContent = etoiles
            ? `Tu as ${score} points sur ${max}. ${N < 10 ? 'Un nouveau morceau du monde est dévoilé et le niveau ' + (N + 1) + ' est ouvert !' : 'Tu as gagné les 10 niveaux : la carte du monde est à toi !'}`
            : `Tu as ${score} points sur ${max}. Il en faut ${Math.ceil(max / 2)} pour gagner : réessaie !`;
        const s = $('[data-suivant]'); if (s) s.hidden = !etoiles;
        $('[data-ecran="fin"]').hidden = false;
    };

    // ---------- Données ----------
    const tous = D.animaux || [];
    const duMonde = D.animauxMonde || [];
    const avecSon = (l) => l.filter((a) => a.son || a.cri);
    const CRIS = [ // si le back-office n'a pas encore de sons : des cris écrits, lus à voix haute
        { nom: 'Lion', emoji: '🦁', cri: 'Rrrroooaaar !' }, { nom: 'Vache', emoji: '🐄', cri: 'Meuuuh !' }, { nom: 'Chèvre', emoji: '🐐', cri: 'Bêêêh !' },
        { nom: 'Âne', emoji: '🫏', cri: 'Hi-han, hi-han !' }, { nom: 'Coq', emoji: '🐓', cri: 'Cocorico !' }, { nom: 'Éléphant', emoji: '🐘', cri: 'Pouuuuu, pouuuu !' },
        { nom: 'Loup', emoji: '🐺', cri: 'Ahouuuuuu !' }, { nom: 'Cochon', emoji: '🐖', cri: 'Groin groin !' }, { nom: 'Canard', emoji: '🦆', cri: 'Coin coin !' },
    ];

    // ---------- Les jeux ----------

    // ---------- La mer dessinée (jeux marins) ----------
    // Un canvas qui remplit son cadre (net sur écran Retina), animé avec requestAnimationFrame et le temps réel :
    // dégradé de profondeur, rayons de soleil qui ondulent, particules, bulles, algues qui se balancent,
    // et un voile sombre avec une lampe qui suit le doigt en douceur.
    const doux = matchMedia('(prefers-reduced-motion: reduce)').matches ? 0.3 : 1;
    const scene = (hote, o = {}) => {
        const cv = el('canvas', 'mer-toile'); cv.setAttribute('aria-hidden', 'true'); hote.prepend(cv);
        const x = cv.getContext('2d'); let W = 1, H = 1, raf = 0, t = 0, avant = performance.now(), vivant = true;
        const taille = () => { const r = hote.getBoundingClientRect(), d = Math.min(2, devicePixelRatio || 1); W = Math.max(1, r.width); H = Math.max(1, r.height); cv.width = W * d; cv.height = H * d; x.setTransform(d, 0, 0, d, 0, 0); };
        const ro = new ResizeObserver(taille); ro.observe(hote); taille();
        const neige = Array.from({ length: 70 }, () => ({ x: Math.random(), y: Math.random(), r: 0.6 + Math.random() * 1.8, v: 0.004 + Math.random() * 0.01, ph: Math.random() * 6 }));
        const algues = Array.from({ length: 14 }, (_, i) => ({ x: (i + Math.random() * 0.6) / 14, h: 0.08 + Math.random() * 0.14, ph: Math.random() * 6, c: Math.random() < 0.5 ? '#1F8A5B' : '#2FA36B' }));
        let bulles = [];
        const lampe = { x: 0.5, y: 0.45, cx: 0.5, cy: 0.45 };
        if (o.lampe) { const suit = (e) => { const r = hote.getBoundingClientRect(); lampe.cx = (e.clientX - r.left) / r.width; lampe.cy = (e.clientY - r.top) / r.height; };
            hote.addEventListener('pointermove', suit); hote.addEventListener('pointerdown', suit); }
        const dessiner = (dt) => {
            // dégradé de la surface aux abysses
            const g = x.createLinearGradient(0, 0, 0, H);
            if (o.chemin) { g.addColorStop(0, '#8FE3F4'); g.addColorStop(0.5, '#2E9CC9'); g.addColorStop(1, '#0E4C78'); }
            else { g.addColorStop(0, '#A6EEF8'); g.addColorStop(0.25, '#43B6DA'); g.addColorStop(0.5, '#1A78A8'); g.addColorStop(0.75, '#0C4570'); g.addColorStop(1, '#03142A'); }
            x.fillStyle = g; x.fillRect(0, 0, W, H);
            // rayons de soleil
            x.save(); x.globalCompositeOperation = 'lighter';
            for (let i = 0; i < 6; i++) {
                const bx = W * (i / 5) + Math.sin(t * 0.35 * doux + i * 1.7) * W * 0.05, larg = W * (0.05 + (i % 3) * 0.025);
                const rg = x.createLinearGradient(0, 0, 0, H * 0.8); rg.addColorStop(0, 'rgba(255,255,255,.22)'); rg.addColorStop(1, 'rgba(255,255,255,0)');
                x.fillStyle = rg; x.beginPath(); x.moveTo(bx - larg * 0.3, 0); x.lineTo(bx + larg * 0.3, 0); x.lineTo(bx + larg + W * 0.08, H * 0.8); x.lineTo(bx - larg + W * 0.08, H * 0.8); x.fill();
            }
            x.restore();
            // reflets ondulés en surface
            x.strokeStyle = 'rgba(255,255,255,.35)'; x.lineWidth = 2;
            for (let j = 0; j < 2; j++) { x.beginPath(); for (let i = 0; i <= 40; i++) { const px = W * i / 40, py = 6 + j * 8 + Math.sin(i * 0.6 + t * 1.6 * doux + j) * 3; i ? x.lineTo(px, py) : x.moveTo(px, py); } x.stroke(); }
            // particules qui flottent
            neige.forEach((p) => { p.y -= p.v * dt * doux; if (p.y < -0.02) { p.y = 1.02; p.x = Math.random(); }
                x.fillStyle = `rgba(255,255,255,${0.15 + 0.25 * (1 - p.y)})`; x.beginPath(); x.arc((p.x + Math.sin(t * 0.5 + p.ph) * 0.01) * W, p.y * H, p.r, 0, 7); x.fill(); });
            // fond sableux et algues
            const sol = H * 0.94; x.fillStyle = o.chemin ? '#E9CF8E' : '#0A2B3F'; x.beginPath(); x.moveTo(0, H);
            for (let i = 0; i <= 20; i++) x.lineTo(W * i / 20, sol + Math.sin(i * 1.3) * H * 0.015); x.lineTo(W, H); x.fill();
            x.lineCap = 'round';
            algues.forEach((a) => { const base = sol + 4, haut = a.h * H; x.strokeStyle = a.c; x.lineWidth = Math.max(3, W * 0.006); x.beginPath(); x.moveTo(a.x * W, base);
                for (let k = 1; k <= 6; k++) { const yy = base - haut * k / 6, dx = Math.sin(t * 1.4 * doux + a.ph + k * 0.6) * k * 2.2; x.lineTo(a.x * W + dx, yy); } x.stroke(); });
            o.dessus && o.dessus(x, W, H, t, dt);
            // bulles
            bulles = bulles.filter((b) => b.vie > 0);
            bulles.forEach((b) => { b.vie -= dt; b.y -= b.v * dt; b.x += Math.sin(t * 4 + b.ph) * 0.4;
                x.strokeStyle = `rgba(255,255,255,${Math.min(1, b.vie) * 0.8})`; x.lineWidth = 1.5; x.beginPath(); x.arc(b.x, b.y, b.r, 0, 7); x.stroke();
                x.fillStyle = `rgba(255,255,255,${Math.min(1, b.vie) * 0.25})`; x.beginPath(); x.arc(b.x - b.r * 0.3, b.y - b.r * 0.3, b.r * 0.35, 0, 7); x.fill(); });
            // le voile sombre et la lampe
            if (o.noir) {
                lampe.x += (lampe.cx - lampe.x) * (1 - Math.pow(0.002, dt)); lampe.y += (lampe.cy - lampe.y) * (1 - Math.pow(0.002, dt));
                if (o.lampe) {
                    const R = Math.min(W, H) * ([0, 0, 0.42, 0.36, 0.3][N - 1] ?? 0.3), lx = lampe.x * W, ly = lampe.y * H;
                    const lg = x.createRadialGradient(lx, ly, R * 0.25, lx, ly, R);
                    lg.addColorStop(0, `rgba(2,8,20,0)`); lg.addColorStop(1, `rgba(2,8,20,${o.noir})`);
                    x.fillStyle = `rgba(2,8,20,${o.noir})`; x.beginPath(); x.rect(0, 0, W, H); x.arc(lx, ly, R, 0, Math.PI * 2, true); x.fill('evenodd');
                    x.fillStyle = lg; x.beginPath(); x.arc(lx, ly, R, 0, 7); x.fill();
                } else { x.fillStyle = `rgba(2,8,20,${o.noir})`; x.fillRect(0, 0, W, H); }
            }
        };
        const boucle = (now) => { if (!vivant) return; const dt = Math.min(0.05, (now - avant) / 1000); avant = now; t += dt; dessiner(dt); raf = requestAnimationFrame(boucle); };
        raf = requestAnimationFrame(boucle);
        return {
            bulles(bx, by, n) { for (let i = 0; i < n; i++) bulles.push({ x: bx + (Math.random() - 0.5) * 40, y: by + (Math.random() - 0.5) * 20, r: 2 + Math.random() * 6, v: 40 + Math.random() * 80, vie: 1 + Math.random(), ph: Math.random() * 6 }); },
            stop() { vivant = false; cancelAnimationFrame(raf); ro.disconnect(); },
        };
    };
    // Poisson-clown dessiné : corps orange, bandes blanches cerclées de noir, queue qui ondule.
    const poissonClown = (x, px, py, s, a, t) => {
        x.save(); x.translate(px, py); x.rotate(a); const q = Math.sin(t * 12) * 0.25;
        x.fillStyle = '#F26B1D'; x.strokeStyle = '#2A1205'; x.lineWidth = s * 0.06;
        x.beginPath(); x.moveTo(-s * 0.85, 0); x.lineTo(-s * 1.35, -s * 0.45 + q * s); x.quadraticCurveTo(-s * 1.2, q * s * 0.5, -s * 1.35, s * 0.45 + q * s); x.closePath(); x.fill(); x.stroke();
        x.beginPath(); x.ellipse(0, 0, s, s * 0.6, 0, 0, Math.PI * 2); x.fill(); x.stroke();
        x.save(); x.clip();
        [[-0.45, 0.16], [0.25, 0.2]].forEach(([bx, w]) => { x.fillStyle = '#fff'; x.fillRect(s * bx - s * w / 2, -s, s * w, s * 2); x.strokeRect(s * bx - s * w / 2, -s, s * w, s * 2); });
        x.restore();
        x.beginPath(); x.ellipse(0, 0, s, s * 0.6, 0, 0, Math.PI * 2); x.stroke();
        x.fillStyle = '#F7943F'; x.beginPath(); x.ellipse(-s * 0.05, s * 0.45, s * 0.28, s * 0.14, 0.5 + q, 0, 7); x.fill(); x.stroke();
        x.fillStyle = '#fff'; x.beginPath(); x.arc(s * 0.6, -s * 0.15, s * 0.17, 0, 7); x.fill(); x.stroke();
        x.fillStyle = '#111'; x.beginPath(); x.arc(s * 0.64, -s * 0.15, s * 0.08, 0, 7); x.fill();
        x.restore();
    };
    // Méduse translucide qui pulse, tentacules qui ondulent.
    const meduse = (x, px, py, s, t, [r, g, b]) => {
        const p = 1 + Math.sin(t * 3) * 0.08;
        x.save(); x.translate(px, py);
        x.strokeStyle = `rgba(${r},${g},${b},.6)`; x.lineWidth = s * 0.06; x.lineCap = 'round';
        for (let i = 0; i < 5; i++) { const bx = (i - 2) * s * 0.3; x.beginPath(); x.moveTo(bx, s * 0.1);
            for (let k = 1; k <= 5; k++) x.lineTo(bx + Math.sin(t * 3 + i + k * 0.9) * s * 0.12, s * 0.1 + k * s * 0.28); x.stroke(); }
        const gr = x.createRadialGradient(0, -s * 0.2, s * 0.1, 0, 0, s * 0.9);
        gr.addColorStop(0, `rgba(255,255,255,.95)`); gr.addColorStop(0.5, `rgba(${r},${g},${b},.75)`); gr.addColorStop(1, `rgba(${r},${g},${b},.25)`);
        x.fillStyle = gr; x.beginPath(); x.ellipse(0, 0, s * 0.8 * p, s * 0.65 / p, 0, Math.PI, 0);
        for (let i = 0; i <= 6; i++) x.lineTo(s * 0.8 * p - i * s * 1.6 * p / 6, (i % 2 ? s * 0.18 : s * 0.06));
        x.closePath(); x.fill();
        x.fillStyle = 'rgba(40,20,60,.8)'; x.beginPath(); x.arc(-s * 0.22, -s * 0.2, s * 0.07, 0, 7); x.arc(s * 0.22, -s * 0.2, s * 0.07, 0, 7); x.fill();
        x.restore();
    };
    // Arche de corail qui marque le lagon.
    const corail = (x, px, H, s, t) => {
        const couls = ['#FF7A8A', '#FFB45C', '#C978F2', '#FF9DD2'];
        for (let i = 0; i < 7; i++) { const bx = px - s * 0.3 + (i % 4) * s * 0.12, h = s * (0.3 + (i * 37 % 10) / 20), cy = i < 4 ? H : 0, dir = i < 4 ? -1 : 1;
            x.strokeStyle = couls[i % 4]; x.lineWidth = s * 0.05; x.lineCap = 'round'; x.beginPath(); x.moveTo(bx, cy);
            const sw = Math.sin(t * 1.2 + i) * s * 0.03; x.quadraticCurveTo(bx + sw, cy + dir * h * 0.6, bx - s * 0.05 + sw, cy + dir * h); x.stroke();
            x.beginPath(); x.moveTo(bx + sw * 0.5, cy + dir * h * 0.5); x.quadraticCurveTo(bx + s * 0.08 + sw, cy + dir * h * 0.6, bx + s * 0.09 + sw, cy + dir * h * 0.8); x.stroke(); }
    };

    const JEUX = {
        /* Qui fait ce bruit ? Écoute, puis touche le bon animal. Plus de manches et de choix à chaque niveau. */
        bruit: {
            regle: 'Appuie sur le haut-parleur, écoute bien, puis touche l’animal qui fait ce bruit. Attention au temps !',
            lancer() {
                let liste = avecSon(duMonde); if (liste.length < 3) liste = avecSon(tous); if (liste.length < 3) liste = CRIS;
                const manches = 4 + Math.floor(N / 2), choix = Math.min(2 + Math.ceil(N / 2), 6, liste.length);
                max = manches * 10; let m = 0;
                const tour = () => {
                    if (m >= manches) return fin();
                    const bon = liste[Math.floor(Math.random() * liste.length)];
                    const options = melange([bon, ...melange(liste.filter((a) => a !== bon)).slice(0, choix - 1)]);
                    zone.innerHTML = `<p class="jeu-consigne">Manche ${m + 1} / ${manches}</p><button type="button" class="haut-parleur" aria-label="Écouter le bruit">🔊</button><div class="choix choix-${options.length}"></div>`;
                    const ecouter = () => { if (bon.son) new Audio(bon.son).play().catch(() => parler(bon.cri)); else parler(bon.cri); };
                    $('.haut-parleur', zone).onclick = ecouter; ecouter();
                    options.forEach((a) => { const b = el('button', 'carte-choix', visuel(a) + `<strong>${esc(a.nom)}</strong>`); b.type = 'button';
                        b.onclick = () => { if (b.disabled) return; zone.querySelectorAll('.carte-choix').forEach((x) => (x.disabled = true));
                            if (a === bon) { b.classList.add('juste'); points(10); } else { b.classList.add('faux'); [...zone.querySelectorAll('.carte-choix')][options.indexOf(bon)].classList.add('juste'); }
                            m++; setTimeout(tour, 900); };
                        $('.choix', zone).appendChild(b); });
                };
                demarrerChrono(manches * Math.max(7, 14 - N), fin); tour();
            },
        },
        /* D'où je viens ? Chaque animal sur son continent ; plus de continents proposés à chaque niveau. */
        pays: {
            regle: 'Regarde l’animal et touche le continent d’où il vient. Plus tu vas vite, plus tu marques de points !',
            lancer() {
                const C = { afrique: ['Afrique', '🌍'], amerique: ['Amérique', '🌎'], asie: ['Asie', '🌏'], europe: ['Europe', '🏔️'], oceanie: ['Océanie', '🏝️'] };
                const liste = melange(tous.filter((a) => C[a.continent]));
                if (!liste.length) { zone.innerHTML = '<p class="jeu-vide">Ajoute le continent des animaux dans le back-office pour jouer à ce jeu.</p>'; max = 1; return; }
                const manches = Math.min(4 + Math.floor(N / 2), liste.length + 4), nbC = N < 3 ? 2 : N < 5 ? 3 : N < 8 ? 4 : 5;
                max = manches * 15; let m = 0;
                const tour = () => {
                    if (m >= manches) return fin();
                    const a = liste[m % liste.length], debut = Date.now();
                    const conts = melange([a.continent, ...melange(Object.keys(C).filter((k) => k !== a.continent)).slice(0, nbC - 1)]);
                    zone.innerHTML = `<p class="jeu-consigne">Manche ${m + 1} / ${manches}</p><div class="animal-vedette">${visuel(a, 'vis grand')}<strong>${esc(a.nom)}</strong></div><div class="choix choix-${conts.length}"></div>`;
                    conts.forEach((k) => { const b = el('button', 'carte-choix continent', `<span class="vis-emoji">${C[k][1]}</span><strong>${C[k][0]}</strong>`); b.type = 'button';
                        b.onclick = () => { zone.querySelectorAll('.carte-choix').forEach((x) => (x.disabled = true));
                            if (k === a.continent) { b.classList.add('juste'); points(Date.now() - debut < 4000 ? 15 : 10); } else { b.classList.add('faux'); [...zone.querySelectorAll('.carte-choix')][conts.indexOf(a.continent)].classList.add('juste'); }
                            m++; setTimeout(tour, 900); };
                        $('.choix', zone).appendChild(b); });
                };
                demarrerChrono(manches * Math.max(6, 12 - N), fin); tour();
            },
        },
        /* Qui mange quoi ? Relie chaque animal à son repas. Plus d'animaux (tirés au hasard) à chaque niveau. */
        repas: {
            regle: 'Touche un animal, puis ce qu’il mange. Relie tous les animaux à leur repas avant la fin du temps !',
            lancer() {
                const liste = melange(duMonde.filter((a) => a.mange).concat(melange(tous.filter((a) => a.mange && a.monde !== D.monde))));
                const nb = Math.min(2 + Math.ceil(N / 2), 6, liste.length);
                if (nb < 2) { zone.innerHTML = '<p class="jeu-vide">Ajoute ce que mangent les animaux dans le back-office pour jouer à ce jeu.</p>'; max = 1; return; }
                const paire = liste.slice(0, nb); max = nb * 10; let choisi = null, faites = 0;
                zone.innerHTML = '<p class="jeu-consigne">Relie chaque animal à son repas</p><div class="relier"><div class="col-animaux"></div><div class="col-repas"></div></div>';
                paire.forEach((a, i) => { const b = el('button', 'carte-choix ligne', visuel(a) + `<strong>${esc(a.nom)}</strong>`); b.type = 'button'; b.dataset.i = i;
                    b.onclick = () => { if (b.classList.contains('juste')) return; zone.querySelectorAll('.col-animaux .carte-choix').forEach((x) => x.classList.remove('choisi')); b.classList.add('choisi'); choisi = i; };
                    $('.col-animaux', zone).appendChild(b); });
                melange(paire.map((a, i) => ({ t: a.mange, i }))).forEach((r) => { const b = el('button', 'carte-choix ligne repas', `<span class="vis-emoji">🍽️</span><strong>${esc(r.t)}</strong>`); b.type = 'button';
                    b.onclick = () => { if (choisi == null || b.classList.contains('juste')) return; const a = zone.querySelector(`.col-animaux [data-i="${choisi}"]`);
                        if (paire[choisi].mange === r.t) { a.classList.remove('choisi'); a.classList.add('juste'); b.classList.add('juste'); points(10); faites++; choisi = null; if (faites === nb) setTimeout(fin, 600); }
                        else { b.classList.add('faux'); setTimeout(() => b.classList.remove('faux'), 500); points(-2); } };
                    $('.col-repas', zone).appendChild(b); });
                demarrerChrono(20 + nb * 10 - N, fin);
            },
        },
        /* La ferme a besoin de toi : choisis foin, eau ou graines et donne-les à l'animal qui les demande. */
        cultive: {
            regle: 'Les animaux de la ferme te demandent du foin 🌾, de l’eau 💧 ou des graines 🌽. Choisis le bon outil en bas, puis touche l’animal. Sois rapide !',
            lancer() {
                const animaux = ['🐐', '🐄', '🐑', '🐔', '🫏', '🐖'].slice(0, Math.min(3 + Math.floor(N / 3), 6));
                const besoins = { '🌾': 'du foin', '💧': 'de l’eau', '🌽': 'des graines' };
                let outil = null, fini = false; const duree = 35 + N * 2; max = 0;
                zone.innerHTML = `<p class="jeu-consigne">Donne à chaque animal ce qu’il demande</p><div class="ferme">${animaux.map((a, i) => `<button type="button" class="enclos" data-i="${i}"><span class="besoin" hidden></span><span class="animal-ferme">${a}</span></button>`).join('')}</div><div class="outils">${Object.keys(besoins).map((o) => `<button type="button" class="outil" data-o="${o}" aria-label="${besoins[o]}">${o}</button>`).join('')}</div>`;
                zone.querySelectorAll('.outil').forEach((b) => (b.onclick = () => { outil = b.dataset.o; zone.querySelectorAll('.outil').forEach((x) => x.classList.toggle('choisi', x === b)); }));
                const minuteurs = [];
                const nouveau = () => { if (fini) return; const libres = [...zone.querySelectorAll('.enclos')].filter((e) => !e.dataset.besoin); if (!libres.length) return;
                    const e = libres[Math.floor(Math.random() * libres.length)], o = melange(Object.keys(besoins))[0];
                    e.dataset.besoin = o; const s = $('.besoin', e); s.textContent = o; s.hidden = false; max += 10; afficher();
                    const t = setTimeout(() => { if (e.dataset.besoin === o) { delete e.dataset.besoin; s.hidden = true; e.classList.add('triste'); setTimeout(() => e.classList.remove('triste'), 600); } }, Math.max(3500, 8000 - N * 450)); minuteurs.push(t); };
                zone.querySelectorAll('.enclos').forEach((e) => (e.onclick = () => { if (!e.dataset.besoin || !outil) return;
                    if (e.dataset.besoin === outil) { delete e.dataset.besoin; $('.besoin', e).hidden = true; e.classList.add('content'); setTimeout(() => e.classList.remove('content'), 500); points(10); }
                    else { e.classList.add('faux'); setTimeout(() => e.classList.remove('faux'), 400); } }));
                const rythme = setInterval(nouveau, Math.max(900, 2400 - N * 160)); nouveau();
                finJeu = () => { fini = true; clearInterval(rythme); minuteurs.forEach(clearTimeout); };
                demarrerChrono(duree, fin);
            },
        },
        /* À quelle profondeur ? Place chaque animal dans la bonne couche de l'océan. La silhouette devient floue avec les niveaux. */
        /* La grande profondeur : un animal nage devant toi, touche la couche de l'océan où il vit.
           L'océan est dessiné en direct (rayons de lumière, particules, algues) et s'assombrit à chaque niveau ;
           dès le niveau 3 une lampe suit le doigt. */
        profondeur: {
            regle: 'Un animal marin passe devant toi : touche la couche de l’océan où il vit. À chaque niveau la mer devient plus sombre et l’animal plus flou. Dès le niveau 3, ton doigt devient une lampe : promène-le pour éclairer !',
            lancer() {
                const couches = [['surface', 'La surface'], ['recif', 'Le récif de corail'], ['large', 'Le grand large'], ['abysses', 'Les grandes profondeurs']];
                const especes = [['Manchot du Cap', '🐧', 'surface'], ['Dauphin', '🐬', 'surface'], ['Phoque', '🦭', 'surface'], ['Poisson-clown', '🐠', 'recif'], ['Tortue verte', '🐢', 'recif'],
                    ['Poisson-globe', '🐡', 'recif'], ['Requin', '🦈', 'large'], ['Baleine', '🐋', 'large'], ['Thon', '🐟', 'large'], ['Calmar géant', '🦑', 'abysses'], ['Pieuvre Dumbo', '🐙', 'abysses'], ['Crevette des abysses', '🦐', 'abysses']];
                const manches = 5 + N, flou = (N - 1) * 1.6, ombre = N >= 4; max = manches * 10; let m = 0, attente = false; const tirage = melange(especes);
                const noir = [0.1, 0.32, 0.55, 0.72, 0.85][N - 1] ?? 0.85, lampe = N >= 3;
                zone.innerHTML = `<div class="mer">${couches.map(([k, t], i) => `<button type="button" class="mer-bande" data-k="${k}" style="--i: ${i}"><span>${t}</span></button>`).join('')}
                    <div class="mer-bete" aria-live="polite"><span class="mer-bulle"><span class="mer-emoji"></span></span><strong></strong></div></div>`;
                const mer = $('.mer', zone), bete = $('.mer-bete', zone);
                const sc = scene(mer, { noir, lampe });
                const tour = () => {
                    if (m >= manches) return fin();
                    const [nom, emoji, k] = tirage[m % tirage.length];
                    // si l'animal a une photo dans l'admin (même nom), on montre la photo plutôt que l'émoji
                    const sans = (t) => String(t || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
                    const fiche = tous.find((a) => a.photo && (sans(a.nom) === sans(nom) || sans(a.nom).startsWith(sans(nom).split(' ')[0])));
                    $('.mer-emoji', bete).innerHTML = fiche ? `<img src="${esc(fiche.photo)}" alt="">` : esc(emoji);
                    $('.mer-emoji', bete).style.filter = `blur(${flou}px)${ombre ? ' brightness(0)' : ''}`;
                    $('strong', bete).textContent = N >= 3 ? 'Qui suis-je ?' : nom;
                    bete.dataset.k = k; bete.dataset.nom = nom; bete.getAnimations().forEach((an) => an.cancel());
                    bete.style.opacity = 1; bete.classList.remove('arrive'); void bete.offsetWidth; bete.classList.add('arrive'); attente = false;
                };
                zone.querySelectorAll('.mer-bande').forEach((c) => (c.onclick = () => {
                    if (attente || !bete.dataset.k) return; attente = true;
                    const bon = c.dataset.k === bete.dataset.k; c.classList.add(bon ? 'juste' : 'faux'); if (bon) points(10);
                    $('strong', bete).textContent = (bon ? 'Oui ! ' : 'Non… ') + bete.dataset.nom; $('.mer-emoji', bete).style.filter = 'none';
                    // l'animal file doucement vers sa vraie couche, des bulles s'échappent
                    const vraie = zone.querySelector(`.mer-bande[data-k="${bete.dataset.k}"]`), rm = mer.getBoundingClientRect(), rv = vraie.getBoundingClientRect(), rb = bete.getBoundingClientRect();
                    const dy = (rv.top + rv.height / 2) - (rb.top + rb.height / 2);
                    sc.bulles(rv.left - rm.left + rv.width / 2, rv.top - rm.top + rv.height / 2, bon ? 24 : 8);
                    bete.classList.remove('arrive');
                    bete.animate([{ transform: 'translate(-50%, -50%)' }, { transform: `translate(-50%, calc(-50% + ${dy}px)) scale(.9)`, opacity: 1, offset: .7 }, { transform: `translate(-50%, calc(-50% + ${dy}px)) scale(.8)`, opacity: 0 }],
                        { duration: 1300, easing: 'cubic-bezier(.45,.05,.3,1)', fill: 'forwards' });
                    delete bete.dataset.k;
                    setTimeout(() => { zone.querySelectorAll('.mer-bande').forEach((x) => x.classList.remove('juste', 'faux')); m++; tour(); }, 1400);
                }));
                finJeu = () => sc.stop();
                demarrerChrono(manches * Math.max(6, 11 - N), fin); tour();
            },
        },
        /* Fraye-toi un chemin : guide le poisson-clown jusqu'au lagon sans toucher les méduses. Tout est dessiné (pas d'émojis). */
        chemin: {
            regle: 'Guide le poisson avec ton doigt (ou les flèches du clavier) jusqu’au lagon lumineux, à droite. Évite les méduses : tu as 3 vies !',
            lancer() {
                const niv = Math.max(1, N - 5); // 1 à 5
                zone.innerHTML = '<div class="mer mer-chemin" aria-label="Guide le poisson jusqu’au lagon"><p class="mer-vies" data-vies>❤️❤️❤️</p></div>';
                const mer = $('.mer', zone); max = 100;
                const P = { x: 0.07, y: 0.5, cx: 0.07, cy: 0.5, a: 0 }; let vies = 3, invincible = 0, fini = false;
                const nbM = 3 + niv * 2, meduses = Array.from({ length: nbM }, (_, i) => ({ x: 0.2 + i * (0.62 / Math.max(1, nbM - 1)), y: Math.random(), v: (0.05 + Math.random() * (0.04 + niv * 0.025)) * (Math.random() < 0.5 ? -1 : 1), ph: Math.random() * 6, coul: Math.random() < 0.5 ? [255, 140, 200] : [170, 140, 255] }));
                const sc = scene(mer, { noir: 0, chemin: true, dessus(x, W, H, t, dt) {
                    if (!fini) {
                        const k = 1 - Math.pow(0.0025, dt); // poursuite douce, indépendante de la vitesse de l'écran
                        const ox = P.x, oy = P.y; P.x += (P.cx - P.x) * k; P.y += (P.cy - P.y) * k;
                        P.x = Math.min(0.97, Math.max(0.03, P.x)); P.y = Math.min(0.94, Math.max(0.06, P.y));
                        const vx = (P.x - ox) * W, vy = (P.y - oy) * H; if (Math.hypot(vx, vy) > 0.3) P.a += (Math.atan2(vy, Math.max(Math.abs(vx), 0.5) * Math.sign(vx || 1)) * 0.6 - P.a) * 0.15;
                        meduses.forEach((md) => { md.y += md.v * dt; if (md.y < 0.08 || md.y > 0.92) { md.v *= -1; md.y = Math.min(0.92, Math.max(0.08, md.y)); } });
                        if (invincible > 0) invincible -= dt;
                        else if (meduses.some((md) => Math.hypot((md.x - P.x) * W, (md.y + Math.sin(t * 2 + md.ph) * 0.01 - P.y) * H) < Math.min(W, H) * 0.085)) {
                            vies--; invincible = 1.2; sc.bulles(P.x * W, P.y * H, 14); $('[data-vies]', zone).textContent = '❤️'.repeat(vies) + '🤍'.repeat(3 - vies);
                            if (vies <= 0) { score = 0; afficher(); fini = true; setTimeout(fin, 300); }
                        }
                        if (P.x > 0.9) { score = [0, 60, 80, 100][vies]; afficher(); fini = true; sc.bulles(P.x * W, P.y * H, 30); setTimeout(fin, 500); }
                    }
                    const u = Math.min(W, H);
                    // le lagon : arche de corail lumineuse
                    const lg = x.createRadialGradient(W * 0.97, H * 0.5, 0, W * 0.97, H * 0.5, u * 0.45); lg.addColorStop(0, 'rgba(255,240,170,.85)'); lg.addColorStop(0.5, 'rgba(120,230,210,.35)'); lg.addColorStop(1, 'rgba(120,230,210,0)');
                    x.fillStyle = lg; x.fillRect(W * 0.6, 0, W * 0.4, H);
                    corail(x, W * 0.95, H, u * 0.5, t);
                    meduses.forEach((md) => meduse(x, md.x * W, (md.y + Math.sin(t * 2 + md.ph) * 0.01) * H, u * 0.07, t + md.ph, md.coul));
                    x.globalAlpha = invincible > 0 && Math.floor(invincible * 8) % 2 ? 0.35 : 1;
                    poissonClown(x, P.x * W, P.y * H, u * 0.075, P.a, t); x.globalAlpha = 1;
                } });
                const vise = (ev) => { const r = mer.getBoundingClientRect(); P.cx = (ev.clientX - r.left) / r.width; P.cy = (ev.clientY - r.top) / r.height; };
                mer.addEventListener('pointermove', vise); mer.addEventListener('pointerdown', vise);
                mer.addEventListener('touchmove', (e) => { e.preventDefault(); vise(e.touches[0]); }, { passive: false });
                const touches = (e) => { const d = { ArrowUp: [0, -0.08], ArrowDown: [0, 0.08], ArrowLeft: [-0.06, 0], ArrowRight: [0.06, 0] }[e.key]; if (d) { e.preventDefault(); P.cx = P.x + d[0]; P.cy = P.y + d[1]; } };
                document.addEventListener('keydown', touches);
                finJeu = () => { fini = true; sc.stop(); document.removeEventListener('keydown', touches); };
                demarrerChrono(Math.max(25, 50 - niv * 4), fin);
            },
        },
        /* Memory des papillons : 3×3 puis 4×4, 5×5 et 6×6 (une fleur bonus au centre quand la grille est impaire). */
        memory: {
            regle: 'Retourne deux cartes : si elles sont pareilles, tu gardes la paire ! Trouve toutes les paires avant la fin du temps.',
            lancer() {
                const cote = [3, 4, 5, 6, 6][Math.floor((N - 1) / 2)] || 6, cases = cote * cote, nbPaires = Math.floor(cases / 2);
                const motifs = melange(['🦋', '🐛', '🌸', '🌺', '🌼', '🌻', '🐝', '🐞', '🌿', '🍃', '🌷', '🍄', '🐌', '🪲', '🌈', '🍓', '🍯', '🌹']).slice(0, nbPaires);
                let cartes = melange([...motifs, ...motifs]); if (cases % 2) cartes.splice(Math.floor(cases / 2), 0, '★');
                max = nbPaires * 10; let ouvertes = [], trouvees = 0, bloque = false;
                zone.innerHTML = `<div class="memory" style="--cote: ${cote}">${cartes.map((c, i) => `<button type="button" class="carte-memory${c === '★' ? ' bonus' : ''}" data-i="${i}" ${c === '★' ? 'disabled' : ''} aria-label="Carte ${i + 1}"><span class="dos">🦋</span><span class="face">${c === '★' ? '🌸' : c}</span></button>`).join('')}</div>`;
                zone.querySelectorAll('.carte-memory:not(.bonus)').forEach((b) => (b.onclick = () => { if (bloque || b.classList.contains('retournee')) return;
                    b.classList.add('retournee'); ouvertes.push(b); if (ouvertes.length < 2) return;
                    const [a, c] = ouvertes; ouvertes = [];
                    if (cartes[a.dataset.i] === cartes[c.dataset.i]) { a.classList.add('trouvee'); c.classList.add('trouvee'); points(10); if (++trouvees === nbPaires) setTimeout(fin, 500); }
                    else { bloque = true; setTimeout(() => { a.classList.remove('retournee'); c.classList.remove('retournee'); bloque = false; }, 750); } }));
                demarrerChrono(Math.round(nbPaires * (9 - Math.min(N, 9) * 0.35) + 10), fin);
            },
        },
        /* Attrape les papillons : touche-les avant qu'ils s'envolent ; à partir du niveau 4, évite les abeilles. */
        attrape: {
            regle: 'Touche les papillons pour les attraper ! Attention, à partir du niveau 4 des abeilles se cachent parmi eux : ne les touche pas.',
            lancer() {
                const niv = N / 2, objectif = 8 + niv * 3; max = objectif * 10;
                zone.innerHTML = `<div class="pre-fleuri"><p class="jeu-consigne">Attrape ${objectif} papillons !</p></div>`;
                const pre = $('.pre-fleuri', zone); let fini = false; const timers = [];
                const lacher = () => { if (fini) return;
                    const abeille = N >= 4 && Math.random() < 0.18 + niv * 0.02, b = el('button', 'volant' + (abeille ? ' abeille' : ''), abeille ? '🐝' : '🦋'); b.type = 'button';
                    b.setAttribute('aria-label', abeille ? 'Abeille' : 'Papillon');
                    const duree = Math.max(1.6, 4.2 - niv * 0.35); b.style.left = (5 + Math.random() * 85) + '%'; b.style.setProperty('--dx', (Math.random() * 240 - 120) + 'px'); b.style.animationDuration = duree + 's';
                    if (!abeille) b.style.filter = `hue-rotate(${Math.floor(Math.random() * 300)}deg)`;
                    b.onclick = () => { if (b.classList.contains('pris')) return; b.classList.add('pris'); points(abeille ? -10 : 10); if (!abeille && score >= max) setTimeout(fin, 300); setTimeout(() => b.remove(), 300); };
                    pre.appendChild(b); timers.push(setTimeout(() => b.remove(), duree * 1000)); };
                const rythme = setInterval(lacher, Math.max(350, 900 - N * 55)); lacher();
                finJeu = () => { fini = true; clearInterval(rythme); timers.forEach(clearTimeout); };
                demarrerChrono(30 + Math.round(niv * 2), fin);
            },
        },
    };

    // ---------- Lancement ----------
    const jeu = JEUX[D.jeu];
    $('[data-regle]').textContent = jeu.regle;
    if (!Q4MProgression.ouvert(D.monde, N)) {
        $('[data-regle]').textContent = `Ce niveau est encore fermé : gagne d’abord le niveau ${N - 1} !`;
        const b = $('[data-commencer]'); b.textContent = 'Retour au monde'; b.onclick = () => history.back(); return;
    }
    const partir = () => { $('[data-ecran="depart"]').hidden = true; $('[data-ecran="fin"]').hidden = true; $('.niveau-chrono').classList.remove('alerte');
        score = 0; max = 0; finJeu = null; actif = true; zone.innerHTML = ''; jeu.lancer(); afficher(); };
    $('[data-commencer]').onclick = partir;
    $('[data-rejouer]').onclick = partir;
})();
