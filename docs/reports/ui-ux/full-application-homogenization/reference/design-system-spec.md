# ERE Complete Web Application — Canonical Design System Specification
**Source Reference:** `docs/reports/ui-ux/full-application-homogenization/reference/target-design-reference.html`  
**Scope:** Modules 00–38 (Public Marketplace, Auth & Onboarding, Buyer/Tenant/Seller/Host/Agent/Developer/Investor Workspaces, Financial/Billing, Admin/RBAC/Staff/CMA Control Suites)  
**Policy:** Daylight Apple-inspired editorial design as the default theme across ERE, while preserving runtime CMA tenant white-label token overrides (`--ere-color-*`, `--ere-radius-*`) and trilingual i18n (`en`, `am`, `om`).

---

## 1. Visual Design Philosophy
1. **Calm Architectural Editorial Surface:** Generous whitespace over `#f5f5f7` cool gallery canvas with crisp `#ffffff` paper elevation surfaces and subtle `1px solid #e7e7ea` hairline borders.
2. **Restrained Deep Botanical Forest Accent:** Primary brand emphasis uses Deep Forest Sage (`#315c50`) paired with soft Sage Mint (`#dce8e2`) active pills/fills—replacing legacy neon green (`#00E640`), harsh charcoal `#0B0D0E` active chrome, dark luxury gold `#C5A059`, and mismatched Tailwind `teal-*` / `indigo-*` accents.
3. **Pill-First Interactive Hierarchy & Soft Geometric Radii:** Primary actions and status pills use `999px` capsules; content panels use `24px–28px`; hero stages use `32px`; inputs and sub-controls use `14px`.
4. **Adaptive Dark Mode Support:** Defaults strictly to light daylight palette (`data-theme="light"`) when no user preference is saved, with harmonious obsidian slate dark-mode fallbacks when explicitly toggled by a user.

---

## 2. Canonical Color Palette & CSS Custom Properties
| Token Name | Hex / Value | Usage |
| :--- | :--- | :--- |
| `--bg` / `--ere-canvas-bg` | `#f5f5f7` | Global page background, subtle input fills, secondary workspace background |
| `--paper` / `--ere-surface` | `#ffffff` | Cards, panels, sticky filters, tables, drawers, modal surfaces |
| `--ink` / `--ere-ink` / `--ere-black` | `#1d1d1f` | Primary typography, primary black pill buttons, `E` brand mark |
| `--muted` / `--ere-muted` | `#6e6e73` | Descriptions, metadata, table subtitles, secondary labels |
| `--line` / `--ere-border` | `#e7e7ea` | Hairline borders, table row dividers, card outlines |
| `--accent` / `--ere-accent` | `#315c50` | Brand forest green accent, links, active tab text, key metrics, verification icons |
| `--accent2` / `--ere-color-primary` | `#dce8e2` | Sage Mint active nav pills, mode-tab active backgrounds, soft accent badges/primary highlight surface |
| `--warm` | `#ece8df` | Warm stone editorial background wash / subtle callouts |
| `--ere-shadow` | `0 20px 60px #1d1d1f12` | Elevated hover shadows on property cards, floating panels, and modals |

### Semantic Status Tokens (Harmonized to Apple Aesthetic)
- **Success / Verified:** Text `#315c50`, Background `#dce8e2` (Border `#c2d2c9`)
- **Warning / Pending:** Text `#8a5300`, Background `#fef3c7` (Border `#fde68a`)
- **Danger / Error / Rejected:** Text `#991b1b`, Background `#fee2e2` (Border `#fecaca`)
- **Neutral / Draft:** Text `#515156`, Background `#f5f5f7` (Border `#e7e7ea`)

---

