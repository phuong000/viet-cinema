---
name: Obsidian Cinema
colors:
  surface: '#10131a'
  surface-dim: '#10131a'
  surface-bright: '#363940'
  surface-container-lowest: '#0b0e14'
  surface-container-low: '#191c22'
  surface-container: '#1d2026'
  surface-container-high: '#272a31'
  surface-container-highest: '#32353c'
  on-surface: '#e1e2eb'
  on-surface-variant: '#e9bcb6'
  inverse-surface: '#e1e2eb'
  inverse-on-surface: '#2e3037'
  outline: '#af8782'
  outline-variant: '#5e3f3b'
  surface-tint: '#ffb4aa'
  primary: '#ffb4aa'
  on-primary: '#690003'
  primary-container: '#e50914'
  on-primary-container: '#fff7f6'
  inverse-primary: '#c0000c'
  secondary: '#ffd889'
  on-secondary: '#402d00'
  secondary-container: '#f5b700'
  on-secondary-container: '#664a00'
  tertiary: '#bcc7df'
  on-tertiary: '#273143'
  tertiary-container: '#697388'
  on-tertiary-container: '#f9f9ff'
  error: '#ffb4ab'
  on-error: '#690005'
  error-container: '#93000a'
  on-error-container: '#ffdad6'
  primary-fixed: '#ffdad5'
  primary-fixed-dim: '#ffb4aa'
  on-primary-fixed: '#410001'
  on-primary-fixed-variant: '#930007'
  secondary-fixed: '#ffdea0'
  secondary-fixed-dim: '#fbbc0e'
  on-secondary-fixed: '#261a00'
  on-secondary-fixed-variant: '#5c4300'
  tertiary-fixed: '#d8e2fb'
  tertiary-fixed-dim: '#bcc7df'
  on-tertiary-fixed: '#111c2d'
  on-tertiary-fixed-variant: '#3d475b'
  background: '#10131a'
  on-background: '#e1e2eb'
  surface-variant: '#32353c'
typography:
  display-hero:
    fontFamily: Plus Jakarta Sans
    fontSize: 48px
    fontWeight: '800'
    lineHeight: 56px
  display-hero-mobile:
    fontFamily: Plus Jakarta Sans
    fontSize: 32px
    fontWeight: '800'
    lineHeight: 40px
  headline-xl:
    fontFamily: Plus Jakarta Sans
    fontSize: 36px
    fontWeight: '700'
    lineHeight: 44px
  headline-xl-mobile:
    fontFamily: Plus Jakarta Sans
    fontSize: 26px
    fontWeight: '700'
    lineHeight: 32px
  headline-lg:
    fontFamily: Plus Jakarta Sans
    fontSize: 28px
    fontWeight: '700'
    lineHeight: 36px
  headline-md:
    fontFamily: Plus Jakarta Sans
    fontSize: 22px
    fontWeight: '600'
    lineHeight: 28px
  headline-sm:
    fontFamily: Plus Jakarta Sans
    fontSize: 18px
    fontWeight: '600'
    lineHeight: 24px
  body-lg:
    fontFamily: Inter
    fontSize: 16px
    fontWeight: '400'
    lineHeight: 26px
  body-md:
    fontFamily: Inter
    fontSize: 14px
    fontWeight: '400'
    lineHeight: 22px
  body-sm:
    fontFamily: Inter
    fontSize: 12px
    fontWeight: '400'
    lineHeight: 18px
  label-lg:
    fontFamily: Plus Jakarta Sans
    fontSize: 14px
    fontWeight: '700'
    lineHeight: 20px
  label-md:
    fontFamily: Plus Jakarta Sans
    fontSize: 12px
    fontWeight: '600'
    lineHeight: 16px
  label-badge:
    fontFamily: Plus Jakarta Sans
    fontSize: 10px
    fontWeight: '800'
    lineHeight: 12px
rounded:
  sm: 0.25rem
  DEFAULT: 0.5rem
  md: 0.75rem
  lg: 1rem
  xl: 1.5rem
  full: 9999px
spacing:
  gutter: 1.5rem
  gutter-mobile: 0.75rem
  margin: 3rem
  margin-mobile: 1rem
  space-xs: 0.25rem
  space-sm: 0.5rem
  space-md: 1rem
  space-lg: 1.5rem
  space-xl: 2.5rem
---

## Brand & Style

This design system delivers a premier, immersive cinematic ticketing experience engineered for film lovers and modern moviegoers across Vietnam. Drawing inspiration from theatrical exhibition leaders like CGV and Galaxy Cinema, the interface channels the anticipation, luxury, and drama of an auditorium before the lights dim.

