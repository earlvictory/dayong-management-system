-- Death Management System starter schema for Supabase PostgreSQL
create extension if not exists pgcrypto;

create table if not exists public.profiles (
  id uuid primary key references auth.users(id) on delete cascade,
  email text unique not null,
  full_name text,
  role text not null default 'staff' check (role in ('admin','staff')),
  created_at timestamptz not null default now()
);

create table if not exists public.deceased (
  id uuid primary key default gen_random_uuid(),
  first_name text not null,
  middle_name text,
  last_name text not null,
  gender text check (gender in ('Male','Female','Other','Prefer not to say')),
  date_of_birth date,
  date_of_death date,
  place_of_death text,
  cause_of_death text,
  notes text,
  created_by uuid references auth.users(id) on delete set null,
  created_at timestamptz not null default now(),
  updated_at timestamptz not null default now()
);

create index if not exists deceased_name_idx on public.deceased (last_name, first_name);
create index if not exists deceased_date_idx on public.deceased (date_of_death);

-- Enable RLS. The PHP starter accesses tables using the service-role key,
-- which bypasses RLS. Never expose that key to the browser.
alter table public.profiles enable row level security;
alter table public.deceased enable row level security;

-- Optional profile bootstrap trigger: creates a staff profile for new Auth users.
create or replace function public.handle_new_user()
returns trigger language plpgsql security definer set search_path = public
as $$
begin
  insert into public.profiles (id, email, full_name, role)
  values (new.id, new.email, coalesce(new.raw_user_meta_data->>'full_name',''), 'staff')
  on conflict (id) do nothing;
  return new;
end;
$$;

drop trigger if exists on_auth_user_created on auth.users;
create trigger on_auth_user_created
after insert on auth.users
for each row execute procedure public.handle_new_user();

-- To promote your first account to admin, run this after creating the Auth user:
-- update public.profiles set role = 'admin' where email = 'YOUR_ADMIN_EMAIL';
