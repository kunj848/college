# B.C.A. Performance Optimization Notes

## Implemented Optimizations
- Adaptive quality profile (`bca-performance.js`) scaling particle density, lighting count, antialiasing, and DPR (`<= 1.25` mobile, `<= 1.75` desktop).
- Single active WebGL renderer on `bca.php`; hero ambient background uses lightweight 2D Canvas (`bca-particles.js`).
- Instanced mesh (`THREE.InstancedMesh`) for scene particles and shared materials across geometry groups.
- Offscreen `IntersectionObserver` + `visibilitychange` loop pausing and `ResizeObserver` sizing.
- Gated 3D card hover tilt (`bca-interactions.js` + `bca-3d.css`) strictly behind `(hover: hover) and (pointer: fine)` and non-reduced-motion.
- Lazy loading on below-the-fold laboratory images (`loading="lazy"`) and `font-display: swap` via Google Fonts.

## Core Web Vitals / Lighthouse Measurement Status
- Target budgets: `LCP <= 2.5s`, `CLS <= 0.1`, `INP <= 200ms`, Lighthouse `>= 90`.
- Actual Lighthouse measurement status is recorded honestly in `docs/BCA-TESTING-REPORT.md`.