The aesthetic blends **Cinematic Dark Mode** with **Modern Glassmorphic Precision**:
- **Immersive Atmosphere:** Deep obsidian and charcoal backdrops evoke blackout screening rooms, allowing vibrant film art, trailer keys, and promotional imagery to command full visual weight.
- **Prestige Accents:** Kinetic crimson drives urgent theatrical conversion, while warm amber-gold designates exclusive VIP tiers, IMAX/Gold Class halls, and premium critical ratings.
- **Tactile Refinement:** Subtle luminescence, fine frosted-glass surfaces, and hairline structural borders produce depth without visual clutter, making high-density seat selections, showtimes, and snack combos intuitive and effortless.

## Colors

The palette is strictly calibrated for dark-environment legibility, high visual contrast, and emotional theatricality.

### Palette Architecture
- **Primary (`#E50914`):** Cinema Scarlet. Used decisively for primary CTAs ("Book Ticket", "Proceed to Payment"), dynamic playback indicators, release-date badges, and urgent status states.
- **Secondary (`#F5B700`):** Polished Gold. Reserved for premiere assets: Star ratings, VIP and Sweetbox seat tiers, loyalty reward balances, and specialized theater hall identifiers (IMAX, Gold Class, Starium).
- **Tertiary (`#2A3447`):** Steel Midnight. Serves as structural divider borders, subtle card outlines, unselected seat frames, and inactive state fills.
- **Neutral Core (`#0B0E14`):** Pure Obsidian. The foundational canvas surface that anchors atmospheric depth.

### Elevated Surface & Text Strategy
- **Canvas Base:** `#0B0E14`
- **Surface Elevation 1 (Card Rest):** `#161B26`
- **Surface Elevation 2 (Card Hover / Floating Glass):** `#1F2636` with 80% opacity and backdrop filter blur.
- **Text Primary:** `#F8FAFC` (High-contrast film titles, header text).
- **Text Secondary:** `#E2E8F0` (Standard body copy, active metadata).
- **Text Muted / Subtle:** `#94A3B8` (Genres, durations, director credits, captions).

### Vietnamese Age Classification System
- **P (General Exhibition):** `#10B981` (Emerald Green)
- **K (Under 13 with Guardian):** `#06B6D4` (Cyan)
- **T13 (Ages 13+):** `#F59E0B` (Amber Orange)
- **T16 (Ages 16+):** `#F97316` (Deep Orange)
- **T18 (Ages 18+ Adult):** `#E50914` (Cinema Red)
- **C (Prohibited):** `#64748B` (Slate Muted)

## Typography

The typography system pairs **Plus Jakarta Sans** for expressive display, titles, and navigational labels with **Inter** for dense transactional UI data, showtime schedules, and synopses.

### Application Rules
- **Vietnamese Diacritics:** Both typefaces provide full Unicode coverage with carefully balanced vertical bounds to prevent diacritic clipping on characters like `ẩ`, `ễ`, `ặ`, and `ố`.
- **Display & Headings:** Rendered in Plus Jakarta Sans with tighter tracking (`-0.02em` on `display-hero`) to maintain impact and theatrical gravitas.
- **Transactional & Metadata:** Body copy and cinema listings utilize Inter at weights `400` and `500` for crisp legibility across seat selection maps and checkout breakdowns.
- **Classification Badges:** Set in `label-badge` with `fontWeight: 800` and uppercase transformation for instant cognitive recognition on posters and schedule cards.

## Layout & Spacing

The layout is anchored on an 8pt rhythmic spacing scale built for media-heavy browsing and multi-step transactional flows.

### Grid Architecture
- **Desktop (>= 1200px):** 12-column fluid container with max-width `1440px`, `3rem` (`margin`) outer margins, and `1.5rem` (`gutter`) gutters.
- **Tablet (768px - 1199px):** 8-column layout with `2rem` outer margins and `1rem` gutters.
- **Mobile (< 768px):** 4-column layout with `1rem` (`margin-mobile`) outer margins, compact `0.75rem` (`gutter-mobile`) gutters, and horizontal-scrolling reel rows for quick-browsing movies.

### Component Spacing Semantics
- `space-xs` (4px): Inner badge padding, seat gap buffers in hall matrices.
- `space-sm` (8px): Icon-to-text spacing, pill button padding, tag grouping.
- `space-md` (16px): Card internal content padding, form field gap.
- `space-lg` (24px): Card-to-card vertical stacking, section micro-header buffers.
- `space-xl` (40px): Full-section separation, carousel margins, footer clearances.

## Elevation & Depth

Visual hierarchy uses three complementary depth techniques: layered tonal surfaces, targeted frosted glassmorphism, and colored ambient lighting that mimics projection bounce.

