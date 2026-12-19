# Meridian Legal & Consulting

A production-quality corporate website for **Meridian Legal & Consulting**, built with **Craft CMS 5**, **PHP 8.3+**, **PostgreSQL**, **Twig**, **Alpine.js**, and a responsive, WCAG 2.2 AA–oriented editorial frontend.

---

## Architecture & Key Capabilities

### Backend (Craft CMS 5)
- **Sections**:
  - **Singles**: `home` (`/`), `about` (`/about`), `practiceAreasIndex` (`/practice-areas`), `teamIndex` (`/team`), `insightsIndex` (`/insights`), `careersIndex` (`/careers`), `contact` (`/contact`), `privacyPolicy` (`/privacy-policy`)
  - **Channels**: `practiceAreas` (`/practice-areas/{slug}`), `teamMembers` (`/team/{slug}`), `insights` (`/insights/{slug}`), `careers` (`/careers/{slug}`)
  - **Categories**: `insightCategories` (`/insights/category/{slug}`)
  - **Global Sets**: `siteSettings`, `navigation`, `contactInfo`
- **Project Config & Migrations**:
  - Full Craft Project Config in `config/project/`
  - Database & content migrations in `migrations/`:
    - `m261219_000001_create_enquiries_table.php` — PostgreSQL `meridian_enquiries` table
    - `m261219_000002_setup_meridian_schema.php` — Volumes, fields, Matrix entry types, sections, globals
    - `m261219_000003_seed_meridian_content.php` — Media indexing and initial firm content
- **Custom Module (`modules/meridian/`)**:
  - `EnquiryController` (`POST /actions/meridian/enquiry/submit`) — Handles Contact, Consultation, and Career Application forms with CSRF validation, honeypot, time-gate, IP-hash rate limiting, server-side validation, PostgreSQL persistence, and progressive JSON/HTML responses.
  - `CpEnquiriesController` (`/admin/meridian/enquiries`) — Control Panel section for administrators to review, filter, update status (`new`, `reviewed`, `archived`), and delete enquiries.
  - `MeridianTwigExtension` — Provides `readingTime` filter and environment-safe `ga4MeasurementId()`, `gtmContainerId()`, and `googleMapsApiKey()` helpers.
- **Element API (`config/element-api.php`)**:
  - `GET /api/v1/practice-areas.json`
  - `GET /api/v1/team.json`
  - `GET /api/v1/insights.json`

### Frontend, SEO, Analytics & Security
- **Design System (`web/assets/css/main.css`)**: Midnight Navy (`#101D32`), Deep Blue (`#1C3453`), Warm Ivory (`#F7F5F0`), Muted Gold (`#B79A65`), `Cormorant Garamond` headings, and `Inter` body text.
- **Responsive Navigation**: Single-tree semantic `<nav>` using the native Popover API + `ResizeObserver` (`web/assets/js/app.js`) with conditional `@oddbird/popover-polyfill` fallback.
- **SEO**: Dynamic `<title>` & meta descriptions, Open Graph / Twitter cards, canonical URLs, XML sitemap (`/sitemap.xml`), dynamic `robots.txt` (`/robots.txt`), and JSON-LD (`LegalService`, `Person`, `Article`, `JobPosting`).
- **GA4 & GTM**: Environment-based (`GA4_MEASUREMENT_ID`, `GTM_CONTAINER_ID`) with Google Consent Mode v2 (`denied` by default until accepted via the Cookie Preferences banner). Tracks `page_view`, `navigation_interaction`, `cta_click`, `contact_form_submit`, `consultation_request`, `career_application_submit`, and `article_engagement`.
- **Accessibility**: WCAG 2.2 AA contrast, skip link, landmark structure, keyboard navigation, `:focus-visible` indicators, `aria-invalid` form validation, and `prefers-reduced-motion` support.
- **Security**: CSRF tokens (`MERIDIAN_CSRF_TOKEN`), `sendPoweredByHeader(false)`, `preventUserEnumeration()`, `enableTwigSandbox()`, secure cookies in production, and `.env` separation.

---

## Local Development Setup

### Prerequisites
- **PHP**: 8.3+ (with `pgsql` / `pdo_pgsql`, `gd` or `imagick`, `intl`, `mbstring`, `openssl`, `curl`, `zip`)
- **Composer**: 2.x
- **PostgreSQL**: 15+

### Installation Steps
1. **Clone & install dependencies**:
   ```bash
   composer install
   ```
