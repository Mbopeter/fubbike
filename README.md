# ApexTrail (FunBikes E-Commerce Reconstruction)

Full-stack off-road vehicles, electric rides, gear, and spare-parts e-commerce monorepo.

## Directory Layout

- `frontend/` — Next.js (React, TypeScript, App Router, Tailwind CSS)
- `backend/` — Laravel 12 PHP REST API + MySQL 8 schema, migrations, and seeders
- `documentation/` — Reference analysis, environment setup, and database architecture docs

## Quick Start (Local Development)

### 1. Backend (Laravel API)
```powershell
cd backend
php artisan serve --port=8000
```
Health check: `GET http://127.0.0.1:8000/api/v1/health`

### 2. Frontend (Next.js App)
```powershell
cd frontend
npm.cmd run dev
```
Open: `http://localhost:3000`
