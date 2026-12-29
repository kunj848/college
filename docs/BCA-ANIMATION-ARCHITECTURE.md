# B.C.A. Animation Architecture

## Lifecycle Controller (`BCAController` in `assets/js/bca/bca-main.js`)
Methods: `init(root)`, `initHeroScene(root)`, `initParticles(root)`, `initGSAP(root)`, `initScrollAnimations(root)`, `initInteractions(root)`, `handleResize()`, `pause()`, `resume()`, and `destroy()`.

## Systems & Responsibilities
- **Hero Entrance (`bca-gsap.js`):** Coordinated GSAP timeline animating breadcrumb, eyebrow, heading, description, badges, CTAs, and 3D stage using `.from()` so content remains visible (`opacity: 1`) if GSAP fails.
- **Scroll & Data Attributes (`bca-scroll.js`):** Attribute-driven presets (`data-bca-animation="fade-up | fade-down | slide-left | slide-right | scale-reveal | rotate-3d | perspective | stagger | clip-reveal | parallax | float | flip"`) using `gsap.matchMedia()` and `ScrollTrigger.refresh()` after `document.fonts.ready`.
- **Smooth Scroll & Page Transitions (`main.js`, `barba-transitions.js`, `bca-transitions.js`):** Reuses the single global Lenis (`lenis@1.1.14`) and Barba (`@barba/core@2.9.7`) instances without duplicates; `destroy()` reverts GSAP contexts, cancels frames, disconnects observers, removes listeners, and disposes Three.js resources.
