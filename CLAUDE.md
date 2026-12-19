# UI rules

- No bold text. Use normal or medium weight only.
- Icons are Hugeicons (`hgi-stroke hgi-*`, via `<x-icon>`).
- Use the global components (`x-admin-button`, `x-admin-card`, `x-modal`, `x-brand-logo`, `x-icon`) instead of one-off markup.
- Buttons: a button that has text on it gets no icon, logo or arrow. Text only ("Sign in", "Open Website", "Sign up").
  Icon-only buttons (table eye, pencil, delete, close) are allowed and stay icon-only.
  `x-admin-button` ignores its `icon` prop when it has text.
- Do not commit or push unless asked.
