# zero-debt-laravel
<!-- badges:start -->
[![Kit checks](https://github.com/NiekNijland/zero-debt-laravel/actions/workflows/kit-checks.yml/badge.svg?branch=main)](https://github.com/NiekNijland/zero-debt-laravel/actions/workflows/kit-checks.yml)
[![License: MIT](https://img.shields.io/badge/license-MIT-blue.svg)](LICENSE)
<!-- badges:end -->

A Laravel 13 API and page starter, with an Inertia and React frontend, where CI decides how the code is written. One way per task, a guard in CI for every rule, and every debt counter at zero from the first commit. It is the working example of the [zero-debt kit](https://github.com/NiekNijland/zero-debt-kit-laravel).

Laravel lets you do things many ways, and linters check lines, not structure. So a green build still ends up with several ways to authorize a route and a new pattern in every pull request. Here the structure comes first, so your first feature is written inside it:

- Architecture tests pin the one allowed way per task: where a class lives, what it may depend on, how a controller or a test is shaped. Code that does it another way fails the build, and the message says what to do instead.
- Ratchets are counters for suppressions, skipped tests, comments, oversized files and baselines. Each starts at zero and may only stay there. Nothing can be added to make a build green.
- A contract test reads the workflow files and fails a check that skips, a step with no time limit, an unpinned action or a missing code-owner rule.

An agent can open a pull request unattended, and a green build means the change fits the patterns the guards check.

What plain Laravel lets through, and what this starter does about it:

| Plain Laravel | This starter |
| --- | --- |
| A route checks that the user may view invoices, but not whose invoice it is. | Every route carries `can:` and `throttle:`, checked by a guard. |
| A new class lands in whatever folder the author likes. | A class outside the folder table of `app/AGENTS.md` fails the build. |
| Someone adds `@phpstan-ignore` to get green. | `analyser-ignore` is at zero, and a rise fails the build. |
| A test is skipped and stays skipped. | `test-skip` is at zero, and a rise fails the build. |
| A fat controller with validation inline. | A thick controller or inline validation fails the build. |
| A CI step gets `continue-on-error` or an unpinned action. | The contract test over the workflow files fails. |
| A guide names a file that is gone. | The guide guard fails. |

<!-- init:start -->
## Use it as a template

```sh
bash scripts/init.sh --name my-api --owner @your-user --ci github
```

`--ci` picks the CI host of the project: `github` (the default, GitHub Actions), `gitlab` (`.gitlab-ci.yml`) or `bitbucket` (`bitbucket-pipelines.yml`). The script keeps that pipeline with its guard, and removes the files of the other two.

The script asks for what you do not give it: the project name, the Composer vendor, the ticket prefix of your commit messages (`NOTICKET` when you have no ticket system), the database image, the base branch, the code owner and the CI host. It rewrites `composer.json`, `.env.example`, this title, `scripts/kit-config.sh`, `scripts/ci-commit-messages.sh`, `.github/CODEOWNERS`, `renovate.json` and the workflows, removes the demo module Notes with its routes, migration, factory, seeder, command, tests and the lines of the guides and the smoke job that name it (so the project starts with no domain, no route and no permission, and every guard and the coverage floor of 100 hold on that empty tree), refreshes the hash of `composer.lock`, and deletes itself with its test. `--dry-run` prints every change and writes nothing. Commit the result with `[ratchet: script] instantiate the template` in the message: the files it changes are guarded files.
<!-- init:end -->

## Quick start

```sh
cp .env.example .env
docker compose up -d --wait
composer install
npm ci
php artisan key:generate
php artisan migrate --seed
composer test
```

`compose.yaml` starts PostgreSQL 17 with the test credentials of `.env.example` on `127.0.0.1:5432`, the port that `phpunit.xml`, `.env.example` and the CI services use.

<!-- notes:start -->
The seed creates the permissions and a demo user, `demo@example.test`, with a random password that is never printed; there is no login route, so sign in with a token:

```sh
php artisan serve
TOKEN="$(php artisan notes:issue-token demo@example.test)"
curl -H "Authorization: Bearer $TOKEN" -H 'Accept: application/json' http://localhost:8000/api/v1/notes
```
<!-- notes:end -->

Port 5432 taken? Set `DB_PORT=5433` in `.env`: `docker compose` and the application read it. The tests pin their own database settings in `phpunit.xml` and never read `.env`, so run them as `DB_PORT=5433 composer test`.

Requirements: PHP 8.4 or later, Composer, Node (the version in `.node-version`) with npm, Docker (or any PostgreSQL 17 server with the credentials of `compose.yaml`), `pcov` for the coverage floor, `jq`, and `gitleaks` for the secret scan of the checks.

| Command | What it does |
| --- | --- |
| `composer test` | the whole gate: `bash scripts/checks.sh` |
| `composer test:unit` | Pest in parallel with coverage, without the guards of the checks, then the coverage floor |
| `composer test:types` | PHPStan at level 10 on source and tests |
| `composer test:type-coverage` | Pest type coverage at 100 |
| `composer test:lint` | Pint and Rector, check only |
| `composer lint` | Rector and Pint, rewriting the tree |
| `npm run dev`, `npm run build` | Vite for development, and the production build the smoke run needs |
| `npm test` | Vitest with coverage thresholds of 100 |
| `bash scripts/checks.sh --part frontend` | type check, ESLint, Prettier and knip |
| `php artisan typescript:transform` | writes `resources/js/types/generated.ts` from the Data classes and enums |
| `bash scripts/debt-dashboard.sh --final` | every counter against its goal |
| `bash scripts/ci-ratchets.sh --head` | every ratchet row as it stands |

## What is inside

**The application.** `app/Modules/Notes` (actions, DTOs, enums, a service) and `app/Modules/Localization` (locale and pages), with a flat framework layer: single-action controllers under `app/Http/Controllers/Api/Note`, form requests, a policy, middleware and two providers. The JSON API sits under `/api/v1` behind Sanctum tokens, with permissions from spatie/laravel-permission, DTOs from spatie/laravel-data, `can:` and `throttle:<limiter>` on every route, and localized pages at `/{locale}/{slug}`.

**The frontend.** Inertia 3 with React 19 and TypeScript, built by Vite 8. The types come from the backend through spatie/laravel-typescript-transformer (`#[TypeScript]` on a Data class, one generated file that a test keeps current). The checks run `tsc` with every strict flag of the kit, ESLint with named rule groups and `--max-warnings 0`, Prettier and knip, with one generated file excluded from lint and format, and Vitest holds coverage at 100 through thresholds in `vitest.config.ts`. `resources/js/AGENTS.md` has the layers and the one way per task.

**The tools at their strictest.** PHPStan at level 10 with bleeding edge, Larastan, strict rules, disallowed calls, a dead-code detector and 100% type coverage; Rector with 18 sets and no skip; Pint with the 21 strictness rules; `roave/security-advisories`; Pest 5 with a hermetic base set-up, line coverage held at a committed floor and a mutation floor.

**The guards.** Architecture tests in `tests/Unit/*ArchitectureTest.php` with their detectors in `tests/Support/Architecture`, each with failing examples, passing examples and one case over the real tree:

| Kind | What fails |
| --- | --- |
| Layout and class shape | a class outside the folder table of `app/AGENTS.md`, a controller or action that is not `final readonly`, a wrong name |
| Controllers and requests | a thick controller, inline validation, a response that is no DTO |
| Authorization and limits | a route without `can:` or `throttle:`, a role name in a check |
| Models, migrations and data | a model without immutable casts, a foreign key without an index, a missing `down()` |
| Tests | a spelling other than `it()`, a test in the wrong folder, a shared fixture, a double of an own class |
| The pipeline | `GithubWorkflowArchitectureTest`: the kit's GitHub guard, a workflow that narrows a check, skips a run or leaves the runner form; `WorkflowDriversArchitectureTest`: a smoke job off the production drivers, a pull request without the mutation run; `CiContractArchitectureTest`: a checks script that weakens a stage, an analyser config that skips a folder, a Composer script that drifts; `CodeOwnersArchitectureTest`: a guard file with no owner |
| The guides | `DocumentedPathArchitectureTest`: a path in a guide that is gone; `GuideRulesArchitectureTest`: a guide that lost the words of a rule; `OnePatternRubricArchitectureTest`: a row of the one-pattern table missing from the rubric |

**The ratchets, all at zero.** `scripts/ci-ratchets.sh` counts the rows of the kit's start set plus its caps: `analyser-baseline`, `analyser-ignore`, `analyser-level`, `refactor-skip`, `audit-ignore`, `audit-exceptions`, `test-skip`, `test-doubles`, `event-fake-all`, `lint-disable`, `lint-config-off`, `lint-config-ignores`, `lint-baseline`, `type-baseline`, `ts-suppressions`, `frontend-test-skip`, `comments`, `todo`, `ci-skipped-steps`, `strict-types-missing`, `loose-comparisons`, `mutable-dates`, `byte-string-functions`, `queue-bus-fake-all`, `guide-future-tense`, `unused-ignore` and one `cap-<key>` row per key of `scripts/debt-caps.json`. Their counterparts that may only go up are held at their goal: `refactor-sets` at 18, `formatter-rules` at 21, `advisory-block` at 1, `analyser-switches` at 18, `coverage-floor` and `mutation-floor` at their committed numbers. The dashboard (`scripts/debt-dashboard.sh --final`) adds files over 400 lines, open classes, classes with no test of their own, docs past their age limit and the package audit.

**The documents.** `AGENTS.md` (glossary, product areas, which source wins, house rules, the one-pattern table), `app/AGENTS.md`, `tests/AGENTS.md`, `docs/decisions/0001-one-backend-pattern.md`, `docs/review-rubric.md`, `docs/ci.md`, `docs/kit-sync.md` and `docs/guards/ci-contract.md`.

## Layout

```text
app/Modules/<Domain>/{Actions,Data,Enums,Services,...}   domain code, one module per domain
app/Http, app/Models, app/Policies, app/Providers        the flat framework layer
resources/js                                             the Inertia and React frontend, with its own AGENTS.md
tests/Unit, tests/Feature                                tests that mirror the folders they cover
tests/Support/Architecture                               the detector classes of the guards
scripts/                                                 the kit's scripts with this project's config
docs/                                                    decisions, rubric, CI, kit sync
.github/workflows                                        kit-checks, kit-sync, kit-canary
ci/                                                      the same pipeline for GitLab CI and Bitbucket Pipelines
```

## Staying in step with the kit

The scripts under `scripts/` are copies of the kit with this project's config block, ratchet rows and task commands. `.zero-debt-kit-version` holds one line, `<owner>/<repository>@<commit hash>`, the kit commit they derive from. A weekly workflow compares the kit's head with the pin and opens a bump pull request that brings the scripts to the kit's version (the doctor carries the rows, config values and task lines the kit changed and keeps the ones this project added) and moves the pin; a nightly canary runs this project's ratchet self-test, rows and dashboard against the kit's newest scripts and reports the drift. A changed script is a guarded file: the commit carries `[ratchet: script] <reason>` and the code owner reviews it. Details and the manual steps: `docs/kit-sync.md`.

## Limits

- The frontend is one Inertia page with a locale switcher: no forms, no writes from the browser, no HTTP hook, no flash messages, no Livewire. The other rows of the kit's frontend catalog (`catalog/frontend-react.md`) are not in the starter: no `features` layer, no per-layer import rules, no function or component size rules, no local lint plugins beyond the file-name rule.
- No multi-tenancy, no queue jobs, events, mail or notifications, so the register of stored class names has no subject.
- No login route: a token is issued with `php artisan notes:issue-token <email>`, and the demo user exists outside production only.
- `model-strictness-violations` has no list to count in a new project. `ci-duration-minutes` reads `UNKNOWN` online for a repository that is not hosted on GitHub or has no successful push run of `main` yet, and its cap is a decision row (`docs/decisions/0001-one-backend-pattern.md`).
