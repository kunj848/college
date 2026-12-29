/**
 * B.C.A. Hero Ambient 2D Canvas Network Particles (Zero extra WebGL context)
 */
(function (global) {
  'use strict';

  let canvas = null;
  let ctx = null;
  let rafId = null;
  let particles = [];
  let running = false;
  let resizeObs = null;

  function init(root, profile) {
    destroy();
    const scope = root || document;
    canvas = scope.querySelector('[data-bca-ambient-canvas]');
    if (!canvas || profile.reducedMotion) return;

    ctx = canvas.getContext('2d');
    if (!ctx) return;

    function sizeCanvas() {
      if (!canvas) return;
      canvas.width = canvas.clientWidth || window.innerWidth;
      canvas.height = canvas.clientHeight || 600;
    }

    sizeCanvas();
    const count = profile.bgParticleCount || 36;
    particles = [];
    for (let i = 0; i < count; i++) {
      particles.push({
        x: Math.random() * canvas.width,
        y: Math.random() * canvas.height,
        vx: (Math.random() - 0.5) * 0.35,
        vy: (Math.random() - 0.5) * 0.35,
        r: 1.2 + Math.random() * 1.6,
        gold: i % 3 === 0
      });
    }

    if (typeof ResizeObserver !== 'undefined') {
      resizeObs = new ResizeObserver(sizeCanvas);
      resizeObs.observe(canvas);
    }

    running = true;
    loop();
  }

  function loop() {
    if (!running || !ctx || !canvas) return;
    rafId = requestAnimationFrame(loop);
    if (document.hidden) return;

    const w = canvas.width;
    const h = canvas.height;
    ctx.clearRect(0, 0, w, h);

    for (let i = 0; i < particles.length; i++) {
      const p = particles[i];
      p.x += p.vx;
      p.y += p.vy;
      if (p.x < 0 || p.x > w) p.vx *= -1;
      if (p.y < 0 || p.y > h) p.vy *= -1;

      ctx.fillStyle = p.gold ? 'rgba(216, 181, 106, 0.55)' : 'rgba(56, 189, 248, 0.45)';
      ctx.beginPath();
      ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2);
      ctx.fill();

      for (let j = i + 1; j < particles.length; j++) {
        const q = particles[j];
        const dx = p.x - q.x;
        const dy = p.y - q.y;
        const d2 = dx * dx + dy * dy;
        if (d2 < 14400) {
          ctx.strokeStyle = 'rgba(56, 189, 248, ' + ((1 - d2 / 14400) * 0.16).toFixed(3) + ')';
          ctx.lineWidth = 1;
          ctx.beginPath();
          ctx.moveTo(p.x, p.y);
          ctx.lineTo(q.x, q.y);
          ctx.stroke();
        }
      }
    }
  }

  function pause() {
    running = false;
    if (rafId) {
      cancelAnimationFrame(rafId);
      rafId = null;
    }
  }

  function resume() {
    if (!running && ctx && canvas) {
      running = true;
      loop();
    }
  }

  function destroy() {
    pause();
    if (resizeObs) {
      resizeObs.disconnect();
      resizeObs = null;
    }
    particles = [];
    ctx = null;
    canvas = null;
  }

  global.BCAParticles = { init: init, pause: pause, resume: resume, destroy: destroy };
})(window);
