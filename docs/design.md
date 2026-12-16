<!--
Sumber: https://github.com/Asyraf-wa/CTP-Theme (docs/DESIGN.md, commit 94abda2, 2026-11-30).
Disalin tanpa ubah kandungan; hanya pautan relatif ditukar kepada pautan penuh ke repo CTP-Theme.
Hak cipta © 2026 Asyraf. Dilesenkan di bawah MIT (public/LICENSE-CTP-Theme.txt), seperti diputuskan oleh pemilik pada 16 Disember 2026.
Penyesuaian khusus system-valuation ditulis di docs/Architecture.md §UI, bukan di fail ini.
-->

# Design System

> v1.2 · 2026-11-05 · Layout and components follow the codethepixel project (sidebar app shell, soft cards, one accent). Dark plum-charcoal neutrals with a **green** accent by default and five other accents to choose from. Logo and brand rules: [BRAND.md](https://github.com/Asyraf-wa/CTP-Theme/blob/94abda28323ab6fb5f91e9b7b45833c81595611f/docs/BRAND.md). Using it in a new system: [GETTING-STARTED.md](https://github.com/Asyraf-wa/CTP-Theme/blob/94abda28323ab6fb5f91e9b7b45833c81595611f/docs/GETTING-STARTED.md).

## 1. Foundations

| Item | Decision |
|---|---|
| Stack | Plain PHP includes + plain CSS + vanilla JS. No build step, no framework. Chart.js 4.4.1 on chart pages only. |
| Font | **Inter** 400/500/600/700 for everything. Body −0.005em, headings −0.02em tracking. **Titillium Web 700** for the logo wordmark only. Both are Google Fonts stored in the project (`assets/fonts/`, Latin + Latin Extended), so nothing loads from other sites. |
| Logo | `brand_logo()` / `brand_mark()` in `includes/brand.php`. The mark uses `--primary`. |
| Icons | Lucide, inlined as SVG through `icon('name')` in `includes/icons.php` |
| Themes | **Dark (default)**, Light, System. Saved in `localStorage`, applied as `<html data-theme="…">` before paint |
| Accents | **Green (default)**, Teal, Blue, Violet, Amber, Rose. Picked in the top bar, applied as `<html data-accent="…">` |
| Contrast | WCAG 2.2 AA: text ≥ 4.5:1, borders of form fields and large text ≥ 3:1 |

## 2. Colour tokens

All colours live in [`assets/css/tokens.css`](https://github.com/Asyraf-wa/CTP-Theme/blob/94abda28323ab6fb5f91e9b7b45833c81595611f/assets/css/tokens.css). Components use `var(--token)` only, so changing the file re-themes everything.

| Token | Dark | Light | Used for |
|---|---|---|---|
| `--background` | **`#151219`** | `#F4F2F6` | Page canvas |
| `--card` | **`#1E1B20`** | `#FFFFFF` | Cards, sidebar, top bar, menus, dialogs |
| `--surface-2` | `#19161C` | `#FAF9FB` | Table header, inset boxes |
| `--hover` | `#262229` | `#F4F2F6` | Hover on rows and menu items |
| `--muted` | `#29252D` | `#EFECF2` | Secondary buttons, chips, skeletons |
| `--foreground` | `#EFEBF3` | `#1E1B20` | Main text |
| `--muted-foreground` | `#ABA3B4` | `#5D5668` | Descriptions, hints, labels |
| `--border` | `#2D2832` | `#E6E2EA` | Decorative dividers |
| `--line-strong` | `#3D3744` | `#D3CDD9` | Outline buttons, hovered borders |
| `--input` | `#6F6779` | `#847C8E` | Form field borders |
| `--primary` | `#34D399` | `#047857` | Primary buttons, links, focus ring, active bar, logo mark (green accent) |
| `--primary-foreground` | `#022C22` | `#FFFFFF` | Text on primary |
| `--brand-soft` / `-foreground` | `#182A25` / `#6EE7B7` | `#E7F8F0` / `#065F46` | Active nav item, default badge, avatar, selection |
| `--success` | `#4ADE80` | `#166534` | |
| `--warning` | `#FACC15` | `#854D0E` | |
| `--danger` | `#F87171` | `#B91C1C` | Errors, destructive buttons |
| `--info` | `#60A5FA` | `#1D4ED8` | |
| `--chart-1…5` | `#3987E5` `#D95926` `#199E70` `#C98500` `#D55181` | `#2A78D6` `#EB6834` `#1BAF7A` `#EDA100` `#E87BA4` | Chart series, fixed order, never cycled (see §6) |

**Contrast (checked):**

| Pair | Dark | Light |
|---|---|---|
| foreground on background / card | 15.8 / 14.5 | 15.3 / 17.0 |
| muted-foreground on background / card / muted | 7.6 / 7.0 / 6.2 | 6.3 / 7.0 / 6.0 |
| input border on card / background | 3.2 / 3.4 | 4.0 / 3.6 |
| success · warning · danger · info on card | 9.8 · 11.1 · 6.2 · 6.7 | 7.1 · 6.9 · 6.5 · 6.7 |

### Accents

Each accent sets `--primary`, `--primary-hover`, `--primary-foreground`, `--brand-soft`, `--brand-soft-foreground`, `--brand-from`, `--brand-to` (plus `--ring`, which follows primary). One-series charts also use `--primary`.

| Accent | Dark primary | Light primary | Dark: on bg · text on it · soft | Light: on bg · text on it · soft |
|---|---|---|---|---|
| **Green** (default) | `#34D399` | `#047857` | 9.6 · 7.9 · 9.9 | 4.9 · 5.5 · 7.0 |
| Teal | `#2DD4BF` | `#0F766E` | 10.0 · 7.8 · 10.0 | 4.9 · 5.5 · 6.9 |
| Blue | `#60A5FA` | `#1D4ED8` | 7.3 · 6.8 · 8.7 | 6.0 · 6.7 · 7.7 |
| Violet | `#A78BFA` | `#6D28D9` | 6.8 · 6.6 · 9.3 | 6.4 · 7.1 · 7.9 |
| Amber | `#FBBF24` | `#A14A07` | 11.1 · 10.1 · 10.6 | 5.4 · 6.0 · 6.5 |
| Rose | `#FB7185` | `#BE123C` | 6.9 · 6.8 · 8.5 | 5.7 · 6.3 · 7.0 |

All pass WCAG AA (4.5:1). Avatars use the brand-soft pair rather than white text on a gradient, so they stay readable with every accent.

Status badges use the status colour at 14% opacity as the background with full-strength text, and **always** an icon or label. Colour alone never carries meaning.

## 3. Geometry & elevation

| Item | Value |
|---|---|
| Card radius | 14px (`--radius`) |
| Buttons, inputs | 10px (`--radius-md`), height 36px (sm 30, lg 42) |
| Menu items, badges | 8px / 7px |
| Shadows | `--shadow-xs` hairline on cards, `--shadow-md` hover lift (`.card-hover`), `--shadow-lg` menus & dialogs |
| Spacing | 24px page padding and grid gap (16px on phones); 20px card padding |

## 4. Layout

```
┌────────────┬─────────────────────────────────────────────────┐
│ </> CODE…  │ [▤] Breadcrumb        [🔍 Search Ctrl K] 🔔 🌙 (AW)│  top bar: translucent card, blurred, sticky
│            ├─────────────────────────────────────────────────┤
│ OVERVIEW   │  Page title                     [Outline][Primary]│
│ ▌Dashboard │  Description                                      │
│  Projects  │                                                   │
│  Reports   │  ┌card┐ ┌card┐ ┌card┐ ┌card┐   stat tiles          │
│ ACCOUNT    │  ┌──────── chart ───────┐ ┌─ activity ─┐          │
│  Team      │  ┌──────────── table ──────────────────┐          │
│  Settings  │                                                   │
│ [Storage ▓▓░]                                                  │
└────────────┴─────────────────────────────────────────────────┘
```

- **Content** is at most 1440px wide and centred in the space beside the sidebar (`.content`). Page padding 24px (16px on phones).
- **≥ 1024px:** sidebar 256px, collapsible to 64px icons with the ▤ button (remembered).
- **< 1024px:** sidebar becomes a drawer with an overlay; Esc or a tap outside closes it.
- Sidebar: logo on top (only the mark when collapsed), uppercase group labels; the active item gets an accent tint and a 3px bar on the sidebar edge.
- Top bar: breadcrumb, search button (opens the command palette, Ctrl K), notifications, full-screen toggle (only where the browser supports it; not on iPhone), theme and accent menu, and a pill-shaped user chip (profile, settings, language, log out). Icon buttons use `.btn-subtle`.
- Footer: a 1px top border, copyright on the left, links (`FOOTER_LINKS`) and the version on the right, centred at the same 1440px as the content. It sits at the bottom of the window even on short pages. The sign-in page has a small centred footer.
- Sign-in: split screen with an accent gradient panel and the white logo (hidden below 1024px).

## 5. Components

| Component | Notes |
|---|---|
| Toast / flash | Success, error, warning, info. 3px coloured left edge + icon + text, so colour is never the only signal. Errors and warnings stay 7s, others 4s; hover pauses; close button. Live region `role="status"` |
| Command palette | `<dialog>` with a combobox input and a listbox. Arrow keys, Enter, Esc. Active item uses the brand-soft pair |
| Notifications | Dropdown with unread dot (danger colour, ringed with the card colour) and bold unread text |
| Tooltip | `data-tooltip` on a focusable element. Shows on hover **and** keyboard focus. Inverted colours (foreground on background) |
| Accordion | Native `<details class="accordion">`, keyboard accessible without JavaScript |
| Drop zone | A real `<input type="file">` inside a label, so click, keyboard and drag all work. Lists chosen files with sizes |
| Date | Native `<input type="date">`. The calendar follows the theme through `color-scheme` |
| Sortable table | Header buttons with `aria-sort`. Arrows ↕ ↑ ↓ show the state |
| Error pages | Accent-coloured code in Titillium Web, two actions (back, dashboard) |
| Form errors | Red border (`aria-invalid`), icon + message under the field (`aria-describedby`), and an error toast. Required fields: a red `*` after the label |
| Upgrade dialog | Two plan cards; the featured plan has an accent border and ring |

## 6. Charts

- Chart.js 4.4.1 (`assets/vendor/`). Configure with `<canvas data-chart='{…}'>`; colours are read from the tokens and redrawn when the theme or accent changes.
- **One series** uses `--primary` (follows the accent), no legend. **Two or more** use `--chart-1…5` in order, with a legend.
- The series palette was checked with the dataviz validator: adjacent pairs are colour-blind safe (worst ΔE 8.4 dark, 9.1 light) and all pass the normal-vision floor. In dark mode every colour is ≥ 3:1 on the card. In light mode slots 3–5 are below 3:1, so **every chart has a legend and a "Show as table" view**.
- Marks: bars with 4px rounded tops anchored to the baseline, max 32px wide; 2px lines with 4px points ringed in the card colour; recessive grid (`--border`), no vertical grid lines; one y-axis only.
- Every canvas has `role="img"` and an `aria-label` that states the trend.

## 7. Performance

Measured with `tests/run.sh lighthouse` (median of 3 runs, 2026-11-05):

| Server | Mobile (slow 4G, slow CPU) | Desktop | A11y / Best practices / SEO |
|---|---|---|---|
| Apache + `.htaccess` | 99–100 (dashboard 99: Chart.js) | 100 | 100 / 100 / 100 |
| `php -S` + `router.php` | 98–100 | 100 | 100 / 100 / 100 |

What keeps it light: no framework or CSS/JS build, one dependency (Chart.js, only on chart pages), self-hosted fonts with `font-display: swap` and a preload, gzip, one-year cache for versioned CSS/JS (`asset()`), scripts with `defer`, no decorative animation, CLS 0 (no layout shift: sizes are fixed, fonts swap metrics-close). Budget for new work: mobile ≥ 90, desktop ≥ 95, CLS 0, TBT < 100 ms.

## 8. UI principles

- Every list page has an **empty state** with the next action (`empty_state()`).
- Use skeletons (`.skeleton`), not spinners, for loading content.
- Toasts for successful actions; a confirmation dialog for destructive ones.
- Keyboard focus is always visible (2px ring in `--ring`). "Skip to content" is the first tab stop.
- Tables: uppercase 11px headers on `--surface-2`, numbers right-aligned with tabular figures.
- No horizontal scrolling at 360px; wide tables scroll inside `.table-wrap`.
- **All text goes through `__()`** so every page works in English and Bahasa Melayu. No text in images.
- **Feedback after every action:** a POST ends with `flash()` + `redirect()`, and the next page shows the toast. Errors stay on the same page with the fields marked.
- **Contrast audit (2026-11-05):** `tests/run.sh` runs axe-core (WCAG 2.0–2.2 A/AA) on 15 pages × 6 accents × dark/light × 1440px/390px = 360 checks, **0 violations**. Text on the sign-in and brand gradients was measured pixel by pixel: lowest 6.9:1 (amber). Hover rows, badges on tints, alerts and placeholders were calculated: lowest 4.61:1 (danger badge on a hovered row, dark). Placeholders use full `--muted-foreground` (80% opacity fell to 4.3:1 in light mode).
