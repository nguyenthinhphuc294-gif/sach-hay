---
name: storefront-deep-evaluator
description: >-
  Audits, scores (0-100 rubric), and auto-remediates the Sach Hay / Phuc Thinh e-commerce
  storefront across 6 pillars: Fahasa bright Hero & photo-rich banners (0 dark corners),
  Fahasa Christmas Decor Showcase ("Không gian trang trí Giáng Sinh") fidelity, Hoi Sach
  Online campaign & Lucky Wheel mini-game UX, desktop/mobile layout geometry, SQL/CSS/HTML
  performance budgets, and strict CSP security. Use whenever evaluating UI/UX quality,
  checking missing features, or verifying upgrades before delivery.
---

# Storefront Deep Evaluator & Auto-Remediation Skill

Executes a deterministic 100-point technical + visual evaluation of the Sách Hay / Phúc Thịnh storefront (`http://127.0.0.1:8787`) and enforces an automated **Score → Critique → Remediate → Re-Verify** loop until the total score reaches **>= 96/100** with zero critical or visual defects.

## Evaluation Workflow

1. **Run Quantitative CLI Evaluator**:
   Execute [evaluate-storefront.php](./scripts/evaluate-storefront.php) with the local PHP runtime:
   ```powershell
   & .\.php-runtime\php.exe .agents\skills\storefront-deep-evaluator\scripts\evaluate-storefront.php --strict
   ```
   Review the 6-pillar scorecard (`0–100`):
   - **Pillar 1 (20 pts)**: Bright Fahasa Hero & Side Banners (zero dark/murky corners), 10-Icon Campaign Quick-Bar, photo-rich `/books` & `/danh-muc/*` banners with 3-book fans & emotes, and zero legacy 3D figure turntable clutter.
   - **Pillar 2 (25 pts)**: 100% Fahasa `"Không gian trang trí Giáng Sinh"` showcase across `/`, `/giang-sinh`, and `/hoi-sach-online` (3D mascot garland crown, green-bordered card, shoppable room pins & popover, 5 visual category cards, bestseller strip, emerald gift banner, and 10 seeded `noel-*` SKUs with local WebP photos).
   - **Pillar 3 (15 pts)**: `/hoi-sach-online?fhs_campaign=homepageicon` campaign page (Buffet Coupon tickets, 4-timeframe Flash Sale stage, Under-50K shelf) + interactive 8-slice LED `Vòng Quay May Mắn` issuing real SQLite vouchers wired to `/cart?voucher=`.
   - **Pillar 4 (15 pts)**: Balanced CSS braces, desktop/mobile visibility guards, safe-area ergonomics, zero Windows tofu glyphs.
   - **Pillar 5 (15 pts)**: `GET /` `<= 8` SQL statements, core Homepage CSS `<= 75,000 B`, live `GET /books` HTML `<= 105,000 B`, Vietnamese WOFF2 preload fonts `<= 50,000 B`.
   - **Pillar 6 (10 pts)**: Strict nonce CSP (`0` inline JS handlers, `0` body CSS, `0` View SQL) & `5/5` automated PHP integration suites.

2. **Run Core Automated Integration & Security Suite**:
   ```powershell
   & .\.php-runtime\php.exe tests\run-all.php
   ```

3. **Run Live Browser Visual & Mini-Game Critique**:
   Inspect `http://127.0.0.1:8787/`, `http://127.0.0.1:8787/hoi-sach-online?fhs_campaign=homepageicon`, `http://127.0.0.1:8787/giang-sinh`, and `http://127.0.0.1:8787/books` at **Desktop (`1280x800`)** and **Mobile (`375x812`)**:
   - Confirm bright 4-corner Hero banners, feathered crown garland, working shoppable room pins, live Lucky Wheel spin & voucher wallet, rich `/books` banner collage, zero horizontal overflow, and zero console/network errors.

4. **Mandatory Auto-Remediation Gate**:
   - If the CLI score is `< 96/100` OR any visual/network defect appears in browser verification, patch the offending files, bump `?v=N` in `PageController.php`, and re-run Steps 1–3 until 100% clean.
