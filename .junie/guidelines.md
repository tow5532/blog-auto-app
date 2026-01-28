# Project Guidelines – Blog AI Generator

## 1. Project Overview
- Framework: Laravel 12
- Purpose: Single-page web app that generates Korean SEO blog posts using OpenAI
- Authentication: None
- Database: Not used
- Page structure: One page (input → generate → output at bottom)
- Response type: JSON (AJAX)

## 2. Technical Constraints
- Do NOT use database, migrations, models
- Do NOT use authentication, session, middleware
- Do NOT introduce API routes (use web.php only)
- Do NOT split frontend/backend
- Use Blade + vanilla JavaScript (fetch)
- Use Controller-based architecture

## 3. Routing Rules
- GET `/` → render main Blade page
- POST `/generate` → generate blog content via OpenAI and return JSON

## 4. Controller Rules
- Use a single controller: BlogController
- Methods:
    - index(): returns Blade view
    - generate(Request $request): returns JSON
- Validate required inputs only (topic, category)
- All OpenAI logic must be inside controller or a simple service class
- No database access

## 5. Blade Rules
- Single Blade file: blog.blade.php
- Must include:
    - Input: topic (text)
    - Input: category (select)
    - Submit button
    - Result output section at bottom
- Use fetch() for POST request
- CSRF token must be included
- No external JS frameworks

## 6. OpenAI Prompt Rules
- Language: Korean
- Length: 1500+ characters
- Style: SEO-optimized blog article
- Structure:
    - Title
    - Introduction
    - H2/H3 sections
    - Summary
- No hallucinated prices, certifications, or medical claims

## 7. Coding Style
- Laravel 12 conventions
- PSR-12
- Clear variable names
- Minimal comments (code should be self-explanatory)

## 8. Error Handling
- If OpenAI fails, return JSON error message
- Frontend must display error gracefully

## 9. Forbidden
- Vue / React / Next.js
- Database usage
- Authentication scaffolding
- Unused files or over-engineering