## 3. Typography & Scale
- **Font Family Stack:** `-apple-system, BlinkMacSystemFont, "SF Pro Display", "SF Pro Text", "DM Sans", "Noto Sans Ethiopic", "Helvetica Neue", Arial, sans-serif`
- **Base Tracking:** `-0.015em` on body text; `-0.04em` to `-0.075em` on display headings.
- **Scale & Roles:**
  - **Hero H1:** `clamp(48px, 7vw, 86px)`, `line-height: 0.98`, `font-weight: 650`, `letter-spacing: -0.075em`
  - **Section H2:** `clamp(28px, 3.3vw, 42px)`, `font-weight: 650`, `letter-spacing: -0.065em`
  - **Workspace H1:** `clamp(22px, 2.4vw, 30px)`, `font-weight: 700`, `letter-spacing: -0.04em`, color `#1d1d1f`
  - **Eyebrow / Kicker:** `11px`, `uppercase`, `letter-spacing: 0.14em`, `font-weight: 700`, color `#315c50` (use sparingly for genuine section labels, never gratuitously on every KPI label)
  - **Body Copy:** `13px–15px`, `line-height: 1.6`, color `#1d1d1f` / `#6e6e73`
  - **Tabular Figures:** Applied to ETB prices, invoice totals, square-meter metrics, and KPI readouts.

---

## 4. Layout Shells, Chrome & Spacing
### 4.1 Public Shell (`layouts/app.blade.php`)
- **Top Utility Strip:** Subtle `#f5f5f7` / hairline `#e7e7ea` bar with compact language selector (`EN / አማ / OM`), currency/theme toggles, no harsh charcoal box clutter.
- **Sticky Navigation (`.topbar`):** `70px` height (`62px` mobile), frosted `#f5f5f7e8` with `backdrop-filter: blur(20px)`, `1px solid #dcdce080`.
- **Brand Mark:** `31px × 31px` `rounded-[10px]` `#1d1d1f` rounded square (`E`) + bold lowercase `ere` (unless tenant white-label CMA logo overrides).
- **Mobile Drawer:** Clean `#ffffff` frosted surface with `#f5f5f7` grouped link rows, `#dce8e2`/`#315c50` highlights, crisp close button—zero dark `bg-slate-900` mismatch.
- **Footer (`.footer`):** Full-bleed `#ffffff` surface with `1px solid #e7e7ea` top rule, brand story on left, clean navigation links on right, subtle copyright strip at bottom.

### 4.2 Role / Workspace Shell (`components/ere/dashboard-shell.blade.php`)
- **Background Canvas:** `#f5f5f7` across `<main>` content region; `260px` fixed desktop sidebar (`#ffffff`, `1px solid #e7e7ea` right rule).
- **Active Navigation Pill:** Soft Sage Mint `#dce8e2` fill + Deep Forest `#315c50` text (`rounded-[14px]`), replacing `#0B0D0E`/`#00E640`.
- **Workspace Topbar:** Sticky translucent white `#ffffffeb` (`backdrop-blur-md`) with `border-b border-[#e7e7ea]`, clean breadcrumb/title, role badge pill (`bg-[#f5f5f7] text-[#315c50]`), and notification/profile pill.

### 4.3 Radius & Shadow Scale
- **Pill Buttons / Badges / Nav Toggles:** `999px` (`rounded-full`)
- **Inputs / Selects / Icon Tiles:** `14px` (`rounded-[14px]`), `#f5f5f7` or `#ffffff` fill, focus ring `0 0 0 2px #315c5040`
- **Cards & Tables (`.ere-panel`, `.property-card`, `.ere-table-shell`):** `24px` (`rounded-[24px]`), `1px solid #e7e7ea`, `background: #ffffff`
- **Modals & Drawers:** `25px–28px`, subtle `0 30px 100px #0004` backdrop scrim (`backdrop-filter: blur(12px)`)

---

## 5. Responsive Breakpoints & Anti-Regression Invariants
- **Desktop (`1440px`):** Max container width `min(1320px, calc(100% - 64px))` on public pages; `260px` sidebar + fluid workspace main panel.
- **Tablet (`768px`):** Adaptive 2-column grids, collapsible workspace sidebar drawer, balanced split views.
- **Mobile (`390px`):** Single-column stacked forms and cards, horizontal scroll wrappers around multi-column tables (`overflow-x-auto`), zero `scrollWidth > innerWidth` horizontal document overflow, ≥44px touch targets.
- **Preserved System Contracts:**
  - All Blade `<x-ere.*>` class contracts (`bg-ere-primary`, `text-ere-black`, `rounded-ere-sm`, `ere-btn-roll`, `ere-nav-active`) remain intact while mapped to harmonized palette values (`--ere-color-primary: #dce8e2`, `--ere-color-accent: #315c50`).
  - Dynamic CMA `<style id="cma-dynamic-theme">` retains authority over CSS variables so white-label tenant or admin CMA customization works end-to-end.
