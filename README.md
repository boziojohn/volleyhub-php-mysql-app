# VolleyHub — Volleyball League Management Web Application (PHP & MySQL)

A full-stack web application for managing volleyball clubs, fixtures/matches, league standings, user authentication and profiles, administrative workflows, and REST API documentation, built to run on a **XAMPP** (Apache, PHP, MySQL/MariaDB) stack.

## Table of Contents

- [Overview](#overview)
- [Core Modules & Architecture](#core-modules--architecture)
  - [Frontend Interface (`*.html` & `styles/main.css`)](#frontend-interface-html--stylesmaincss)
  - [Backend Logic (`php/`)](#backend-logic-php)
  - [Database Schema & Seed Data (`database/`)](#database-schema--seed-data-database)
  - [REST API & OpenAPI/Swagger Specification](#rest-api--openapiswagger-specification)
  - [Media Assets (`media/`)](#media-assets-media)
  - [Documentation & Specifications (`docs/` & Root)](#documentation--specifications-docs--root)
- [Directory Structure](#directory-structure)
- [Local Installation & Setup (XAMPP)](#local-installation--setup-xampp)
- [Notes & Assumptions](#notes--assumptions)

## Overview

`VolleyballApp_XAMPP` provides a multi-page web portal tailored around volleyball league operations, clubs, match results, and standings tables. The application separates client-side views and styling from server-side PHP endpoints and SQL database definitions, while including technical documentation, installation instructions, and API specifications.

## Core Modules & Architecture

### Frontend Interface (`*.html` & `styles/main.css`)

The presentation layer consists of standalone HTML pages styled via `styles/main.css` (with dedicated media assets under `media/`):

- **Home & Navigation (`index.html`):** Entry page introducing the platform and linking to league sections.
- **Clubs & Match Operations (`clubs.html`, `add_club.html`, `matches.html`, `add_result.html`, `table.html`):** Views for browsing clubs, registering/editing club details, inspecting matches, recording match results, and checking league standings.
- **User Accounts (`login.html`, `sign-up.html`, `profile.html`):** Interfaces for signing up, logging in, and managing user profile information.
- **Administration (`admin.html`):** Administrative interface for elevated management tasks.
- **API Reference View (`rest-api.html`):** Page dedicated to presenting/interacting with REST API information.

### Backend Logic (`php/`)

Server-side request handling, session management, and database operations are implemented in modular PHP scripts under `php/`:

- **Configuration & Session Handling (`config.php`, `session.php`):** Centralizes application/database configuration and manages PHP session state.
- **Authentication & Profile Management (`signup.php`, `login.php`, `logout.php`, `update_profile.php`):** Handles user registration, login/logout flows, and profile updates.
- **Clubs, Matches & Standings (`clubs.php`, `club_repository.php`, `save_club.php`, `delete_club.php`, `matches.php`, `add_result.php`, `standings.php`):** Implements data access/repository logic and CRUD/query operations for clubs, matches, results, and standings calculations/retrieval.
- **Administrative Actions (`admin_users.php`, `admin_matches.php`, `admin_draw.php`):** Backend endpoints supporting user management, match administration, and draw/fixture generation or management.

### Database Schema & Seed Data (`database/`)

- **`database/volleyball_app.sql`:** SQL script defining the relational database tables, relationships, and initial/sample records required by the application.

### REST API & OpenAPI/Swagger Specification

- **`docs/swagger.json`:** Machine-readable OpenAPI/Swagger specification describing available endpoints, request/response structures, and schemas.
- **`rest-api.html`:** Frontend page exposing REST API documentation/details within the web app.

### Media Assets (`media/`)

- **`media/logos/`:** Club emblem/logo images (including Greek volleyball clubs such as Olympiacos/OSFP, Panathinaikos, PAOK, Panionios, OFI, Kifisia, Kalamata, Foinikas Syros, AONS Milon, and Floisvos).
- **`media/photos/`:** Photographic assets for teams, clubs, and landing visuals (`index-photo.jpg`, team/club photos).
- **`media/uploads/`:** Target directory for uploaded files (initialized with `.gitkeep`, alongside sample/uploaded images).

### Documentation & Specifications (`docs/` & Root)

- **`Ergasia 2.pdf`:** Course assignment brief and requirements (in Greek).
- **`docs/Report.pdf`:** Project report detailing design decisions, features, and implementation (in Greek).
- **`docs/Installation-Guide.pdf`:** Step-by-step guide for setting up and running the application (in Greek).
- **`docs/Δήλωση_Χρήσης_ΤΝ.docx`:** AI/tool usage declaration document required for the submission (in Greek).

## Directory Structure

```text
├── Ergasia 2.pdf
└── VolleyballApp_XAMPP/
    ├── add_club.html
    ├── add_result.html
    ├── admin.html
    ├── clubs.html
    ├── index.html
    ├── login.html
    ├── matches.html
    ├── profile.html
    ├── rest-api.html
    ├── sign-up.html
    ├── table.html
    ├── database/
    │   └── volleyball_app.sql
    ├── docs/
    │   ├── Installation-Guide.pdf
    │   ├── Report.pdf
    │   ├── swagger.json
    │   └── Δήλωση_Χρήσης_ΤΝ.docx
    ├── media/
    │   ├── logos/
    │   ├── photos/
    │   └── uploads/
    │       └── .gitkeep
    ├── php/
    │   ├── add_result.php
    │   ├── admin_draw.php
    │   ├── admin_matches.php
    │   ├── admin_users.php
    │   ├── club_repository.php
    │   ├── clubs.php
    │   ├── config.php
    │   ├── delete_club.php
    │   ├── login.php
    │   ├── logout.php
    │   ├── matches.php
    │   ├── save_club.php
    │   ├── session.php
    │   ├── signup.php
    │   ├── standings.php
    │   └── update_profile.php
    └── styles/
        └── main.css
