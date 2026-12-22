# معلم الحاسب — Saudi Identity Design System Guide

A compact, structured, Arabic-first design system inspired by the **Saudi National Flag (`#006C35` & `#FFFFFF`)**, unified **`5px` border radii**, and **crisp gray borders (`#D8DCE0`)**, built with **Tailwind CSS v4** and **Blade Components**.

## 1. Visual Philosophy
- **Saudi Flag Palette**: Official Saudi Green (`#006C35`) paired with Pure White (`#FFFFFF`), Deep Palm Green (`#004622`), Soft Mint (`#EAF5EE`), and Deep Charcoal (`#151B18`).
- **Crisp Gray Borders**: Clean `1px` gray borders (`border-line` `#D8DCE0`) define the sidebar, sticky navbar, panels, inputs, and tables instead of heavy drop shadows.
- **Uniform `5px` Geometry**: Every card, button, badge, filter chip, input, progress bar, and sidebar item shares a crisp `5px` radius.
- **Compact & Arabic-First (RTL)**: Tight, efficient spacing paired with `Changa` (Arabic) + `Instrument Sans` (Latin/Numbers).

---

## 2. Design Tokens (`resources/css/app.css`)

### Brand Colors
| Token | Hex | Usage |
| :--- | :--- | :--- |
| `brand-saudi` | `#006C35` | Primary Saudi Flag Green — cards, active nav, primary CTA, search button |
| `brand-saudi-deep` | `#004622` | Secondary deep green cards, high-contrast buttons |
| `brand-saudi-soft` | `#EAF5EE` | Promo card surface, soft mint badges & hover states |
| `brand-obsidian` | `#151B18` | Dark cards and primary ink |

### Neutrals & Borders
| Token | Hex | Usage |
| :--- | :--- | :--- |
| `canvas` | `#FFFFFF` | Main content background |
| `surface` | `#F6F7F8` | Sidebar and panel surfaces |
| `line` | `#D8DCE0` | Primary crisp gray borders and dividers |
| `line-strong` | `#C2C8D0` | Emphasized outline button borders |

### Radii
- `rounded-shell`, `rounded-card`, `rounded-nav`, `rounded-control`, `rounded-badge`: **`5px`**

---

## 3. Blade Components (`resources/views/components/ui/`)
- `<x-ui.app-shell>` — Bordered collapsible sidebar (`w-14` → `w-56`) + sticky bordered navbar + `5px` inner corners
- `<x-ui.button>` — Variants: `saudi`, `deep`, `white`, `mint`, `obsidian`, `outline`, `neutral`, `ghost`
- `<x-ui.badge>` — Variants: `saudi`, `deep`, `mint`, `white`, `translucent`, `obsidian`, `neutral`, `success`, `warning`, `danger`
- `<x-ui.filter-pill>` — Active Saudi green or white with gray border
- `<x-ui.course-card>` — Variants: `saudi`, `deep`, `obsidian`
- `<x-ui.promo-card>` — Soft mint surface with gray border and Saudi green CTA
- `<x-ui.panel>`, `<x-ui.progress-bar>`, `<x-ui.avatar-stack>`, `<x-ui.input>`, `<x-ui.search-input>`
