# OWH Calculators

> Professional-grade calculators for finance, health, science and everyday decisions.
> Free to use. No accounts. No ads. No tracking. All calculations run in the browser.

A lightweight PHP MVC web application that serves 12+ calculators from a single
codebase — built for speed, accuracy and SEO, deployable to any Apache host
without Composer or a build step.

**Live:** [https://onlinewebhub.com/calculator/](https://onlinewebhub.com/calculator/)  
**Contact:** info@onlinewebhub.com

---

## Table of contents

- [Features](#features)
- [Tech stack](#tech-stack)
- [Requirements](#requirements)
- [Quick start](#quick-start)
- [Project structure](#project-structure)
- [Configuration](#configuration)
- [Routing](#routing)
- [Views and layouts](#views-and-layouts)
- [Adding a calculator](#adding-a-calculator)
- [SEO](#seo)
- [Security](#security)
- [Performance](#performance)
- [PWA and favicons](#pwa-and-favicons)
- [Deployment](#deployment)
- [Troubleshooting](#troubleshooting)
- [License](#license)

---

## Features

- **12 calculators** out of the box — basic, scientific, percentage, loan/EMI,
  BMI, age, unit converter, currency, date difference, tax, tip splitter, GPA.
- **Zero Composer dependency** — one manual autoloader, no `vendor/` install
  required (PHPMailer is optional and documented).
- **MVC structure** — controllers, views, layouts, helper functions.
- **Client-side search** — filters the calculator grid as you type, no round trips.
- **Dark / light theme** — toggle persisted in `localStorage`.
- **Mobile-first responsive** — tested from 320px to 1440px+.
- **SEO-complete** — per-page titles, meta descriptions, canonical URLs,
  Open Graph, Twitter Cards, JSON-LD (`WebSite`, `AboutPage`, `ContactPage`,
  `FAQPage`).
- **Contact form with real validation** — honeypot, time-trap, rate limiting,
  strict field checks, server-side logging.
- **Security headers** — `X-Frame-Options`, `X-Content-Type-Options`,
  `Referrer-Policy`, `Permissions-Policy`.
- **Fast** — no render-blocking fonts, single cached stylesheet, deferred JS,
  `content-visibility: auto` on the grid.

---

## Tech stack

| Layer | Choice | Why |
|---|---|---|
| Language | PHP 8.2+ | Enums, readonly props, `match`, `never` |
| Framework | None (hand-rolled MVC) | ~40 KB total, no Composer, no build step |
| Templating | Plain PHP | No compile cost, view files are IDE-friendly |
| CSS | Vanilla, one file | Cached across every page, token-based |
| JS | Vanilla ES2017+ | No framework overhead |
| Database | None (stateless) | Calculators compute in the browser; contact form logs to file |
| Server | Apache 2.4 + `mod_rewrite` | `.htaccess`-based front controller |

---

## Requirements

- **PHP 8.2 or newer** with `mbstring` and `fileinfo` (both standard in XAMPP).
- **Apache 2.4** with `mod_rewrite`, `mod_headers`, `mod_expires`, `mod_deflate`.
- **Write access** to `storage/logs/` for contact-form logging.
- Optional: `mail()` configured (or PHPMailer + SMTP) for contact-form delivery.

Composer is **not** required. `vendor/autoload.php` is a hand-written autoloader.

---

## Quick start

### With XAMPP (Windows / macOS)

1. Clone or copy the project into `htdocs`:

   ```bash
   cd C:\xampp\htdocs
   git clone <repo-url> calculator
