---
name: "Business Manager ERP"
description: "A clean, high-trust financial and contractor management design system for electrical and plumbing business owners."
---

## Overview

Business Manager ERP is built for electrical and plumbing contracting business owners who manage multi-site projects, employee advances, and customer installments on the go. The interface draws inspiration from modern Indian accounting tools and mobile banking apps: calm, legible, and free of decorative clutter.

The design style combines **Corporate / Modern** clarity with **Minimalism**. Crisp white cards sit on a cool off-white canvas, anchored by deep navy typography and unambiguous semantic status colors for collections, pending items, and expenses. Every screen prioritizes scannable INR (`₹`) figures, clear hierarchy, and one-handed mobile ergonomics.

## Colors

The palette brings vibrant, high-clarity colour to field contracting: a rich **Cobalt Blue** primary for electrical energy and key actions, **Sky Teal** secondary for plumbing and account workflows, and **Warm Amber** tertiary for highlights, paired with crisp semantic status colours.

- **Primary (`#0037B0` / `#1D4ED8`):** Vibrant cobalt blue for primary CTAs, active navigation tabs, and hero headers.
- **Secondary (`#006398` / `#CCE5FF`):** Fresh sky-teal accents for plumbing badges, secondary containers, and quick-action highlights.
- **Tertiary (`#B56100` / `#FFDCC3`):** Warm contractor amber for Karaar tags, progress highlights, and category accents.
- **Success (`#0E7A4B`):** Reserved for received payments, positive cash balances, and completed settlements.
- **Warning (`#B45309`):** Reserved for pending customer balances, awaiting approvals, and offline sync queues.
- **Error (`#BA1A1A`):** Reserved for overdue amounts, business expenses, and destructive actions.
- **Neutrals:** Crisp white cards (`#FFFFFF`) over a softly tinted lavender-white canvas (`#FAF8FF`) with clean borders (`#C4C5D7`).

```yaml
colors:
  success: "#0E7A4B"
  on-success: "#FFFFFF"
  success-container: "#D1FAE5"
  on-success-container: "#065F46"
  warning: "#B45309"
  on-warning: "#FFFFFF"
  warning-container: "#FEF3C7"
  on-warning-container: "#92400E"
  light:
    primary: "#0037B0"
    on-primary: "#FFFFFF"
    primary-container: "#1D4ED8"
    on-primary-container: "#FFFFFF"
    secondary: "#006398"
    on-secondary: "#FFFFFF"
    secondary-container: "#CCE5FF"
    on-secondary-container: "#003351"
    tertiary: "#B56100"
    on-tertiary: "#060606"
    tertiary-container: "#FFDCC3"
    on-tertiary-container: "#4D2600"
    error: "#BA1A1A"
    on-error: "#FFFFFF"
    error-container: "#FFDAD6"
    on-error-container: "#93000A"
    background: "#FAF8FF"
    on-background: "#1A1B23"
    surface: "#FAF8FF"
    surface-dim: "#D9D9E5"
    surface-bright: "#FFFFFF"
    surface-container-lowest: "#FFFFFF"
    surface-container-low: "#F3F2FE"
    surface-container: "#EDEDF9"
    surface-container-high: "#E8E7F3"
    surface-container-highest: "#E2E1ED"
    on-surface: "#1A1B23"
    surface-variant: "#E0E1F4"
    on-surface-variant: "#434655"
    outline: "#747686"
    outline-variant: "#C4C5D7"
    inverse-surface: "#2E3039"
    inverse-on-surface: "#F0F0FB"
    inverse-primary: "#B7C4FF"
  dark:
    primary: "#B7C4FF"
    on-primary: "#002682"
    primary-container: "#1D4ED8"
    on-primary-container: "#FFFFFF"
    secondary: "#93CCFF"
    on-secondary: "#003351"
    secondary-container: "#004B73"
    on-secondary-container: "#CCE5FF"
    tertiary: "#FFB77D"
    on-tertiary: "#4D2600"
    tertiary-container: "#8D4B00"
    on-tertiary-container: "#FFDCC3"
    error: "#FFB4AB"
    on-error: "#690005"
    error-container: "#93000A"
    on-error-container: "#FFDAD6"
    background: "#11131B"
    on-background: "#E2E1ED"
    surface: "#11131B"
    surface-dim: "#11131B"
    surface-bright: "#373942"
    surface-container-lowest: "#0C0E16"
    surface-container-low: "#1A1B23"
    surface-container: "#1E1F27"
    surface-container-high: "#282932"
    surface-container-highest: "#33343D"
    on-surface: "#E2E1ED"
    surface-variant: "#434655"
    on-surface-variant: "#C4C5D7"
    outline: "#8E90A0"
    outline-variant: "#434655"
    inverse-surface: "#E2E1ED"
    inverse-on-surface: "#2E3039"
    inverse-primary: "#2151DA"
```

## Typography

Typography pairs **Red Hat Text** for crisp geometric headings and large financial totals with **Radio Canada Big** for high-legibility form labels, ledger rows, and body copy. **Fira Code** is used for project codes, receipt numbers, and monospace financial identifiers. All monetary figures and dates must apply `tabular-nums` so columns and cards align cleanly.

