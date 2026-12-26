---
name: Mimarlık 2 (sr-mimarlik-2)
description: ScriptRaf architecture theme, version 2 — "dome and light". Warm dark stone ground, lime-white text, one daylight action colour; dense sections step into light marble "rooms". Rounded everywhere: pill buttons, rounded niches, arched portraits, one dome-shaped hero. Thin Sora.
colors:
  tas-950: "#0e0d0b"
  tas-900: "#141210"
  tas-800: "#1d1a17"
  tas-700: "#28241f"
  tas-600: "#3a352f"
  kirec: "#f2ede5"
  kul: "#a8a096"
  isik: "#f3e6cc"
  mermer: "#ebe6de"
  mermer-acik: "#f6f3ee"
  mermer-cizgi: "#d5cdc1"
  murekkep: "#1b1815"
  murekkep-soluk: "#5e564d"
  light-accent: "#7a6247"
typography:
  display:
    fontFamily: "Sora, ui-sans-serif, system-ui, sans-serif"
    fontSize: "clamp(2.6rem, 6vw, 5.75rem)"
    fontWeight: 200
    lineHeight: 1.02
    letterSpacing: "-0.035em"
  headline:
    fontSize: "clamp(2.2rem, 4.4vw, 4.25rem)"
    fontWeight: 200
    lineHeight: 1.06
    letterSpacing: "-0.03em"
  title:
    fontSize: "clamp(1.75rem, 3vw, 2.75rem)"
    fontWeight: 300
    lineHeight: 1.14
  subtitle:
    fontSize: "1.1875rem"
    fontWeight: 400
    lineHeight: 1.3
  lead:
    fontSize: "clamp(1.125rem, 1.5vw, 1.375rem)"
    fontWeight: 300
    lineHeight: 1.55
  body:
    fontSize: "1rem"
    fontWeight: 300
    lineHeight: 1.7
rounded:
  sm: "0.875rem"
  md: "1.5rem"
  lg: "clamp(1.75rem, 3vw, 2.75rem)"
  pill: "999px"
spacing:
  container: "90rem"
  gutter: "clamp(1rem, 3.5vw, 3rem)"
  section-y: "clamp(3.5rem, 6vw, 6rem)"
  header-h: "4.25rem"
motion:
  ease: "cubic-bezier(0.22, 1, 0.36, 1)"
  panel-ease: "cubic-bezier(0.65, 0, 0.35, 1)"
---

# Design System: Mimarlık 2 (sr-mimarlik-2)

## Overview

"Kubbe ve ışık": a small studio working in an old neighbourhood bath in Kuzguncuk. The page is the dark stone
interior; light arrives from above. One dome-shaped hero with seven skylight dots, then flexible rounded sections.
Deliberately the opposite of Mimarlık 1 (white paper, sharp edges, full-screen slider, Archivo).

## Colors

Dark ground `tas-900`, surfaces step up through `tas-800` / `tas-700`, hairlines `tas-600`. Text `kirec`, secondary
`kul` (AA on stone). The single action colour is `isik` (daylight); it fills primary pills and focus rings, nowhere
else. Light "oda" sections (`data-sr-scheme="light"`) swap to `mermer` ground, `murekkep` text and an ink primary.

### Named Rules
- One action colour per scheme. No gradients on text, no second accent.
- Consecutive light sections merge into one rounded room; a dark section breaks the room.

## Typography

Sora only (self-hosted, OFL). Large headings are ExtraLight (200) with tight negative tracking; body is Light (300).
No eyebrow labels: small metadata (type, place, year, duration) lives in `.hap` pills. Headings use `text-wrap: balance`
and `overflow-wrap: break-word`; no `hyphens` (Firefox splits Turkish headings).

## Layout

`.sr-container` 90rem with fluid gutter. Sections are `.sr-section` with `--sr-section-y` rhythm. The header is a
floating pill `--ust-bosluk` from the top. Grids collapse to one column below 40–48rem; every page has no horizontal
overflow at 375.

## Shapes

Everything is rounded, but with intent:
- `.hap`: pill for buttons, tags, filters and people.
- `.nis`: rounded niche for photos (`overflow: hidden`, `isolation: isolate`).
- `.kemer`: arched-top portrait (`--kemer-oran`).
- `.kubbe`: dome-topped cover (`--kubbe-h`), used once per page (hero, project cover, post cover).

## Components

- **Hero (`hero`)**: dome photo, one sentence, "Ne yaptırmak istiyorsunuz?" pills that open the meeting dialog with the project type preselected.
- **Service panels (`hizmetler`)**: photo panels; the hovered/focused one grows (`flex-grow` 1 → 3 over .9s), the text fades in after the width settles; collapsed panels show a vertical title. Each links to `/hizmetler/<slug>/`.
- **Process (`surec`)**: sticky title on the left, numbered cards stacking on scroll (sticky offset grows per card); static under reduced motion.
- **Testimonials (`gorus`)**: one quote at a time, person pills as tabs (click and arrow keys).
- **Project index (`proje-dizini`)**: pill header row, list of all projects; hover shows the photo on desktop.
- **Project detail**: dome cover, narrative left, sticky "Künye" right, horizontal snap gallery with lightbox, "Diğer projelerimiz" + "Tümünü gör".
- **Blog**: category pill strip + search, one large lead post, then a grid; no sidebar.
- **CTA (`cagri`)**: large sentence over a shadowed concrete photo, meeting pill + phone pill.
- **Social**: icons (`mimar2_social_icons`), never text lists.

### Motion
Reveal on scroll (`[data-ortaya]`, opacity + small translate, `--ease-sakin`). Never put `data-ortaya` on an element
with its own `transition`: the reveal rule wins and the transition jumps. Everything respects `prefers-reduced-motion`.

### ScriptRaf compatibility contract
Defines all `--sr-*` variables for both schemes and styles `.sr-btn`, `.sr-input`, `.sr-card`, `.sr-notice`, `.sr-prose`;
plugins render through slots and the floating stack. Tested in Chromium, WebKit and Gecko at 375/768/1280.

## Do's and Don'ts

### Do:
- Keep the dome for one cover per page; let rooms and niches carry the rest.
- Put facts in pills; keep sentences short and concrete.
- Use different photos, copy and module structures from Mimarlık 1.

### Don't:
- Sharp corners, full-bleed sliders, uppercase eyebrows (that is Mimarlık 1).
- A second accent colour or coloured section backgrounds beyond stone and marble.
- `hyphens: auto` on headings.
