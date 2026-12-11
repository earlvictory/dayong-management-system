alter table public.profiles
  add column if not exists approved boolean not null default true;

grant usage on schema public to service_role;
grant select, update on public.profiles to service_role;
