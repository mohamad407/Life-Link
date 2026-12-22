/* LifeLink motion: floating blood cells, headline entrance, scroll reveal, card tilt,
 * button ripple and count-up. All of it is skipped when the user prefers reduced motion. */
(function () {
  'use strict';
  // Page loader: shown while the next page is on its way
  var loader = document.getElementById('loader'), failsafe;
  function loading(on) {
    if (!loader) { return; }
    loader.classList.toggle('active', on);
    clearTimeout(failsafe);
    if (on) { failsafe = setTimeout(function () { loading(false); }, 10000); }
  }
  addEventListener('pageshow', function () { loading(false); }); // also after the Back button
  addEventListener('click', function (e) {
    var a = e.target.closest && e.target.closest('a[href]');
    if (!a || e.defaultPrevented || e.button || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey || a.target || a.hasAttribute('download')) { return; }
    var url = new URL(a.href, location.href);
    var samePage = url.pathname === location.pathname && url.search === location.search && url.hash;
    if ((url.protocol === 'http:' || url.protocol === 'https:') && url.origin === location.origin && !samePage) { loading(true); }
  });
  // on window, so it runs after handlers that cancel the submit
  addEventListener('submit', function (e) { if (!e.defaultPrevented) { loading(true); } });

  var header = document.querySelector('.site-header');
  addEventListener('scroll', function () { header.classList.toggle('scrolled', scrollY > 8); }, { passive: true });

  if (matchMedia('(prefers-reduced-motion: reduce)').matches) { return; }
  var root = document.documentElement;
  root.classList.add('motion');

  // Red cells drifting upward behind the dark panels
  document.querySelectorAll('.hero, .auth-side').forEach(function (panel) {
    var canvas = document.createElement('canvas');
    canvas.className = 'cells';
    canvas.setAttribute('aria-hidden', 'true');
    panel.prepend(canvas);
    var ctx = canvas.getContext('2d'), w = 0, h = 0, cells = [], visible = true, last = 0;

    function resize() {
      var ratio = Math.min(devicePixelRatio || 1, 2);
      w = panel.clientWidth; h = panel.clientHeight;
      canvas.width = w * ratio; canvas.height = h * ratio;
      ctx.setTransform(ratio, 0, 0, ratio, 0, 0);
    }
    resize();
    if ('ResizeObserver' in window) { new ResizeObserver(resize).observe(panel); }
    for (var i = 0; i < 26; i++) {
      var depth = Math.random();
      cells.push({ x: Math.random(), y: Math.random(), r: 5 + depth * 18, speed: 12 + depth * 30, phase: Math.random() * 6.28 });
    }
    function draw(time) {
      requestAnimationFrame(draw);
      var dt = Math.min(0.05, (time - last) / 1000);
      last = time;
      if (!visible || document.hidden) { return; }
      ctx.clearRect(0, 0, w, h);
      cells.forEach(function (c) {
        c.y -= (c.speed * dt) / h;
        if (c.y * h < -c.r) { c.y = 1 + c.r / h; c.x = Math.random(); }
        var x = c.x * w + Math.sin(time / 1400 + c.phase) * 14, y = c.y * h;
        var squash = 0.65 + 0.3 * Math.sin(time / 1100 + c.phase); // tumbling disc
        ctx.fillStyle = 'rgba(255, 107, 143, ' + (0.08 + c.r / 140) + ')';
        ctx.beginPath(); ctx.ellipse(x, y, c.r, c.r * squash, c.phase, 0, 6.2832); ctx.fill();
        ctx.fillStyle = 'rgba(60, 10, 30, .35)';
        ctx.beginPath(); ctx.ellipse(x, y, c.r * 0.45, c.r * squash * 0.45, c.phase, 0, 6.2832); ctx.fill();
      });
    }
    if ('IntersectionObserver' in window) {
      new IntersectionObserver(function (e) { visible = e[0].isIntersecting; }).observe(panel);
    }
    requestAnimationFrame(draw);
  });

  // Headlines rise in one word at a time
  document.querySelectorAll('.hero h1, .auth-side h2').forEach(function (title) {
    var words = title.textContent.trim().split(/\s+/);
    title.setAttribute('aria-label', words.join(' '));
    title.textContent = '';
    words.forEach(function (word, i) {
      var span = document.createElement('span');
      span.className = 'word';
      span.setAttribute('aria-hidden', 'true');
      span.style.setProperty('--i', i);
      span.textContent = word;
      title.append(span, ' ');
    });
  });

  // Sections appear as they scroll into view, one after another
  if ('IntersectionObserver' in window) {
    var observer = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (!entry.isIntersecting) { return; }
        var el = entry.target;
        el.classList.add('shown');
        observer.unobserve(el);
        // remove the delay afterwards so hover effects stay quick
        setTimeout(function () { el.classList.remove('reveal', 'shown'); }, 1300);
      });
    }, { threshold: 0.15 });
    document.querySelectorAll('.section > h2, .group, .steps li, .cta-band, .stat, .card').forEach(function (el) {
      el.style.setProperty('--i', Array.prototype.indexOf.call(el.parentNode.children, el) % 8);
      el.classList.add('reveal');
      observer.observe(el);
    });
  }

  // Donor cards and blood group tiles tilt toward the mouse
  if (matchMedia('(hover: hover)').matches) {
    document.addEventListener('pointermove', function (e) {
      var el = e.target.closest && e.target.closest('.donor, .group');
      if (!el) { return; }
      var box = el.getBoundingClientRect();
      var x = (e.clientX - box.left) / box.width - 0.5, y = (e.clientY - box.top) / box.height - 0.5;
      el.style.transform = 'perspective(700px) rotateX(' + (-y * 9) + 'deg) rotateY(' + (x * 9) + 'deg) translateY(-4px)';
      el.onpointerleave = function () { el.style.transform = ''; };
    });
  }

  // Ripple from the point where a button is pressed
  document.addEventListener('pointerdown', function (e) {
    var btn = e.target.closest && e.target.closest('.btn');
    if (!btn || btn.disabled) { return; }
    var box = btn.getBoundingClientRect(), dot = document.createElement('i');
    dot.className = 'ripple';
    dot.style.left = (e.clientX - box.left) + 'px';
    dot.style.top = (e.clientY - box.top) + 'px';
    btn.appendChild(dot);
    setTimeout(function () { dot.remove(); }, 600);
  });

  // Home page figures count up
  document.querySelectorAll('[data-count]').forEach(function (el) {
    var target = Number(el.getAttribute('data-count')), start = null;
    function step(time) {
      start = start || time;
      var p = Math.min(1, (time - start) / 1100);
      el.textContent = Math.round(target * (1 - Math.pow(1 - p, 3)));
      if (p < 1) { requestAnimationFrame(step); }
    }
    requestAnimationFrame(step);
  });
})();
