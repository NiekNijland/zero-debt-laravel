#!/usr/bin/env bash

# Turns this template into your project, once. It sets the project name, the ticket prefix, the database image, the base
# branch and the code owner in every file that holds them (the owner replaces the one of every rule of the code-owners file),
# drops the badges of the template from the README, removes the demo module Notes with everything that refers to it so
# the project starts empty, keeps the pipeline of one CI host (--ci, default github: GitHub Actions; gitlab: .gitlab-ci.yml;
# bitbucket: bitbucket-pipelines.yml) and removes the files of the other two with their guards, refreshes the lock file hash,
# and deletes itself with its test.
#
#   bash scripts/init.sh [--dry-run] [--name <kebab-case name>] [--vendor <composer vendor>] [--ticket <PREFIX|NOTICKET>]
#                        [--database-image <postgres:NN>] [--base-branch <branch>] [--owner <@user|@org/team>]
#                        [--ci <github|gitlab|bitbucket>]
#
# A value that is not given as an argument is asked for, with the default in brackets. --dry-run prints every change and
# writes nothing. Every change sets a line by its pattern and not by its old value, so a run that stopped half way is
# run again with the same arguments. INIT_COMPOSER=<binary> names another composer. The files it changes are guarded
# files: commit the result with the line [ratchet: script] instantiate the template in the message, and have the code
# owner review it.

# Single quotes hold literal text on purpose.
# shellcheck disable=SC2016

set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT"

DRY=0
NAME=""
VENDOR=""
TICKET_PREFIX=""
IMAGE=""
BASE=""
OWNER=""
CI_HOST=""

usage() {
    sed -n '3,18p' "${BASH_SOURCE[0]}" | sed 's/^# \{0,1\}//' >&2
    exit 64
}

while [ "$#" -gt 0 ]; do
    case "$1" in
        --dry-run) DRY=1; shift ;;
        --name) [ "$#" -ge 2 ] || usage; NAME="$2"; shift 2 ;;
        --vendor) [ "$#" -ge 2 ] || usage; VENDOR="$2"; shift 2 ;;
        --ticket) [ "$#" -ge 2 ] || usage; TICKET_PREFIX="$2"; shift 2 ;;
        --database-image) [ "$#" -ge 2 ] || usage; IMAGE="$2"; shift 2 ;;
        --base-branch) [ "$#" -ge 2 ] || usage; BASE="$2"; shift 2 ;;
        --owner) [ "$#" -ge 2 ] || usage; OWNER="$2"; shift 2 ;;
        --ci) [ "$#" -ge 2 ] || usage; CI_HOST="$2"; shift 2 ;;
        -h | --help) usage ;;
        *) echo "Init: unknown argument $1" >&2; usage ;;
    esac
done

ask() {
    local variable="$1" prompt="$2" default="$3" required="${4:-}" answer=""
    if [ -n "${!variable}" ]; then
        return 0
    fi
    if [ -t 0 ]; then
        read -r -p "$prompt [$default]: " answer || answer=""
    elif [ -n "$required" ]; then
        echo "Init: $required is required when no one can be asked (stdin is not a terminal)" >&2
        exit 1
    fi
    printf -v "$variable" '%s' "${answer:-$default}"
}

fail() {
    echo "Init: $1" >&2
    exit 1
}

ask NAME "Project name (kebab-case)" "my-project" "--name"
ask TICKET_PREFIX "Ticket prefix of your commit messages (for example PROJ), or NOTICKET" "NOTICKET"
ask IMAGE "Database image of the test and smoke runs, the production major version" "postgres:17"
ask BASE "Base branch that pull requests target" "main"
ask CI_HOST "CI host of the pipeline (github, gitlab or bitbucket)" "github"
ask OWNER "Code owner of the guard files (@user or @org/team, a person or a team, never a bot)" "@OWNER" "--owner"

