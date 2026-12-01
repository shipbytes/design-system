# Releasing 2.0.0

A checklist for the owner. Nothing here is automated except the docs site
rebuild, which a push to `master` triggers.

## 1. Before merging

- [ ] `next-2.0` is green on a quiet machine:
      `npm run build && npm test` (tokens, script, render, behaviour), with the
      behaviour suite actually run (it skips with a warning without Chromium).
- [ ] `git diff` is empty after `npm run build` (dist/ is committed and current).
- [ ] `npm run build:docs` twice in a row leaves `docs/images/` unchanged.
      `npm run check:docs-stable` is the quick form of the same question (two
      or three minutes): it builds a subset of shots twice into
      `.docs-stable/` and fails on any byte that differs.
- [ ] `CHANGELOG.md`: change `## 2.0.0 — unreleased` to `## 2.0.0 — YYYY-MM-DD`.
- [ ] Skim [docs/components/upgrading.md](docs/components/upgrading.md) once
      more against the "Left for after 2.0" list in the last batch's PR.

## 2. Merge `next-2.0` into `master`

```bash
git checkout master && git pull
git merge --no-ff origin/next-2.0 -m "Release 2.0.0"
npm ci && composer install && npm run build && npm test
git push origin master
```

Or open a PR `next-2.0` → `master` and merge it on GitHub. **The push to
`master` rebuilds shipbytes.dev/docs/design-system** (webhook → deploy, about
two minutes), so merge only when the docs are ready to be public.

## 3. Tag

```bash
git tag -a v2.0.0 -m "2.0.0"
git push origin v2.0.0
```

Then a GitHub release from the tag, its notes the `2.0.0` section of
`CHANGELOG.md`.

## 4. Packagist

Packagist picks the tag up from the GitHub hook within a minute or two.
Check https://packagist.org/packages/shipbytes/blade-ui shows `v2.0.0` and
the description reads "170 accessible components". If it does not, press
Update on the package page.

The npm package `@shipbytes/design-tokens` stays unpublished (its own
`version` in package.json is separate and not part of this release).

## 5. Docs site

The site clones `master` at build. After the deploy, check:

- [ ] https://shipbytes.dev/docs/design-system — the landing page is the new
      getting-started, with "Add the script".
- [ ] The sidebar lists the Guides (Upgrading from 1.x, Translating), every
      family, the AI section and the Blocks. The site build warns about any
      page under `docs/components/` missing from `docs/README.md`.
- [ ] Three component pages with their screenshots (one 1.x, two new), one
      block page with its phone image, and the changelog page (the site reads
      `CHANGELOG.md` when it exists).

## 6. After release

- [ ] In a fresh `laravel new` app: `composer require shipbytes/blade-ui:^2.0`,
      the three CSS lines, `<x-ds::scripts />` above Alpine; render a page with
      a date picker, a select, a modal and a chart; no console errors, light
      and dark.
- [ ] Same app with Livewire 4: a `wire:model` on a select and a date picker
      round-trips.
- [ ] An existing 1.x app: `composer update shipbytes/blade-ui`, read the
      console, follow the upgrading page.
- [ ] Open a 2.1 milestone from the "Left for after 2.0" list.
