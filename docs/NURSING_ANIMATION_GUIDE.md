# Nursing Animation & 3D Architecture Guide

- **GSAP Modules:** `assets/js/nursing/nursing-animations.js` + `assets/js/animations/shared.animations.js` with `gsap.context()` teardown on every Barba.js leave.
- **Three.js Engine (`assets/js/nursing/nursing-3d-engine.js`):**
  - Renders course-specific WebGL educational concepts (`nursing-overview`, `gnm`, `pb-bsc-nursing`, `bsc-nursing`, `msc-nursing`) using `OrbitControls`, hotspot camera glides, Reset View, offscreen `IntersectionObserver` pausing, reduced-motion guard, and full geometry/material/renderer disposal.
  - CSS 3D depth transforms (`perspective`, `preserve-3d`, `translate3d`, `rotateX/Y`) live in `assets/css/nursing/nursing-3d.css` and `assets/css/components.css`.
- **Barba.js Lifecycle:** Handled via `assets/js/barba-transitions.js` and `assets/js/nursing/nursing-main.js`.