OWNER_DEFAULT_VENDOR="${OWNER#@}"
OWNER_DEFAULT_VENDOR="$(printf '%s' "${OWNER_DEFAULT_VENDOR%%/*}" | tr '[:upper:]' '[:lower:]')"
ask VENDOR "Composer vendor name" "$OWNER_DEFAULT_VENDOR"

[[ "$NAME" =~ ^[a-z][a-z0-9-]*[a-z0-9]$ ]] || fail "the name \"$NAME\" is not kebab-case (lower-case letters, digits and hyphens, starting with a letter)"
[[ "$VENDOR" =~ ^[a-z0-9][a-z0-9-]*$ ]] || fail "the composer vendor \"$VENDOR\" is not lower-case letters, digits and hyphens"
[[ "$TICKET_PREFIX" =~ ^(NOTICKET|[A-Z][A-Z0-9]+)$ ]] || fail "the ticket prefix \"$TICKET_PREFIX\" is NOTICKET or upper-case letters and digits, such as PROJ"
[[ "$IMAGE" =~ ^postgres:[0-9]+(\.[0-9]+)?$ ]] || fail "the database image \"$IMAGE\" is not postgres:<major>: the starter's drivers, migrations and tests are PostgreSQL"
case "$CI_HOST" in
    github | gitlab | bitbucket) ;;
    *) fail "the CI host \"$CI_HOST\" is not github, gitlab or bitbucket" ;;
esac
[[ "$BASE" =~ ^[A-Za-z0-9][A-Za-z0-9._-]*$ ]] || fail "the base branch \"$BASE\" is not a simple branch name"
[[ "$OWNER" =~ ^@[A-Za-z0-9._-]+(/[A-Za-z0-9._-]+)?$ ]] || fail "the owner \"$OWNER\" is not @user or @org/team"
[ "$OWNER" != "@OWNER" ] || fail "the owner \"$OWNER\" is the placeholder of the template: name a person or a team"
case "$OWNER" in
    *[Bb]ot | *\[bot\]*) fail "the owner \"$OWNER\" looks like a bot: a person or a team owns the guard files" ;;
esac

if [ "$TICKET_PREFIX" = "NOTICKET" ]; then
    TICKET_PATTERN="NOTICKET"
    EXAMPLE="NOTICKET feat: add the export"
    ZERO="NOTICKET"
else
    TICKET_PATTERN="$TICKET_PREFIX-[0-9]+"
    EXAMPLE="$TICKET_PREFIX-123 feat: add the export"
    ZERO="$TICKET_PREFIX-0"
fi

FILES=(composer.json .env.example compose.yaml README.md scripts/kit-config.sh scripts/ci-commit-messages.sh renovate.json)
for file in "${FILES[@]}"; do
    [ -f "$file" ] || fail "$file is missing: this is not the template (run the script from a clean copy of it)"
done
[ -f .github/workflows/kit-checks.yml ] || [ -f .gitlab-ci.yml ] || [ -f bitbucket-pipelines.yml ] || fail "no pipeline file: this is not the template (run the script from a clean copy of it)"
[ -f .github/CODEOWNERS ] || [ -f .gitlab/CODEOWNERS ] || [ -f CODEOWNERS ] || fail "no code-owners file: this is not the template (run the script from a clean copy of it)"
grep -q 'init:start' README.md || fail "README.md has no init block: the template was changed, or init already ran"
COMPOSER_BIN="${INIT_COMPOSER:-composer}"
command -v "$COMPOSER_BIN" > /dev/null 2>&1 || [ "$DRY" -eq 1 ] || fail "$COMPOSER_BIN is not on the PATH: it refreshes the hash of composer.lock (INIT_COMPOSER names another binary)"

changed=0
rewrite() {
    local file="$1" what="$2" tmp
    shift 2
    tmp="$(mktemp)"
    "$@" < "$file" > "$tmp"
    if cmp -s "$file" "$tmp"; then
        rm -f "$tmp"
        echo "  unchanged  $file: $what"
        return 0
    fi
    changed=$((changed + 1))
    if [ "$DRY" -eq 1 ]; then
        rm -f "$tmp"
        echo "  would set  $file: $what"
        return 0
    fi
    cat "$tmp" > "$file"
    rm -f "$tmp"
    echo "  set        $file: $what"
}
edit() {
    rewrite "$1" "$3" sed -E "$2"
}
rewrite_demo() {
    [ -f "$1" ] || return 0
    rewrite "$@"
}
drop() {
    [ -e "$1" ] || return 0
    changed=$((changed + 1))
    if [ "$DRY" -eq 1 ]; then
        echo "  would drop $1"
        return 0
    fi
    rm -rf "$1"
    echo "  dropped    $1"
}
place() {
    [ -f "scripts/init/$1" ] || return 0
    rewrite_demo "$2" "$3" cat "scripts/init/$1"
}
without_demo_smoke_steps() {
    awk '
        /^      - name: Smoke, the (API refuses|seeded user)/ { skip = 1; next }
        skip && (/^      - / || /^  [a-z]/ || /^$/) { skip = 0 }
        !skip { print }
    '
}

github_only() {
    [ "$CI_HOST" = "github" ] || return 0
    "$@"
}
without_demo_pipeline() {
    sed -E '/DemoUserSeeder/d' | awk '
        function indent(line) { match(line, /^ */); return RLENGTH }
        function flush() {
            if (block != "" && block !~ /api\/v1\/notes|notes:issue-token/) { print block }
            block = ""
        }
        block != "" {
            if ($0 !~ /^[[:space:]]*$/ && indent($0) <= level) { flush() } else { block = block "\n" $0; next }
        }
        /^ *- \|$/ { block = $0; level = indent($0); next }
        { print }
        END { flush() }
    '
}
pipeline_for() {
    sed -E "s|^( +- name: )postgres:[0-9.]+\$|\\1$IMAGE|; s|^( +image: )postgres:[0-9.]+\$|\\1$IMAGE|; s|^    main:\$|    $BASE:|" | without_demo_pipeline
}
install_pipeline() {
    local src="$1" dest="$2" tmp
    [ -f "$src" ] || return 0
    changed=$((changed + 1))
    if [ "$DRY" -eq 1 ]; then
        echo "  would set  $dest: the pipeline of $CI_HOST, database $IMAGE, branch $BASE"
        return 0
    fi
    tmp="$(mktemp)"
    pipeline_for < "$src" > "$tmp"
    cat "$tmp" > "$dest"
    rm -f "$tmp"
    echo "  set        $dest: the pipeline of $CI_HOST, database $IMAGE, branch $BASE"
}
relocate() {
    [ -f "$1" ] || return 0
    changed=$((changed + 1))
    if [ "$DRY" -eq 1 ]; then
        echo "  would move $1 to $2"
        return 0
    fi
    mkdir -p "$(dirname "$2")"
    mv "$1" "$2"
    echo "  moved      $1 to $2"
}
GITHUB_ONLY=(
    .github/workflows tests/Unit/GithubWorkflowArchitectureTest.php tests/Unit/WorkflowDriversArchitectureTest.php
    tests/Support/Architecture/GithubChecksRules.php tests/Support/Architecture/GithubJobRules.php tests/Support/Architecture/GithubRunnerRules.php
    tests/Support/Architecture/GithubWorkflowGuard.php tests/Support/Architecture/GithubWorkflowReader.php tests/Support/Architecture/GithubWorkflowRules.php
    tests/Support/Architecture/AuxiliarySecretRule.php tests/Support/Architecture/WorkflowDriversGuard.php
    tests/Support/Ci/CiHostExamples.php tests/Support/Ci/CiHostVariants.php tests/Support/Ci/CiRunnerExamples.php
)
GITLAB_ONLY=(tests/Unit/GitlabPipelineArchitectureTest.php tests/Support/Architecture/GitlabPipelineGuard.php tests/Support/Ci/GitlabPipelineExamples.php tests/Support/Ci/fixtures/gitlab-ci.yml)
BITBUCKET_ONLY=(tests/Unit/BitbucketPipelineArchitectureTest.php tests/Support/Architecture/BitbucketPipelineGuard.php tests/Support/Ci/BitbucketPipelineExamples.php tests/Support/Ci/fixtures/bitbucket-pipelines.yml)
host_files() {
    local path
    case "$CI_HOST" in
        github) for path in "${GITLAB_ONLY[@]}" "${BITBUCKET_ONLY[@]}"; do drop "$path"; done ;;
        gitlab) for path in "${GITHUB_ONLY[@]}" "${BITBUCKET_ONLY[@]}" .github; do drop "$path"; done ;;
        bitbucket) for path in "${GITHUB_ONLY[@]}" "${GITLAB_ONLY[@]}" .github; do drop "$path"; done ;;
    esac
}

