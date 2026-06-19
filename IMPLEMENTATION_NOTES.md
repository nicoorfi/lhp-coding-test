# Implementation Notes

These are the working rules for this coding test.

## General Approach

- Keep the implementation focused and minimal.
- Prefer Laravel-friendly solutions.
- Use Eloquent relationships, computed attributes, resources, collections, and thin controllers.
- Use computed attributes on models for display-oriented event data.
- Use collections for transformations and option-building where appropriate.
- Do not pass raw Eloquent models directly to Inertia for event data.
- Use `JsonResource` classes as the boundary between Eloquent and frontend payloads.
- Use `EventResource` for event lists, event detail data, visual pages, and JSON endpoints.
- Commit each chunk of related work separately.
- Do not mention AI tooling in commit messages, branch names, pull request titles, or pull request descriptions.

## Assets

- Use `DESIGN.md` as the visual design reference for frontend work.
- Event imagery is based on the Flickr30k dataset: https://www.kaggle.com/datasets/eeshawn/flickr30k
- Images served by the application must be local files, not external or hotlinked URLs.

## Tests

- Add PHP feature tests for backend functionality.
- Add Playwright tests for the visual pages and attendee flow.
- Add JavaScript tests for frontend helpers when frontend logic is extracted.
- Do not skip tests instead of fixing the underlying issue.
- Do not run tests unless specifically requested.

## Database

- If migrations are added, foreign keys must use `cascadeOnUpdate()`.
- If child records should not outlive parent records, foreign keys must use `cascadeOnDelete()`.

## PHP Style

- Always declare strict types.
- Import classes at the top; do not use full namespaces inline.
- Always specify return types.
- Prefer constructor property promotion.
- Prefer early returns over `else`.
- Prefer `match` over `switch`.
- Prefer arrow functions for simple callbacks.
- Use `rescue()` instead of `try/catch`.
- Prefer inline exception throwing.
- Use `$foo['bar'] ?? null` instead of `isset($foo['bar']) ? $foo['bar'] : null`.
- Use spread operators instead of `array_merge()`.
- Use `(object)` casts instead of `new stdClass()` for JSON serialization.
- Extract complicated code into methods or classes.
- Do not add logging unless explicitly requested.

## Commands

- Run `php artisan ...` directly; do not use Sail.
- Use global Pint with `pint` only when formatting is specifically requested.
- Do not run formatting commands unless specifically requested.
- Do not run build commands such as `npm run build` unless specifically requested.

## Debugging

- Use `dump()` and `dd()` when debugging manually.
- Ask open questions before implementation if requirements are unclear.