### Elevation Hierarchy
- **Level 0 (Base Canvas):** `#0B0E14` (solid, unbordered).
- **Level 1 (Card & Module Foundation):** `#161B26` with a hairline outline `border: 1px solid #2A3447`.
- **Level 2 (Hovered Cards & Dropdowns):** `#1F2636` layered with `box-shadow: 0 12px 32px -4px rgba(0, 0, 0, 0.6)`.
- **Level 3 (Floating Overlays, Modals, Quick Booking Bar):** Frosted glass styling: `background: rgba(22, 27, 38, 0.75)`, backdrop blur `16px`, hairline border `1px solid rgba(255, 255, 255, 0.08)`.
- **Level 4 (Cinema Spotlights & Active Selections):** Directional radial red under-glow: `box-shadow: 0 0 24px 0 rgba(229, 9, 20, 0.35)`. Gold highlights for VIP items use `box-shadow: 0 0 20px 0 rgba(245, 183, 0, 0.3)`.

## Shapes

The design system adopts a **Rounded (Level 2)** shape standard:
- Standard elements (buttons, text inputs, showtime chips) feature `0.5rem` (8px) corner radii, striking a balance between modern sleekness and technical screen structure.
- Medium containers and movie poster frames feature `rounded-lg` (`1rem` / 16px) corners to match cinema display displays.
- Floating modals, cinema seat selection maps, and hero containers leverage `rounded-xl` (`1.5rem` / 24px).
- Badges, status pills, and counter dots utilize pill shaping (`rounded-full` / 9999px).

## Components

### 1. High-Contrast Buttons
- **Primary Action (Book Now, Checkout):** Background `#E50914`, label in `#FFFFFF` (`label-lg`), `roundedness: 2`. Hover state shifts to `#FF1E27` with a localized crimson shadow (`0 4px 16px rgba(229, 9, 20, 0.4)`). Active state applies a `scale(0.98)` transform.
- **Secondary Action (Watch Trailer):** Transparent base, `1px solid #2A3447`, text in `#E2E8F0`. Hover triggers background `#1F2636` and border `#94A3B8`.
- **VIP Action:** Warm Gold `#F5B700` background with deep charcoal text `#0B0E14` (`fontWeight: 700`) for high-tier loyalty upgrades.

### 2. Movie Poster Cards & Classification Badges
- **Poster Wrapper:** Aspect ratio `2:3`, `rounded-lg` corners, base background `#161B26`, border `1px solid #2A3447`.
- **Age Badges:** Placed in the top-left poster corner with an absolute offset of `8px`. Displayed as pill or micro-rectangles (`label-badge`) with high-contrast text over their respective classification background (e.g., `#E50914` for T18).
- **Format Tag:** Placed top-right (e.g., `IMAX`, `3D`, `2D Phụ Đề`), featuring a semi-transparent obsidian base (`rgba(11, 14, 20, 0.85)`), border `1px solid rgba(255, 255, 255, 0.15)`, text `#F8FAFC`.
- **Hover Reveal:** Poster scales gently `1.03` with an intensified dark gradient scrim revealing trailer playback cues and instant book buttons.

### 3. Glassmorphic Quick Booking Bar
- Positioned floating at the base of the desktop hero section or docked above mobile navigation.
- **Surface:** `rgba(22, 27, 38, 0.85)` with `backdrop-filter: blur(20px)` and border `1px solid rgba(255, 255, 255, 0.1)`.
- **Selectors:** 4-segment sequential layout: [1. Chọn Phim (Select Movie)] -> [2. Chọn Rạp (Select Cinema)] -> [3. Chọn Ngày (Select Date)] -> [4. Suất Chiếu (Showtime)].
- **Dividers:** Vertical hairline separators in `#2A3447`.

### 4. Showtime & Hall Chips
- **Default State:** Background `#161B26`, border `1px solid #2A3447`, time text `#E2E8F0` (`body-md`), subtitle format info `#94A3B8` (`body-sm`).
- **Selected State:** Border `#E50914`, background `rgba(229, 9, 20, 0.15)`, time text `#FFFFFF`.
- **Sold Out / Disabled:** Background `#0E121A`, opacity `0.4`, strikethrough styling on time.

### 5. Form Fields & Search Inputs
- **Base:** Background `#161B26`, border `1px solid #2A3447`, `roundedness: 2`, text `#F8FAFC`, placeholder `#64748B`.
- **Focus:** Border color `#E50914` with a subtle glow `0 0 0 3px rgba(229, 9, 20, 0.2)`.

### 6. Seat Selection Matrix Elements
- **Standard Seat:** Square icon with top-rounded curve, fill `#1F2636`, border `#2A3447`.
- **VIP Seat:** Fill `#2A3447`, border `#F5B700`.
- **Sweetbox (Couple):** Double-width rounded pill, border `#EC4899`, soft pink accent fill.
- **Selected:** Solid `#E50914` fill with neon crimson shadow.
- **Occupied:** Darkened slate `#141822` with an unclickable cross-hatch.