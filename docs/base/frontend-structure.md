---
name: frontend-structure
description: "core for app-wide services, shared for UI, features for screens; imports flow one way."
---

# Frontend structure

| Folder | Holds | May import |
|---|---|---|
| `src/app/core/` | i18n, theme, version, option services | `shared/` |
| `src/app/shared/` | UI components without business rules | `shared/` |
| `src/app/features/<name>/` | One screen or flow | `core/`, `shared/`, itself |

`castor lint:project` fails when a feature imports another feature.\
Tabs of the app are in `src/app/app.pages.ts`, other routes in `src/app/features.routes.ts`.\
The landing is `/<lang>`, the first tab `/<lang>/dashboard`: give a new screen `canMatch: [signedIn]`.\
The landing's texts are in `public/i18n/landing/`, its Play Store link in `features/landing/downloads.ts`.\
Show an error with `/<lang>/error/<code>`; the API down shows maintenance by itself.\
Files stay under 300 lines: split by block or responsibility.\
A file that cannot be split goes in `.file-size-exceptions`.
