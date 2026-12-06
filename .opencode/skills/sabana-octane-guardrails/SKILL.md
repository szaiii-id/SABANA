---
name: sabana-octane-guardrails
description: Use when writing, reviewing, or debugging Laravel code that runs under Octane/FrankenPHP in SABANA (controllers, services, providers, middleware, jobs). Prevents request-state leaks between requests, unbounded memory growth, and stale workers.
---

# SABANA Octane guardrails

The backend container runs:

```
php -d memory_limit=512M artisan octane:start --server=frankenphp \
  --host=0.0.0.0 --port=80 --admin-port=2019 --watch --poll
```

One PHP process serves many requests. Anything stored on `$this`, static properties, or the container survives into the next request. Treat every service as long-lived, not per-request.

## Never persist request state

- Do not store request, user, tenant, or locale data on service properties, singletons, or statics.
  - Bad: `$this->currentUser = auth()->user();` inside a singleton service.
  - Good: pass data as method arguments, read from the injected `Request`, or bind with `app()->scoped()`.
- Do not cache per-user results in properties. Use `Cache` with explicit keys.
- Do not write to `config()` at runtime. It leaks into later requests. Use constructor/config files instead.
- Do not register routes, listeners, macros, or bindings dynamically inside a request path.

## Avoid memory growth

- No unbounded static arrays or maps used as caches.
- Do not accumulate `DB::listen`, `Event::listen`, or Guzzle middleware per request. Register once in a provider and remove it if added dynamically.
- Close streams and file handles; delete temp files in `finally`.
- Use `chunkById()` instead of `get()` for large exports and long loops.

## Worker lifecycle

- With `--watch`, code changes reload automatically.
- Without watch, run `docker compose exec backend php artisan octane:reload` after a deploy.
- In `backend/config/octane.php`, add stateful bindings to `flush` so Octane rebuilds them per request. Add expensive stateless services to `warm`.
- Octane's default `max_requests` is 500. Do not lower it without a measured reason.
- `queue_worker` and `scheduler` are separate containers. Octane flags do not apply there; restart those containers after code changes.

## Quick checklist

- [ ] Any property or static write in a service? Move it to a local variable or method argument.
- [ ] Any runtime `config()` write? Remove it.
- [ ] Any listener or global registration inside a request handler? Move it to a provider.
- [ ] Any long-lived closure capturing `$this` in a loop? Clear the reference.
