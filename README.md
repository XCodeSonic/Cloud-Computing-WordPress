# ACLT Solutions: WordPress Portfolio Theme

A custom, plugin-free WordPress theme for the **ACLT Solutions** team portfolio: projects with case studies, team profiles, a tech stack, and a contact form with spam protection.

> This repository contains **only the theme source code**. See [What is not in this repository](#what-is-not-in-this-repository).

---

## Table of contents
1. [Tech stack](#tech-stack)
2. [Requirements](#requirements)
3. [Installation](#installation)
4. [First-time setup](#first-time-setup)
5. [Project structure](#project-structure)
6. [Content model](#content-model)
7. [Pages and URLs](#pages-and-urls)
8. [Settings reference](#settings-reference)
9. [Features](#features)
10. [Security](#security)
11. [SEO](#seo)
12. [External services and CDNs](#external-services-and-cdns)
13. [Development](#development)
14. [Deployment](#deployment)
15. [Troubleshooting](#troubleshooting)
16. [What is not in this repository](#what-is-not-in-this-repository)

---

## Tech stack

| Layer | Technology |
|---|---|
| CMS | WordPress (classic PHP theme, no page builder, no plugins) |
| Server-side | PHP 7.4+ (developed on PHP 8.2) |
| Database | MySQL / MariaDB (developed on MySQL 8.4) |
| Front-end | HTML, CSS, vanilla JavaScript |
| Animation | GSAP 3.12.5 + ScrollTrigger, Locomotive Scroll 4.1.3 |
| Canvas effects | HTML5 Canvas 2D (hero network lines) |
| Spam protection | Honeypot field + Cloudflare Turnstile (optional) |
| Local environment | LocalWP (nginx, PHP 8.2, MySQL 8.4) |
| Editor | VS Code |

## Requirements

| Item | Minimum | Tested with |
|---|---|---|
| WordPress | 6.0 | 7.1.4 |
| PHP | 7.4 | 8.2.29 |
| MySQL | 5.7 / MariaDB 10.4 | 8.4.0 |
| Web server | Apache or nginx with pretty permalinks | nginx (LocalWP) |
| Browser | Any current Chrome, Edge, Firefox or Safari | Chrome, Brave |

An internet connection is needed in the browser for Google Fonts, the animation libraries, tech icons and Turnstile (see [External services](#external-services-and-cdns)).

## Installation

### Option A: LocalWP (recommended for development)
1. Install [LocalWP](https://localwp.com/) and create a new site (Preferred environment is fine).
2. Clone this repository:
   ```bash
   git clone https://github.com/XCodeSonic/Cloud-Computing-WordPress.git
   ```
3. Copy the theme folder into the new site:
   ```
   Cloud-Computing-WordPress/wp-content/themes/wp-portfolio-theme
   → <Local Sites>/<your-site>/app/public/wp-content/themes/wp-portfolio-theme
   ```
4. Start the site in LocalWP and open **WP Admin**.
5. Go to **Appearance → Themes** and activate **WP Portfolio Theme**.
6. Go to **Settings → Permalinks** and click **Save Changes** once. This registers the theme's custom URLs (`/work/`, `/about/`, `/contact/`, `/archive/`).

### Option B: Any WordPress host
1. Zip the `wp-portfolio-theme` folder.
2. In WP Admin, go to **Appearance → Themes → Add New → Upload Theme**, upload the zip and activate it.
3. Go to **Settings → Permalinks** and click **Save Changes**.

### Option C: Clone straight into a site (developers)
Clone the repository into the site's web root (`app/public` in LocalWP). The `.gitignore` only tracks the theme, `README.md` and `.gitignore`, so WordPress core, `wp-config.php`, the database and uploads are never committed.

## First-time setup

After activating the theme:

1. **Permalinks**: Settings → Permalinks → choose *Post name* → Save.
2. **Hero**: Appearance → Customize → Portfolio homepage → *Hero*: upload the hero image (a transparent PNG cut-out works best), the title lines and the intro text.
3. **People**: Dashboard → **People → Add New** for each team member (name, role, tagline, photo, bio, education, offers, certificates, tech stack, tools, CV, links). Use the *Order* box to set the order.
4. **Projects**: Dashboard → **Projects → Add New**. Add a cover, details, team members and content blocks.
5. **Portfolio settings**: Appearance → **Portfolio settings**: homepage sections, "Trusted by clients, social links, contact email and the spam check.
6. **SEO**: Appearance → Customize → Portfolio homepage → *SEO & sharing*: default description and share image.

## Project structure    

```
wp-content/themes/wp-portfolio-theme/
├── style.css                 Theme header (name, version, requirements)
├── functions.php             Loads inc/ modules, theme supports, enqueues CSS/JS
├── header.php / footer.php   Site shell (head, loader, menu, footer)
├── front-page.php            Homepage: hero, intro, featured work, services, process, testimonials, team
├── template-about.php        About page: team, profiles, offers, tech stack
├── template-contact.php      Contact page and form
├── archive-pp_project.php    Work page (project list, filter by person)
├── single-pp_project.php     Project case study page (renders blocks)
├── template-archive.php      Archive page (/archive/)
├── page.php / single.php / index.php / archive.php   Default WordPress templates
├── footer-contact.php        Footer variant for the contact page
├── template-parts/
│   ├── nav-bar.php           Top navigation
│   ├── footer-case.php       "Next project" footer on case studies
│   └── bottom-footer.php     Bottom bar (version, local time, socials)
├── inc/
│   ├── customizer.php        Customizer panel, sections and settings
│   ├── projects.php          pp_project post type, pp_type taxonomy, project meta, ordering
│   ├── people.php            pp_person post type, profile fields, /about/ route
│   ├── blocks.php            Case study block editor and block rendering
│   ├── tech.php              Tech stack fields and automatic icon lookup
│   ├── contact.php           /contact/ route, form handler, Messages, Turnstile, Portfolio settings page
│   ├── extras.php            SEO tags, share image, testimonials
│   ├── home-sections.php     Homepage services, process and team settings
│   ├── social-icons.php      Automatic icons for social links
│   ├── embeds.php            YouTube / Vimeo embeds
│   └── dynamic-urls.php      Optional: root-relative asset URLs (not loaded by default)
└── assets/
    ├── css/main.css          All front-end styles
    ├── js/main.js            Page transitions, smooth scroll, reveals, About navigator, contact form
    ├── js/hero-network.js    Hero canvas: floating network lines, mouse interaction
    ├── js/hero-tech.js       Hero floating tech icons, click bounce, "Enjoying this?" popup
    ├── fonts/inter-tight-inline.css
    └── images/               Device frames, logo, placeholders
```

## Content model

### Post types

| Post type | Menu | Public URL | Purpose |
|---|---|---|---|
| `pp_project` | Projects | `/work/<slug>/` | Portfolio projects and case studies |
| `pp_person` | People | shown on `/about/` | Team member profiles |
| `pp_message` | Messages | private (admin only) | Contact form submissions |

### Taxonomy

| Taxonomy | On | URL | Purpose |
|---|---|---|---|
| `pp_type` | Projects | `/work-type/<slug>/` | Project types (shown as Role / Services) |

### Project case study blocks

Blocks are added in the **Project page blocks** box on each project and shown in order.

| Block | Description |
|---|---|
| `laptop` | Image or video in a laptop frame (16:9 screen) |
| `screen` | Big image or video, no frame |
| `fullwidth` | Full-width picture with optional dark overlay and caption |
| `mobiles` | 2–3 images or videos in phone frames |
| `photos` | Row of 2–3 images or videos |
| `carousel` | Looping portrait carousel, any number of items |
| `bento` | Mixed-size grid, any number of items |
| `embed` | YouTube or Vimeo link |
| `text` | Rich text |
| `details` | Details list (tech stack, equipment, credits) |

Each project also has a **Section color** used as the background of laptop, screen and phone blocks. Consecutive blocks with the same color merge into one band.

### Stored fields (post meta)

- **Projects**: `_pp_blocks`, `_pp_cover_id`, `_pp_cover_ids`, `_pp_cover_embed`, `_pp_preview_id`, `_pp_preview_video_id`, `_pp_url`, `_pp_year`, `_pp_location`, `_pp_label`, `_pp_credits`, `_pp_people`, `_pp_featured`, `_pp_archived`, `_pp_tint`, `_pp_stack`, `_pp_tools`
- **People**: `_pp_role`, `_pp_tagline`, `_pp_photo_id`, `_pp_email`, `_pp_links`, `_pp_cv_id`, `_pp_edu`, `_pp_offers`, `_pp_certs`, `_pp_stack`, `_pp_tools`
- **Messages**: `_pp_m_name`, `_pp_m_email`, `_pp_m_company`, `_pp_m_service`
- **Pages and projects (SEO)**: `_pp_seo_title`, `_pp_seo_desc`

## Pages and URLs

| URL | Template | Notes |
|---|---|---|
| `/` | `front-page.php` | Homepage |
| `/work/` | `archive-pp_project.php` | All projects; `?by=<person-slug>` filters by team member |
| `/work/<slug>/` | `single-pp_project.php` | Case study |
| `/about/` | `template-about.php` | Rewrite rule, no WordPress page needed |
| `/contact/` | `template-contact.php` | Rewrite rule, no WordPress page needed |
| `/archive/` | `template-archive.php` | Archived projects |
| `/wp-sitemap.xml` | WordPress core | XML sitemap for search engines |

After adding or changing routes, re-save **Settings → Permalinks** to flush rewrite rules.

## Settings reference

### Appearance → Customize → Portfolio homepage

| Section | What it controls |
|---|---|
| Hero | Name, headline lines, intro line, button labels, location badge, hero image and size, **Network lines** on/off, **Floating tech icons** on/off |
| Top-left brand text | Brand name and hover text |
| Intro (below the hero) | Big text, small paragraph, About button, Recent work title and button |
| About page | Titles, intro paragraph, team heading, "What we can offer" heading, certificates heading, tech stack texts |
| Intro loader | Greeting words on the first-visit loader |
| Contact page | Title, form questions, button label, thank-you message, organization details |
| Work & Archive pages | Work page title lines, Archive button label |
| Footer / contact | Call to action text and button, email, phone, version text, timezone for the live local time, round profile photo |
| SEO & sharing | Default meta description, share image |
| Testimonials | Section title and quotes (`Quote \| Name \| Role`, one per line) |

### Appearance → Portfolio settings

| Setting | Description |
|---|---|
| Homepage sections | Services, process steps and team section texts |
| Trusted by | Client names and logos under the hero |
| Social links | Any number of links; icons are detected from the URL |
| Send messages to | Email for contact form notifications (defaults to the admin email) |
| Spam check (Cloudflare Turnstile) | `Off`, three demo modes using Cloudflare test keys, or `Live` with your own keys |
| Site key / Secret key | Your Turnstile keys for Live mode |

## Features

- **Custom post types** for projects, people and messages; everything is edited in the dashboard.
- **Block-based case studies** with device frames, carousels and bento grids.
- **Team profiles** with an education timeline (sorted newest first automatically), certificates viewer and CV download.
- **Combined team sections**: "What we can offer" and the tech stack merge every member's entries and remove duplicates.
- **About page navigator**: a fixed previous / current / next person switcher that slides as you scroll and fades to 40% after 5 seconds of inactivity.
- **Smooth page transitions**: pages are fetched and swapped without a full reload. When the theme's JS or CSS version changes, the site does a full reload instead, so new code always runs.
- **Hero effects** (each can be turned off in the Customizer):
  - Canvas network of points and lines that react to the mouse or touch; the branch under the cursor turns darker and bolder.
  - Floating tech icons taken from the team's tech stack; clicking a visible icon makes it bounce. Every 5 clicks a small "Enjoying this?" popup with a call to action appears, with a "Don't show this again" option that lasts until the page is reloaded.
- **Contact form** that saves every message under **Messages** and emails a notification.
- **Responsive** layouts for desktop, tablet and phone; animations respect `prefers-reduced-motion`.

## Security

| Area | Implementation |
|---|---|
| Form tokens | `wp_nonce_field` / `wp_verify_nonce` on the contact form and all admin meta boxes |
| Input handling | `sanitize_text_field`, `sanitize_email`, `sanitize_textarea_field`, `esc_url_raw` before saving |
| Output escaping | `esc_html`, `esc_attr`, `esc_url`, `esc_textarea` in templates |
| Capability checks | `current_user_can()` before saving meta and settings |
| Spam: honeypot | Hidden `website` field; bots that fill it are silently discarded |
| Spam: rate limit | One message per IP every 30 seconds (transient) |
| Spam: Turnstile | Server-side token verification with Cloudflare `siteverify` |
| Direct access | Every PHP file starts with `if ( ! defined( 'ABSPATH' ) ) exit;` |
| Messages | `pp_message` is not public; new messages can only come from the contact form handler |
| Secrets | No keys or passwords in code. Turnstile keys are stored in the database (`pp_ts_site`, `pp_ts_secret`) |

The test keys in `inc/contact.php` are Cloudflare's public testing keys. They always pass or fail by design and give no real protection. Use **Live** mode with your own keys in production.

## SEO

- Per-page **title** and **meta description** (the *SEO* box on pages and projects).
- Fallbacks: excerpt → first words of the content → Customizer default description → site tagline.
- **Open Graph** and **Twitter Card** tags; the share image is the featured image or the Customizer share image.
- WordPress core **sitemap** at `/wp-sitemap.xml`.
- If Yoast SEO, Rank Math or All in One SEO is installed, the theme stops printing its own tags to avoid duplicates.

## External services and CDNs

| Service | Used for | Loaded on |
|---|---|---|
| Google Fonts (Inter Tight) | Typography | All pages |
| cdnjs (GSAP 3.12.5, ScrollTrigger) | Animations | All pages |
| jsDelivr (Locomotive Scroll 4.1.3) | Smooth scrolling | All pages |
| jsDelivr devicon / simpleicons.org | Tech stack icons | About page, homepage hero |
| Cloudflare Turnstile | Spam check | Contact page only, when enabled |

## Development

### Workflow
1. Open the site's `app/public` folder in VS Code.
2. Edit files in `wp-content/themes/wp-portfolio-theme/`.
3. Reload the browser. CSS and JS are versioned with the file's modification time (`filemtime`), so browsers fetch the new file automatically.

### Conventions
- Prefix for functions, options and meta: `pp_` / `_pp_`.
- JavaScript runs inside `ppInit()` in `main.js`, which runs again after every page swap. Listeners added to `window` or `document` there are removed automatically on the next swap.
- New hero effects live in their own file and are exposed as `window.ppHero*` functions that `ppInit()` calls.

### Removing a hero effect completely
- Network lines: delete `assets/js/hero-network.js` and the lines marked `hero network`.
- Tech icons: delete `assets/js/hero-tech.js` and the lines marked `hero tech icons`.

The marked lines are in `functions.php`, `front-page.php`, `inc/customizer.php`, `assets/js/main.js` and `assets/css/main.css`.

### Committing safely
Before each commit, check that only files under `wp-content/themes/wp-portfolio-theme/` (plus `README.md` / `.gitignore`) are listed. Never commit `wp-config.php`, `.sql` files or anything from `wp-content/uploads`.

## Deployment

1. Copy or upload the theme folder to the live site's `wp-content/themes/` and activate it.
2. Move content with LocalWP's **Push**, or with a database export + uploads copy. Run a search-replace from the local URL to the live URL (LocalWP and most migration tools do this for you).
3. Re-save **Settings → Permalinks**.
4. In **Portfolio settings**, create a Turnstile widget for your domain at dash.cloudflare.com → Turnstile, paste the site key and secret key, and choose **Live**.
5. Set up email delivery (an SMTP service) so contact notifications arrive; messages are saved under **Messages** either way.
6. Check **Settings → Reading → Search engine visibility** is unticked so the site can be indexed.

## Troubleshooting

| Problem | Fix |
|---|---|
| `/about/`, `/contact/` or `/work/` shows 404 | Settings → Permalinks → Save Changes |
| Spam check box does not appear | Needs internet; browser extensions such as Brave Shields can block `challenges.cloudflare.com` |
| "We could not confirm you are not a bot" | The check was not completed or the keys are wrong; confirm the mode and keys in Portfolio settings |
| Contact emails do not arrive | Local sites do not send real mail (LocalWP catches it in Mailpit). Messages are still saved under Messages |
| New CSS or JS not showing | Hard refresh (Ctrl + F5); the theme also forces a full reload when its files change |
| Tech icon shows a letter instead of a logo | The name was not recognised; upload a custom icon for that entry |
| Upload refused (for example `.dng`) | WordPress does not accept that file type; convert to JPG, PNG or WebP first |

## What is not in this repository

For privacy and security, these are intentionally excluded and blocked by `.gitignore`:

| Excluded | Why |
|---|---|
| WordPress core | Installed separately; keeps the repository small |
| `wp-config.php` | Contains the database password and secret keys |
| Database exports (`*.sql`) | Contain contact messages, user accounts and password hashes |
| `wp-content/uploads` | Personal photos, CVs, documents and videos |
| `*.pdf`, `*.heic`, `*.mov`, `*.mp4`, `.env`, `*.log` | Blocked everywhere as a safety net |

A fresh install therefore has the theme but no content; add your own people, projects and images in the dashboard.

---

**Team:** ACLT Solutions, Opol Community College
