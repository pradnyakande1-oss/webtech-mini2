## WebTech Mini Project

This repository contains a minimal full-stack structure for a rides/carpool web app.

### Structure
- `backend/` — PHP API with Supabase config
  - `api/` — Endpoints for auth, rides, carpool, bookings
  - `config/` — Supabase client bootstrap and `.env` sample
- `frontend/` — Static frontend (HTML/CSS/JS)
  - `js/` — API client
  - `css/` — Styles

### Getting Started
1. Copy environment file:
   - From `backend/config/.env.example` to `backend/config/.env`
   - Fill in your Supabase URL and Anon/Public Key.
2. Serve backend:
   - PHP built-in server (example): `php -S localhost:8000 -t backend`
   - Or serve `backend` directory via a local server that supports PHP.
3. Open frontend:
   - Open the HTML files in `frontend/` with Live Server or any static server.
   - Configure `BASE_API_URL` in `frontend/js/api.js` to match your backend URL.

### Environment Variables (backend/config/.env)
- `SUPABASE_URL=`
- `SUPABASE_ANON_KEY=`

### Notes
- Endpoints include basic scaffolding and simple JSON responses. Integrate your logic as needed.
- Avoid committing real secrets; use `.env` locally.


