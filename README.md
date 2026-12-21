# ACLT Solutions: WordPress portfolio theme

A custom WordPress theme (`wp-content/themes/wp-portfolio-theme`) for the ACLT Solutions team portfolio. It has no plugin dependencies.

## Features
- Custom post types: Projects, People and Messages
- Project case studies built from blocks (laptop, big screen, phones, carousel, bento grid, text)
- About page with team profiles, education timeline, certificates, combined services and tech stack
- Contact form that saves messages to the dashboard, with a hidden trap field and optional Cloudflare Turnstile spam check
- SEO title, description and social share tags
- Smooth page transitions (GSAP + Locomotive Scroll) and an animated hero

## What is not in this repository
For privacy and security, this repository contains **only the theme code**. These are intentionally excluded:
- WordPress core files
- `wp-config.php` (database password and secret keys)
- Database exports (contact messages, user accounts)
- `wp-content/uploads` (photos, CVs, documents, videos)

## Install
1. Set up a WordPress site (for example with LocalWP).
2. Copy `wp-content/themes/wp-portfolio-theme` into your site's `wp-content/themes` folder.
3. In the dashboard, go to **Appearance → Themes** and activate it.
4. Add your content under **People** and **Projects**, then adjust **Appearance → Customize** and **Appearance → Portfolio settings**.
5. For the spam check, create a free Turnstile widget at dash.cloudflare.com and paste your own keys in Portfolio settings. Never commit real keys.
