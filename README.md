# Death Management System (PHP + Supabase)

A starter web application using HTML/CSS/JavaScript, PHP, and Supabase PostgreSQL.
It does not require XAMPP. Use PHP's built-in development server.

## Requirements
- PHP 8.1+ with `curl` enabled
- A Supabase project
- A modern browser

## Setup
1. In Supabase, open **SQL Editor**, paste `database/schema.sql`, and run it.
   If your existing project shows `column profiles.approved does not exist`, run `database/migrations/add_profiles_approved.sql` in the SQL Editor to bring its profile table up to date.
2. In Supabase, open **Project Settings → API**.
3. Copy the Project URL, the publishable (anon) key, and the server-side secret/service-role key from **Project Settings → API**.
4. Set `SUPABASE_URL`, `SUPABASE_ANON_KEY`, and `SUPABASE_SERVICE_ROLE_KEY` as environment variables in the PHP server process.
   - Keep the service-role key on the PHP server only. Never put it in JavaScript, HTML, GitHub, or a public repository.
   - `SUPABASE_SERVICE_ROLE_KEY` must be the server-side secret/service-role key, not the publishable (anon) key. The server-side key bypasses Row Level Security and must remain private.
   - Authentication uses the publishable key when configured, or the service-role key as a server-side fallback for older deployments. Database access uses the service-role key.
   - PowerShell example:
     ```powershell
     $env:SUPABASE_URL='https://your-project.supabase.co'
     $env:SUPABASE_ANON_KEY='your-publishable-key'
     $env:SUPABASE_SERVICE_ROLE_KEY='your-service-role-key'
     php -S localhost:8000
     ```
5. In Supabase **Authentication → Providers**, enable email/password sign-in and configure email confirmation as desired.
6. Create the first admin user in Supabase **Authentication → Users → Add user**.
7. Promote and approve that user by running this in the SQL Editor, replacing the email:
   ```sql
   update public.profiles set role = 'admin', approved = true where email = 'admin@example.com';
   ```
   New sign-up requests create unapproved staff profiles. Admins can approve them at `admin.php`.
8. From this folder, run:
   ```bash
   php -S localhost:8000
   ```
9. Visit `http://localhost:8000`.

## Deploy online with Docker
1. Build and run the image:
   ```powershell
   docker build -t death-management-system .
   docker run --rm -p 8000:80 `
     -e SUPABASE_URL="https://your-project.supabase.co" `
     -e SUPABASE_ANON_KEY="your-publishable-key" `
     -e SUPABASE_SERVICE_ROLE_KEY="your-service-role-key" `
     death-management-system
   ```
2. Deploy the image to a container host such as Railway or Render.
3. Set `SUPABASE_URL`, `SUPABASE_ANON_KEY`, and `SUPABASE_SERVICE_ROLE_KEY` as environment variables in the hosting dashboard.
4. Use the hosted HTTPS URL. HTTPS is required for production; keep the service-role key private.

## Important security notes
- This starter uses the Supabase service-role key in PHP. It bypasses Row Level Security, so it must remain secret and server-side.
- For production, add HTTPS, proper server hosting, audit logging, backups, stricter role permissions, rate limiting, and a review of applicable privacy/data-protection laws.
- Death and family records are sensitive. Only authorized personnel should access them.
- This is a starter project, not a certified government records system.

## Included features
- PHP session-based sign-in using Supabase Auth
- Staff registration requests with administrator approval
- Admin approval page for pending staff accounts
- Dashboard summary
- Create, view, edit, and delete deceased records
- Search deceased records
- SQL schema for profiles and deceased records

## Notes
This package intentionally does not include real credentials. Configure your own Supabase project before use.
