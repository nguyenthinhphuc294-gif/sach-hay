# 100-Point Storefront Deep Evaluation Rubric

## Pillar 1 — Visual Impact & Hero Banner Architecture (20 pts)
- **Hero Showcase Depth (8 pts)**: Layered lighting/vignette, crisp eyebrow + headline contrast, animated slide progress bar, and 3D perspective floating product preview stack on hero slides.
- **Side Collector Cards (6 pts)**: High-contrast visual cards with live product cutouts, category/3D badges, and hover depth (never flat grey boxes).
- **Zero Broken Above-the-Fold Media (6 pts)**: Hero slides and side banners load eagerly (`HTTP 200`, valid dimensions, never overwritten by cover fallback JS).

## Pillar 2 — 3D WebGL Studio & Anime Collectibles Fidelity (25 pts)
- **Three.js 360° Interactive Showroom (10 pts)**: Self-hosted WebGL stage (`/js/anime-3d-stage.js` + `/css/anime-3d.css`) mounted on `/mo-hinh`, cross-linked from `/danh-muc/manga-comic` & `/`, and available as a 360° 3D modal on figure PDPs; supports drag orbit, zoom, lighting modes, aura VFX, and hotspot part callouts.
- **Multi-Franchise Coverage (8 pts)**: Dedicated, authentic collector figures in SQLite & seed catalog covering at least 7 major anime universes: *Thám Tử Lừng Danh Conan*, *7 Viên Ngọc Rồng (Dragon Ball)*, *One Piece*, *Thanh Gươm Diệt Quỷ*, *Chú Thuật Hồi Chiến*, *Naruto Shippuden*, and *Doraemon*.
- **Collector Metadata & Cover Depth (7 pts)**: Every flagship figure has verified local studio cover art (`server/public/covers/toys/`), rich collector specs (`franchise`, `scale`, `heightCm`, `material`, `studio`, `accessories`, `model3dPreset`, `pairedMangaId`), and detailed multi-paragraph Vietnamese descriptions (>= 220 chars).

## Pillar 3 — Feature Completeness & Merchandising UX (15 pts)
- **Franchise Quick-Filter Hub (5 pts)**: 1-click anime series filter pills on `/mo-hinh` and `/danh-muc/manga-comic`.
- **Manga ↔ Figure Cross-Sell Pairing (5 pts)**: Viewing an anime figure recommends its original Manga volumes and vice versa on PDP.
- **Interactive Product Compare Drawer (5 pts)**: Compare up to 3 books/figures side-by-side (`[data-compare-btn]` + persistent compare dock & comparison modal) alongside Instant Search, Quick View, Wishlist, and 1-Step Live-Quote Checkout.

## Pillar 4 — Layout Geometry & Responsive Precision (15 pts)
- **CSS Brace & Syntax Integrity (5 pts)**: 100% of `.css` files have balanced `{` / `}` braces and zero syntax errors.
- **Desktop & Mobile Breakpoint Discipline (5 pts)**: `.drawer-open` and `.mobile-bottom-nav` hidden on desktop; `.side-promo` strictly hidden below `1664px`; balanced 2-column PDP details layout.
- **Touch & Safe-Area Ergonomics (5 pts)**: 44px touch targets, bottom nav clearance, no floating chatbox collision on `/cart` or `/checkout`, zero Windows tofu Unicode glyphs.

## Pillar 5 — Performance & Payload Budgets (15 pts)
- **Homepage SQL Budget (4 pts)**: `GET /` executes `<= 8` SQLite statements total (`0` SQL queries in `Views/`).
- **Homepage CSS Budget (4 pts)**: Total CSS loaded on `GET /` (`tokens + base + components + home + chatbox`) `<= 75,000 B`.
- **Catalog HTML Budget (4 pts)**: Uncompressed `GET /books` HTML `<= 105,000 B`.
- **Self-Hosted WOFF2 Font Budget (3 pts)**: Preloaded Vietnamese WOFF2 fonts `<= 50,000 B`.

## Pillar 6 — Security, Strict CSP & Code Hygiene (10 pts)
- **Strict Nonce CSP (4 pts)**: `Content-Security-Policy` omits `'unsafe-inline'` in `script-src`; `0` inline `on*=` attributes and `0` un-nonced executable `<script>` blocks across all Views.
- **100% Automated Suite & Lint Pass (6 pts)**: All `.php` files pass `php -l`, all `.js` files pass `node --check`, and `tests/run-all.php` passes 5/5 suites.
