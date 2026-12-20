# UI rules

- No bold text. Use normal or medium weight only.
- Icons are Hugeicons (`hgi-stroke hgi-*`, via `<x-icon>`).
- Use the global components (`x-admin-button`, `x-admin-card`, `x-modal`, `x-brand-logo`, `x-icon`) instead of one-off markup.
- Buttons: a button that has text on it gets no icon, logo or arrow. Text only ("Sign in", "Open Website", "Sign up").
  Icon-only buttons (table eye, pencil, delete, close) are allowed and stay icon-only.
  `x-admin-button` ignores its `icon` prop when it has text.
- Do not commit or push unless asked.

# Security rules (every new feature and form)

A feature or form is not done until all of this is true, with a test for each point:

- Server-side allow-list validation on every field. Accept only what that field is meant to hold: use `App\Rules\Plain` (`name`, `title`, `address`, `text`), a regex, `in:`, `digits:`, `mimes:` with a size limit. Client-side checks are only a convenience.
- Output escaping: `{{ }}` in Blade, `esc()` in JS templates. `{!! !!}` only for text that went through `HtmlSanitizer`. No `innerHTML` with user data that is not escaped.
- No raw SQL with user input, no mass assignment of request data (`$request->all()`), no secrets or tokens in code, the database or git: they go in `.env`.
- Auth on every new route (admin: `RequireAdmin`; partner and store: their session), CSRF kept on, per-account throttling on anything that checks a password or a code.
- Uploads: allow-listed image types only (no SVG), size limit, random file names, private disk for ID and personal documents.
- Run the security check (the points above plus `php artisan test`) before calling the work done, and say so in the report.
