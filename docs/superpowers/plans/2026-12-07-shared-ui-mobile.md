# Shared UI & Mobile Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development or superpowers:executing-plans. Steps use checkbox syntax.

**Goal:** Make both dashboards and the public navbar usable on mobile without touching business logic.

**Architecture:** Mobile-first Tailwind grids with a local boolean for sidebar/menu state; no new dependencies.

**Tech Stack:** Vue 3.5 `<script setup lang="ts">`, Tailwind CSS 4, Vitest, Playwright.

**Spec:** `docs/superpowers/specs/2026-12-07-shared-ui-mobile-design.md`

## Global Constraints

- Keep `lg:` breakpoint for desktop sidebar, `md:` for public nav links.
- Every toggle needs `aria-label` and `aria-expanded`.
- All existing tests must stay green.

## Review Focus

- Sidebar visibility on mobile vs desktop.
- Menu closes after route change.
- Keyboard/screen-reader labels.

---

### Task 1: Responsive citizen dashboard

**Files:** `frontend/src/layouts/DashboardLayout.vue`

- [ ] Add `sidebarOpen` ref and close it on route change.
- [ ] Change outer grid to `grid-cols-1 lg:grid-cols-[260px_1fr]`.
- [ ] Add hamburger button visible only below `lg`.
- [ ] Wrap sidebar with conditional visibility.
- [ ] Run `npx vitest run`; commit.

### Task 2: Responsive admin dashboard

**Files:** `frontend/src/admin/layouts/AdminDashboardLayout.vue`

- [ ] Same pattern as Task 1 for top and bottom grids.
- [ ] Run `npx vitest run`; commit.

### Task 3: Public navbar mobile menu

**Files:** `frontend/src/components/layout/Navbar.vue`

- [ ] Add `menuOpen` ref and hamburger button (`md:hidden`).
- [ ] Add dropdown panel with nav items and scroll handler.
- [ ] Make padding/radius responsive.
- [ ] Run typecheck + unit + E2E; commit.

### Task 4: Final verification

- [ ] Run typecheck, Vitest, E2E, Pest, Pint.
- [ ] Push branch.
