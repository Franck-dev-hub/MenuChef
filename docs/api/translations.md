---
name: translations
description: Language of the API answers, translation keys and catalogues.
related:
  - quality.md
---

The API answers in the language of the request's `Accept-Language` header: French or English.

- English is the default, also for an unsupported language.
- A regional variant follows its language: `en-US` gets English.
- `Content-Language` gives the chosen language.
- The API stores no language: the client sends the header with each request.
- Generic HTTP errors (401, 403, 404, 500) keep their English text: the client shows its own message for the status code.

## Messages

- A message of the project is a dotted key in British English, such as `recipe.title.not_blank`, never a sentence.
- A standard constraint keeps its default message, which Symfony translates.
- Catalogues sit in `apps/api/translations/`, in ICU format: `validators+intl-icu.<locale>.yaml` for validation messages, `messages+intl-icu.<locale>.yaml` for the others.
- In these catalogues a variable is written `{limit}`, not `{{ limit }}`.
- A key goes in both `fr` and `en`, or `TranslationCatalogueParityTest` fails.
- A key missing from both shows as is, and that test does not see it.
- Check the syntax of the catalogues with `docker compose exec api bin/console lint:translations`.
