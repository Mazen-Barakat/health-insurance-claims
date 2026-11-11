# Frontend

React 19, TypeScript and Vite, styled with Tailwind CSS. For running the whole app, see the [project README](../README.md).

## Folder structure

```text
src/
├── api/            HTTP layer: the axios client, one file per resource, and query keys
├── components/
│   ├── ui/         Generic building blocks with no business knowledge (Button, Card, Field, Modal, InfoItem…)
│   ├── layout/     The app shell: sidebar, page header, page skeleton
│   ├── dashboard/  Sections of the dashboard
│   ├── members/    Member cards, coverage and benefit views
│   └── claims/     Claim form, table, summary, decision panel, dialogs, timeline
├── hooks/          Data hooks (TanStack Query) and small UI hooks
├── pages/          One file per route. Pages load data and arrange sections; they hold no UI of their own
├── schemas/        Zod validation for forms, mirroring the API's rules (with tests)
├── styles/         Global CSS: Tailwind layers, focus ring, reduced motion
├── types/          TypeScript types for the API contract
└── utils/          Pure helpers: exact money arithmetic, formatting, constants (with tests)
```

## Conventions

- **Where code goes.** If it knows about members or claims, it belongs in `components/members` or `components/claims`. If it could be used in any app, it belongs in `components/ui`. A page file only composes sections.
- **Data.** Components never call `fetch` or axios directly. They use a hook from `hooks/`, which uses a function from `api/`. Cache keys come from `api/queryKeys.ts`.
- **Money.** Amounts stay decimal strings. Compare or subtract them with `utils/money.ts` (whole cents), never with floats.
- **Colours.** Use the semantic scales from `tailwind.config.ts` (`ink`, `brand`, `success`, `warning`, `danger`), never Tailwind's raw palette. Text colour pairs meet WCAG AA contrast.
- **Copy.** Write the way you would explain it to a colleague: short sentences, sentence case, the amount with its currency, and no jargon or dashes.
- **Accessibility.** Every control has a visible label, errors are linked to their field, and status is never shown by colour alone.
- **Documentation.** Every component, hook and helper has a JSDoc comment saying what it is for.

## Scripts

| Command                           | What it does                                                      |
| --------------------------------- | ----------------------------------------------------------------- |
| `npm run dev`                     | Start the dev server on port 5173 (proxies `/api` to the backend) |
| `npm test`                        | Unit tests (Vitest)                                               |
| `npm run typecheck`               | TypeScript checks                                                 |
| `npm run lint`                    | ESLint                                                            |
| `npm run format` / `format:check` | Prettier                                                          |
| `npm run build`                   | Production build                                                  |