2. **Configure environment**:
   ```bash
   cp .env.example .env
   ```
   Update `.env` with your PostgreSQL credentials (`CRAFT_DB_SERVER`, `CRAFT_DB_DATABASE`, `CRAFT_DB_USER`, `CRAFT_DB_PASSWORD`), `PRIMARY_SITE_URL`, and optional `GA4_MEASUREMENT_ID`, `GTM_CONTAINER_ID`, `GOOGLE_MAPS_API_KEY`.
   Generate a security key if empty:
   ```bash
   php craft setup/security-key
   ```
3. **Create PostgreSQL database**:
   ```bash
   createdb meridian_legal
   ```
4. **Install Craft & apply migrations / Project Config**:
   ```bash
   php craft install/craft
   php craft plugin/install ckeditor
   php craft plugin/install element-api
   php craft migrate/up --interactive=0
   ```
5. **Run the local server**:
   ```bash
   php -S 127.0.0.1:8080 -t web
   ```
   - Public site: `http://127.0.0.1:8080`
   - Control Panel: `http://127.0.0.1:8080/admin`

---

## Production Deployment Checklist

1. **Environment Variables**:
   - Set `CRAFT_ENVIRONMENT=production`
   - Set `CRAFT_DEV_MODE=false`
   - Set `CRAFT_ALLOW_ADMIN_CHANGES=false`
   - Set `CRAFT_DISALLOW_ROBOTS=false`
   - Set strong `CRAFT_SECURITY_KEY` and PostgreSQL credentials
   - Configure `GA4_MEASUREMENT_ID` / `GTM_CONTAINER_ID`, `GOOGLE_MAPS_API_KEY`, and SMTP mailer settings
2. **Build & Deploy**:
   ```bash
   composer install --no-dev --optimize-autoloader --no-interaction
   php craft up --interactive=0
   php craft clear-caches/all
   ```
3. **Web Server**:
   - Point document root to `web/` (never the project root).
   - Serve over HTTPS with HTTP/2+, `X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff`, and `Referrer-Policy: strict-origin-when-cross-origin`.
   - Configure a cron job or supervisor worker for `php craft queue/listen`.

---

## Split Deployment: Vercel Frontend + DigitalOcean Backend

This repository is configured to serve static frontend assets (`web/assets/*`) from Vercel's edge CDN via `vercel.json` while proxying all dynamic Craft CMS pages, API endpoints, forms, and Control Panel routes to the Craft CMS backend hosted on DigitalOcean (`http://143.198.30.249:8091/`).

### 1. Backend Setup on DigitalOcean (`143.198.30.249`)

1. **SSH into the DigitalOcean Droplet and clone/pull the repository**:
   ```bash
   ssh root@143.198.30.249
   git clone https://github.com/bellonbits/meridian_legal.git /opt/meridian
   cd /opt/meridian
   ```
2. **Create `.env` on the server** with production settings:
   ```env
   CRAFT_ENVIRONMENT=production
   CRAFT_DEV_MODE=false
   CRAFT_ALLOW_ADMIN_CHANGES=false
   CRAFT_DISALLOW_ROBOTS=false

   CRAFT_APP_ID=<your-app-id>
   CRAFT_SECURITY_KEY=<your-security-key>

   DATABASE_URL=<your-postgresql-connection-string>
   CRAFT_DB_SCHEMA=public
   CRAFT_DB_TABLE_PREFIX=

   PRIMARY_SITE_URL=https://<your-vercel-domain>
   ```
   > **Note**: [config/app.web.php](config/app.web.php) enables `request.trustedHosts` when `CRAFT_ENVIRONMENT=production` so Craft CMS respects `X-Forwarded-Proto` and `X-Forwarded-Host` from Vercel.

3. **Build and run the Docker container on port 8091**:
   ```bash
   docker build -t meridian-backend .
   docker run -d \
     --name meridian-backend \
     --restart unless-stopped \
     -p 8091:8091 \
     -e PORT=8091 \
     --env-file .env \
     meridian-backend
   ```
4. **Run Craft migrations and clear caches inside the container**:
   ```bash
   docker exec -it meridian-backend php craft up --interactive=0
   docker exec -it meridian-backend php craft clear-caches/all
   ```
   *(If this is a fresh database, run `php craft install/craft`, `php craft plugin/install ckeditor`, `php craft plugin/install element-api`, and `php craft migrate/up --interactive=0` first.)*

5. **Verify the backend responds**:
   ```bash
   curl -I http://143.198.30.249:8091/
   ```

### 2. Frontend Deployment on Vercel

1. Ensure [vercel.json](vercel.json) points to `http://143.198.30.249:8091/$1`.
2. Deploy from your local machine:
   ```bash
   vercel --prod
   ```
3. Copy the resulting `https://...vercel.app` URL into `PRIMARY_SITE_URL` in your DigitalOcean `.env`, then restart the container:
   ```bash
   docker restart meridian-backend
   ```