echo "Init: $([ "$DRY" -eq 1 ] && echo 'dry run, nothing is written' || echo 'writing')"
echo "Init: the CI host $CI_HOST"
case "$CI_HOST" in
    github) CODEOWNERS_FILE=".github/CODEOWNERS" ;;
    gitlab) CODEOWNERS_FILE=".gitlab/CODEOWNERS" ;;
    bitbucket) CODEOWNERS_FILE="CODEOWNERS" ;;
esac
if [ "$CI_HOST" != "github" ]; then
    case "$CI_HOST" in
        gitlab) PIPELINE=".gitlab-ci.yml"; PR_TEMPLATE=".gitlab/merge_request_templates/Default.md"; SOURCE="ci/gitlab-ci.yml" ;;
        bitbucket) PIPELINE="bitbucket-pipelines.yml"; PR_TEMPLATE=".bitbucket/pull_request_template.md"; SOURCE="ci/bitbucket-pipelines.yml" ;;
    esac
    install_pipeline "$SOURCE" "$PIPELINE"
    relocate .github/CODEOWNERS "$CODEOWNERS_FILE"
    relocate .github/pull_request_template.md "$PR_TEMPLATE"
    place "ci-$CI_HOST.md.stub" docs/ci.md "the CI guide of $CI_HOST"
    place kit-sync-manual.md.stub docs/kit-sync.md "the kit pin is bumped by hand"
    place "ci-contract-$CI_HOST.md.stub" docs/guards/ci-contract.md "the contract guard of $CI_HOST"
    place "renovate-docker.json.stub" renovate.json "the bot pins image digests"
