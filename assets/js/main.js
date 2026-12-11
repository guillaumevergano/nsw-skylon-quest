(function () {
  var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  // Pluie de baskets : crée des chaussures qui tombent sur tout l'écran pendant `duration` ms.
  function shoeRain(duration) {
    if (reduceMotion) return;
    var layer = document.createElement('div');
    layer.className = 'rain';
    layer.setAttribute('aria-hidden', 'true');
    document.body.appendChild(layer);
    var count = Math.min(60, Math.max(24, Math.round(window.innerWidth / 28)));
    for (var i = 0; i < count; i++) {
      var shoe = document.createElement('img');
      shoe.src = 'assets/img/shoe-small.webp';
      shoe.alt = '';
      shoe.className = 'rain__shoe';
      var size = 48 + Math.random() * 90;
      shoe.style.width = size + 'px';
      shoe.style.left = (Math.random() * 100) + 'vw';
      shoe.style.animationDuration = (1.8 + Math.random() * 1.8) + 's';
      shoe.style.animationDelay = (Math.random() * (duration / 1000 - 1.5)) + 's';
      shoe.style.setProperty('--r0', (Math.random() * 360) + 'deg');
      shoe.style.setProperty('--r1', (Math.random() * 720 - 360) + 'deg');
      shoe.style.setProperty('--flip', Math.random() > .5 ? '1' : '-1');
      layer.appendChild(shoe);
    }
    setTimeout(function () { layer.classList.add('is-done'); }, duration);
    setTimeout(function () { layer.remove(); }, duration + 1200);
  }

  // ---- Vibes : micro-vibrations du titre et brouillard aléatoires -------
  var rand = function (a, b) { return a + Math.random() * (b - a); };
  // Le tempo de la session choisie règle la fréquence des effets (SPEED = plus souvent).
  var pace = 1;
  function setTempo(bpm) {
    bpm = parseInt(bpm, 10);
    pace = bpm ? 110 / bpm : 1;
  }
  var later = function (fn, min, max) { return setTimeout(fn, rand(min, max) * pace); };

  // Salves de micro-vibrations sur le titre principal (titre retrouvé à chaque fois :
  // la vue merci remplace le contenu sans recharger la page).
  function vibrate() {
    var title = document.querySelector('.hero__title, .merci__title, .signup__soldout');
    if (title && !document.hidden) {
      title.style.setProperty('--amp', rand(1, 3.2).toFixed(1) + 'px');
      title.style.setProperty('--tb', rand(.6, 2.2).toFixed(1) + 'px');
      title.style.setProperty('--halo', Math.round(rand(10, 28)) + 'px');
      title.classList.add('is-vibing');
      setTimeout(function () { title.classList.remove('is-vibing'); }, rand(140, 650));
    }
    later(vibrate, 1200, 4800);
  }

  // Fond : flou ponctuel.
  var bg = document.querySelector('.bg');
  function blurBg() {
    if (bg && !document.hidden) {
      bg.style.setProperty('--bg-blur', rand(5, 14).toFixed(0) + 'px');
      setTimeout(function () { bg.style.setProperty('--bg-blur', '0px'); }, rand(900, 2200));
    }
    later(blurBg, 3500, 8000);
  }

  // Nappes de brouillard qui passent sur la page (pas sur le formulaire, pour garder la saisie lisible).
  var fogLayer = null;
  function fog() {
    var onForm = !!document.querySelector('.signup .form');
    if (!onForm && !document.hidden) {
      if (!fogLayer) {
        fogLayer = document.createElement('div');
        fogLayer.className = 'fog';
        fogLayer.setAttribute('aria-hidden', 'true');
        document.body.appendChild(fogLayer);
      }
      var p = document.createElement('span');
      p.className = 'fog__patch';
      var dur = rand(1.6, 3.2);
      p.style.setProperty('--x', rand(15, 85).toFixed(0) + '%');
      p.style.setProperty('--y', rand(20, 80).toFixed(0) + '%');
      p.style.setProperty('--size', rand(35, 75).toFixed(0) + 'vmax');
      p.style.setProperty('--blur', rand(3, 9).toFixed(0) + 'px');
      p.style.setProperty('--dx', rand(-60, 60).toFixed(0) + 'px');
      p.style.setProperty('--dy', rand(-40, 40).toFixed(0) + 'px');
      p.style.setProperty('--dur', dur.toFixed(1) + 's');
      fogLayer.appendChild(p);
      requestAnimationFrame(function () { requestAnimationFrame(function () { p.classList.add('is-on'); }); });
      setTimeout(function () { p.classList.remove('is-on'); }, dur * 1000 + rand(400, 1600));
      setTimeout(function () { p.remove(); }, dur * 2000 + 2000);
    }
    later(fog, 2500, 6500);
  }

  // Pas d'effets sur le board (administration).
  var calm = reduceMotion || document.body.classList.contains('page-admin');
  if (!calm) {
    later(vibrate, 600, 1800);
    later(blurBg, 1500, 4000);
    later(fog, 800, 2500);
  }

  // Page merci : les effets gardent le tempo de la session choisie.
  var merciMain = document.querySelector('.merci[data-bpm]');
  if (merciMain) setTempo(merciMain.getAttribute('data-bpm'));

  // Page merci (repli sans JavaScript) : pluie au chargement.
  if (document.body.classList.contains('page-merci')) {
    shoeRain(4500);
  }

  var form = document.querySelector('.form');
  if (!form) return;

  // Affiche les erreurs renvoyées par le serveur sous les champs concernés.
  function showErrors(errors) {
    clearErrors();
    var panel = form.closest('.panel');
    var msg = errors.global || 'Quelques champs sont à corriger ci-dessous.';
    var alert = document.createElement('p');
    alert.className = 'alert';
    alert.setAttribute('role', 'alert');
    alert.textContent = msg;
    form.parentNode.insertBefore(alert, form);
    var firstField = null;
    Object.keys(errors).forEach(function (k) {
      if (k === 'global') return;
      var el = form.querySelector('[name="' + k + '"]');
      var group = form.querySelector('[data-field="' + k + '"]');
      if (!el && group) el = group.querySelector('input');
      if (!el) return;
      el.setAttribute('aria-invalid', 'true');
      el.setAttribute('aria-describedby', 'err-' + k);
      var p = document.createElement('p');
      p.className = 'field__error';
      p.id = 'err-' + k;
      p.textContent = errors[k];
      (group || el.closest('.field')).appendChild(p);
      if (!firstField) firstField = el;
    });
    if (firstField) firstField.focus();
    if (panel) panel.scrollIntoView({ behavior: reduceMotion ? 'auto' : 'smooth', block: 'start' });
  }
  function clearErrors() {
    var panel = form.closest('.panel');
    panel.querySelectorAll('.alert:not(.alert--info)').forEach(function (a) { a.remove(); });
    form.querySelectorAll('.field__error').forEach(function (p) { p.remove(); });
    form.querySelectorAll('[aria-invalid]').forEach(function (el) { el.removeAttribute('aria-invalid'); });
  }

  // Met à jour les sessions sold out dans le sélecteur.
  function updateSessions(remaining) {
    var select = form.querySelector('[name="session"]');
    if (!select || !remaining) return;
    Array.prototype.forEach.call(select.options, function (opt) {
      if (!opt.value || !(opt.value in remaining)) return;
      var full = remaining[opt.value] <= 0;
      opt.disabled = full;
      opt.textContent = opt.getAttribute('data-label') + (full ? ' — sold out' : '');
      if (full && opt.selected) select.value = '';
    });
  }

  // Remplace le formulaire par la vue « merci », sans quitter la page (la pluie continue).
  function showMerci(session, bpm) {
    var tpl = document.getElementById('tpl-merci');
    var main = document.querySelector('main');
    if (!tpl || !main) { window.location.href = 'merci.php'; return; }
    var view = tpl.content.cloneNode(true);
    var slot = view.querySelector('[data-merci-session]');
    setTempo(bpm);
    if (slot) slot.textContent = session || '';
    main.replaceWith(view);
    document.body.classList.remove('page-inscription');
    document.body.classList.add('page-merci');
    document.title = document.title.replace(/^[^—]+—/, 'Merci —');
    window.scrollTo({ top: 0, behavior: reduceMotion ? 'auto' : 'smooth' });
  }

  var sending = false;
  var btn = form.querySelector('.btn--submit');
  var btnLabel = btn ? btn.textContent : '';

  function setSending(on) {
    sending = on;
    if (!btn) return;
    btn.disabled = on;
    btn.textContent = on ? 'Envoi en cours…' : btnLabel;
  }

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    if (sending) return;
    if (!form.checkValidity()) {
      form.querySelectorAll(':invalid').forEach(function (el) { el.setAttribute('aria-invalid', 'true'); });
      var first = form.querySelector(':invalid');
      if (first) first.focus();
      return;
    }
    if (!window.fetch || !window.FormData) { form.submit(); return; }

    setSending(true);
    shoeRain(5500);
    // Validation : coup de brouillard sur le fond.
    if (bg && !reduceMotion) {
      bg.style.setProperty('--bg-blur', '16px');
      setTimeout(function () { bg.style.setProperty('--bg-blur', '0px'); }, 1800);
    }
    var started = Date.now();

    fetch(form.action, {
      method: 'POST',
      body: new FormData(form),
      credentials: 'same-origin',
      headers: { 'X-Requested-With': 'fetch', 'Accept': 'application/json' }
    }).then(function (r) {
      if (!r.ok) throw new Error('HTTP ' + r.status);
      return r.json();
    }).then(function (data) {
      if (data.ok) {
        // On laisse la pluie s'installer avant de basculer sur la vue merci.
        var wait = Math.max(0, 900 - (Date.now() - started));
        setTimeout(function () { showMerci(data.session, data.bpm); }, wait);
        return;
      }
      if (data.sold_out) { window.location.reload(); return; }
      setSending(false);
      updateSessions(data.remaining);
      showErrors(data.errors || {});
    }).catch(function () {
      // Réseau ou réponse inattendue : envoi classique avec rechargement.
      sending = false;
      form.submit();
    });
  });

  // Choix de session : les effets prennent le tempo de la session (SLOW / MID / SPEED).
  var sessionSelect = form.querySelector('[name="session"]');
  if (sessionSelect) {
    sessionSelect.addEventListener('change', function () {
      var opt = sessionSelect.options[sessionSelect.selectedIndex];
      setTempo(opt && opt.value ? opt.getAttribute('data-bpm') : 0);
    });
  }

  // Date de naissance : passe au champ suivant quand le précédent est rempli.
  var dateInputs = form.querySelectorAll('.field__date input');
  Array.prototype.forEach.call(dateInputs, function (el, i) {
    el.addEventListener('input', function () {
      el.value = el.value.replace(/\D/g, '');
      if (el.value.length >= el.maxLength && dateInputs[i + 1]) dateInputs[i + 1].focus();
    });
  });

  form.querySelectorAll('input, select').forEach(function (el) {
    var clear = function () { if (el.checkValidity()) el.removeAttribute('aria-invalid'); };
    el.addEventListener('input', clear);
    el.addEventListener('change', clear);
  });
})();
