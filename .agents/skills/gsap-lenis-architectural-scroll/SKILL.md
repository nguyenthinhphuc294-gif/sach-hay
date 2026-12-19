---
name: gsap-lenis-architectural-scroll
description: >-
  Engineers photorealistic, Awwwards-grade multi-floor architectural building scroll
  experiences using Darkroom Engineering Lenis (v1.1+) synchronized with GSAP 3.12+
  ScrollTrigger on a single RAF ticker. Covers exterior-to-interior optical zoom portals,
  panoramic glass-elevator floor-slab transitions, 3-plane optical depth parallax,
  sticky architectural elevation HUDs, data-lenis-prevent overlay isolation, and live
  SQLite shoppable shelf hotspots.
---

# GSAP ScrollTrigger + Lenis Architectural Building Scroll Skill

Distilled from official `darkroomengineering/lenis` (`v1.1.20`) and `greensock/GSAP` (`v3.12.5` + `ScrollTrigger`) production patterns and Codrops / Awwwards photorealistic architectural walkthrough showcases.

## 1. Mandatory Visual Realism Principle (Zero Toy Low-Poly WebGL)
- **Never** substitute primitive procedural `BoxGeometry` / low-poly WebGL shapes when representing a real-world flagship building interior.
- Always pair **medium-format tilt-shift architectural photography** (natural daylight + 2700K warm shelf strip lighting, real travertine, oak, walnut, brass, glass, and real book spines) with **multi-plane CSS/GSAP optical depth parallax**, crisp HTML/SVG Vietnamese architectural signage, and live database-driven product hotspots.

## 2. Single-Ticker Synchronization (`Lenis` inside `gsap.ticker`)
Never run `Lenis` on its own `autoRaf: true` loop alongside `ScrollTrigger`, which causes dual-RAF jitter and pin drift. Always bind `Lenis` (`autoRaf: false`) directly to `gsap.ticker`:

```javascript
gsap.registerPlugin(ScrollTrigger);

const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
let lenis = null;

if (!prefersReduced && typeof window.Lenis === 'function') {
  lenis = new window.Lenis({
    autoRaf: false,
    smoothWheel: true,
    syncTouch: false,
    lerp: 0.085,
    wheelMultiplier: 0.95,
  });

  lenis.on('scroll', ScrollTrigger.update);
  gsap.ticker.add((timeSeconds) => {
    lenis.raf(timeSeconds * 1000); // GSAP passes seconds; Lenis expects ms
  });
  gsap.ticker.lagSmoothing(0);
}
```

## 3. Core Architectural Scroll Choreography
1. **Exterior Facade Optical Zoom-Portal (`pin: true`, `scrub: 0.65`)**:
   - Pin the exterior boulevard facade stage (`100dvh`) across `+=135%` scroll distance.
   - Set `transform-origin: 50% 68%` (aligned with the ground-floor grand glass entrance doorway) and scrub `scale` from `1` to `2.85` while parting subtle glass reflection mullions and cross-dissolving seamlessly into the `1F` grand atrium interior.
2. **Multi-Floor Panoramic Glass Elevator Ascent (`1F` → `5F`)**:
   - Each floor stage (`min-height: 112dvh`) combines:
     - **Background architectural plate** (`will-change: transform`, vertical scrub parallax `-7%` to `+7%` + subtle desktop pointer micro-tilt `±8px`).
     - **Architectural floor-slab beam divider** (`travertine + brass elevation rule` showing real floor height `+0.0m`, `+4.8m`, `+9.6m`, `+14.4m`, `+19.2m`).
     - **Calibrated Shoppable Shelf Hotspots** (`left: X%; top: Y%`) anchored to physical bookshelves/tables in the photograph, opening live SQLite product cards in a docked side inspector (zero photo occlusion) with instant AJAX `POST /cart` (`action=add&book=<id>&quantity=1&csrf=<token>`).
3. **Sticky Glass Elevator Shaft HUD**:
   - Track global scroll progress (`0..1`) and active floor trigger (`onEnter` / `onEnterBack`) to animate an elevator cabin indicator, live elevation meter (`+0.0m` → `+19.2m`), and 1-click smooth travel via `lenis.scrollTo(targetEl, { offset: -24, duration: 1.25 })`.
4. **Modal & Drawer Scroll Isolation**:
   - Every scrollable overlay (Shelf Inspector Drawer, Architectural Blueprint Cutaway Modal, AI Chatbox) **MUST** carry `data-lenis-prevent` so wheel/touch events scroll inside the overlay without moving the building behind it.

## 4. Verification Checklist
- [ ] Self-hosted `/building/lib/gsap.min.js`, `/building/lib/ScrollTrigger.min.js`, and `/building/lib/lenis.min.js` load from `'self'` with `200 OK` and `0` CSP or console errors (avoid `/vendor/` which gateway blocks).
- [ ] `0` inline JS handlers and `0` `<style>` blocks in PHP Views (strict CSP compliance).
- [ ] Every hotspot and floor shelf renders 100% real SQLite SKUs (`active = 1`, valid local cover, real price & stock) and updates `[data-cart-badge]` live on add-to-cart.
- [ ] Tested at both `1280x800` desktop and `375x812` mobile viewports with `0` horizontal overflow.