```yaml
typography:
  display-lg:
    fontFamily: "Red Hat Text"
    fontSize: 36px
    fontWeight: 700
    lineHeight: 42px
    letterSpacing: -0.5px
  display-lg-mobile:
    fontFamily: "Red Hat Text"
    fontSize: 28px
    fontWeight: 700
    lineHeight: 34px
    letterSpacing: -0.25px
  headline-lg:
    fontFamily: "Red Hat Text"
    fontSize: 24px
    fontWeight: 700
    lineHeight: 30px
    letterSpacing: -0.2px
  headline-md:
    fontFamily: "Red Hat Text"
    fontSize: 20px
    fontWeight: 600
    lineHeight: 26px
    letterSpacing: -0.1px
  title-lg:
    fontFamily: "Red Hat Text"
    fontSize: 18px
    fontWeight: 600
    lineHeight: 24px
    letterSpacing: 0px
  title-md:
    fontFamily: "Radio Canada Big"
    fontSize: 16px
    fontWeight: 600
    lineHeight: 22px
    letterSpacing: 0px
  body-lg:
    fontFamily: "Radio Canada Big"
    fontSize: 15px
    fontWeight: 400
    lineHeight: 22px
    letterSpacing: 0px
  body-md:
    fontFamily: "Radio Canada Big"
    fontSize: 14px
    fontWeight: 400
    lineHeight: 20px
    letterSpacing: 0px
  label-lg:
    fontFamily: "Radio Canada Big"
    fontSize: 14px
    fontWeight: 600
    lineHeight: 18px
    letterSpacing: 0.1px
  label-md:
    fontFamily: "Radio Canada Big"
    fontSize: 12px
    fontWeight: 600
    lineHeight: 16px
    letterSpacing: 0.2px
  label-sm:
    fontFamily: "Radio Canada Big"
    fontSize: 12px
    fontWeight: 500
    lineHeight: 14px
    letterSpacing: 0.3px
  mono-md:
    fontFamily: "Fira Code"
    fontSize: 13px
    fontWeight: 500
    lineHeight: 18px
    letterSpacing: 0px
```

## Layout & Spacing

The mobile layout uses a **Fluid Grid** inside a 390px mobile viewport with consistent `16px` horizontal page margins and a `12px`–`16px` vertical rhythm between cards. A strict 4px/8px spacing grid governs all internal card padding (`16px`) and element gaps (`8px`, `12px`). Primary navigation is anchored to a persistent 5-tab bottom bar (`Home`, `Projects`, `Employees`, `Accounts`, `Reports`) with a centered or floating quick-action trigger, leaving `88px` bottom clearance on scrollable content.

```yaml
spacing:
  gutter-xs: 4px
  gutter-sm: 8px
  gutter-md: 12px
  gutter-lg: 16px
  gutter-xl: 24px
  section: 24px
  page-margin: 16px
```

## Elevation & Depth

Hierarchy relies on **Tonal layers** combined with **Low-contrast outlines** and subtle ambient shadows. Cards sit on `surface-container-lowest` (`#FFFFFF`) over the `surface` (`#FBF9FC`) background, framed by a hairline `outline-variant` border (`1px`) and a soft diffused shadow (`0 1px 3px rgba(15, 37, 68, 0.06)`). Heavy drop shadows and glassmorphism blurs are avoided so ledger numbers remain sharp.

## Shapes

Cards, input fields, and primary buttons use approachable, modern rounded corners that feel tactile without looking playful.

```yaml
rounded:
  sm: 6px
  DEFAULT: 10px
  md: 12px
  lg: 16px
  xl: 24px
  full: 9999px
```

## Motion & Micro-interaction

Motion is crisp, purposeful, and understated. Button presses and filter chip selections respond immediately (`100ms`), while bottom sheets and quick-action drawers enter with a smooth deceleration curve (`220ms`). Decorative looping animations are avoided; only the sync indicator and loading states animate when active.

```yaml
motion:
  state-change:
    duration: 100ms
    delay: 0ms
    timingFunction: ease-out
  surface-enter:
    duration: 220ms
    delay: 0ms
    timingFunction: cubic-bezier(0.2, 0, 0, 1)
  surface-exit:
    duration: 150ms
    delay: 0ms
    timingFunction: cubic-bezier(0.3, 0, 1, 1)
```

## Voice & Content Strategy

- **Tone of voice:** Direct, trustworthy, and practical. Avoid technical jargon or overly casual phrasing.
- **Capitalisation:** Sentence case for body copy, form labels, and descriptions; Title Case for screen titles, navigation tabs, and primary section headers.
- **Terminology:** Use domain-authentic Indian contracting terms: `Karaar` (Contract/Agreement), `Point-wise Work`, `Cash in Hand`, `Bank Balance`, `Cash Advance`, `Settlement`, `Outstanding`.
- **Button and action labels:** Start with clear action verbs (`Receive Payment`, `Give Cash`, `Add Expense`, `Sign In`, `Unlock App`).
- **Numbers and dates:** Always format currency in Indian Rupee notation (`₹1,45,000`) with `tabular-nums`, and format all dates as `DD-MM-YYYY` (e.g., `28-12-2026`).
- **Empty and offline states:** State clearly what is missing or queued (`"All records synced • Offline mode ready"`), and provide a single direct next action.

## Components

Component implementations live as individual HTML sticker sheet files in
`components/`. Each file contains the canonical, styled HTML components with
`<!-- COMPONENT: name -->` comment markers. Read each file before use.

- **Badge** → `@components/badge.html` — `badge-numeric`, `badge-dot`
- **Button** → `@components/button.html` — `button-primary`, `button-icon`, `button-with-icon`
- **Card** → `@components/card.html` — `card-elevated`, `card-action`, `card-interactive`, `card-interactive-2`
- **Input Field** → `@components/input-field.html` — `input-field-text`, `input-field-icon`
- **Typography** → `@components/typography.html` — `typography-display`, `typography-body`, `typography-label`