fi
host_files
drop ci
edit composer.json "s|^(    \"name\": \")[^\"]*(\",)\$|\\1$VENDOR/$NAME\\2|; s|^(    \"description\": \")[^\"]*(\",)\$|\\1$NAME: a Laravel API with the zero-debt guards.\\2|" "name $VENDOR/$NAME"
edit .env.example "s|^APP_NAME=.*\$|APP_NAME=$NAME|" "APP_NAME=$NAME"
edit compose.yaml "s|^(    image: )postgres:[0-9.]+\$|\\1$IMAGE|" "service image $IMAGE"
edit README.md "1s|^# .*\$|# $NAME|" "title $NAME"
edit scripts/kit-config.sh "s|^DEFAULT_BASE_BRANCH=\"[^\"]*\"|DEFAULT_BASE_BRANCH=\"$BASE\"|; s|^DATABASE_IMAGE=\"[^\"]*\"|DATABASE_IMAGE=\"$IMAGE\"|" "DEFAULT_BASE_BRANCH=$BASE, DATABASE_IMAGE=$IMAGE"
edit scripts/ci-commit-messages.sh "s|^TICKET='[^']*'|TICKET='$TICKET_PATTERN'|; s|^EXAMPLE='[^']*'|EXAMPLE='$EXAMPLE'|" "TICKET=$TICKET_PATTERN"
CODEOWNERS_DROP=""
[ "$CI_HOST" = "github" ] || CODEOWNERS_DROP="/^\\/\\.github\\//d;"
if [ "$DRY" -eq 1 ]; then CODEOWNERS_EDIT=".github/CODEOWNERS"; else CODEOWNERS_EDIT="$CODEOWNERS_FILE"; fi
edit "$CODEOWNERS_EDIT" "/^\\/ci\\//d; $CODEOWNERS_DROP s|[[:space:]]+@[A-Za-z0-9._/-]+\$| $OWNER|" "owner $OWNER"
edit renovate.json "s|\"commitMessagePrefix\": \"[^\"]*chore\\(deps\\):\"|\"commitMessagePrefix\": \"$ZERO chore(deps):\"|" "commitMessagePrefix $ZERO"
github_only edit .github/workflows/kit-checks.yml "s|^(        image: )postgres:[0-9.]+\$|\\1$IMAGE|; s|^(    branches: \\[)'[^']*'(\\])\$|\\1'$BASE'\\2|" "service image $IMAGE, push branch $BASE"
github_only edit .github/workflows/kit-sync.yml "s/[A-Z][A-Z0-9]*(-0)? chore\\(kit\\):/$ZERO chore(kit):/g" "commit prefix $ZERO"

