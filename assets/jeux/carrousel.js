/*
 * Carrousel « Écoute les animaux » : glisser du doigt, flèches, glands, flèches du clavier.
 * Toucher la photo : la voix dit le nom de l'animal, puis on entend son cri (fichier du back-office ou cri écrit lu à voix haute).
 */
(() => {
    const c = document.querySelector('[data-carrousel]'); if (!c) return;
    const piste = c.querySelector('[data-piste]'), diapos = [...c.querySelectorAll('[data-diapo]')], glands = [...c.querySelectorAll('[data-aller]')];
    if (!diapos.length) { c.querySelectorAll('.carrousel-fleche').forEach((b) => (b.hidden = true)); return; }
    let i = 0, audio = null;
    const aller = (n, anim = true) => {
        i = (n + diapos.length) % diapos.length;
        piste.style.transition = anim ? '' : 'none';
        piste.style.transform = `translateX(${-i * 100}%)`;
        glands.forEach((g, k) => { g.classList.toggle('actif', k === i); g.setAttribute('aria-selected', k === i); });
        diapos.forEach((d, k) => { d.tabIndex = k === i ? 0 : -1; d.setAttribute('aria-hidden', k !== i); });
    };
    const parler = (t, fin) => {
        if (!('speechSynthesis' in window) || !t) { fin && fin(); return; }
        speechSynthesis.cancel(); const u = new SpeechSynthesisUtterance(t); u.lang = 'fr-FR'; u.rate = 0.95; u.pitch = 1.15; u.onend = () => fin && fin(); speechSynthesis.speak(u);
    };
    const ecouter = (d) => {
        if (audio) { audio.pause(); audio = null; }
        d.classList.remove('joue'); void d.offsetWidth; d.classList.add('joue');
        parler(d.dataset.nom, () => {
            if (d.dataset.son) { audio = new Audio(d.dataset.son); audio.play().catch(() => parler(d.dataset.cri)); }
            else if (d.dataset.cri) parler(d.dataset.cri);
        });
    };
    c.querySelector('[data-precedent]').onclick = () => aller(i - 1);
    c.querySelector('[data-suivant]').onclick = () => aller(i + 1);
    glands.forEach((g) => (g.onclick = () => aller(+g.dataset.aller)));
    // glisser du doigt : la piste suit le doigt, puis se cale sur la photo la plus proche
    let x0 = null, dx = 0, larg = 1, bouge = false;
    piste.addEventListener('pointerdown', (e) => { x0 = e.clientX; dx = 0; bouge = false; larg = piste.parentElement.clientWidth; piste.style.transition = 'none'; piste.setPointerCapture(e.pointerId); });
    piste.addEventListener('pointermove', (e) => { if (x0 == null) return; dx = e.clientX - x0; if (Math.abs(dx) > 6) bouge = true; piste.style.transform = `translateX(calc(${-i * 100}% + ${dx}px))`; });
    const lacher = () => { if (x0 == null) return; x0 = null; piste.style.transition = '';
        if (bouge && Math.abs(dx) > larg * 0.18) aller(i + (dx < 0 ? 1 : -1)); else aller(i); };
    piste.addEventListener('pointerup', lacher); piste.addEventListener('pointercancel', lacher);
    diapos.forEach((d) => d.addEventListener('click', (e) => { if (bouge) { e.preventDefault(); return; } ecouter(d); }));
    document.addEventListener('keydown', (e) => { if (e.key === 'ArrowLeft') aller(i - 1); if (e.key === 'ArrowRight') aller(i + 1); });
    aller(0, false);
})();
