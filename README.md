# Death Management System (PHP + Supabase)

A starter web application using HTML/CSS/JavaScript, PHP, and Supabase PostgreSQL.
It does not require XAMPP. Use PHP's built-in development server.

## Requirements
- PHP 8.1+ with `curl` enabled
- A Supabase project
- A modern browser

## Setup
1. In Supabase, open **SQL Editor**, paste `database/schema.sql`, and run it.
2. In Supabase, open **Project Settings → API**.
3. Copy the Project URL (for example `https://your-project.supabase.co`) and the `service_role` key.
4. Set `SUPABASE_URL` and `SUPABASE_SERVICE_ROLE_KEY` as environment variables in the PHP server process.
   - Keep the service-role key on the PHP server only. Never put it in JavaScript, HTML, GitHub, or a public repository.
   - PowerShell example:
     ```powershell
     $env:SUPABASE_URL='https://your-project.supabase.co'
     $env:SUPABASE_SERVICE_ROLE_KEY='your-service-role-key'
     php -S localhost:8000
     ```
5. Create an admin user in Supabase **Authentication → Users → Add user**.
6. In `database/schema.sql`, replace the placeholder admin email in the final profile insert with that user's email, then run that insert statement. Alternatively, add the profile row in the `profiles` table using the user's Auth UUID.
7. From this folder, run:
   ```bash
   php -S localhost:8000
   ```
8. Visit `http://localhost:8000`.

## Deploy online with Docker
1. Build and run the image:
   ```powershell
   docker build -t death-management-system .
   docker run --rm -p 8000:80 `
     -e SUPABASE_URL="https://your-project.supabase.co" `
     -e SUPABASE_SERVICE_ROLE_KEY="your-service-role-key" `
     death-management-system
   ```
2. Deploy the image to a container host such as Railway or Render.
3. Set `SUPABASE_URL` and `SUPABASE_SERVICE_ROLE_KEY` as secret environment variables in the hosting dashboard.
4. Use the hosted HTTPS URL. HTTPS is required for production; keep the service-role key private.

## Important security notes
- This starter uses the Supabase service-role key in PHP. It bypasses Row Level Security, so it must remain secret and server-side.
- For production, add HTTPS, proper server hosting, audit logging, backups, stricter role permissions, rate limiting, and a review of applicable privacy/data-protection laws.
- Death and family records are sensitive. Only authorized personnel should access them.
- This is a starter project, not a certified government records system.

## Included features
- PHP session-based sign-in using Supabase Auth
- Dashboard summary
- Create, view, edit, and delete deceased records
- Search deceased records
- SQL schema for profiles and deceased records

## Notes
This package intentionally does not include real credentials. Configure your own Supabase project before use.
