# Ves AI – FlowBalance 🇱🇰

**AI-Powered Passenger Demand & Bus Capacity Balancing Network**

> **Don't just track buses. Balance passenger demand with available capacity.**

Ves AI – FlowBalance is a public-transport intelligence prototype for Sri Lanka. It aims to make unserved passenger demand visible, estimate stop-level queue build-up, compare passenger demand with available bus capacity, and support transport operators with explainable, human-approved recommendations.

The system is designed around commuters, spotters/verified contributors, bus crew and operators, control-room officers, and transport planners.

> **Prototype notice:** This repository should clearly distinguish live operational data, verified reports, estimates, and simulated demo data. Sample passenger counts, queue values, arrival times, capacity figures, and before/after results must not be presented as measured real-world results unless they have been validated in a real pilot.

---

## Table of contents

- [Core capabilities](#core-capabilities)
- [How the system works](#how-the-system-works)
- [Technology](#technology)
- [Requirements](#requirements)
- [Installation](#installation)
  - [1. Clone the repository](#1-clone-the-repository)
  - [2. Install the Laravel web application](#2-install-the-laravel-web-application)
  - [3. Configure the environment](#3-configure-the-environment)
  - [4. Set up the database](#4-set-up-the-database)
  - [5. Install and run the Node.js backend, if included](#5-install-and-run-the-nodejs-backend-if-included)
  - [6. Build frontend assets, if included](#6-build-frontend-assets-if-included)
  - [7. Start the application](#7-start-the-application)
- [Map, routing, voice and AI setup](#map-routing-voice-and-ai-setup)
- [Useful development commands](#useful-development-commands)
- [Git workflow](#git-workflow)
- [Security notes](#security-notes)
- [Known limitations](#known-limitations)
- [Troubleshooting](#troubleshooting)
- [Deployment checklist](#deployment-checklist)

---

## Core capabilities

### Passenger and contributor experience

- Search destinations and explore bus routes and stops.
- Find nearby bus halts and request walking directions where location permission is available.
- Submit reports when a bus is full or skips a stop.
- Provide Sinhala, Tamil, or English text/voice reports where the relevant browser and backend features are configured.
- View crowd and service information with clear labels for live, estimated, last-seen, and simulated data.

### Left-Behind Passenger Intelligence

- Capture route, stop, direction, event type, passenger range, language, and optional report text.
- Record unserved passenger demand when people cannot board a bus.
- Keep verification and report freshness visible so old or uncertain reports are not mistaken for confirmed facts.

### Queue Debt Engine

The intended queue update is:

```text
Q(t+1) = max(0, Q(t) + A(t) - B(t))
```

Where:

- `Q(t)` = passengers already waiting at the stop.
- `A(t)` = new passenger arrivals during the time interval.
- `B(t)` = passengers who board buses during the interval.

The values should come from actual reports, observations, crew confirmations, or clearly labelled simulation inputs. They should not be replaced by unexplained hard-coded values in a live calculation.

### Capacity and control-room intelligence

- Compare estimated passenger demand with available bus capacity on route segments.
- Surface capacity deficits, left-behind zones, bus bunching, and predicted-demand zones when supporting data is available.
- Provide dispatch recommendations for review by a transport control officer.
- Keep the final dispatch decision with an authorised human operator; the AI must not independently dispatch vehicles.

### Trust, privacy and auditability

- Display report confidence, report age, verification status, and grouped duplicate counts when supplied by the backend.
- Minimise personal data collection and avoid retaining identifiable passenger footage unless there is a lawful, clearly documented reason.
- Keep an audit trail for operator decisions and corrections.

---

## How the system works

1. A passenger or spotter submits a report by form or supported voice input.
2. The AI service may interpret the text/audio/image and extract structured fields such as route, stop, direction, event, and passenger range.
3. Validation and trust logic assess missing fields, duplicates, report age, and verification status.
4. The Queue Debt Engine updates the stop-level unmet-demand estimate.
5. GIS and capacity services compare demand with available capacity across route segments.
6. The optimizer prepares explainable recommendations under fleet, driver, route, and operational constraints.
7. A control-room officer reviews and approves or rejects the recommendation.
8. The outcome is recorded for later evaluation and improvement.

---

## Technology

The current commuter interface is a Laravel Blade view (`@extends('layouts.ves')`). Its visible map implementation uses the following browser-side technologies and services:

| Component | Purpose |
|---|---|
| Laravel / Blade | Web application rendering, routes, CSRF protection, and server-side API integration |
| MapLibre GL JS 4.7.1 | Interactive map rendering |
| OpenFreeMap | Primary map style used by the commuter view |
| CARTO Voyager | Fallback map style in the commuter view |
| Browser Geolocation API | Optional device location, subject to user permission and browser security rules |
| OSRM | Road-route geometry and route/travel-time estimates where configured |
| Google Gemini | AI interpretation and assistant capabilities where the backend is configured with valid credentials |

A Node.js backend manifest is also available in the project materials. It defines `node server.js` as the start command and `nodemon server.js` as the development command. Its dependencies include Express, Google Generative AI SDK, Axios, CORS, dotenv, Sequelize, MySQL2, Mongoose, Socket.IO, node-cron, Nodemailer, and other utility packages. Install these from the actual backend directory's `package.json`; do not install packages manually one by one.

**Architecture note:** The FlowBalance blueprint also discusses Google ADK, Gemini Live API, Firebase/realtime services, and PostgreSQL/PostGIS as architecture options. Their appearance in the design blueprint does not by itself prove that each service is already active in the current codebase. Enable and document each integration only after its implementation and environment configuration are present.

---

## Requirements

Install the versions compatible with the manifests in your checked-out repository. Check `composer.json` and `package.json` before choosing a runtime version.

- Git
- PHP CLI and the PHP extensions required by the Laravel project's `composer.json`
- Composer 2
- A database server supported by the project's Laravel configuration (MySQL/MariaDB is supported by the Node manifest through `mysql2`; confirm the Laravel `.env` settings used by your checkout)
- Node.js LTS and npm, if the repository contains a Node.js backend or frontend `package.json`
- A modern browser such as Chrome or Edge
- Internet access for external map styles/tiles and configured routing/AI services

For production geolocation and microphone/speech features, serve the site through HTTPS. `localhost` is treated as a secure context by modern browsers for local development.

---

## Installation

### 1. Clone the repository

Replace the URL and folder name with your own Git repository details:

```bash
git clone <YOUR_GIT_REPOSITORY_URL>
cd <YOUR_PROJECT_FOLDER>
```

If you have already cloned it, open a terminal in the repository root.

### 2. Install the Laravel web application

Run these commands from the directory that contains the Laravel `artisan` file and `composer.json`:

```bash
composer install
```

Create the local environment file. On Windows PowerShell:

```powershell
Copy-Item .env.example .env
```

On macOS/Linux:

```bash
cp .env.example .env
```

Generate the Laravel application key:

```bash
php artisan key:generate
```

If your checkout does not contain `composer.json`, `artisan`, or `.env.example`, stop here and check that you are in the Laravel project root. Do not create a replacement manifest by guessing the Laravel version or dependencies.

### 3. Configure the environment

Open `.env` and configure the values required by your local installation. At minimum, review the Laravel application and database settings:

```dotenv
APP_NAME="Ves AI FlowBalance"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=ves_ai_flowbalance
DB_USERNAME=root
DB_PASSWORD=
```

Use the database name, username, and password that you actually created. The example above is a local-development example, not a production credential set.

For AI features, add the Gemini/Google AI credential using the exact environment-variable name read by your backend source code. The variable may be named differently in different implementations; search the backend for `process.env`, `getenv`, or `env()` and use the exact key expected there. Never commit a real API key to Git.

If your repository includes a separate Node.js service, configure its `.env` in that service's directory using the exact variables read by `server.js` and its imported configuration files. Do not assume that the Laravel `.env` automatically configures a separate Node.js process.

### 4. Set up the database

Create the database using your database administration tool or SQL client. Example for MySQL:

```sql
CREATE DATABASE ves_ai_flowbalance
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
```

Then, from the Laravel project root, run migrations:

```bash
php artisan migrate
```

Run seeders only if the repository contains the required seed classes and you intend to load their demo data:

```bash
php artisan db:seed
```

Or, if the project explicitly provides a safe migration-and-seed setup:

```bash
php artisan migrate --seed
```

**Important:** Back up any existing database before running migrations or seeders. Do not run `migrate:fresh` on a database containing data you need; it drops existing tables.

### 5. Install and run the Node.js backend, if included

Use this section only if the repository has a separate backend directory containing the `package.json` with the `server.js` entry point.

Open a second terminal:

```bash
cd backend
npm install
```

The backend package manifest defines these scripts:

```bash
npm start
```

For development with automatic restarts:

```bash
npm run dev
```

The development command uses Nodemon. `npm install` installs the dependencies defined in `package.json`, including the Google Generative AI SDK, Express, database drivers/ORMs, Socket.IO, and the other listed packages.

If `npm install` reports an engine/version error, use the Node.js version supported by the `engines` field (if present) and the dependency lockfile. If there is no lockfile or `engines` field, check the package documentation and project configuration rather than randomly changing dependency versions.

### 6. Build frontend assets, if included

If the Laravel root contains a frontend `package.json`, install its packages from that directory:

```bash
npm install
```

For local asset development, use the script actually listed in that `package.json`, commonly:

```bash
npm run dev
```

For a production build, use the script actually listed in that `package.json`, commonly:

```bash
npm run build
```

Do not run these commands in a directory that has no `package.json`.

### 7. Start the application

From the Laravel project root:

```bash
php artisan serve
```

Open the local address printed by Artisan (commonly `http://127.0.0.1:8000`).

If the Node.js backend is a separate service, keep its terminal running as well and ensure the Laravel application is configured to call the correct backend/API base URL. If frontend assets use Vite, keep `npm run dev` running during local development.

---

## Map, routing, voice and AI setup

### MapLibre and map styles

The commuter Blade view loads MapLibre GL JS 4.7.1 from a CDN. It uses OpenFreeMap's Bright style first and a CARTO Voyager style as fallback. Internet access is therefore required for the external JavaScript library, map style, and map tiles. Check the terms and usage limits of any external tile/style provider before public deployment.

### Walking directions and bus location

OSRM can provide road-route geometry and route/travel-time estimates based on its routing data/configuration. **OSRM alone does not provide a live bus GPS feed or current traffic speed.** Exact live bus positions require a legitimate GPS/AVL feed or another verified location update. When positions are based on sightings or estimates, show the last-seen time, source, and confidence instead of presenting a guessed position as exact live tracking.

### Browser location and voice

- The user must grant location permission for device geolocation features.
- Microphone and speech recognition availability depends on the browser, device, language support, and HTTPS/localhost security context.
- Provide a text-input fallback when speech recognition is unavailable or denied.
- Do not imply that every browser supports Sinhala and Tamil speech recognition equally.

### Gemini / Google AI

Configure Google AI credentials only on the backend. Do not expose private API keys in Blade templates or client-side JavaScript. Validate AI-produced structured data on the server before saving it or using it to calculate queue demand, capacity, or dispatch recommendations.

### Realtime and GIS integrations

Firebase, Google ADK, and PostgreSQL/PostGIS are described as architecture choices in the FlowBalance blueprint. Configure them only if the corresponding implementation, credentials, database schema, and service code are present in this repository.

---

## Useful development commands

Run from the Laravel project root:

```bash
# Check available Laravel commands
php artisan list

# Inspect registered routes
php artisan route:list

# Clear cached Laravel configuration/routes/views
php artisan optimize:clear

# Run automated tests, if configured
php artisan test
```

Run from the relevant Node.js service directory:

```bash
# Install dependencies
npm install

# Start the backend
npm start

# Start in development mode (if the dev script exists)
npm run dev
```

---

## Git workflow

Before committing, ensure `.env`, API keys, passwords, database dumps, uploaded private data, and generated runtime files are excluded by `.gitignore`.

```bash
git status
git add README.md
git commit -m "Add Ves AI FlowBalance README"
git push origin main
```

If your default branch is not `main`, replace `main` with the correct branch name. To add all intended source changes as well as the README, review `git status` carefully before using `git add .`.

---

## Security notes

- Never commit `.env`, API keys, database passwords, JWT secrets, or SMTP passwords.
- Use separate credentials for local development and production.
- Use HTTPS in deployment.
- Validate and rate-limit passenger reports and AI-backed endpoints.
- Apply authentication and role-based authorisation to control-room and operator actions.
- Treat user reports and AI outputs as untrusted until validated.
- Protect camera/scan data; minimise collection and define retention periods.
- Require explicit human approval for dispatch actions.
- Clearly label simulated, estimated, last-seen, and verified/live information.

---

## Known limitations

- A map marker is not proof of live vehicle tracking. GPS/AVL or verified sightings are required for reliable location information.
- Map route geometry and walking ETAs depend on external routing data and service availability.
- Crowd and left-behind estimates depend on report coverage, verification, freshness, and the availability of boarding/alighting information.
- Predictive crowd intelligence requires historical and actual passenger signals; an AI-generated explanation alone is not a validated numerical forecast.
- Dispatch recommendations must account for vehicle, driver, route, permit, and operational constraints and must be reviewed by an authorised officer.
- Software alone cannot eliminate fleet shortages, driver shortages, congestion, or policy-level constraints.

---

## Troubleshooting

| Problem | What to check |
|---|---|
| `composer` is not recognised | Install Composer and reopen the terminal; confirm `composer --version`. |
| `php` is not recognised | Install PHP and add the PHP executable to the system PATH. |
| Laravel cannot connect to the database | Check that the database service is running and that the `DB_*` values in `.env` match the database. |
| `php artisan key:generate` fails | Confirm you are in the directory containing the Laravel `artisan` file and that `.env` exists. |
| `npm` is not recognised | Install Node.js LTS, reopen the terminal, and confirm `node --version` and `npm --version`. |
| Map is blank | Check internet access, browser console errors, CDN access, and the map style/tile provider status. |
| Location is unavailable | Grant browser location permission and use HTTPS or localhost. |
| AI request fails | Check backend logs, the AI credential name/value, network access, quota, and server-side request validation. Never paste the secret key into GitHub issues. |
| API returns 404 | Check Laravel `php artisan route:list`, the configured API base URL, and whether the correct backend service is running. |

---

## Deployment checklist

- [ ] Install runtime versions compatible with `composer.json` and `package.json`.
- [ ] Configure production `.env` values and keep secrets outside Git.
- [ ] Provision the database and take a backup before migrations.
- [ ] Run migrations using the approved deployment process.
- [ ] Configure and test required AI/API services.
- [ ] Configure HTTPS, allowed origins, authentication, and role permissions.
- [ ] Confirm map and routing providers' terms and service limits.
- [ ] Test report submission, duplicate handling, queue calculations, and API error paths.
- [ ] Confirm dispatch requires human approval.
- [ ] Label demo/simulated data and document data sources.
- [ ] Run tests and verify the passenger and control-room workflows in a browser.

---

## Project positioning

**Ves AI – FlowBalance** aims to help public-transport operators see the demand that ordinary bus tracking can miss: passengers who remain at a stop because a bus was full or did not stop. By combining passenger reporting, queue intelligence, route-segment capacity analysis, and human-reviewed recommendations, the prototype supports more informed public-transport decisions.

**Project status:** Prototype / pilot-oriented development. Do not claim a live NTC/SLTB integration, nationwide operational deployment, or measured real-world impact unless supported by verified evidence.