echo "Init: the demo module Notes"
DEMO_PATHS=(
    app/Modules/Notes app/Http/Controllers/Api/Note app/Http/Requests/Api/Note app/Models/Note.php app/Policies/NotePolicy.php app/Http/Requests/ApiRequest.php
    config/notes.php database/factories/NoteFactory.php database/seeders/DemoUserSeeder.php
    tests/Feature/Modules/Notes tests/Unit/Modules/Notes tests/Feature/Http/Controllers/Api/Note tests/Feature/Http/Requests/Api/Note tests/Feature/Http/Requests/ApiRequestTest.php tests/Unit/ApiRequestArchitectureTest.php
    tests/Feature/Policies/NotePolicyTest.php tests/Feature/Models/NoteTest.php tests/Feature/Http/NotesRoutesTest.php tests/Feature/Providers/NotesConfigTest.php
)
for path in "${DEMO_PATHS[@]}" database/migrations/*_create_notes_table.php; do
    drop "$path"
done
if [ "$DRY" -eq 0 ]; then
    for folder in app tests database config; do
        if [ -d "$folder" ]; then
            find "$folder" -type d -empty -delete
        fi
    done
    for folder in app/Http/Requests app/Policies; do
        mkdir -p "$folder"
        : > "$folder/.gitkeep"
    done
fi
place DatabaseSeeder.php.stub database/seeders/DatabaseSeeder.php "no permission to sync, no demo user"
place DatabaseSeederTest.php.stub tests/Feature/Database/Seeders/DatabaseSeederTest.php "the seeder seeds nothing"
rewrite_demo resources/js/types/generated.ts "no types of the notes module" awk '/^export (type|enum) Note[A-Za-z]* / { skip = 1 } !skip { print } skip && /^[}]/ { skip = 0 }'
rewrite_demo routes/api.php "no route" printf '<?php\n\ndeclare(strict_types=1);\n'
rewrite_demo bootstrap/app.php "no command folder of the module" sed -E '/app\/Modules\/Notes\/Commands/d'
rewrite_demo .github/workflows/kit-checks.yml "the smoke steps of the notes API and the demo seeder" without_demo_smoke_steps
rewrite_demo .github/workflows/kit-checks.yml "no demo seeder in the boot step" sed -E '/DemoUserSeeder/d'
rewrite_demo docs/ci.md "the smoke job checks three things" sed -E 's#^The smoke job migrates and seeds .*$#The smoke job migrates and seeds a PostgreSQL 17 database, starts the built-in PHP server with the production drivers in its environment and checks four things: the application reports the cache, queue, session and database drivers of production; a page answers with its Inertia page object; the rate limit header is present; no path that `php artisan app:smoke-paths` prints answers with a server error. A project with an API route adds a step that signs in with a token and calls it.#'
rewrite_demo docs/decisions/0001-one-backend-pattern.md "no notes module to replace" sed -E 's#a project that adopts the starter replaces the notes module with its own domain and keeps the rules#a project that adopts the starter adds its own domains and keeps the rules#'
rewrite_demo app/AGENTS.md "no controller verb the project does not use, no example file of the notes" sed -E \
    -e '/^\| `(Destroy|Index|Store|Update)` \|/d' \
    -e 's#\. Copy `routes/api\.php`; the routes live#; the routes live#' \
    -e 's# Copy (`[^`]*Note[^`]*`|`routes/api\.php` and `[^`]*Note[^`]*`)\.##'
rewrite_demo AGENTS.md "no note in the glossary, the areas and the examples of the one-pattern table" sed -E \
    -e 's#a JSON API for notes with localized pages#a JSON API with localized pages#' \
    -e 's# The domain is small on purpose; the rules and the guards are the point\. Replace the notes module with the product, keep the rules\.# The domain starts empty: add the product as modules of `app/Modules` and keep the rules.#' \
    -e '/^\| (note|Notes) \|/d' \
    -e 's#a case of `App\\Modules\\Notes\\Enums\\NotePermission`, stored by#a name checked by `can:`, stored by#' \
    -e 's#\| `(app/Modules/Notes/[^`]*|app/Http/(Controllers|Requests)/Api/Note/[^`]*|app/Models/Note\.php|database/migrations/[^`]*_create_notes_table\.php|tests/Feature/Http/Controllers/Api/Note/[^`]*|routes/api\.php)` \|$#| none yet: the first one of the project becomes the example |#'
rewrite_demo README.md "no demo user block" awk '/<!-- notes:start -->/ { skip = 1; next } /<!-- notes:end -->/ { skip = 0; next } !skip { print }'
rewrite_demo README.md "no demo user, no token command, no notes API in the description" sed -E \
    -e 's#a JSON API for notes with localized pages#a JSON API with localized pages#' \
    -e 's#`app/Modules/Notes` \(actions, DTOs, enums, a service\) and `app/Modules/Localization`#`app/Modules/Localization`#' \
    -e 's#single-action controllers under `app/Http/Controllers/Api/Note`, form requests, a policy, middleware#single-action controllers under `app/Http/Controllers`, form requests, middleware#' \
    -e 's#a token is issued with `php artisan notes:issue-token <email>`, and the demo user exists outside production only#the API principal is a Sanctum personal access token#'

if [ "$CI_HOST" = "github" ]; then
    rewrite_demo docs/guards/ci-contract.md "no rule of the guards of the other hosts" sed -E '/^\| (gitlab|bitbucket)-pipeline \|/d'
    rewrite_demo docs/ci.md "no section on the other CI hosts" awk '/^## Other CI hosts$/ { skip = 1; next } /^## / { skip = 0 } !skip { print }'
fi
rewrite_demo README.md "no line for the pipelines of the other hosts" sed -E '/^ci\/ +the same pipeline for GitLab CI and Bitbucket Pipelines$/d'
if [ "$CI_HOST" != "github" ]; then
    rewrite_demo AGENTS.md "the pipeline and code-owner paths of $CI_HOST" sed -E "s#\`\\.github/workflows\`#\`$PIPELINE\`#g; s#\`\\.github/CODEOWNERS\`#\`$CODEOWNERS_FILE\`#g"
    rewrite_demo docs/review-rubric.md "the checklist path of $CI_HOST" sed -E "s#\`\\.github/pull_request_template\\.md\`#\`$PR_TEMPLATE\`#g; s#\`\\.github/workflows\`#\`$PIPELINE\`#g"
    rewrite_demo "$PR_TEMPLATE" "the code-owners path of $CI_HOST" sed -E "s#\`\\.github/CODEOWNERS\`#\`$CODEOWNERS_FILE\`#g; s#the workflows#the pipeline#"
    rewrite_demo README.md "the pipeline row and the layout line of $CI_HOST" awk -v pipeline="$PIPELINE" -v guard="$(printf '%s' "$CI_HOST" | awk '{ print toupper(substr($0, 1, 1)) substr($0, 2) }')PipelineArchitectureTest" '
        /^\| The pipeline \|/ { print "| The pipeline | `" guard "`: a pipeline that narrows a check, skips a run, drops a time limit or an image digest or leaves the production drivers; `CiContractArchitectureTest`: a checks script that weakens a stage, a task runner or a dependency bot that drifts from the contract |"; next }
        /^\.github\/workflows  / { printf "%-56s the pipeline: checks, tests, smoke, scheduled\n", pipeline; next }
        { print }
    '
fi

if [ "$DRY" -eq 1 ]; then
    echo "Init: dry run done, $changed file change(s) planned; it would also remove the init block of README.md, refresh composer.lock, and delete scripts/init.sh, scripts/init and the test of the script."
    exit 0
fi

"$COMPOSER_BIN" update --lock --no-interaction --quiet
"$COMPOSER_BIN" validate --strict --no-interaction > /dev/null
echo "  set        composer.lock: content hash refreshed, composer validate --strict is green"

tmp="$(mktemp)"
awk '/<!-- init:start -->/ { skip = 1; next } /<!-- init:end -->/ { skip = 0; next } !skip { print }' README.md > "$tmp"
cat "$tmp" > README.md
rm -f "$tmp"
awk '/<!-- badges:start -->/ { skip = 1; next } /<!-- badges:end -->/ { skip = 0; next } !skip { print }' README.md > "$tmp"
cat "$tmp" > README.md
rm -f "$tmp"
echo "  set        README.md: init block and badges removed"

LEFT="$(grep -rIn --exclude-dir=vendor --exclude-dir=.git --exclude-dir=node_modules --exclude-dir=.phpunit.cache --exclude-dir=.composer-cache --exclude-dir=.cache -e 'zero-debt/laravel' -e '@OWNER' -e 'NiekNijland/zero-debt-laravel' . | grep -v -e '^\./scripts/init\.sh' -e '^\./tests/Unit/InitScriptTest\.php' -e '^\./docs/' || [ "$?" -eq 1 ])"
if [ -n "$LEFT" ]; then
    printf '%s\n' "$LEFT" >&2
    fail "a placeholder is left in the files above"
fi

DEMO_LEFT="$(grep -rIn --exclude-dir=vendor --exclude-dir=.git --exclude-dir=node_modules --exclude-dir=.phpunit.cache --exclude-dir=.composer-cache --exclude-dir=.cache --exclude-dir=storage -E 'App\\Modules\\Notes|App\\Models\\Note([^A-Za-z]|$)|NotePermission|NoteStatus|notes:issue-token|DemoUserSeeder|api/v1/notes|app/Modules/Notes|NotePolicy|NoteFactory' . | grep -v -e '^\./scripts/init\.sh' -e '^\./scripts/init/' -e '^\./tests/Unit/InitScriptTest\.php' -e '^\./coverage\.xml' || [ "$?" -eq 1 ])"
if [ -n "$DEMO_LEFT" ]; then
    printf '%s\n' "$DEMO_LEFT" >&2
    fail "a reference to the demo module is left in the files above"
fi

rm -f tests/Unit/InitScriptTest.php
rm -rf "$ROOT/scripts/init"
rm -f "$ROOT/scripts/init.sh"
echo "Init: done. Next: copy .env.example to .env, then commit with this line in the message:"
echo "  [ratchet: script] instantiate the template"
echo "The files changed here are guarded: $OWNER reviews that commit. Then run: bash scripts/checks.sh"
