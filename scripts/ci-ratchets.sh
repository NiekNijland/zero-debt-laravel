#!/usr/bin/env bash

# Values that another script, or a name built at run time, reads.
# shellcheck disable=SC2034

# >>> config: the project sets every value in this block; the example values are a PHP backend with a TypeScript frontend
# Comma lists of tracked folders or files. A trailing ? means "may be missing". Empty means "none". Every row reads tracked files only
# (git grep, git ls-files), so the generated, untracked files of a framework (bootstrap/cache, storage) are never counted: a folder
# that also holds generated files stays one entry. debt-dashboard.sh has the same folders in SOURCE_FILES.
SOURCE_PATHS="app,bootstrap,config,database,routes,lang"
TEST_PATHS="tests"
# The test folders whose tests are written in the backend's test framework: the row test-skip counts there.
TEST_SKIP_PATHS="tests"
FRONTEND_PATHS="resources/js,vite.config.ts,vitest.config.ts,vitest.setup.ts"
# Codemods live in tools/codemods and project scripts written in a source language (scripts/<name>.mjs) are named here: no row counts them.
UNCOUNTED_PATHS="public,rector.php,composer-unused.php?,tools/eslint,eslint.config.js,resources/views"
SOURCE_EXTENSIONS="php,js,jsx,mjs,cjs,ts,tsx,mts,cts,vue"
ANALYSER_CONFIGS="phpstan.neon,phpstan-tests.neon"
ANALYSER_BASELINE="phpstan-baseline.neon?"
TYPE_CHECKER_CONFIGS="tsconfig.json"
# One extended regular expression that matches a strictness switch that is on, in the analyser and type-checker configs.
# The row analyser-switches counts the matches and only goes up. No double quote in the value. The last two alternatives are
# the analyser's bleeding-edge include and the include of the date library's extension. Each alternative starts at the line start,
# or after a brace or comma, so a switch that is commented out (# or //) is not counted.
ANALYSER_SWITCHES="(^|[{,])[[:space:]]*[^A-Za-z[:space:]#/]?(checkTooWideReturnTypesInProtectedAndPublicMethods|checkMissingOverrideMethodAttribute|reportAnyTypeWideningInVarTag|checkOctaneCompatibility|noEnvCallsOutsideOfConfig|strict|noUncheckedIndexedAccess|noImplicitOverride|noImplicitReturns|noFallthroughCasesInSwitch|noUnusedLocals|noUnusedParameters|noUncheckedSideEffectImports)[^A-Za-z:[:space:]]?[[:space:]]*:[[:space:]]*true|(^|[{,])[[:space:]]*[^A-Za-z[:space:]#/]?(allowJs|allowUnreachableCode|allowUnusedLabels)[^A-Za-z:[:space:]]?[[:space:]]*:[[:space:]]*false|^[[:space:]]*-[[:space:]]+[^#[:space:]]*/conf/bleedingEdge[.]neon|^[[:space:]]*-[[:space:]]+[^#[:space:]]*/carbon/extension[.]neon"
REFACTOR_CONFIG="rector.php"
# One extended regular expression that matches a set or switch of the refactoring tool that is on, in REFACTOR_CONFIG: the five
# prepared sets, the ten framework sets, the language sets, the framework version read from the manifest, and unused imports
# removed (templates/tool-configs.md). The row refactor-sets counts the matches and only goes up. No double quote, backslash
# or dollar sign in the value: the merge base is read as text. A set after // or # at the line start is not counted.
REFACTOR_SETS="(^[[:space:]]*|,[[:space:]]*|(^[[:space:]]*|[]A-Za-z0-9_)])->withPreparedSets[(][[:space:]]*)(deadCode|codeQuality|codingStyle|typeDeclarations|privatization):[[:space:]]*true|(^[[:space:]]*|[,([][[:space:]]*)LaravelSetList::LARAVEL_(ARRAYACCESS_TO_METHOD_CALL|ARRAY_STR_FUNCTION_TO_STATIC_CALL|CODE_QUALITY|COLLECTION|CONTAINER_STRING_TO_FULLY_QUALIFIED_NAME|ELOQUENT_MAGIC_METHOD_TO_QUERY_BUILDER|FACADE_ALIASES_TO_FULL_NAMES|FACTORIES|IF_HELPERS|LEGACY_FACTORIES_TO_CLASSES)|(^[[:space:]]*|[]A-Za-z0-9_)])->withPhpSets[(][)]|(^[[:space:]]*|[]A-Za-z0-9_)])->withComposerBased[(]laravel:[[:space:]]*true[)]|(^[[:space:]]*|,[[:space:]]*|(^[[:space:]]*|[]A-Za-z0-9_)])->withImportNames[(][[:space:]]*)removeUnusedImports:[[:space:]]*true"
# The formatter's config, and one extended regular expression that matches a rule of the kit's strictness list that is on in it
# (true, or an object of options). The row formatter-rules counts the matches and only goes up: a rule that is switched off
# for its own pull request (templates/tool-configs.md, "Rules that can change behavior") is not counted until it is on.
# No double quote in the value.
FORMATTER_CONFIG="pint.json"
FORMATTER_RULES="[^a-z_](strict_comparison|final_class|final_internal_class|final_public_method_for_abstract_class|protected_to_private|date_time_immutable|declare_strict_types|mb_str_functions|ordered_class_elements|ordered_interfaces|ordered_traits|self_accessor|self_static_accessor|modernize_types_casting|no_superfluous_elseif|no_multiple_statements_per_line|array_push|backtick_to_shell_exec|lowercase_keywords|lowercase_static_reference|visibility_required)[^a-z_:[:space:]]?[[:space:]]*:[[:space:]]*(true|[{])"
AUDIT_MANIFEST="composer.json"
# The time-boxed audit exceptions that audit-gate.sh reads (one entry per line, at most 7 days each).
AUDIT_EXCEPTIONS="scripts/audit-exceptions.json"
LINT_CONFIG="eslint.config.js"
LINT_BASELINE=""
# The folder with the keyed baselines that keyed-baseline.sh writes, one file per check.
KEYED_BASELINES="baselines?"
CI_FILES=".github/workflows?,.gitlab-ci.yml?,bitbucket-pipelines.yml?,scripts"
# The configs the weakening rows read. A file the project keeps elsewhere is named here; a missing file (?) counts 0.
TEST_RUNNER_CONFIG="phpunit.xml?,phpunit.xml.dist?"
FRONTEND_TEST_CONFIG="vitest.config.ts?,vitest.config.mts?,vite.config.ts?"
FORMATTER_IGNORE=".prettierignore?"
UNUSED_CONFIG="knip.json?,knip.jsonc?"
SECRET_SCAN_IGNORE=".gitleaksignore?"
SECRET_SCAN_CONFIG=".gitleaks.toml?"
JS_MANIFEST="package.json?"
# The folders whose guards can hold an exemption list: the guard tests, their detector classes and the linter rules of the project.
GUARD_PATHS="tests/Support?,tests/Guards?,tests/Architecture?,tests/Unit?,tools/eslint?"
# The budgets of bundle-budget.mjs: checked for weakening only (below), so a new page or a lower budget is free.
BUNDLE_BUDGETS="scripts/bundle-budgets.json?"
# The values that other scripts read too (the caps file, the base branch, the remote) are in kit-config.sh, next to this script.
# Any change to these files needs the tag [ratchet: script]: the scripts, the code-owners files, the pipeline, and the configs
# that decide what a check sees, where no row sees every weakening (04-guards.md, point 22).
# The baselines (ANALYSER_BASELINE, LINT_BASELINE, KEYED_BASELINES, SECRET_SCAN_IGNORE), the manifests (AUDIT_MANIFEST,
# JS_MANIFEST) and BUNDLE_BUDGETS are not listed: a change that only shrinks debt or bumps a dependency is free, and only a
# change that can weaken a check needs a tag (tools/README.md, "What a run checks"). ci/CODEOWNERS.example lists both sets.
GUARDED_FILES=".gitattributes,eslint.config.js?,vitest.config.ts?,vite.config.ts?,tsconfig.json?,.node-version?,CODEOWNERS?,.github/CODEOWNERS,docs/CODEOWNERS?,.gitlab/CODEOWNERS?,scripts/kit-config.sh?,scripts/debt-dashboard.sh?,scripts/ci-commit-messages.sh?,scripts/ci-parallel.sh?,scripts/keyed-baseline.sh?,scripts/audit-gate.sh?,scripts/mutation.sh?,scripts/checks.sh?,bitbucket-pipelines.yml?,.github/workflows?,.gitlab-ci.yml?"
# The rows that never go below 0 but still take an override at 0 (a reason that is itself a decision: a justified comment, a pinned
# major, an abandoned package with no replacement, a dated advisory exception whose commit names the advisory, and the first measurement
# of a cap that a host measures, such as cap-ci-duration-minutes, which the project adds here with that row: the commit that raises
# the cap from 0 to the measured value carries [ratchet: cap-<key>] first measurement <n>). A comma list of row names; every other
# max row at 0 takes none.
OVERRIDE_AT_ZERO="comments,cap-dependencies-majors-behind,cap-dependencies-abandoned,audit-exceptions,cap-ci-duration-minutes"
# <<< config

SHARED_CONFIG="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)/kit-config.sh"
[ -r "$SHARED_CONFIG" ] || {
    echo "Ratchets: cannot read $SHARED_CONFIG: kit-config.sh belongs next to this script" >&2
    exit 64
}
# shellcheck source=/dev/null
. "$SHARED_CONFIG"

table() {
    cat <<'TABLE'
analyser-baseline                      max  neon   @ANALYSER_CONFIGS,@ANALYSER_BASELINE  parameters.ignoreErrors?
analyser-ignore                        max  grep   @ANALYSER_CONFIGS,@SOURCE_PATHS,@TEST_PATHS,:(exclude)*.md  @phpstan-ignore|@psalm-suppress|@noRector|@infection-ignore-all|@codeCoverageIgnore|phpcs:(ignore|disable)|^[[:space:]]*excludePaths:|^[[:space:]]*(reportUnmatchedIgnoredErrors|treatPhpDocTypesAsCertain|checkMissingIterableValueType):[[:space:]]*(false|False|FALSE|no|No|NO)([^A-Za-z0-9_]|$)
analyser-level                         max  grep   @ANALYSER_CONFIGS  ^[[:space:]]+level:[[:space:]]+["']?[0-9]["']?[[:space:]]*(#.*)?$
analyser-switches                      min  grep   @ANALYSER_CONFIGS,@TYPE_CHECKER_CONFIGS  @ANALYSER_SWITCHES
refactor-skip                          max  block  @REFACTOR_CONFIG  (?:withSkip|->skip)\(\s*\[(.*?)\]\s*\)|withSkipPath\(([^)]*)\) ::class|["'][^"']+["']
refactor-sets                          min  grep   @REFACTOR_CONFIG  @REFACTOR_SETS
formatter-rules                        min  grep   @FORMATTER_CONFIG  @FORMATTER_RULES
advisory-block                         min  grep   @AUDIT_MANIFEST  "roave/security-advisories"[[:space:]]*:[[:space:]]*"dev-latest"
audit-ignore                           max  json   @AUDIT_MANIFEST  count? config.audit.ignore
audit-exceptions                       max  json   @AUDIT_EXCEPTIONS  count? exceptions
test-skip                              max  grep   @TEST_SKIP_PATHS,:(exclude)*.md  [})]->(skipOn[A-Za-z]+|skipLocally|onlyOn[A-Za-z]+|todo)\(|^[[:space:]]*->(skipOn[A-Za-z]+|skipLocally|onlyOn[A-Za-z]+|todo)\(|([})]|^[[:space:]]*)->skip\([[:space:]]*([)]|["'A-Za-z_\\!]|\$[A-Za-z0-9_>-]*[[:space:]]*,|$)|[}][)]->skip\([[:space:]]*\$[A-Za-z0-9_>-]*[)][[:space:]]*;|(^|[^A-Za-z0-9_>:$\\])todo\(|markTest(Skipped|Incomplete)\(|#\[Requires|@requires[[:space:]]
test-doubles                           max  grep   @TEST_PATHS,:(exclude)*.md  (^|[^A-Za-z0-9_])(Mockery|m)::(mock|spy|namedMock|instanceMock)[[:space:]]*\(|[A-Za-z]::(shouldReceive|shouldHaveReceived|partialMock|spy)\(|(^|[^\\])\$this->(mock|spy|partialMock)\(|test\(\)->(mock|spy|partialMock)\(|(^|[^A-Za-z0-9_>:$\\])\\?(mock|spy)[[:space:]]*\(|(create(Configured|Partial)?(Mock|Stub)[A-Za-z]*|createTestProxy|getMock[A-Za-z]*|prophesize)\(
event-fake-all                         max  grep   @TEST_PATHS,:(exclude)*.md  Event::fake(For)?\([[:space:]]*(\[[[:space:]]*\])?[[:space:]]*(\)|$)
lint-disable                           max  grep   @SOURCE_PATHS,@TEST_PATHS,@FRONTEND_PATHS,:(exclude)*.md  eslint-disable|oxlint-disable|biome-ignore|deno-lint-ignore|istanbul ignore|v8 ignore|c8 ignore|/\*[[:space:]]*eslint[[:space:]]
lint-config-off                        max  grep   @LINT_CONFIG  :[[:space:]]*["'](off|warn)["']|["'][^"']+["'][[:space:]]*:[[:space:]]*\[[[:space:]]*["'](off|warn)["']|["'][^"']+["'][[:space:]]*:[[:space:]]*(\[[[:space:]]*)?[01]([^0-9A-Za-z_.]|$)
lint-config-ignores                    max  block  @LINT_CONFIG  (?:ignores:\s*|globalIgnores\(\s*)\[([^\]]*)\] ["'][^"']+["']
lint-baseline                          max  json   @LINT_BASELINE  value *.*.count
type-baseline                          max  grep   @KEYED_BASELINES  ^.
ts-suppressions                        max  grep   @SOURCE_PATHS,@TEST_PATHS,@FRONTEND_PATHS,:(exclude)*.md  @ts-(expect-error|ignore|nocheck)
frontend-test-skip                     max  grep   @SOURCE_PATHS,@TEST_PATHS,@FRONTEND_PATHS,:(exclude)*.md  (^|[^A-Za-z0-9_$.:>]|[^:]:|[^-]>)(((it|test|describe)(\.(concurrent|sequential|describe|parallel|serial))*\.(skip|todo|only|skipIf|runIf|fails|fixme)[(.])|((x|f)(it|test|describe)[(][[:space:]]*(["'`]|[A-Za-z_$][A-Za-z0-9_.$]*[[:space:]]*,[[:space:]]*(async([[:space:]]+function|[[:space:]]*[(])|function|[(]))))
comments                               max  grep   @SOURCE_PATHS,@TEST_PATHS,@FRONTEND_PATHS,:(exclude)*.md  (^|[][[:space:];{}(),])//|(^[[:space:]]*|[;{}(),][[:space:]]+)#([[:space:]]|$)|(^|[][[:space:];{}(),])/\*([^*]|\*[[:space:]]+[^@[:space:]*/])|(^|[][[:space:];{}(),])/\*[[:space:]]*$|^[[:space:]]*\*[[:space:]]+[^@[:space:]*]|<!--|\{\{--
todo                                   max  grep   @SOURCE_PATHS,@TEST_PATHS,@FRONTEND_PATHS,:(exclude)*.md  (^|[^A-Za-z0-9_])(TODO|FIXME|HACK|XXX)([^A-Za-z0-9_]|$)|@todo
ci-skipped-steps                       max  grep   @CI_FILES  \|\|[[:space:]]*(true|:|exit[[:space:]]+0|command[[:space:]]+true|/(usr/)?bin/true|[({][[:space:]]*(true|:|exit[[:space:]]+0))([^A-Za-z0-9_]|$)|;[[:space:]]*(exit[[:space:]]+0|true)([^A-Za-z0-9_]|$)|set[[:space:]]+\+e([^A-Za-z0-9_]|$)|continue-on-erro[r]:[[:space:]]*[^f"'[:space:]]|allow_failur[e]:[[:space:]]*([^f[:space:]]|$)
coverage-floor                         min  number scripts/coverage-floor.txt  ^threshold: ([0-9]+)$
mutation-floor                         min  number scripts/mutation-floor.txt  ^threshold: ([0-9]+)$
strict-types-missing                   max  without @SOURCE_PATHS,@TEST_PATHS  (^|/)[^/.]+\.php$ ^declare\(strict_types=1\);
loose-comparisons                      max  grep   @SOURCE_PATHS,@TEST_PATHS  (^|[^=!<>])(==|!=|<>)([^=]|$)
mutable-dates                          max  grep   @SOURCE_PATHS,@TEST_PATHS  (^|[^A-Za-z0-9_])(DateTime|Carbon)(::|[[:space:]]*[(;,)])
byte-string-functions                  max  grep   @SOURCE_PATHS,@TEST_PATHS  (^|[^A-Za-z0-9_>:$\\])\\?(strlen|substr|strpos|strrpos|stripos|strripos|strstr|stristr|strrchr|substr_count|str_split|strtolower|strtoupper)[(]
queue-bus-fake-all                     max  grep   @TEST_PATHS,:(exclude)*.md  (Queue|Bus)::fake(For)?\([[:space:]]*(\[[[:space:]]*\])?[[:space:]]*(\)|$)
guide-future-tense                     max  grep   AGENTS.md,README.md,app/AGENTS.md,tests/AGENTS.md,docs  (^|[^A-Za-z])([Ww]ill|[Ff]or now|[Uu]ntil)([^A-Za-z]|$)
unused-ignore                          max  grep   composer-unused.php?  (NamedFilter|PatternFilter)::fromString
cap-autoload-conformance               max  json   @CAPS_FILE  value autoload-conformance
cap-ci-duration-minutes                max  json   @CAPS_FILE  value ci-duration-minutes
cap-source-files-over-limit            max  json   @CAPS_FILE  value source-files-over-limit
cap-frontend-files-over-limit          max  json   @CAPS_FILE  value frontend-files-over-limit
cap-test-files-over-limit              max  json   @CAPS_FILE  value test-files-over-limit
cap-open-classes                       max  json   @CAPS_FILE  value open-classes
cap-classes-no-test-names              max  json   @CAPS_FILE  value classes-no-test-names
cap-classes-without-own-test           max  json   @CAPS_FILE  value classes-without-own-test
cap-support-classes-without-own-test   max  json   @CAPS_FILE  value support-classes-without-own-test
cap-frontend-logic-without-test        max  json   @CAPS_FILE  value frontend-logic-without-test
cap-frontend-components-without-test   max  json   @CAPS_FILE  value frontend-components-without-test
cap-docs-older-than-limit              max  json   @CAPS_FILE  value docs-older-than-limit
cap-dependency-advisories              max  json   @CAPS_FILE  value dependency-advisories
cap-dependencies-abandoned             max  json   @CAPS_FILE  value dependencies-abandoned
cap-dependencies-majors-behind         max  json   @CAPS_FILE  value dependencies-majors-behind
frontend-coverage-thresholds           min  sum    @FRONTEND_TEST_CONFIG  (statements|branches|functions|lines)[[:space:]]*:[[:space:]]*[0-9][0-9_.]*
frontend-test-includes                 min  block  @FRONTEND_TEST_CONFIG  include:\s*\[([^\]]*)\] ["'`][^"'`]+["'`]
frontend-test-excludes                 max  block  @FRONTEND_TEST_CONFIG  exclude:\s*\[([^\]]*)\] ["'`][^"'`]+["'`]|\.\.\.[A-Za-z_.]+
frontend-test-timeouts                 max  sum    @FRONTEND_TEST_CONFIG  (testTimeout|hookTimeout|teardownTimeout|retry)[[:space:]]*:[[:space:]]*[0-9][0-9_]*
test-runner-includes                   min  block  @TEST_RUNNER_CONFIG  (?:<include>|<testsuite\b[^>]*>)(.*?)(?:</include>|</testsuite>) <(?:directory|file)[\s>]
test-runner-excludes                   max  block  @TEST_RUNNER_CONFIG  (<exclude>.*?</exclude>) <(?:directory|file|group|exclude)[\s>]
test-runner-flags                      max  grep   @TEST_RUNNER_CONFIG,@FRONTEND_TEST_CONFIG,@AUDIT_MANIFEST,@JS_MANIFEST,@CI_FILES,:(exclude)*ci-ratchets.sh,:(exclude)*.md,:(exclude)*.stub  --exclude-(group|testsuite|filter)|--passWithNoTests|passWithNoTests[[:space:]]*:[[:space:]]*true
test-strictness                        min  grep   @TEST_RUNNER_CONFIG,@FRONTEND_TEST_CONFIG  (failOn|beStrict)[A-Za-z]+="true"|requireCoverageMetadata="true"|(^|[{,])[[:space:]]*requireAssertions[[:space:]]*:[[:space:]]*true|(^|[{,])[[:space:]]*allowOnly[[:space:]]*:[[:space:]]*false
analyser-paths                         min  neon   @ANALYSER_CONFIGS  parameters.paths?
analyser-exclude-paths                 max  neon   @ANALYSER_CONFIGS  parameters.excludePaths?
analyser-extensions                    min  grep   @ANALYSER_CONFIGS  ^[[:space:]]*-[[:space:]]+[^#[:space:]]*vendor/[^#[:space:]]*[.]neon
analyser-local-includes                max  block  @ANALYSER_CONFIGS  (?:^|\n)includes:[^\S\n]*\n((?:[^\S\n]+[^\n]*\n|#[^\n]*\n|\n)*) -[^\S\n]+(?![^\n]*vendor/)[^\s#]+
type-coverage-minimums                 min  sum    @ANALYSER_CONFIGS,@AUDIT_MANIFEST,@CI_FILES,:(exclude)*ci-ratchets.sh,:(exclude)*.md,:(exclude)*.stub  ^[[:space:]]+(return|param|property|constant|declare):[[:space:]]*[0-9]+|--min=[0-9]+([.][0-9]+)?
tsconfig-include                       min  block  @TYPE_CHECKER_CONFIGS  "include"\s*:\s*\[([^\]]*)\] "[^"]+"
tsconfig-exclude                       max  block  @TYPE_CHECKER_CONFIGS  "exclude"\s*:\s*\[([^\]]*)\] "[^"]+"
tsconfig-flags-off                     max  grep   @TYPE_CHECKER_CONFIGS  (^|[{,])[[:space:]]*"(strict[A-Za-z]*|noImplicit[A-Za-z]+|noUnused[A-Za-z]+|noUnchecked[A-Za-z]+|noFallthroughCasesInSwitch|noPropertyAccessFromIndexSignature|exactOptionalPropertyTypes|forceConsistentCasingInFileNames|useUnknownInCatchVariables|alwaysStrict)"[[:space:]]*:[[:space:]]*false|(^|[{,])[[:space:]]*"(skipLibCheck|skipDefaultLibCheck|allowJs|allowUnreachableCode|allowUnusedLabels|noCheck)"[[:space:]]*:[[:space:]]*true
formatter-excludes                     max  block  @FORMATTER_CONFIG  "(?:exclude|notPath|notName)"\s*:\s*\[([^\]]*)\] "[^"]+"
format-ignores                         max  grep   @FORMATTER_IGNORE  ^[^#[:space:]]
unused-code-ignores                    max  block  @UNUSED_CONFIG  "ignore[A-Za-z]*"\s*:\s*\[([^\]]*)\] "[^"]+"
unused-code-off                        max  grep   @UNUSED_CONFIG  :[[:space:]]*"(off|warn)"|"![^"]+"
tool-inline-ignores                    max  grep   @SOURCE_PATHS,@TEST_PATHS,@FRONTEND_PATHS,:(exclude)*.md  prettier-ignore|@formatter:off|@pint-ignore|knip-ignore|@lintignore
secret-scan-ignores                    max  grep   @SECRET_SCAN_IGNORE  ^[^#[:space:]]
secret-scan-allowlists                 max  grep   @SECRET_SCAN_CONFIG  ^[[:space:]]*\[+([A-Za-z]+[.])?allowlists?\]+|^[[:space:]]*(paths|regexes|commits|stopwords|disabledRules)[[:space:]]*=|^[[:space:]]*useDefault[[:space:]]*=[[:space:]]*false|^[[:space:]]*["']
secret-scan-inline-allow               max  grep   .,:(exclude)*ci-ratchets.sh,:(exclude)*.md  gitleaks:allow
audit-overrides                        max  grep   @CI_FILES,@AUDIT_MANIFEST,@JS_MANIFEST,.npmrc?,:(exclude)*ci-ratchets.sh,:(exclude)*.md,:(exclude)*.stub  --audit-level|--ignore-severity|--abandoned[=[:space:]]+ignore|--no-security-blocking|--no-blocking|COMPOSER_(AUDIT_ABANDONED|NO_AUDIT|NO_SECURITY_BLOCKING|NO_BLOCKING)|AUDIT_LEVEL|npm_config_audit|"abandoned"[[:space:]]*:[[:space:]]*"ignore"|"block-insecure"[[:space:]]*:[[:space:]]*false|^audit-level[[:space:]]*=|^audit[[:space:]]*=[[:space:]]*false
package-overrides                      max  block  @JS_MANIFEST  "(?:overrides|resolutions)"\s*:\s*\{((?:[^{}]|\{[^{}]*\})*)\} "[^"]+"\s*:\s*"
ci-lint-disable                        max  grep   .,:(exclude)*ci-ratchets.sh,:(exclude)*.md  shellcheck[[:space:]]+disable=|^disable=SC[0-9]|zizmor:[[:space:]]*ignore|actionlint[[:space:]].*[[:space:]]-ignore[=[:space:]]|-shellcheck=([[:space:]]|$)
guard-exemptions                       max  block  @GUARD_PATHS  (?:const|let|var)\s+(?:[\w\\|?]+\s+)?\w*(?:EXEMPT|ALLOW|EXCLU|IGNOR|SKIP|WAIVE|GRANDFATHER|[Ee]xempt|[Aa]llow|[Ee]xclu|[Ii]gnor|[Ss]kip)\w*(?:\s*:[^=\n]+)?\s*=\s*(?:new\s+Set(?:<[^>]*>)?\(\s*)?[\[{](.*?)[\]}]\s*\)?\s*(?:as\s+const\s*)?;|->ignoring\(([^;]*?)\)(?=\s*(?:;|->)) '[^']*'|"[^"]*"|::class
TABLE
}

json_jq() {
    cat <<'JQ'
def nodes($keys): reduce $keys[] as $k ([.]; if $k == "*" then map(select(type == "object" or type == "array") | .[]) else map(select(type == "object" and has($k)) | .[$k]) end);
($path | if . == "." then [] else split(".") end) as $keys
| ($op | endswith("?")) as $optional
| ($op | rtrimstr("?")) as $kind
| nodes($keys) as $found
| if $kind == "flat" then ($found[] | paths(type != "object" and type != "array") as $p | getpath($p) as $v | ($p | map(tostring) | join(" > ")) + "\t" + ($v | tojson))
  elif ($found | length) == 0 and ($keys | index("*") | not) and ($optional | not) then "missing key " + $path
  elif $kind == "value" then (if all($found[]; type == "number" and . >= 0 and . == floor and . <= 9007199254740991) then ($found | add // 0 | floor | tostring) else error("not a whole number at " + $path) end)
  elif $kind == "count" then (if all($found[]; type == "object" or type == "array") then ($found | map(length) | add // 0) else error("not a list at " + $path) end)
  elif $kind == "leaves" then ($found | map([.. | select(type != "object" and type != "array")] | length) | add // 0)
  elif $kind == "keys" then ($found | map(select(type == "object") | keys_unsorted[]) | .[])
  else error("unknown json operation " + $op) end
JQ
}

json_node() {
    cat <<'JS'
const [op, path] = process.argv.slice(-2);
const fail = (message) => { process.stderr.write(message + "\n"); process.exit(2); };
let data;
try { data = JSON.parse(require("fs").readFileSync(0, "utf8")); } catch (error) { fail("not JSON: " + error.message); }
const keys = path === "." ? [] : path.split(".");
const optional = op.endsWith("?");
const kind = optional ? op.slice(0, -1) : op;
const isMap = (value) => value !== null && typeof value === "object" && !Array.isArray(value);
const isBranch = (value) => value !== null && typeof value === "object";
let found = [data];
for (const key of keys) {
    found = key === "*"
        ? found.filter(isBranch).flatMap((value) => Object.values(value))
        : found.filter((value) => isMap(value) && Object.prototype.hasOwnProperty.call(value, key)).map((value) => value[key]);
}
const leaves = (value) => (isBranch(value) ? Object.values(value).reduce((sum, child) => sum + leaves(child), 0) : 1);
const sum = (numbers) => numbers.reduce((total, number) => total + number, 0);
const flat = (value, at) => {
    if (isBranch(value)) {
        Object.entries(value).forEach(([key, child]) => flat(child, [...at, key]));
    } else {
        console.log(at.join(" > ") + "\t" + JSON.stringify(value));
    }
};
if (kind === "flat") {
    found.forEach((value) => flat(value, []));
} else if (found.length === 0 && !keys.includes("*") && !optional) {
    console.log("missing key " + path);
} else if (kind === "value") {
    found.every((value) => Number.isInteger(value) && value >= 0 && value <= Number.MAX_SAFE_INTEGER) || fail("not a whole number at " + path);
    console.log(sum(found));
} else if (kind === "count") {
    found.every(isBranch) || fail("not a list at " + path);
    console.log(sum(found.map((value) => Object.keys(value).length)));
} else if (kind === "leaves") {
    console.log(sum(found.map(leaves)));
} else if (kind === "keys") {
    found.filter(isMap).forEach((value) => Object.keys(value).forEach((key) => console.log(key)));
} else {
    fail("unknown json operation " + op);
}
JS
}

json_php() {
    cat <<'PHP'
[$op, $path] = array_slice($argv, -2);
$fail = function (string $message): never {
    fwrite(STDERR, $message . "\n");
    exit(2);
};
try {
    $data = json_decode(stream_get_contents(STDIN), true, 512, JSON_THROW_ON_ERROR);
} catch (Throwable $error) {
    $fail('not JSON: ' . $error->getMessage());
}
$keys = $path === '.' ? [] : explode('.', $path);
$optional = str_ends_with($op, '?');
$kind = rtrim($op, '?');
$isMap = fn (mixed $value): bool => is_array($value) && ($value === [] || ! array_is_list($value));
$found = [$data];
foreach ($keys as $key) {
    $next = [];
    foreach ($found as $value) {
        if ($key === '*' && is_array($value)) {
            array_push($next, ...array_values($value));
        } elseif ($key !== '*' && is_array($value) && ! array_is_list($value) && array_key_exists($key, $value)) {
            $next[] = $value[$key];
        }
    }
    $found = $next;
}
$leaves = function (mixed $value) use (&$leaves): int {
    return is_array($value) ? array_sum(array_map($leaves, $value)) : 1;
};
$flat = function (mixed $value, array $at) use (&$flat): void {
    if (! is_array($value)) {
        echo implode(' > ', $at), "\t", json_encode($value), "\n";

        return;
    }
    foreach ($value as $key => $child) {
        $flat($child, [...$at, $key]);
    }
};
if ($kind === 'flat') {
    foreach ($found as $value) {
        $flat($value, []);
    }
} elseif ($found === [] && ! in_array('*', $keys, true) && ! $optional) {
    echo 'missing key ' . $path, "\n";
} elseif ($kind === 'value') {
    foreach ($found as $value) {
        (is_int($value) || (is_float($value) && $value === floor($value))) && $value >= 0 && $value <= 9007199254740991 || $fail('not a whole number at ' . $path);
    }
    echo (int) array_sum($found), "\n";
} elseif ($kind === 'count') {
    foreach ($found as $value) {
        is_array($value) || $fail('not a list at ' . $path);
    }
    echo array_sum(array_map('count', $found)), "\n";
} elseif ($kind === 'leaves') {
    echo array_sum(array_map($leaves, $found)), "\n";
} elseif ($kind === 'keys') {
    foreach ($found as $value) {
        if ($isMap($value)) {
            echo implode("\n", array_keys($value)), $value === [] ? '' : "\n";
        }
    }
} else {
    $fail('unknown json operation ' . $op);
}
PHP
}

block_node() {
    cat <<'JS'
const spec = process.argv[process.argv.length - 1];
const split = spec.search(/\s/);
const source = require("fs").readFileSync(0, "utf8");
let total = 0;
try {
    for (const block of source.matchAll(new RegExp(spec.slice(0, split), "gs"))) {
        total += [...(block.slice(1).find((group) => group !== undefined) ?? block[0]).matchAll(new RegExp(spec.slice(split).trim(), "g"))].length;
    }
} catch (error) {
    process.stderr.write(error.message + "\n");
    process.exit(2);
}
console.log(total);
JS
}

counter_php() {
    cat <<'PHP'
function leaves(mixed $value): int
{
    if (! is_array($value)) {
        return 1;
    }
    $found = 0;
    array_walk_recursive($value, function () use (&$found): void {
        $found++;
    });

    return $found;
}

function missing(string $what): never
{
    fwrite(STDERR, $what . "\n");
    exit(3);
}

function evaluate(string $expression): mixed
{
    return eval('return ' . $expression . ';');
}

function collect(array $tokens, int $from, string $stop): array
{
    $depth = 0;
    $text = '';
    for ($i = $from; $i < count($tokens); $i++) {
        $token = is_array($tokens[$i]) ? $tokens[$i][1] : $tokens[$i];
        if ($depth === 0 && $token === $stop) {
            return [$text, $i];
        }
        $depth += match ($token) {
            '(', '[', '{', '${', '{$' => 1,
            ')', ']', '}' => -1,
            default => 0,
        };
        $text .= $token;
    }
    missing('unterminated expression');
}

function significant(array $tokens, int $i, int $step): int
{
    do {
        $i += $step;
    } while (isset($tokens[$i]) && is_array($tokens[$i]) && in_array($tokens[$i][0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true));

    return $i;
}

function neon(string $source, string $target): int
{
    $optional = str_ends_with($target, '?');
    $target = rtrim($target, '?');
    $stack = [];
    $total = 0;
    $found = false;
    $entry = null;
    foreach (preg_split('/\R/', $source) as $line) {
        if (preg_match('/^\s*(#.*)?$/', $line)) {
            continue;
        }
        preg_match('/^(\s*)(.*)$/', $line, $parts);
        $indent = strlen($parts[1]);
        $isDash = preg_match('/^-(\s|$)/', $parts[2]) === 1;
        // A list may sit at the indent of its key: a dash does not close the key above it, only the dash before it.
        while ($stack !== [] && (end($stack)['indent'] > $indent || (end($stack)['indent'] === $indent && (! $isDash || end($stack)['key'] === null)))) {
            array_pop($stack);
        }
        if ($entry !== null && count($stack) <= $entry['index']) {
            $entry = null;
        }
        $keys = array_column(array_filter($stack, fn (array $node): bool => $node['key'] !== null), 'key');
        $path = implode('.', $keys);
        $direct = ! in_array(null, array_column($stack, 'key'), true);
        if ($isDash) {
            if ($direct && ($path === $target || str_starts_with($path, $target . '.'))) {
                $total++;
                $found = true;
                $entry = ['indent' => $indent, 'index' => count($stack)];
                if (preg_match('/^-\s+count:\s*(\d+)\s*(#.*)?$/', $parts[2], $first)) {
                    $total += (int) $first[1] - 1;
                    $entry = null;
                }
            }
            $stack[] = ['indent' => $indent, 'key' => null];

            continue;
        }
        if (! preg_match('/^([A-Za-z0-9_.-]+):\s*(.*)$/', $parts[2], $pair)) {
            continue;
        }
        if ($entry !== null && $pair[1] === 'count' && count($stack) === $entry['index'] + 1 && end($stack)['indent'] === $entry['indent'] && preg_match('/^(\d+)\s*(#.*)?$/', $pair[2], $number)) {
            $total += (int) $number[1] - 1;
            $entry = null;
        }
        $full = $path === '' ? $pair[1] : $path . '.' . $pair[1];
        if ($full === $target && $direct) {
            $found = true;
            if (preg_match('/^\[(.*)\]$/', $pair[2], $inline)) {
                $total += count(array_filter(array_map('trim', explode(',', $inline[1])), 'strlen'));
            }
        }
        $stack[] = ['indent' => $indent, 'key' => $pair[1]];
    }
    $found || $optional || missing('missing key ' . $target);

    return $total;
}

[, $kind, $spec] = $argv + [null, '', ''];
$source = stream_get_contents(STDIN);

try {
    $count = match ($kind) {
        'return' => (function () use ($source): int {
            $file = tempnam(sys_get_temp_dir(), 'ratchet');
            file_put_contents($file, $source);
            $value = require $file;
            unlink($file);

            return leaves($value);
        })(),
        'const', 'call' => (function () use ($kind, $spec, $source): int {
            $tokens = token_get_all($source);
            $names = explode(',', $spec);
            $seen = [];
            $total = 0;
            foreach ($tokens as $i => $token) {
                if (! is_array($token) || $token[0] !== T_STRING || ! in_array($token[1], $names, true)) {
                    continue;
                }
                $before = $tokens[significant($tokens, $i, -1)] ?? null;
                $after = significant($tokens, $i, 1);
                $declares = significant($tokens, $i, -1);
                while (isset($tokens[$declares]) && (in_array(is_array($tokens[$declares]) ? $tokens[$declares][1] : $tokens[$declares], ['?', '|', '&', '(', ')'], true)
                    || (is_array($tokens[$declares]) && in_array(token_name($tokens[$declares][0]), ['T_ARRAY', 'T_CALLABLE', 'T_STATIC', 'T_STRING', 'T_NAME_QUALIFIED', 'T_NAME_FULLY_QUALIFIED'], true)))) {
                    $declares = significant($tokens, $declares, -1);
                }
                if ($kind === 'const' && is_array($tokens[$declares] ?? null) && $tokens[$declares][0] === T_CONST && ($tokens[$after] ?? null) === '=') {
                    [$expression] = collect($tokens, $after + 1, ';');
                    $total += leaves(evaluate($expression));
                    $seen[$token[1]] = true;
                }
                if ($kind === 'call' && is_array($before) && in_array($before[0], [T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR, T_DOUBLE_COLON], true) && ($tokens[$after] ?? null) === '(') {
                    [$arguments] = collect($tokens, $after + 1, ')');
                    $total += leaves(evaluate('[' . $arguments . ']'));
                    $seen[$token[1]] = true;
                }
            }
            if ($kind === 'const' ? count($seen) !== count($names) : $seen === []) {
                missing('missing ' . $kind . ' ' . $spec);
            }

            return $total;
        })(),
        'neon' => neon($source, $spec),
        'block' => (function () use ($spec, $source): int {
            [$block, $item] = preg_split('/\s+/', $spec, 2);
            $found = preg_match_all('~' . str_replace('~', '\~', $block) . '~s', $source, $blocks, PREG_SET_ORDER | PREG_UNMATCHED_AS_NULL);
            $found !== false || throw new RuntimeException('bad block regex');
            $texts = array_map(static function (array $match): string {
                foreach (array_slice($match, 1) as $group) {
                    if ($group !== null) {
                        return $group;
                    }
                }

                return (string) $match[0];
            }, $blocks);

            return array_sum(array_map(fn (string $text): int => (int) preg_match_all('~' . str_replace('~', '\~', $item) . '~', $text), $texts));
        })(),
    };
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . "\n");
    exit(2);
}

echo $count;
PHP
}

set -euo pipefail

SEPARATOR=$(printf '\001')

# The merge base's value of a config expression is read as text, the head's by the shell: a backslash, dollar sign or backtick in
# one of the three would make the two sides differ.
check_config_values() {
    local name line
    for name in ANALYSER_SWITCHES REFACTOR_SETS FORMATTER_RULES; do
        line=$(grep "^$name=\"" "${BASH_SOURCE[0]}" | awk 'NR == 1')
        case "$line" in
            *\\* | *'$'* | *'`'*)
                echo "Ratchets: $name in the config block holds a backslash, a dollar sign or a backtick: write [(] and [.] for a literal character (tools/README.md, config block)" >&2
                return 1
                ;;
        esac
    done
}

# git grep reads a file's .gitattributes: with -I a file marked binary (or -diff) is skipped, so one attribute line could hide any
# number of sites, on both sides of the comparison. The greps therefore run with -a (every file is text) and leave out by name the
# kinds of file that really are binary.
BINARY_EXCLUDES=(':(exclude)*.png' ':(exclude)*.jpg' ':(exclude)*.jpeg' ':(exclude)*.gif' ':(exclude)*.webp' ':(exclude)*.ico' ':(exclude)*.bmp' ':(exclude)*.pdf' ':(exclude)*.woff' ':(exclude)*.woff2' ':(exclude)*.ttf' ':(exclude)*.otf' ':(exclude)*.eot' ':(exclude)*.zip' ':(exclude)*.gz' ':(exclude)*.tgz' ':(exclude)*.mp3' ':(exclude)*.mp4' ':(exclude)*.mov' ':(exclude)*.webm')

have() {
    command -v "$1" > /dev/null 2>&1
}

need() {
    echo "$1" >&2
    return 4
}

# lines_of <revision> <path>...: every line of the files under the paths. A path is a file or a folder.
lines_of() {
    local revision="$1"
    shift
    git -c core.quotePath=false grep -a -h -e '' "$revision" -- "$@" "${BINARY_EXCLUDES[@]}" || [ $? -eq 1 ]
}

json_count() {
    local op="${1%% *}" path="${1#* }" tool="${RATCHET_JSON_TOOL:-}" result
    if [ -z "$tool" ]; then
        for tool in jq node php none; do
            ! have "$tool" || break
        done
    fi
    case "$tool" in
        jq) result=$(jq -r --arg op "$op" --arg path "$path" "$(json_jq)") || return 2 ;;
        node) result=$(node -e "$(json_node)" -- "$op" "$path") || return 2 ;;
        php) result=$(php -r "$(json_php)" -- "$op" "$path") || return 2 ;;
        *) need "a json row needs jq, node or php on the runner; none was found" || return 4 ;;
    esac
    case "$result" in
        "missing key "*)
            echo "$result" >&2
            return 3
            ;;
    esac
    printf '%s\n' "$result"
}

count() {
    local revision="$1" method="$2" spec="$3" path status=0 result total=0
    shift 3
    local -a present=() filters=()
    local named=0

    for path in "$@"; do
        [ -n "$path" ] || continue
        if [ "${path#:}" != "$path" ]; then
            filters+=("$path")
            continue
        fi
        named=1
        if [ "${path%\?}" = "." ] || git cat-file -e "$revision:${path%\?}" 2> /dev/null; then
            present+=("${path%\?}")
        elif [ "${path%\?}" = "$path" ]; then
            echo "missing ${path}" >&2
            return 3
        fi
    done

    if [ "$named" -eq 0 ] && [ "${#filters[@]}" -gt 0 ]; then
        echo "a row needs at least one real path; a pathspec (${filters[0]}) only narrows the paths before it" >&2
        return 2
    fi

    if [ "${#present[@]}" -eq 0 ]; then
        echo 0
        return 0
    fi

    case "$method" in
        grep)
            result=$(git -c core.quotePath=false grep -a -h -o -E -e "$spec" "$revision" -- "${present[@]}" "${BINARY_EXCLUDES[@]}" ${filters[@]+"${filters[@]}"}) || status=$?
            [ "$status" -le 1 ] || return 2
            if [ -n "$result" ]; then
                wc -l <<< "$result" | tr -d ' '
            else
                echo 0
            fi
            ;;
        sum)
            result=$(git -c core.quotePath=false grep -a -h -o -E -e "$spec" "$revision" -- "${present[@]}" "${BINARY_EXCLUDES[@]}" ${filters[@]+"${filters[@]}"}) || status=$?
            [ "$status" -le 1 ] || return 2
            # The number a match ends with, in hundredths (99.5 counts 9950): every counter prints a whole number.
            { grep -o -E '[0-9][0-9_]*([.][0-9]+)?$' <<< "$result" || [ $? -eq 1 ]; } | tr -d '_' | awk '{ total += $1 } END { printf "%.0f\n", total * 100 }'
            ;;
        without)
            [ "${spec#* }" != "$spec" ] || {
                echo "a without row needs two expressions: one for the file names, one for the line a file must hold" >&2
                return 2
            }
            result=$(git -c core.quotePath=false grep -a -L -E -e "${spec#* }" "$revision" -- "${present[@]}" "${BINARY_EXCLUDES[@]}" ${filters[@]+"${filters[@]}"}) || status=$?
            [ "$status" -le 1 ] || return 2
            result=$(sed "s${SEPARATOR}^$revision:${SEPARATOR}${SEPARATOR}" <<< "$result" | { grep -E -e "${spec%% *}" || [ $? -eq 1 ]; }) || return 2
            if [ -n "$result" ]; then
                wc -l <<< "$result" | tr -d ' '
            else
                echo 0
            fi
            ;;
        number)
            for path in "${present[@]}"; do
                # 20_000 is 20000: the separators of a number literal go before the expression reads the file.
                result=$(git show "$revision:$path" | sed -E -e ':digits' -e 's/(^|[^A-Za-z0-9_])([0-9]+)_([0-9])/\1\2\3/' -e 't digits' | { grep -o -E -e "$spec" || [ $? -eq 1 ]; } | awk 'NR == 1' | sed -E "s${SEPARATOR}^.*${spec}.*\$${SEPARATOR}\\1${SEPARATOR}") || return 2
                [[ "$result" =~ ^[0-9]+$ ]] || {
                    echo "missing number in $path" >&2
                    return 3
                }
                total=$((total + result))
            done
            echo "$total"
            ;;
        json)
            for path in "${present[@]}"; do
                result=$(git show "$revision:$path" | json_count "$spec") || return $?
                [[ "$result" =~ ^[0-9]+$ ]] || return 2
                total=$((total + result))
            done
            echo "$total"
            ;;
        block)
            if have node; then
                lines_of "$revision" "${present[@]}" | node -e "$(block_node)" -- "$spec"
            elif have php; then
                lines_of "$revision" "${present[@]}" | php -r "$(counter_php)" -- block "$spec"
            else
                need "a block row needs node or php on the runner; neither was found"
            fi
            ;;
        neon | return | const | call)
            have php || need "a $method row needs php on the runner; use grep, number, json or block rows on a runner without it" || return 4
            for path in "${present[@]}"; do
                git show "$revision:$path"
            done | php -r "$(counter_php)" -- "$method" "$spec"
            ;;
        *)
            echo "unknown method $method" >&2
            return 2
            ;;
    esac
}

config_of() {
    awk '/^# >>> config/ { inside = 1; next } /^# <<< config/ { inside = 0 } inside && /^[A-Z_]+="/'
}

setting() {
    local name="$1" config="$2"
    [[ "$name" =~ ^[A-Z_]+$ ]] || return 1
    if [ "$config" = "-" ]; then
        eval "[ -n \"\${$name+set}\" ]" || return 1
        eval "printf '%s' \"\${$name}\""
    else
        grep -q "^$name=\"" <<< "$config" || return 1
        sed -n -E "s/^$name=\"([^\"]*)\".*$/\\1/p" <<< "$config" | awk 'NR == 1'
    fi
}

expand() {
    local paths="$1" config="$2" item value out="" emptied=0 real=0
    local -a items=()
    IFS=, read -ra items <<< "$paths"
    for item in ${items[@]+"${items[@]}"}; do
        if [ "${item#@}" != "$item" ]; then
            value=$(setting "${item#@}" "$config") || {
                echo "unknown config value $item" >&2
                return 2
            }
            item="$value"
            [ -n "$item" ] || emptied=1
        fi
        [ -z "$item" ] || out="${out:+$out,}$item"
        [ -z "$item" ] || [ "${item#:}" != "$item" ] || real=1
    done
    # A row whose only real paths are empty config values counts nothing: its exclude pathspecs go with them.
    [ "$emptied" -eq 0 ] || [ "$real" -eq 1 ] || out=""
    printf '%s' "$out"
}

resolve_spec() {
    local spec="$1" config="$2" value
    if [[ "$spec" =~ ^@[A-Z_]+$ ]]; then
        value=$(setting "${spec#@}" "$config") || {
            echo "unknown config value $spec" >&2
            return 2
        }
        spec="$value"
    fi
    printf '%s' "$spec"
}

# The line that opens a table: "cat <<'TABLE'" here, "read -r -d '' RATCHETS <<'TABLE'" in an older script.
TABLE_START="^[[:space:]]*(cat|read)[[:space:]].*<<-?[[:space:]]*['\"]?TABLE['\"]?([[:space:]]|\$)"

table_of() {
    awk -v start="$TABLE_START" '$0 ~ start { inside = 1; next } /^TABLE$/ { inside = 0 } inside && NF && !/^[[:space:]]*#/'
}

without_table() {
    awk -v start="$TABLE_START" '$0 ~ start { inside = 1; print; next } /^TABLE$/ { inside = 0 } !inside'
}

uncovered() {
    local revision="$1"
    git -c core.quotePath=false ls-tree -r --name-only "$revision" | awk -v extensions="$SOURCE_EXTENSIONS" -v covered="$SOURCE_PATHS,$TEST_PATHS,$FRONTEND_PATHS,$UNCOUNTED_PATHS" '
        BEGIN {
            count = split(extensions, list, ",")
            for (i = 1; i <= count; i++) wanted[list[i]] = 1
            total = split(covered, roots, ",")
            for (i = 1; i <= total; i++) sub(/\?$/, "", roots[i])
        }
        {
            dot = match($0, /\.[^.\/]+$/)
            if (!dot || !(substr($0, dot + 1) in wanted)) next
            for (i = 1; i <= total; i++) {
                if (roots[i] != "" && (roots[i] == "." || $0 == roots[i] || index($0, roots[i] "/") == 1)) next
            }
            print
        }'
}

# The rows that tools/README.md ("Adding a row") adds in a PHP project; --self-test checks their expressions too.
extra_rows() {
    cat <<'EXTRA'
strict-types-missing                   max  without  @SOURCE_PATHS,@TEST_PATHS  (^|/)[^/.]+\.php$ ^declare\(strict_types=1\);
loose-comparisons                      max  grep   @SOURCE_PATHS,@TEST_PATHS  (^|[^=!<>])(==|!=|<>)([^=]|$)
mutable-dates                          max  grep   @SOURCE_PATHS,@TEST_PATHS  (^|[^A-Za-z0-9_])(DateTime|Carbon)(::|[[:space:]]*[(;,)])
byte-string-functions                  max  grep   @SOURCE_PATHS,@TEST_PATHS  (^|[^A-Za-z0-9_>:$\\])\\?(strlen|substr|strpos|strrpos|stripos|strripos|strstr|stristr|strrchr|substr_count|str_split|strtolower|strtoupper)[(]
guide-future-tense                     max  grep   @SOURCE_PATHS  (^|[^A-Za-z])([Ww]ill|[Ff]or now|[Uu]ntil)([^A-Za-z]|$)
queue-bus-fake-all                     max  grep   @TEST_PATHS,:(exclude)*.md  (Queue|Bus)::fake(For)?\([[:space:]]*(\[[[:space:]]*\])?[[:space:]]*(\)|$)
unused-ignore                          max  grep   composer-unused.php?  (NamedFilter|PatternFilter)::fromString
EXTRA
}

# The fixture of --self-test: one line per case, "<row>[@<file name>] <expected count> <text>". The text is one line of the file
# (~NL~ is a line break); the count is what the row must report for that file: 0 for a spelling it must not count. A file name
# may hold octal escapes (\303\234 is a letter outside ASCII); a name that starts with / is a path from the root of the scratch
# repository, counted with the row's own :(exclude) pathspecs, so a case in an excluded folder must count 0. The cases are the spellings of a PHP backend with a TypeScript
# frontend: a project that changes an expression changes its cases here, or passes its own file as the second argument.
selftest_cases() {
    cat <<'CASES'
analyser-level 1     level: 9
analyser-level 1     level: 9 # was 10
analyser-level 1     level: "5"
analyser-level 1     level: 6 # raise gradually
analyser-level 0     level: max
analyser-level 0     level: 10
analyser-level 0     paths:
analyser-ignore 1 /** @psalm-suppress MixedAssignment */
analyser-ignore 1     // @phpstan-ignore-next-line
analyser-ignore 1 // @noRector
analyser-ignore 1 /** @infection-ignore-all */
analyser-ignore 1 // @codeCoverageIgnore
analyser-ignore 1 // phpcs:ignore
analyser-ignore 1     excludePaths:
analyser-ignore 1     reportUnmatchedIgnoredErrors: false
analyser-ignore 1     treatPhpDocTypesAsCertain: false
analyser-ignore 0     reportUnmatchedIgnoredErrors: true
analyser-ignore 0 $x = 1;
analyser-switches 1     checkOctaneCompatibility: true
analyser-switches 1     noEnvCallsOutsideOfConfig : true
analyser-switches 1         "strict": true,
analyser-switches 1         "strict" : true,
analyser-switches 1         "allowJs": false,
analyser-switches 2 {"strict": true, "noUnusedLocals": true}
analyser-switches 1     - %rootDir%/../../../vendor/phpstan/phpstan/conf/bleedingEdge.neon
analyser-switches 1     - vendor/nesbot/carbon/extension.neon
analyser-switches 0         // "strict": true,
analyser-switches 0     # checkOctaneCompatibility: true
analyser-switches 0     # - %rootDir%/../../../vendor/phpstan/phpstan/conf/bleedingEdge.neon
analyser-switches 0         "strict": false,
analyser-switches 0         "allowJs": true,
analyser-switches 0     strict_types: true
refactor-skip 2 ->withSkip([FooRector::class, BarRector::class])
refactor-skip 2 ->withSkip([~NL~    A::class,~NL~    B::class,~NL~])
refactor-skip 1 ->withSkipPath(__DIR__ . '/x')
refactor-skip 0 ->withSkip([])
refactor-sets 2     ->withPreparedSets(deadCode: true, codeQuality: true)
refactor-sets 1     deadCode: true,
refactor-sets 0 $config->withPreparedSets(earlyReturn: true)
refactor-sets 1     ->withPhpSets()
refactor-sets 1     ->withComposerBased(laravel: true)
refactor-sets 1     ->withImportNames(removeUnusedImports: true)
refactor-sets 1         LaravelSetList::LARAVEL_CODE_QUALITY,
refactor-sets 2     ->withSets([LaravelSetList::LARAVEL_FACTORIES, LaravelSetList::LARAVEL_IF_HELPERS])
refactor-sets 0     // codeQuality: true,
refactor-sets 0     // ->withPreparedSets(codeQuality: true)
refactor-sets 0         // LaravelSetList::LARAVEL_COLLECTION,
refactor-sets 0     deadCode: false,
formatter-rules 1         "strict_comparison": true,
formatter-rules 1         "strict_comparison" : true,
formatter-rules 1         "final_class": {"x": 1},
formatter-rules 0         "strict_comparison": false,
formatter-rules 0         "not_strict_comparison": true,
advisory-block 1     "roave/security-advisories": "dev-latest"
advisory-block 0     "roave/security-advisories": "^1.0"
test-skip 1 it('x')->todo();
test-skip 1 it('x')->skip();
test-skip 1 it('x', fn () => expect(1)->toBe(1))->skip();
test-skip 1 })->with([1,2])->skip('x');
test-skip 1 })->group('a')->skip();
test-skip 1 todo('write me');
test-skip 1     ->skip('later');
test-skip 1     $this->markTestSkipped('x');
test-skip 1     $this->markTestIncomplete();
test-skip 1 #[RequiresPhp('8.4')]
test-skip 1  * @requires PHP 8.4
test-skip 0     ->only();
test-skip 0 #[Group('x')]
test-skip 0 $query->skip(3);
test-skip 0 Foo\todo('x');
test-skip 0 $this->todo('x');
test-skip@a.bin.txt 1 it('x')->skip();
test-skip@a.nodiff.txt 1 it('x')->skip();
test-doubles 1 $m = Mockery::mock(Foo::class);
test-doubles 1 $m = \Mockery::mock(Foo::class);
test-doubles 1 $m = m::mock(Foo::class);
test-doubles 1 $this->mock(Foo::class);
test-doubles 1 $this->partialMock(Foo::class);
test-doubles 1 test()->mock(Foo::class);
test-doubles 1 $m = mock(Foo::class);
test-doubles 1 $m = spy(Foo::class);
test-doubles 1 $m = \mock(Foo::class);
test-doubles 1 $m = Mockery::mock (Foo::class);
test-doubles 1 $m = Mockery::instanceMock(Foo::class);
test-doubles 1 Cache::shouldReceive('get');
test-doubles 1 Log::shouldReceive('info');
test-doubles 1 $this->createMock(Foo::class);
test-doubles 1 $this->getMockBuilder(Foo::class);
test-doubles 1 $x = $this->prophesize(Foo::class);
test-doubles 1 $this->createTestProxy(Foo::class);
test-doubles 0 $mock->shouldReceive('x');
test-doubles 0 $thing->mock(1);
test-doubles 0 Foo\mock(1);
test-doubles 0 $x = mocker(1);
event-fake-all 1 Event::fake();
event-fake-all 1 Event::fake( );
event-fake-all 1 Event::fake([]);
event-fake-all 1 Event::fake(
event-fake-all 0 Event::fake([Foo::class]);
event-fake-all 0 Event::fake(Foo::class);
lint-disable 1 // eslint-disable-next-line no-console
lint-disable 1 /* eslint-disable */
lint-disable 1 // biome-ignore lint/suspicious/noExplicitAny: x
lint-disable 1 // oxlint-disable-next-line
lint-disable 1 // deno-lint-ignore no-explicit-any
lint-disable 1 /* istanbul ignore next */
lint-disable 1 /* v8 ignore next */
lint-disable 1 /* eslint no-console: off */
lint-disable 0 const eslintConfig = 1;
lint-config-off 1     "no-console": "off",
lint-config-off 1     rules: { x: 'warn' },
lint-config-off 1     'no-console': ['warn', { allow: ['error'] }],
lint-config-off 1     "no-console": ["off"],
lint-config-off 0     'no-console': ['error', { allow: ['warn', 'error'] }],
lint-config-off 0     'no-console': ['error', { allow: ['error', 'warn'] }],
lint-config-off 0     "no-console": "error",
lint-config-ignores 2 ignores: ['dist', 'build/**'],
lint-config-ignores 1 globalIgnores(['a'])
lint-config-ignores 0 ignores: [],
lint-baseline 3 {"a.ts": {"rule": {"count": 3}}}
type-baseline 1 one finding per line
ts-suppressions 1 // @ts-expect-error
ts-suppressions 1 // @ts-ignore
ts-suppressions 1 /* @ts-nocheck */
ts-suppressions 0 // ts-ignore
frontend-test-skip 1 test.describe.skip('x', () => {
frontend-test-skip 1 test.describe.only('x', () => {
frontend-test-skip 1 test.fixme('x', () => {
frontend-test-skip 1 it.skip.each([1])('x', () => {
frontend-test-skip 1 describe.skip.each([1])('x', () => {
frontend-test-skip 1 it.concurrent.skip('x', () => {
frontend-test-skip 1 fit('x', () => {
frontend-test-skip 1 fdescribe('x', () => {
frontend-test-skip 1 test.describe.fixme('x', () => {
frontend-test-skip 1 it.skip('x', () => {
frontend-test-skip 1 xit('x', () => {
frontend-test-skip 1 xdescribe('x', () => {
frontend-test-skip 1 describe.todo('x');
frontend-test-skip 0 test.describe.configure({ mode: 'serial' });
frontend-test-skip 0 vi.skip();
frontend-test-skip 0 this.skip();
frontend-test-skip 0 it('x', () => {
frontend-test-skip 0 const gain = benefit(1);
frontend-test-skip 0 self::fit($panel);
frontend-test-skip 0 Fit::fit(1);
frontend-test-skip 0 $this->fit(1);
frontend-test-skip 1 const f = () =>fit('x', () => {
frontend-test-skip 1 const c = a ? b : fit('x', () => {
frontend-test-skip 1 export const t = {fit:fit('x', () => {
comments 1 // note
comments 1 $a = 1; // note
comments 1 # note
comments 1 $a = 1; # note
comments 1 /* note */
comments 1 /*
comments 1 $a = [/* c */];
comments 1 $x = [1]// c
comments 1 /** Summary here
comments 1  * Prose line
comments 1  *  Indented prose
comments 1  * /path/to/x
comments 1 <!-- note -->
comments 1 {{-- note --}}
comments 1 <div>{/* note */}</div>
comments 0 $u = 'https://example.test';
comments 0 #[Attribute]
comments 0 #!/bin/bash
comments 0  * @param int $x
comments 0  */
comments 0 /**
comments 0 <a href="#top">top</a>
comments 0 $a = 1;
todo 1 // TODO later
todo 1 // FIXME later
todo 1 # HACK
todo 1 /** @todo later */
todo 1 XXX remove
todo 0 // todos
todo 0 $todoList = 1;
todo 0 // todo lower case
ci-skipped-steps 1 run: npm test ~OR~ true
ci-skipped-steps 1 run: npm test ~OR~ :
ci-skipped-steps 1 npm test ~OR~ exit 0
ci-skipped-steps 1 npm test ~OR~ /bin/true
ci-skipped-steps 1 npm test ~OR~ (exit 0)
ci-skipped-steps 1 npm test ~OR~ { :; }
ci-skipped-steps 1 npm test~SC~ exit 0
ci-skipped-steps 1     continue-on-erro~R~: true
ci-skipped-steps 1     allow_failur~E~: true
ci-skipped-steps 0     continue-on-error: false
ci-skipped-steps 0     allow_failure: false
ci-skipped-steps 0     continue-on-error: "false"
ci-skipped-steps 0 npm test ~OR~ echo ignored
ci-skipped-steps 0 npm test ~OR~ exit 1
ci-skipped-steps 0 npm test ~OR~ true_value
audit-ignore 2 {"config": {"audit": {"ignore": ["A", "B"]}}}
audit-ignore 0 {"config": {}}
audit-exceptions 2 {"exceptions": [{"id": "a"}, {"id": "b"}]}
cap-open-classes 3 {"open-classes": 3}
analyser-baseline 2 parameters:~NL~    ignoreErrors:~NL~        - '#a#'~NL~        - '#b#'
analyser-baseline 2 parameters:~NL~    ignoreErrors:~NL~    - '#a#'~NL~    - '#b#'
analyser-baseline 3 parameters:~NL~    ignoreErrors:~NL~        -~NL~            message: '#a#'~NL~            count: 3 # why~NL~            path: x.php
analyser-baseline 5 parameters:~NL~    ignoreErrors:~NL~        - count: 5~NL~          message: '#a#'
analyser-baseline 0 parameters:~NL~    level: 9
strict-types-missing@x.php 1 <?php~NL~final class A {}
strict-types-missing@x.php 0 <?php~NL~declare(strict_types=1);~NL~final class A {}
strict-types-missing@page.blade.php 0 <div></div>
strict-types-missing@\303\234ni.php 1 <?php
loose-comparisons 1 if ($a == $b) {
loose-comparisons 1 $x = $a != $b;
loose-comparisons 1 $x = $a <> $b;
loose-comparisons 0 $x = $a === $b;
loose-comparisons 0 $x = $a !== $b;
loose-comparisons 0 $x = $a <= $b;
loose-comparisons 0 $x = $a <=> $b;
loose-comparisons 0 $f = fn () => 1;
mutable-dates 1 $d = new DateTime();
mutable-dates 1 $d = new DateTime;
mutable-dates 1 $d = new Carbon;
mutable-dates 1 $d = new DateTime ();
mutable-dates 1 $d = Carbon::now();
mutable-dates 0 $d = DateTimeImmutable::now();
mutable-dates 0 $d = CarbonImmutable::now();
mutable-dates 0 function f(CarbonInterface $d) {}
byte-string-functions 1 $n = strlen($s);
byte-string-functions 1 $n = \strlen($s);
byte-string-functions 1 $n = \substr_count($a, $b);
byte-string-functions 0 $n = $x->strlen(1);
byte-string-functions 0 $n = Foo::strlen(1);
byte-string-functions 0 $n = Foo\strlen(1);
byte-string-functions 0 $n = mb_strlen($s);
byte-string-functions 0 $n = mb_strlen($s, '8bit');
guide-future-tense 1 This will change.
guide-future-tense 1 Until then.
guide-future-tense 0 A willing reader.
guide-future-tense 1 For now this holds.
guide-future-tense 1 We wait until
analyser-switches 1     checkTooWideReturnTypesInProtectedAndPublicMethods: true
analyser-switches 1     checkMissingOverrideMethodAttribute: true
analyser-switches 1     reportAnyTypeWideningInVarTag: true
analyser-switches 1         "noUncheckedIndexedAccess": true,
analyser-switches 1         "noImplicitOverride": true,
analyser-switches 1         "noImplicitReturns": true,
analyser-switches 1         "noFallthroughCasesInSwitch": true,
analyser-switches 1         "noUnusedParameters": true,
analyser-switches 1         "noUncheckedSideEffectImports": true,
analyser-switches 1         "allowUnreachableCode": false,
analyser-switches 1         "allowUnusedLabels": false,
analyser-switches 2 {"allowJs": false, "allowUnusedLabels": false}
analyser-switches 0         "noImplicitReturn": true,
analyser-ignore 1     checkMissingIterableValueType: false
analyser-ignore 1     reportUnmatchedIgnoredErrors: False
analyser-ignore 1     reportUnmatchedIgnoredErrors: no
analyser-ignore 1 /* phpcs:disable */
analyser-ignore 0     reportUnmatchedIgnoredErrors: nope_not_a_switch_value
refactor-sets 3     ->withPreparedSets(codingStyle: true, typeDeclarations: true, privatization: true)
refactor-sets 7     ->withSets([LaravelSetList::LARAVEL_ARRAYACCESS_TO_METHOD_CALL, LaravelSetList::LARAVEL_ARRAY_STR_FUNCTION_TO_STATIC_CALL, LaravelSetList::LARAVEL_COLLECTION, LaravelSetList::LARAVEL_CONTAINER_STRING_TO_FULLY_QUALIFIED_NAME, LaravelSetList::LARAVEL_ELOQUENT_MAGIC_METHOD_TO_QUERY_BUILDER, LaravelSetList::LARAVEL_FACADE_ALIASES_TO_FULL_NAMES, LaravelSetList::LARAVEL_LEGACY_FACTORIES_TO_CLASSES])
refactor-sets 1 $config->withPhpSets()
refactor-sets 1 $config->withComposerBased(laravel: true)
refactor-sets 1 $config->withImportNames(removeUnusedImports: true)
refactor-sets 1 RectorConfig::configure()->withPreparedSets(deadCode: true)
refactor-sets 1 LaravelSetList::LARAVEL_COLLECTION,
refactor-sets 1 $x, LaravelSetList::LARAVEL_COLLECTION
refactor-sets 1     ->withPreparedSets(typeDeclarations: true, deadCode: false)
refactor-sets 1 $config->withPreparedSets(deadCode: true, deadCode: false)
formatter-rules 1         "final_internal_class": true,
formatter-rules 1         "final_public_method_for_abstract_class": true,
formatter-rules 1         "protected_to_private": true,
formatter-rules 1         "date_time_immutable": true,
formatter-rules 1         "declare_strict_types": true,
formatter-rules 1         "mb_str_functions": true,
formatter-rules 1         "ordered_class_elements": true,
formatter-rules 1         "ordered_interfaces": true,
formatter-rules 1         "ordered_traits": true,
formatter-rules 1         "self_accessor": true,
formatter-rules 1         "self_static_accessor": true,
formatter-rules 1         "modernize_types_casting": true,
formatter-rules 1         "no_superfluous_elseif": true,
formatter-rules 1         "no_multiple_statements_per_line": true,
formatter-rules 1         "array_push": true,
formatter-rules 1         "backtick_to_shell_exec": true,
formatter-rules 1         "lowercase_keywords": true,
formatter-rules 1         "lowercase_static_reference": true,
formatter-rules 1         "visibility_required": true,
test-skip 1 })->todo();
test-skip 1     todo('write me');
test-doubles 1 Mockery::mock(Foo::class);
test-doubles 1 $m = Mockery::spy(Foo::class);
test-doubles 1 $m = Mockery::namedMock('X', Foo::class);
test-doubles 1 Cache::shouldHaveReceived('get');
test-doubles 1 Foo::partialMock(Bar::class);
test-doubles 1 Foo::spy(Bar::class);
test-doubles 1     $this->mock(Foo::class);
test-doubles 1 $this->spy(Foo::class);
test-doubles 1 test()->spy(Foo::class);
test-doubles 1 test()->partialMock(Foo::class);
test-doubles 1 mock(Foo::class);
test-doubles 1 spy(Foo::class);
test-doubles 1 $this->createConfiguredMock(Foo::class, []);
test-doubles 1 $this->createPartialMock(Foo::class, []);
test-doubles 1 $this->createStub(Foo::class);
lint-disable 1 /* c8 ignore next */
lint-config-off 1     "no-console": 0,
lint-config-off 1     "no-console": 1,
lint-config-off 1     "no-console": [0, {}],
lint-config-off 1     'no-console': [1],
lint-config-off 0     "no-console": 2,
lint-config-off 0     "max-len": [2, 100],
frontend-test-skip 1     it.skip('x', () => {
frontend-test-skip 1 test.skip('x', () => {
frontend-test-skip 1 test.describe.sequential.skip('x', () => {
frontend-test-skip 1 it.skipIf(isCi)('x', () => {
frontend-test-skip 1 it.runIf(isCi)('x', () => {
frontend-test-skip 1 it.fails('x', () => {
frontend-test-skip 1 test.describe.parallel.skip('x', () => {
frontend-test-skip 1 test.describe.serial.only('x', () => {
frontend-test-skip 1     xit('x', () => {
comments 1 $a = 1; /* note */
comments 1 $a = [1, /*
comments 1 call(/*
ci-skipped-steps 1 npm test ~OR~ true;
ci-skipped-steps 1 npm test ~OR~ { true; }
ci-skipped-steps 1 npm test ~OR~ exit 0;
ci-skipped-steps 1 npm test~SC~ exit 0;
ci-skipped-steps 1 npm test ~OR~ command true
ci-skipped-steps 1 npm test~SC~ true
ci-skipped-steps 1 set ~PL~e
ci-skipped-steps 0 set -e
ci-skipped-steps 0 [ -n "$x" ] ~OR~ return 0
ci-skipped-steps 0 npm test~SC~ true_value
loose-comparisons 1 == $b;
loose-comparisons 1     && $a ==
mutable-dates 1 DateTime::createFromFormat('Y', $y);
queue-bus-fake-all 1 Queue::fake();
queue-bus-fake-all 1 Bus::fake([]);
queue-bus-fake-all 1 Queue::fakeFor(
queue-bus-fake-all 1 Queue::fake(
queue-bus-fake-all 1 Bus::fake( );
queue-bus-fake-all 0 Queue::fake([Foo::class]);
queue-bus-fake-all 0 Bus::fake([Foo::class]);
queue-bus-fake-all 0 Event::fake();
unused-ignore@composer-unused.php 1 ->addNamedFilter(NamedFilter::fromString('foo/bar'))
unused-ignore@composer-unused.php 1 ->addPatternFilter(PatternFilter::fromString('/^foo\//'))
unused-ignore@composer-unused.php 0 ->setAdditionalFilesFor('foo/bar', [])
byte-string-functions 1 $n = substr($s, 1);
byte-string-functions 1 $n = strpos($s, 1);
byte-string-functions 1 $n = strrpos($s, 1);
byte-string-functions 1 $n = stripos($s, 1);
byte-string-functions 1 $n = strripos($s, 1);
byte-string-functions 1 $n = strstr($s, 1);
byte-string-functions 1 $n = stristr($s, 1);
byte-string-functions 1 $n = strrchr($s, 1);
byte-string-functions 1 $n = str_split($s, 1);
byte-string-functions 1 $n = strtolower($s, 1);
byte-string-functions 1 $n = strtoupper($s, 1);
byte-string-functions 1 strlen($s);
analyser-ignore 1     reportUnmatchedIgnoredErrors: FALSE
analyser-ignore 1     reportUnmatchedIgnoredErrors: No
analyser-ignore 1     reportUnmatchedIgnoredErrors: NO
analyser-ignore 1     reportUnmatchedIgnoredErrors: false # a note
refactor-sets 1     removeUnusedImports: true,
refactor-sets 1     ->withImportNames(importNames: true, removeUnusedImports: true)
test-skip 1     ->todo();
lint-config-off 1     "no-console": 0
frontend-test-skip 1 xtest('x', () => {
comments 1 $a = 1; #
ci-skipped-steps 1 npm test~SC~ true;
ci-skipped-steps 1 set ~PL~e;
ci-skipped-steps 1 npm test ~OR~ :;
ci-skipped-steps 1 npm test ~OR~ /bin/true;
ci-skipped-steps 1 npm test ~OR~ ( exit 0 )
ci-skipped-steps 1     allow_failur~E~:
test-skip 1 })->skipOnCi();
test-skip 1     ->skipOnWindows();
test-skip 1 })->skipLocally();
test-skip 1     ->skipLocally('slow');
test-skip 1 })->onlyOnLinux();
test-skip 1     ->onlyOnMac();
test-skip 1 })->skip();
test-skip 1     ->skip();
test-skip 1 })->skip($isWindows, 'no posix');
test-skip 1 })->skip($condition);
test-skip 1     })->skip($this->isWindows);
test-skip 0 })->skip($offset)->take(5)->get();
test-skip 0 $rows = $query->where(fn ($q) => $q->whereNull('a'))->skip($offset);
test-skip 1 })->skip(
test-skip 1 })->skip(fn () => true);
test-skip 1 })->skip(! extension_loaded('gd'), 'no gd');
test-skip 1 })->skip("later");
test-skip 0 $rows = User::query()->skip(10)->take(5)->get();
test-skip 0         ->skip($this->offset)
test-skip 0         ->skip($page * $perPage)
test-skip 0 $items = collect($rows)->skipWhile(fn ($row) => $row === null);
test-skip 0 $items = collect($rows)->skipUntil(1);
frontend-test-skip 1 fit("x", () => {
frontend-test-skip 1 xit(`x ${y}`, () => {
frontend-test-skip 0     public function fit(int $width): int
frontend-test-skip 0 map.current?.zoom(); fit(bounds);
frontend-test-skip 1 fit(name, () => {
frontend-test-skip 1 xit(title, function () {
frontend-test-skip 1 fit(cases.name, async () => {
frontend-test-skip 1 xit(name, async function () {
frontend-test-skip 0 fit(bounds, options);
frontend-test-skip 0 fit(width, height) {
frontend-coverage-thresholds 40000             thresholds: { statements: 100, branches: 100, functions: 100, lines: 100 },
frontend-coverage-thresholds 9950 lines: 99.5,
frontend-coverage-thresholds 0 lines: -10,
frontend-test-includes 2 include: ["src/**/*.test.ts", 'tools/**'],
frontend-test-includes 0 included: ["a"],
frontend-test-excludes 2 exclude: ["a/**", ...configDefaults.exclude],
frontend-test-excludes 0 exclude: [],
frontend-test-timeouts 500000 testTimeout: 5_000,
frontend-test-timeouts 1000000 hookTimeout: 10000,
frontend-test-timeouts 100000 teardownTimeout: 1000,
frontend-test-timeouts 200 retry: 2,
frontend-test-timeouts 0 retryDelayLabel: 2,
test-runner-includes 3 <testsuite name="U">~NL~<directory>tests/Unit</directory>~NL~<file>tests/a.php</file>~NL~</testsuite>~NL~<source><include><directory suffix=".php">app</directory></include></source>
test-runner-includes 0 <testsuites></testsuites>
test-runner-excludes 3 <exclude>~NL~<directory>app/Legacy</directory>~NL~<file>app/a.php</file>~NL~</exclude>
test-runner-excludes 2 <groups><exclude><group>slow</group></exclude></groups>
test-runner-excludes 1 <exclude>tests/Unit/SlowTest.php</exclude>
test-runner-excludes 0 <include><directory>app</directory></include>
test-runner-flags 1 "vendor/bin/pest --exclude-group=arch"
test-runner-flags 1 phpunit --exclude-testsuite Slow
test-runner-flags 1 phpunit --exclude-filter Slow
test-runner-flags 1 "test": "vitest run --passWithNoTests"
test-runner-flags 1     passWithNoTests: true,
test-runner-flags 0 pest --group=arch
test-runner-flags@/a/ci-ratchets.sh 0 pest --exclude-group=arch
test-strictness 4 <phpunit failOnRisky="true" failOnWarning="true" beStrictAboutOutputDuringTests="true" requireCoverageMetadata="true">
test-strictness 0 <phpunit failOnRisky="false">
test-strictness 1     expect: { requireAssertions: true },
test-strictness 1 allowOnly: false,
test-strictness 1 test: { allowOnly: false },
test-strictness 1 requireAssertions: true,
test-strictness 0     // requireAssertions: true,
analyser-paths 2 parameters:~NL~    paths:~NL~        - app~NL~        - config
analyser-paths 2 parameters:~NL~    paths: [app, config]
analyser-paths 0 parameters:~NL~    level: 9
analyser-exclude-paths 2 parameters:~NL~    excludePaths:~NL~        analyse:~NL~            - app/Legacy~NL~            - app/Old
analyser-exclude-paths 1 parameters:~NL~    excludePaths:~NL~        - app/Legacy
analyser-extensions 1     - vendor/phpstan/phpstan-strict-rules/rules.neon
analyser-extensions 1     - %rootDir%/../../../vendor/phpstan/phpstan/conf/bleedingEdge.neon
analyser-extensions 0     - phpstan.neon
analyser-extensions 0     # - vendor/phpstan/phpstan-strict-rules/rules.neon
analyser-local-includes 2 includes:~NL~    - vendor/a/extension.neon~NL~    - phpstan-ignores.neon~NL~~NL~    - ./more.neon~NL~parameters:~NL~    paths:~NL~        - app
analyser-local-includes 0 parameters:~NL~    paths:~NL~        - app
type-coverage-minimums 40000     type_coverage:~NL~        return: 100~NL~        param: 100~NL~        property: 100~NL~        constant: 100
type-coverage-minimums 9500     declare: 95
type-coverage-minimums 10000 "pest --type-coverage --min=100"
type-coverage-minimums 0 return 100;
tsconfig-include 2     "include": ["resources/js/**/*.ts", "vite.config.ts"],
tsconfig-exclude 1     "exclude": ["resources/js/legacy"]
tsconfig-exclude 0     "exclude": []
tsconfig-flags-off 1     "strict": false,
tsconfig-flags-off 1 {"strict": false}
tsconfig-flags-off 1     "strictNullChecks": false,
tsconfig-flags-off 1     "noImplicitAny": false,
tsconfig-flags-off 1     "noUnusedLocals": false,
tsconfig-flags-off 1     "noUncheckedIndexedAccess": false,
tsconfig-flags-off 1     "noFallthroughCasesInSwitch": false,
tsconfig-flags-off 1     "noPropertyAccessFromIndexSignature": false,
tsconfig-flags-off 1     "exactOptionalPropertyTypes": false,
tsconfig-flags-off 1     "forceConsistentCasingInFileNames": false,
tsconfig-flags-off 1     "useUnknownInCatchVariables": false,
tsconfig-flags-off 1     "alwaysStrict": false,
tsconfig-flags-off 1 {"skipLibCheck": true}
tsconfig-flags-off 1     "skipDefaultLibCheck": true,
tsconfig-flags-off 1     "allowJs": true,
tsconfig-flags-off 1     "allowUnreachableCode": true,
tsconfig-flags-off 1     "allowUnusedLabels": true,
tsconfig-flags-off 1     "noCheck": true,
tsconfig-flags-off 0     "strict": true,
tsconfig-flags-off 0     // "strict": false,
tsconfig-flags-off 0     "allowJs": false,
formatter-excludes 2     "exclude": ["app/Legacy", "app/Old"],
formatter-excludes 1     "notPath": ["a.php"],
formatter-excludes 1     "notName": ["*.stub"],
formatter-excludes 0     "rules": {"yoda_style": false},
format-ignores 1 resources/js/types/generated.ts
format-ignores 0 # a note
unused-code-ignores 2     "ignore": ["a", "b"],
unused-code-ignores 1     "ignoreDependencies": ["a"],
unused-code-ignores 0     "entry": ["a"],
unused-code-off 1     "rules": { "files": "off" },
unused-code-off 1     "exports": "warn",
unused-code-off 1     "project": ["!src/generated.ts"],
unused-code-off 0     "files": "error",
tool-inline-ignores 1 // prettier-ignore
tool-inline-ignores 1 // @formatter:off
tool-inline-ignores 1 /** @pint-ignore */
tool-inline-ignores 1 /* knip-ignore */
tool-inline-ignores 1 /** @lintignore */
tool-inline-ignores 0 const prettier = 1;
secret-scan-ignores 1 abc123:config/app.php:generic-api-key:4
secret-scan-ignores 0 # a note
secret-scan-allowlists 1 [allowlist]
secret-scan-allowlists 1 [[rules.allowlists]]
secret-scan-allowlists 1 paths = []
secret-scan-allowlists 1 regexes = [
secret-scan-allowlists 1 commits = []
secret-scan-allowlists 1 stopwords = []
secret-scan-allowlists 1 disabledRules = ["generic-api-key"]
secret-scan-allowlists 1 useDefault = false
secret-scan-allowlists 1     '''tests/.*''',
secret-scan-allowlists 1     "example",
secret-scan-allowlists 1     'sample'
secret-scan-allowlists 0 useDefault = true
secret-scan-allowlists 0 [extend]
secret-scan-inline-allow 1 $key = 'abc'; // gitleaks:allow
secret-scan-inline-allow@/b/ci-ratchets.sh 0 gitleaks:allow
audit-overrides 1 npm audit --audit-level=high
audit-overrides 1 composer audit --ignore-severity=low
audit-overrides 1 composer audit --abandoned=ignore
audit-overrides 0 composer audit --abandoned=report
audit-overrides 1 composer update --no-security-blocking
audit-overrides 1 composer update --no-blocking
audit-overrides 1 COMPOSER_AUDIT_ABANDONED=report
audit-overrides 1 COMPOSER_NO_AUDIT=1
audit-overrides 1 COMPOSER_NO_SECURITY_BLOCKING=1
audit-overrides 1 COMPOSER_NO_BLOCKING=1
audit-overrides 1 NPM_AUDIT_LEVEL: critical
audit-overrides 1 npm_config_audit: "false"
audit-overrides 1 {"config": {"audit": {"abandoned": "ignore"}}}
audit-overrides 1     "block-insecure": false
audit-overrides 1 audit-level=critical
audit-overrides 1 audit=false
audit-overrides 0 npm ci --no-audit
package-overrides 2 {"overrides": {"a": "1.0.0", "b": {"c": "2.0.0"}}}
package-overrides 1 {"pnpm": {"overrides": {"a": "1"}}}
package-overrides 1 {"resolutions": {"a": "1"}}
package-overrides 0 {"dependencies": {"a": "1"}}
ci-lint-disable 1 # shellcheck disable=SC2086
ci-lint-disable 1 disable=SC1091
ci-lint-disable 1 run: x # zizmor: ignore[template-injection]
ci-lint-disable 1 actionlint -no-color -ignore 'label .* is unknown'
ci-lint-disable 1 actionlint -shellcheck=
ci-lint-disable 1 actionlint -shellcheck= -color
ci-lint-disable 0 actionlint -shellcheck=/usr/bin/shellcheck
ci-lint-disable@/c/ci-ratchets.sh 0 shellcheck disable=SC2086
guard-exemptions 2 private const array ALLOWED = ['a', 'b'];
guard-exemptions 1 const EXEMPT = [App\Models\User::class];
guard-exemptions 2 private const SKIPPED = ['app/a.php' => 'generated'];
guard-exemptions 0 private const array BROAD_EXCEPTIONS = ['Throwable', 'Exception'];
guard-exemptions 2 const allowedNames = new Set(["a", "b"]);
guard-exemptions 1 const ignored: readonly string[] = ["a"];
guard-exemptions 1 arch()->preset()->php()->ignoring('dd');
guard-exemptions 2 arch()->expect('App')->toBeFinal()->ignoring([Foo::class, Bar::class])->group('arch');
guard-exemptions 0 private const array LOG_FACADES = ['Log'];
guard-exemptions 0 $allowed = ['a'];
CASES
}

selftest_fail() {
    echo "Self-test: $1" >&2
    SELFTEST_FAILED=$((SELFTEST_FAILED + 1))
}

# config_value_has_reason <NAME>: true when the config block of this script sets NAME="..." and a trailing comment follows the
# closing quote (REFACTOR_SETS="..." # kept: our code uses the earlyReturn set). Such a value is the project's recorded decision.
config_value_has_reason() {
    local line rest
    line=$(grep -a "^$1=\"" "$SELFTEST_SCRIPT" | awk 'NR == 1')
    [ -n "$line" ] || return 1
    rest="${line#*\"}"
    rest="${rest#*\"}"
    [[ "$rest" =~ ^[[:space:]]*#[[:space:]]*[^[:space:]] ]]
}

# alt_mutants <extended regular expression>: one line per alternative of an alternation (a member of every group (a|b|c) at any
# depth, and of the top level), "<the alternative><TAB><the expression without it>". Bracket expressions and escapes are skipped
# over, so a | or a parenthesis inside [...] or after a backslash is no alternation. Used by the self-test: an alternative whose
# removal changes no count on any case is a spelling no case exercises.
alt_mutants() {
    E="$1" awk '
    function emit(g, n,   k, from, to, member) {
        if (n < 2) return
        for (k = 1; k <= n; k++) {
            if (k == 1) { from = ms[g, 1]; to = me[g, 1] + 1 } else { from = ms[g, k] - 1; to = me[g, k] }
            member = substr(e, ms[g, k], me[g, k] - ms[g, k] + 1)
            print member "\t" substr(e, 1, from - 1) substr(e, to + 1)
        }
    }
    BEGIN {
        e = ENVIRON["E"]; n = length(e); depth = 0; cnt[0] = 0; ms[0, 1] = 1
        for (i = 1; i <= n; i++) {
            c = substr(e, i, 1)
            if (c == "\\") { i++; continue }
            if (c == "[") {
                i++
                if (substr(e, i, 1) == "^") i++
                if (substr(e, i, 1) == "]") i++
                while (i <= n && substr(e, i, 1) != "]") {
                    if (substr(e, i, 1) == "[" && index(":.=", substr(e, i + 1, 1)) > 0) {
                        kind = substr(e, i + 1, 1); i += 2
                        while (i <= n && !(substr(e, i, 1) == kind && substr(e, i + 1, 1) == "]")) i++
                        i++
                    }
                    i++
                }
                continue
            }
            if (c == "(") { depth++; cnt[depth] = 0; ms[depth, 1] = i + 1; continue }
            if (c == "|") { cnt[depth]++; me[depth, cnt[depth]] = i - 1; ms[depth, cnt[depth] + 1] = i + 1; continue }
            if (c == ")" && depth > 0) {
                cnt[depth]++; me[depth, cnt[depth]] = i - 1
                emit(depth, cnt[depth]); depth--
            }
        }
        cnt[0]++; me[0, cnt[0]] = n
        emit(0, cnt[0])
    }'
}

# --self-test [<extra cases file>]: every regex-based row is run against a fixture of spellings it must count and spellings it
# must not, in a scratch repository, with the same counter the run uses. A row that under-counts or over-counts fails, so an
# expression that silently stops matching is caught.
selftest() {
    local extra="${1:-}" NL cases line row rest want text file n=0 skipped=0 index=0 ran=0
    local name method spec got status dir path covered="" witness member mutated base alt_missing=0 alt_total=0 done_rows=""
    local -a rows=() wants=() paths=() texts=() methods=() specs=() states=() extras=() placed=() case_filters=() case_items=()
    local placed_flag case_paths case_item
    local from_extra=0 tool_skipped=0 raw_spec kept_cases=0 kept_names=""
    NL=$'\n'
    SELFTEST_FAILED=0
    SELFTEST_SCRIPT="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)/$(basename "${BASH_SOURCE[0]}")"
    cases="$(selftest_cases)"
    if [ -n "$extra" ]; then
        [ -r "$extra" ] || {
            echo "Self-test: cannot read $extra" >&2
            return 64
        }
        cases="$cases$NL#--extra--$NL$(cat "$extra")"
    fi
    unset GIT_DIR GIT_WORK_TREE GIT_INDEX_FILE
    tmp=$(mktemp -d) || return 64
    witness="$tmp.witness"
    mkdir -p "$witness"
    # shellcheck disable=SC2064
    trap "rm -rf \"$tmp\" \"$witness\"" EXIT
    cd "$tmp" || return 64
    git init -q . || return 64
    printf '*.bin.txt binary\n*.nodiff.txt -diff\n' > .gitattributes

    while IFS= read -r line; do
        case "$line" in '#--extra--') from_extra=1; continue ;; '' | '#'*) continue ;; esac
        row="${line%% *}"
        rest="${line#* }"
        want="${rest%% *}"
        text="${rest#* }"
        file="case.txt"
        case "$row" in *@*)
            file=$(printf '%b' "${row#*@}")
            row="${row%%@*}"
            ;;
        esac
        # ~OR~, ~SC~, ~R~, ~E~ and ~PL~ keep the spellings of a "succeed anyway" tail out of this file: the ci-skipped-steps row counts it too.
        text="${text//~NL~/$NL}"
        text="${text//~OR~/||}"
        text="${text//~SC~/;}"
        text="${text//~R~/r}"
        text="${text//~E~/e}"
        text="${text//~PL~/+}"
        index=$((index + 1))
        placed_flag=0
        if [ "${file#/}" != "$file" ]; then
            # A file name with a leading / is a path from the root of the scratch repository: the case is written there (in a folder
            # a row's :(exclude) pathspec names) and counted with the row's own pathspecs.
            file="${file#/}"
            dir="$(dirname "$file")"
            placed_flag=1
            if [ -e "$file" ]; then
                selftest_fail "two cases write /$file: use another name"
            fi
            mkdir -p "$dir"
            printf '%s\n' "$text" > "$file"
            dir="$file"
            file=""
        else
            dir="cases/$row/$index"
            mkdir -p "$dir"
            printf '%s\n' "$text" > "$dir/$file"
        fi
        printf '%s\n' "$text" >> "$witness/$row.txt"
        rows+=("$row")
        extras+=("$from_extra")
        wants+=("$want")
        placed+=("$placed_flag")
        if [ "$placed_flag" -eq 1 ]; then paths+=("$dir"); else paths+=("$dir/$file"); fi
        texts+=("$text")
    done <<< "$cases"
    git add -A
    git -c user.name=selftest -c user.email=selftest@example.test -c commit.gpgsign=false commit -q -m cases

    local definitions
    definitions="$RATCHETS$NL$(extra_rows)"
    index=0
    while [ "$index" -lt "${#rows[@]}" ]; do
        row="${rows[$index]}"
        line=$(awk -v row="$row" '$1 == row { print; exit }' <<< "$definitions")
        if [ -z "$line" ]; then
            # A built-in case of a row the project removed is skipped; a case of the project's own file that names no row is a typo.
            if [ "${extras[$index]}" = "1" ]; then
                selftest_fail "$row is named by a case of $extra but is no row of the table: ${texts[$index]}"
            else
                skipped=$((skipped + 1))
            fi
            index=$((index + 1))
            continue
        fi
        read -r name _ method case_paths spec <<< "$line"
        raw_spec="$spec"
        spec=$(resolve_spec "$spec" -) || {
            selftest_fail "$row: its expression cannot be resolved"
            index=$((index + 1))
            continue
        }
        # The two audit-ignore cases are written for the composer key; a project that reads another manifest key (package.json) has
        # changed the row's expression, so the cases do not describe it: skipped, not failed.
        if [ "$row" = "audit-ignore" ] && [ "${spec#count? }" != "config.audit.ignore" ]; then
            skipped=$((skipped + 1))
            covered="$covered $row "
            index=$((index + 1))
            continue
        fi
        # The unused-ignore cases are written for a PHP config counted with a grep row; a project whose tool has a JSON config counts
        # the key of its list with a json row (tools/README.md, "Adding a row", point 8): the cases do not describe it.
        if [ "$row" = "unused-ignore" ] && [ "$method" != "grep" ]; then
            skipped=$((skipped + 1))
            covered="$covered $row "
            index=$((index + 1))
            continue
        fi
        path="${paths[$index]}"
        [ "$method" != "without" ] || path="$(dirname "$path")"
        case_filters=()
        if [ "${placed[$index]}" = "1" ]; then
            case_paths=$(expand "$case_paths" -) || case_paths=""
            IFS=, read -ra case_items <<< "$case_paths"
            for case_item in ${case_items[@]+"${case_items[@]}"}; do
                [ "${case_item#:}" = "$case_item" ] || case_filters+=("$case_item")
            done
        fi
        status=0
        got=$(count HEAD "$method" "$spec" "$path" ${case_filters[@]+"${case_filters[@]}"} 2> /dev/null) || status=$?
        case "$covered" in *" $row "*) ;; *) covered="$covered $row " ;; esac
        if [ "$status" -eq 4 ]; then
            skipped=$((skipped + 1))
            tool_skipped=$((tool_skipped + 1))
        elif [ "$status" -ne 0 ]; then
            selftest_fail "$row cannot be counted (exit $status): ${texts[$index]}"
        else
            ran=$((ran + 1))
            if [ "$got" != "${wants[$index]}" ]; then
                # The kit's case describes the kit's value of a config expression (@NAME). A value the project kept with a reason
                # comment is its own decision (UPGRADING.md): a kit case that counts differently under it is reported, not failed.
                if [ "${extras[$index]}" = "0" ] && [[ "$raw_spec" =~ ^@[A-Z_]+$ ]] && config_value_has_reason "${raw_spec#@}"; then
                    kept_cases=$((kept_cases + 1))
                    case "$kept_names" in *" ${raw_spec#@} "*) ;; *) kept_names="$kept_names ${raw_spec#@} " ;; esac
                else
                    selftest_fail "$row counts $got, not ${wants[$index]}: ${texts[$index]}"
                fi
            fi
        fi
        index=$((index + 1))
    done

    # The exclude pathspecs of a row are part of what it counts: a spelling in an excluded place must not be counted, and the same
    # spelling in a counted place must. For every grep row with a ":(exclude)<glob>" in its paths, the first spelling the row counts
    # is written into a file that the glob names (a * in the glob becomes the row's name; a name without a dot is a folder),
    # committed, and counted twice: with the row's own pathspec it must be 0, without it 1 or more.
    local excl_paths excl_item excl_glob excl_target excl_text excl_i excl_last excl_got excl_ctl
    local -a excl_list=() excl_rows=() excl_places=() excl_specs=() excl_texts=()
    done_rows=""
    index=0
    while [ "$index" -lt "${#rows[@]}" ]; do
        row="${rows[$index]}"
        index=$((index + 1))
        case "$done_rows" in *" $row "*) continue ;; esac
        done_rows="$done_rows $row "
        line=$(awk -v row="$row" '$1 == row { print; exit }' <<< "$definitions")
        [ -n "$line" ] || continue
        read -r name _ method excl_paths spec <<< "$line"
        [ "$method" = "grep" ] || continue
        spec=$(resolve_spec "$spec" -) || continue
        excl_paths=$(expand "$excl_paths" -) || continue
        excl_text=""
        for excl_i in "${!rows[@]}"; do
            [ "${rows[$excl_i]}" = "$row" ] && [ "${wants[$excl_i]}" != "0" ] || continue
            excl_text="${texts[$excl_i]}"
            break
        done
        [ -n "$excl_text" ] || continue
        IFS=, read -ra excl_list <<< "$excl_paths"
        for excl_item in ${excl_list[@]+"${excl_list[@]}"}; do
            case "$excl_item" in ':(exclude)'?*) ;; *) continue ;; esac
            excl_glob="${excl_item#:(exclude)}"
            case "$excl_glob" in
                *'*'*) excl_target="${excl_glob//\*/$row}" ;;
                *)
                    excl_last="${excl_glob##*/}"
                    case "$excl_last" in *.*) excl_target="$excl_glob" ;; *) excl_target="${excl_glob%/}/$row.txt" ;; esac
                    ;;
            esac
            mkdir -p "$(dirname "$excl_target")"
            # Appended: another row may exclude the same file, and each must find its own spelling there.
            printf '%s\n' "$excl_text" >> "$excl_target"
            excl_rows+=("$row")
            excl_places+=("$excl_target|$excl_item")
            excl_specs+=("$spec")
            excl_texts+=("$excl_text")
        done
    done
    if [ "${#excl_rows[@]}" -gt 0 ]; then
        git add -A
        git -c user.name=selftest -c user.email=selftest@example.test -c commit.gpgsign=false commit -q -m excluded
        index=0
        while [ "$index" -lt "${#excl_rows[@]}" ]; do
            excl_target="${excl_places[$index]%%|*}"
            excl_item="${excl_places[$index]#*|}"
            excl_got=$(count HEAD grep "${excl_specs[$index]}" "$excl_target" "$excl_item" 2> /dev/null) || excl_got="error"
            excl_ctl=$(count HEAD grep "${excl_specs[$index]}" "$excl_target" 2> /dev/null) || excl_ctl="error"
            ran=$((ran + 1))
            if [ "$excl_ctl" = "0" ] || [ "$excl_ctl" = "error" ]; then
                selftest_fail "${excl_rows[$index]}: its spelling is not counted in $excl_target, so $excl_item cannot be tested there: ${excl_texts[$index]}"
            elif [ "$excl_got" != "0" ]; then
                selftest_fail "${excl_rows[$index]} counts a spelling in $excl_target, which its pathspec $excl_item should exclude: ${excl_texts[$index]}"
            fi
            index=$((index + 1))
        done
    fi
    done_rows=""

    # Every alternative of a regex row is exercised: removing it from the expression must change what the row counts on the cases
    # of that row. A misspelt name or a dropped alternative would otherwise leave the row under-counting with a green self-test.
    index=0
    while [ "$index" -lt "${#rows[@]}" ]; do
        row="${rows[$index]}"
        index=$((index + 1))
        case "$done_rows" in *" $row "*) continue ;; esac
        done_rows="$done_rows $row "
        line=$(awk -v row="$row" '$1 == row { print; exit }' <<< "$definitions")
        [ -n "$line" ] || continue
        read -r name _ method _ spec <<< "$line"
        [ "$method" = "grep" ] || [ "$method" = "sum" ] || continue
        spec=$(resolve_spec "$spec" -) || continue
        base=$(grep -a -o -E -e "$spec" "$witness/$row.txt" 2> /dev/null)
        while IFS=$'\t' read -r member mutated; do
            [ -n "$mutated" ] || continue
            alt_total=$((alt_total + 1))
            if [ "$(grep -a -o -E -e "$mutated" "$witness/$row.txt" 2> /dev/null)" = "$base" ]; then
                alt_missing=$((alt_missing + 1))
                selftest_fail "$row: no case exercises the alternative \"$member\" of its expression (add a spelling that only it matches)"
            fi
        done < <(alt_mutants "$spec")
    done

    local uncovered=""
    while read -r name _ method _ _; do
        [ -n "$name" ] || continue
        case "$method" in grep | sum | block | without) ;; *) continue ;; esac
        case "$name" in cap-*) continue ;; esac
        case "$covered" in *" $name "*) ;; *) uncovered="$uncovered $name" ;; esac
    done <<< "$RATCHETS"

    # A row that tools/README.md names (extra_rows) has cases in this file: one that has none fails, in the table or not.
    local named
    while read -r named _; do
        [ -n "$named" ] || continue
        case "$covered" in *" $named "*) ;; *) selftest_fail "$named is a row the kit names and has no fixture: add its cases to selftest_cases" ;; esac
    done <<< "$(extra_rows)"

    # In CI a case that needs php or node and was skipped for want of it is a check that did not run.
    if [ "$tool_skipped" -gt 0 ] && [ -n "${CI:-}" ]; then
        selftest_fail "$tool_skipped case(s) were skipped because a counter tool (php or node) is missing on this runner: install it, or the rows they test are not tested"
    fi
    if [ "$kept_cases" -gt 0 ]; then
        # shellcheck disable=SC2086,SC2116
        echo "Self-test: $kept_cases kit case(s) count differently under the config value(s) the project kept with a reason comment ($(echo $kept_names)): the kept value is the project's decision, so they are not failures."
    fi
    echo "Self-test: $ran cases run, $SELFTEST_FAILED wrong, $skipped skipped (no such row, or a counter tool is missing); $alt_total alternatives of the regex rows, $alt_missing without a case."
    [ -z "$uncovered" ] || echo "Self-test: no fixture for:$uncovered"
    [ "$SELFTEST_FAILED" -eq 0 ]
}

RATCHETS=$(table)
MODE="${1:-}"

if [ "$MODE" = "--json" ]; then
    json_count "${2:?usage: ci-ratchets.sh --json '<operation> <path>' < file.json}"
    exit $?
fi

if [ "$MODE" = "--self-test" ]; then
    selftest "${2:-}"
    exit $?
fi

SCRIPT_DIR=$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)
SCRIPT_NAME=$(basename "${BASH_SOURCE[0]}")
cd "$(git rev-parse --show-toplevel)"

check_config_values || exit 64

if [ "$MODE" = "--head" ]; then
    echo "Ratchets: --head only prints the counts; it compares nothing and passes nothing." >&2
    STATUS=0
    LAST_REASON=""
    while read -r name direction method paths spec; do
        [ -n "$name" ] || continue
        value="?"
        REASON=$(mktemp)
        if files=$(expand "$paths" - 2> "$REASON") && spec=$(resolve_spec "$spec" - 2> "$REASON"); then
            IFS=, read -ra list <<< "$files"
            value=$(count "${CHECK_HEAD:-HEAD}" "$method" "$spec" ${list[@]+"${list[@]}"} 2> "$REASON") || value="?"
        fi
        [[ "$value" =~ ^[0-9]+$ ]] || {
            THIS_REASON=$(cat "$REASON")
            if [ "$THIS_REASON" = "$LAST_REASON" ]; then
                echo "$name cannot be counted: same reason as the row above" >&2
            else
                echo "$name cannot be counted: $THIS_REASON" >&2
            fi
            LAST_REASON="$THIS_REASON"
            value="?"
            STATUS=1
        }
        rm -f "$REASON"
        printf '%s %s %s\n' "$name" "$direction" "$value"
    done <<< "$RATCHETS"
    # --head counts the commit HEAD, as the pipeline does, not the working tree: a file that is new or edited and not committed is
    # invisible to every row (git grep reads the revision). Say so, so that a counter that looks 0 is not read as clean.
    if [ -z "${CHECK_HEAD:-}" ]; then
        PENDING=$(git status --porcelain 2> /dev/null | wc -l | tr -d ' ')
        [ "$PENDING" -eq 0 ] || echo "Ratchets: --head counts the commit HEAD, not the working tree: $PENDING path(s) with uncommitted or untracked changes are not counted (commit them, or the rows look lower than they are)." >&2
    fi
    exit "$STATUS"
fi

if [ "$MODE" = "--uncovered" ]; then
    FOUND=$(uncovered "${CHECK_HEAD:-HEAD}")
    [ -z "$FOUND" ] || printf '%s\n' "$FOUND"
    [ -z "$FOUND" ]
    exit $?
fi

if [ -n "$MODE" ] && { [ "$MODE" != "--guard" ] || [ -z "${2:-}" ]; }; then
    echo "Usage: bash $SCRIPT_NAME [--head (counts the commit HEAD, not uncommitted files) |--uncovered | --self-test [<extra cases file>] | --json '<operation> <path>' | --guard <path of the ratchet script in the repository>]" >&2
    exit 64
fi

fail() {
    echo "Ratchets: $1" >&2
    exit 1
}

BASE_BRANCH="${CHECK_BASE:-}"
for variable in $BASE_BRANCH_VARS; do
    [ -n "$BASE_BRANCH" ] || BASE_BRANCH=$(eval "printf '%s' \"\${$variable:-}\"")
done
if [ -z "$BASE_BRANCH" ]; then
    [ -z "${CI:-}" ] || fail "no base branch. This is a CI run and none of CHECK_BASE, ${BASE_BRANCH_VARS// /, } is set: run the checks on pull requests, or set CHECK_BASE"
    BASE_BRANCH="$DEFAULT_BASE_BRANCH"
fi
HEAD_BRANCH=""
for variable in $HEAD_BRANCH_VARS; do
    [ -n "$HEAD_BRANCH" ] || HEAD_BRANCH=$(eval "printf '%s' \"\${$variable:-}\"")
done

# A branch name that starts with a dash would be read as an option: kit-config.sh holds the shared check.
kit_check_branches || fail "$KIT_BRANCH_ERROR"
kit_local_base "$BASE_BRANCH" || fail "$KIT_BRANCH_ERROR"

BASE_REF="refs/remotes/$REMOTE/$BASE_BRANCH"
if [ "$KIT_LOCAL_BASE" -eq 1 ]; then
    echo "Ratchets: no remote $REMOTE: the local branch $BASE_BRANCH stands in for $REMOTE/$BASE_BRANCH (a developer's machine only)" >&2
elif ! git fetch -q -- "$REMOTE" "+refs/heads/$BASE_BRANCH:$BASE_REF" 2> /dev/null; then
    git rev-parse -q --verify "$BASE_REF" > /dev/null || fail "cannot fetch $REMOTE/$BASE_BRANCH"
    [ -z "${CI:-}" ] || fail "cannot fetch $REMOTE/$BASE_BRANCH in a CI run, so the copy already here may be stale. FAILS: nothing was compared"
    echo "Ratchets: cannot fetch $REMOTE/$BASE_BRANCH; comparing against the copy already here (a developer's machine only: fix the fetch command first, see the profile)" >&2
fi
BASE_TIP=$(git rev-parse "$BASE_REF")
HEAD_SHA=$(git rev-parse "${CHECK_HEAD:-HEAD}^{commit}") || fail "cannot read the head ${CHECK_HEAD:-HEAD}"

find_base() {
    BASE=$(git merge-base "$HEAD_SHA" "$BASE_TIP" 2> /dev/null)
}

for deepen in 200 2000 all; do
    ! find_base || break
    [ "$(git rev-parse --is-shallow-repository)" = "true" ] || break
    # The head branch is a courtesy inside kit_deepen: a pull request from a fork has none on this remote.
    kit_deepen "$deepen" || fail "cannot $([ "$deepen" = "all" ] && echo "fetch the full history" || echo "deepen the shallow clone"). Clone with full depth (Bitbucket: clone depth full; GitHub: fetch-depth 0; GitLab: GIT_DEPTH 0)"
done
find_base || fail "no merge base between $HEAD_SHA and $REMOTE/$BASE_BRANCH. Clone with full depth (Bitbucket: clone depth full; GitHub: fetch-depth 0; GitLab: GIT_DEPTH 0)"

if [ "$MODE" = "--guard" ]; then
    SELF="$2"
    SCRIPT_NAME=$(basename "$SELF")
else
    SELF=$(git -c core.quotePath=false ls-files --full-name -- "$SCRIPT_DIR/$SCRIPT_NAME" 2> /dev/null)
fi
if [ -z "$SELF" ] || ! git cat-file -e "$HEAD_SHA:$SELF" 2> /dev/null; then
    fail "${SELF:-$SCRIPT_DIR/$SCRIPT_NAME} is not a committed file of this repository at the head (${HEAD_SHA:0:9}): commit it; on a branch that was cut before the scripts landed, merge the base branch first"
fi
SELF_CONFIG="$(dirname "$SELF")/kit-config.sh"

BASE_SELF=""
MOVED=0
if git cat-file -e "$BASE:$SELF" 2> /dev/null; then
    BASE_SELF="$SELF"
else
    BASE_SELF=$(git -c core.quotePath=false diff -M --name-status --diff-filter=R "$BASE" "$HEAD_SHA" | awk -F'\t' -v self="$SELF" '$3 == self && !seen++ { print $2 }')
    [ -n "$BASE_SELF" ] || BASE_SELF=$(git -c core.quotePath=false ls-tree -r --name-only "$BASE" | awk -v name="$SCRIPT_NAME" '{ parts = split($0, part, "/") } part[parts] == name && !seen++')
    [ -z "$BASE_SELF" ] || MOVED=1
fi

BASE_TABLE=""
BASE_CONFIG=""
# A base table in an older form may use methods and expressions this script cannot count.
BASE_OLDER=0
if [ -n "$BASE_SELF" ]; then
    git show "$BASE:$BASE_SELF" | grep "^    cat <<'TABLE'\$" > /dev/null || BASE_OLDER=1
    BASE_TABLE=$(git show "$BASE:$BASE_SELF" | table_of)
    base_shared="$(dirname "$BASE_SELF")/kit-config.sh"
    BASE_CONFIG=$(
        git show "$BASE:$BASE_SELF" | config_of
        # A base without kit-config.sh reads the head's values of the shared keys its own block lacks.
        if git cat-file -e "$BASE:$base_shared" 2> /dev/null; then
            git show "$BASE:$base_shared" | config_of
        else
            config_of < "$SHARED_CONFIG"
        fi
    )
fi

in_list() {
    case ",$2," in
        *",$1,"*) return 0 ;;
    esac
    return 1
}

overrides() {
    local name="$1" commit reason
    shift
    [ "$#" -gt 0 ] || return 0
    for commit in $(git log --full-history --no-merges --format=%h "$BASE..$HEAD_SHA" -- "$@"); do
        reason=$(git log -1 --format=%B "$commit" | { grep -o -E "^\[ratchet: $name\][[:space:]]+[^[:space:]].*" || [ $? -eq 1 ]; } | sed -E "s/^\[ratchet: $name\][[:space:]]+//" | awk 'NR == 1')
        [ -z "$reason" ] || printf '                                         allowed by %s: %s\n' "$commit" "$reason"
    done
}

CHECKS_FAILED=0

guarded() {
    local label="$1" path="$2" tag="${3:-script}" allowed
    allowed=$(overrides "$tag" "$path")
    [ -n "$allowed" ] || [ "$tag" = "script" ] || allowed=$(overrides script "$path")
    if [ -n "$allowed" ]; then
        printf 'Script: %s, allowed\n%s\n' "$label" "$allowed"
    else
        printf 'Script: %s. FAILS without [ratchet: %s] <reason> in a commit that touches %s\n' "$label" "$tag" "$path"
        printf '        (the first configuration of scripts that an earlier commit on the base copied needs the tag too: [ratchet: script] configure the installed scripts. Copy and configuration in one pull request need none.)\n'
        CHECKS_FAILED=1
    fi
}

# The files that are not in GUARDED_FILES because most changes to them tighten or are routine. Each function below prints what
# in the head's version can weaken a check, and nothing for a change that cannot.

# One line per entry of a list, "<entry><TAB><how often it may match>". A neon entry without a count may match any number.
neon_entries() {
    awk '
    function add(t) {
        if (t ~ /^count:[[:space:]]*[0-9]+[[:space:]]*(#.*)?$/) { sub(/^count:[[:space:]]*/, "", t); count = t + 0 } else if (t != "") key = key " " t
    }
    function flush() { if (open) print key "\t" (count == "" ? 1000000000 : count); open = 0 }
    { sub(/\r$/, "") }
    /^[[:space:]]*(#.*)?$/ { next }
    { match($0, /^[[:space:]]*/); indent = RLENGTH; text = substr($0, indent + 1); gsub(/\t/, " ", text) }
    # An emptied list ("key: []") is the key of the list, not a new entry.
    text !~ /^-/ { sub(/:[[:space:]]*\[[[:space:]]*\][[:space:]]*(#.*)?$/, ":", text) }
    open && indent > at { add(text); next }
    { flush() }
    text ~ /^-([[:space:]]|$)/ { open = 1; at = indent; key = ""; count = ""; sub(/^-[[:space:]]*/, "", text); add(text); next }
    { print text "\t1" }
    END { flush() }'
}

line_entries() {
    awk '{ sub(/\r$/, "") } NF { print $0 "\t1" }'
}

# grown <base entries> <head entries>: every entry the head allows more often than the base does.
grown() {
    awk '
    { parts = split($0, part, "\t"); key = substr($0, 1, length($0) - length(part[parts]) - 1) }
    FILENAME == ARGV[1] { base[key] += part[parts]; next }
    { head[key] += part[parts] }
    END { for (key in head) if (head[key] > base[key]) print key }' "$1" "$2"
}

# A higher budget, a new or reworded exemption, a shared, deferred or forbidden entry that is gone, or another change to what is
# measured. A budget for a new page and a lower budget are free.
budgets_weakened() {
    awk -F'\t' '
    { split($1, part, " > "); top = part[1]; inbase = (FILENAME == ARGV[1]) }
    top == "budgets" { if (inbase) budget[$1] = $2; else if (($1 in budget) && $2 + 0 > budget[$1] + 0) print $1; next }
    top == "exempt" { if (inbase) exempt[$1] = $2; else if (!($1 in exempt) || exempt[$1] != $2) print $1; next }
    top == "shared" || top == "deferred" || top == "forbidden" {
        path = $1; gsub(/ > [0-9]+/, "", path)
        if (inbase) need[path " " $2]++; else have[path " " $2]++
        next
    }
    { if (inbase) was[$1 " " $2] = 1; else now[$1 " " $2] = 1 }
    END {
        for (key in need) if (have[key] < need[key]) print key " removed"
        for (key in was) if (!(key in now)) print key
        for (key in now) if (!(key in was)) print key
    }' "$1" "$2"
}

# A manifest: everything but the runtime dependencies, the overrides (the row package-overrides) and the descriptive keys must stay as
# it is, so a changed script entry or tool setting is seen. A version bump of any dependency is free; a development dependency that
# is gone is not, because an analyser or linter extension can switch itself on by being installed. A development dependency that
# comes from somewhere else than the registry (file:, link:, npm:, git, a URL) is not: any code can stand behind the name.
manifest_weakened() {
    awk -F'\t' '
    BEGIN {
        split("require dependencies peerDependencies optionalDependencies require-dev devDependencies", list, " ")
        for (i in list) maps[list[i]] = 1
        split("overrides resolutions suggest version name description keywords license authors author homepage private type support funding repository bugs engines packageManager", list, " ")
        for (i in list) free[list[i]] = 1
    }
    { split($1, part, " > "); top = part[1]; inbase = (FILENAME == ARGV[1]) }
    top in maps {
        if (inbase && (top == "require-dev" || top == "devDependencies")) tool[part[2]] = 1
        if (inbase && top == "devDependencies") npmtool[part[2]] = 1
        if (inbase) spec[part[2]] = $2
        if (!inbase) installed[part[2]] = 1
        # A version range holds no ":" and no "/"; "workspace:" and "catalog:" point at what the repository already declares.
        if (!inbase && (top == "devDependencies" || (part[2] in npmtool)) && $2 ~ /[:\/]/ && $2 !~ /^"(workspace|catalog):/ && spec[part[2]] != $2)
            print "the development dependency " part[2] " now comes from " $2
        next
    }
    (top in free) || (top == "pnpm" && part[2] == "overrides") { next }
    { if (inbase) was[$1 " = " $2] = $1; else now[$1 " = " $2] = $1 }
    END {
        for (name in tool) if (!(name in installed)) print "the development dependency " name " is gone"
        for (key in was) if (!(key in now)) print was[key]
        for (key in now) if (!(key in was)) print now[key]
    }' "$1" "$2"
}

# moved_entries <renames file>: the base's entries with the path of a renamed file replaced by its new path, so that
# moving a file with its entries is no new entry. A path matches as a whole: at the start of an entry, or after a space, a quote or
# "../" (a neon path is relative to its own file). One rename per entry, so two renames in a chain are not applied twice.
moved_entries() {
    awk '
        FILENAME == ARGV[1] { split($0, pair, "\t"); if (pair[1] ~ /^R/) { n++; from[n] = pair[2]; to[n] = pair[3] } next }
        {
            for (i = 1; i <= n; i++) {
                offset = 0
                while ((at = index(substr($0, offset + 1), from[i])) > 0) {
                    at += offset
                    before = substr($0, 1, at - 1)
                    after = substr($0, at + length(from[i]))
                    if ((before == "" || before ~ /([[:space:]"\047]|(^|[[:space:]"\047\/])[.][.]\/)$/) && (after == "" || after ~ /^[[:space:]"\047:(]/)) {
                        $0 = before to[i] after
                        i = n
                        break
                    }
                    offset = at
                }
            }
            print
        }' "$1" -
}

# list_rows <variable>: of the table on standard input, the rows whose paths name @<variable>.
list_rows() {
    awk -v token="@$1" '{ parts = split($4, part, ","); for (i = 1; i <= parts; i++) { sub(/\?$/, "", part[i]); if (part[i] == token) print $1 } }' | LC_ALL=C sort -u
}

# row_renamed <variable>: the pull request removes a row that reads the list and brings one under a new name. That is how a
# first list gets past a row at 0 (tools/README.md), so a new file of it is a first measurement.
row_renamed() {
    local base head
    base=$(list_rows "$1" <<< "$BASE_TABLE")
    head=$(git show "$HEAD_SHA:$SELF" | table_of | list_rows "$1")
    [ -n "$(LC_ALL=C comm -23 <(printf '%s\n' "$base") <(printf '%s\n' "$head"))" ] &&
        [ -n "$(LC_ALL=C comm -13 <(printf '%s\n' "$base") <(printf '%s\n' "$head"))" ]
}

# weakening <kind> <tag> <path>: compare one file on the merge base and the head. A file that is gone is left to the rows. A new
# list of exceptions is compared with an empty one (once the base has the script), so that entries cannot move into a new file.
weakening() {
    local kind="$1" tag="$2" path="$3" work found side revision added=0
    git cat-file -e "$HEAD_SHA:$path" 2> /dev/null || return 0
    if ! git cat-file -e "$BASE:$path" 2> /dev/null; then
        case "$kind" in
            budgets | manifest) return 0 ;;
        esac
        [ -n "$BASE_SELF" ] || return 0
        case "$kind" in
            json) ! row_renamed LINT_BASELINE || return 0 ;;
            lines) ! row_renamed KEYED_BASELINES || return 0 ;;
        esac
        added=1
    fi
    ! git diff --quiet "$BASE" "$HEAD_SHA" -- "$path" || return 0
    work=$(mktemp -d)
    for side in base head; do
        revision="$HEAD_SHA"
        [ "$side" = "head" ] || revision="$BASE"
        if [ "$side" = "base" ] && [ "$added" -eq 1 ]; then
            : > "$work/base"
            continue
        fi
        case "$kind" in
            neon) git show "$revision:$path" | neon_entries > "$work/$side" ;;
            lines) git show "$revision:$path" | line_entries > "$work/$side" ;;
            comments) git show "$revision:$path" | { grep -v -E '^[[:space:]]*#' || [ $? -eq 1 ]; } | line_entries > "$work/$side" ;;
            *) git show "$revision:$path" | json_count "flat ." > "$work/$side" ;;
        esac || {
            rm -rf "$work"
            fail "cannot read $path on $side, so it cannot be checked for weakening"
        }
    done
    case "$kind" in
        neon | lines | json)
            git -c core.quotePath=false diff -M --name-status --diff-filter=R "$BASE" "$HEAD_SHA" > "$work/renames"
            moved_entries "$work/renames" < "$work/base" > "$work/moved"
            mv "$work/moved" "$work/base"
            ;;
    esac
    case "$kind" in
        budgets) found=$(budgets_weakened "$work/base" "$work/head") ;;
        manifest) found=$(manifest_weakened "$work/base" "$work/head") ;;
        *) found=$(grown "$work/base" "$work/head") ;;
    esac
    rm -rf "$work"
    [ -n "$found" ] || return 0
    case "$kind" in
        budgets | manifest) guarded "$path can weaken a check" "$path" "$tag" ;;
        *) guarded "$path has a new or widened entry" "$path" "$tag" ;;
    esac
    printf '%s\n' "$found" | LC_ALL=C sort -u | awk 'NR <= 5 { print "        " substr($0, 1, 160) }'
}

# weakenings <kind> <tag> <comma list of files or folders>
weakenings() {
    local kind="$1" tag="$2" item file
    local -a items=()
    IFS=, read -ra items <<< "$3"
    for item in ${items[@]+"${items[@]}"}; do
        item="${item%\?}"
        [ -n "$item" ] || continue
        while IFS= read -r file; do
            # Of a folder of baselines only the files keyed-baseline.sh writes are lists of findings: a JSON file there (a coverage
            # floor) may change a line without adding anything.
            [ "$kind" != "lines" ] || [ "${file%.json}" = "$file" ] || continue
            [ -z "$file" ] || weakening "$kind" "$tag" "$file"
        done <<< "$(git -c core.quotePath=false ls-tree -r --name-only "$HEAD_SHA" -- "$item")"
    done
}

script_checks() {
    if [ "$MOVED" -eq 1 ]; then
        guarded "$SELF moved here from $BASE_SELF" "$SELF"
    fi
    if [ -n "$BASE_SELF" ] && [ "$(git show "$BASE:$BASE_SELF" | without_table)" != "$(git show "$HEAD_SHA:$SELF" | without_table)" ]; then
        guarded "$SELF changed outside its table" "$SELF"
    fi
    IFS=, read -ra GUARDED <<< "$GUARDED_FILES"
    for path in ${GUARDED[@]+"${GUARDED[@]}"}; do
        path="${path%\?}"
        # Without a script on the base this is the first run, and copy and configuration need no tag. After it, a new file
        # counts as a change: a config that takes precedence over the one in use weakens a check by being added.
        [ -n "$BASE_SELF" ] || git cat-file -e "$BASE:$path" 2> /dev/null || continue
        git diff --quiet "$BASE" "$HEAD_SHA" -- "$path" || guarded "$path changed" "$path"
    done
    weakenings neon analyser-baseline "$ANALYSER_BASELINE"
    weakenings json lint-baseline "$LINT_BASELINE"
    weakenings lines type-baseline "$KEYED_BASELINES"
    weakenings comments secret-scan-ignores "$SECRET_SCAN_IGNORE"
    weakenings manifest script "$AUDIT_MANIFEST,$JS_MANIFEST"
    weakenings budgets script "$BUNDLE_BUDGETS"
}

if [ "$MODE" = "--guard" ]; then
    script_checks
    [ "$CHECKS_FAILED" -eq 0 ] || exit 1
    echo "Script: $SELF and the guarded scripts are unchanged outside the table, or their changes are tagged."
    exit 0
fi

FAILED=0
ERRORS=$(mktemp)
trap 'rm -f "$ERRORS"' EXIT

echo "Ratchets against $REMOTE/$BASE_BRANCH (merge base ${BASE:0:9}, head ${HEAD_SHA:0:9})"
if [ -z "$BASE_SELF" ]; then
    echo "$SELF is not on the merge base: this is its first run, so every row is a new row."
fi
printf '%-38s %4s %7s %7s %7s  %s\n' "ratchet" "may" "base" "head" "change" "result"

while read -r name direction method paths spec; do
    [ -n "$name" ] || continue
    [ "$name" != "script" ] || fail "a row cannot be named script: that name is the tag for a change to the script itself"
    [ "$direction" = "max" ] || [ "$direction" = "min" ] || fail "$name: the second column is max or min, not $direction"
    expanded=$(expand "$paths" - 2> "$ERRORS") || fail "$name: $(cat "$ERRORS")"
    IFS=, read -ra files <<< "$expanded"
    written_spec="$spec"
    spec=$(resolve_spec "$spec" - 2> "$ERRORS") || fail "$name: $(cat "$ERRORS")"

    added=1
    redefined=0
    reworded=0
    base_definition=""
    base_method="$method"
    base_spec="$spec"
    base_files=(${files[@]+"${files[@]}"})
    base_line=$(awk -v row="$name" '$1 == row { print; exit }' <<< "$BASE_TABLE")
    if [ -n "$base_line" ]; then
        added=0
        read -r _ base_direction base_method base_paths base_spec <<< "$base_line"
        base_expanded=$(expand "$base_paths" "$BASE_CONFIG" 2> "$ERRORS") || fail "$name: $(cat "$ERRORS") on the merge base"
        IFS=, read -ra base_files <<< "$base_expanded"
        base_written_spec="$base_spec"
        base_spec=$(resolve_spec "$base_spec" "$BASE_CONFIG" 2> "$ERRORS") || fail "$name: $(cat "$ERRORS") on the merge base"
        base_definition="$base_direction $base_method $base_expanded $base_spec"
        [ "$base_definition" = "$direction $method $expanded $spec" ] || redefined=1
        [ "$base_direction $base_method $base_paths $base_written_spec" = "$direction $method $paths $written_spec" ] || reworded=1
    fi

    status=0
    after=$(count "$HEAD_SHA" "$method" "$spec" ${files[@]+"${files[@]}"} 2> "$ERRORS") || status=$?
    [ "$status" -ne 4 ] || fail "$name: $(cat "$ERRORS")"
    [ "$status" -ne 3 ] || fail "$name: $(cat "$ERRORS") at the head. A list, file or key moved: update its row in $SELF, or mark the path with ? when it may be missing"
    [ "$status" -eq 0 ] || fail "cannot count $name at the head: $(cat "$ERRORS")"

    # A count reads only the files of its row, so a row with the same definition over files that did not change
    # counts the same on the merge base.
    status=0
    if [ "$added" -eq 0 ] && [ "$redefined" -eq 0 ] && [ "${#files[@]}" -gt 0 ] \
        && git diff --quiet "$BASE" "$HEAD_SHA" -- "${files[@]%\?}" 2> /dev/null; then
        before="$after"
    else
        before=$(count "$BASE" "$base_method" "$base_spec" ${base_files[@]+"${base_files[@]}"} 2> "$ERRORS") || status=$?
        if [ "$status" -ne 0 ] && [ "$status" -ne 4 ] && [ "$BASE_OLDER" -eq 1 ] && [ "$redefined" -eq 1 ]; then
            # The row is already a redefinition, which takes its own tag: compare the two trees with the head's definition.
            status=0
            before=$(count "$BASE" "$method" "$spec" ${files[@]+"${files[@]}"} 2> "$ERRORS") || status=$?
        fi
    fi
    [ "$status" -ne 4 ] || fail "$name: $(cat "$ERRORS")"
    [ "$status" -eq 0 ] || [ "$status" -eq 3 ] || [ "$added" -eq 1 ] || fail "cannot count $name at the merge base: $(cat "$ERRORS")"
    [ "$status" -eq 0 ] || before=0
    [[ "$before" =~ ^[0-9]+$ && "$after" =~ ^[0-9]+$ ]] || fail "$name did not count to a number ($before, $after)"

    change=$((after - before))
    if [ "$direction" = "max" ]; then
        worse=$((change > 0))
        allowed_way="down"
    else
        worse=$((change < 0))
        allowed_way="up"
    fi
    result="ok"
    allowed=""

    if [ "$added" -eq 1 ]; then
        result="new row"
    elif [ "$worse" -eq 1 ]; then
        IFS=, read -ra touched <<< "${expanded//\?/}"
        allowed=$(overrides "$name" ${touched[@]+"${touched[@]}"})
        if [ "$allowed_way" = "down" ] && [ "$before" -eq 0 ] && ! in_list "$name" "$OVERRIDE_AT_ZERO"; then
            allowed=""
            result="FAILS"
            FAILED=1
        elif [ -n "$allowed" ]; then
            result="allowed"
        else
            result="FAILS"
            FAILED=1
        fi
    fi

    if [ "$redefined" -eq 1 ] && [ "$result" != "FAILS" ]; then
        allowed=$(overrides "$name" "$SELF")
        [ -n "$allowed" ] || [ "$reworded" -eq 1 ] || allowed=$(overrides script "$SELF" "$SELF_CONFIG")
        if [ -n "$allowed" ]; then
            result="redefined, allowed"
        else
            result="redefined, FAILS"
            FAILED=1
        fi
    fi

    printf '%-38s %4s %7s %7s %+7d  %s\n' "$name" "$allowed_way" "$before" "$after" "$change" "$result"
    if [ "$redefined" -eq 1 ]; then
        printf '                                         was: %s\n' "$base_definition"
        printf '                                         now: %s\n' "$direction $method $expanded $spec"
    fi
    [ -z "$allowed" ] || printf '%s\n' "$allowed"
done <<< "$RATCHETS"

while read -r name direction method paths spec; do
    [ -n "$name" ] || continue
    ! awk -v row="$name" '$1 == row { found = 1 } END { exit !found }' <<< "$RATCHETS" || continue
    expanded=$(expand "$paths" "$BASE_CONFIG" 2> "$ERRORS") || fail "removed row $name: $(cat "$ERRORS") on the merge base"
    IFS=, read -ra files <<< "$expanded"
    spec=$(resolve_spec "$spec" "$BASE_CONFIG" 2> "$ERRORS") || fail "removed row $name: $(cat "$ERRORS") on the merge base"

    status=0
    before=$(count "$BASE" "$method" "$spec" ${files[@]+"${files[@]}"} 2> "$ERRORS") || status=$?
    [ "$status" -ne 4 ] || fail "removed row $name: $(cat "$ERRORS")"
    if [ "$status" -ne 0 ] && [ "$BASE_OLDER" -eq 1 ]; then
        before="?"
    else
        [ "$status" -eq 0 ] || [ "$status" -eq 3 ] || fail "cannot count the removed row $name at the merge base: $(cat "$ERRORS")"
        [ "$status" -eq 0 ] || before=0
    fi

    allowed=""
    if [ "$direction" = "max" ] && [ "$before" = 0 ]; then
        result="removed at 0"
    else
        allowed=$(overrides "$name" "$SELF")
        if [ -n "$allowed" ]; then
            result="removed, allowed"
        else
            result="removed, FAILS without [ratchet: $name] <reason> in a commit that touches $SELF"
            FAILED=1
        fi
    fi

    printf '%-38s %4s %7s %7s %7s  %s\n' "$name" "-" "$before" "-" "-" "$result"
    [ -z "$allowed" ] || printf '%s\n' "$allowed"
done <<< "$BASE_TABLE"

echo
script_checks

if git cat-file -e "$HEAD_SHA:${CAPS_FILE%\?}" 2> /dev/null; then
    KEYS=$(git show "$HEAD_SHA:${CAPS_FILE%\?}" | json_count "keys ." 2> "$ERRORS") || fail "cannot read the keys of $CAPS_FILE: $(cat "$ERRORS")"
    while read -r key; do
        [ -n "$key" ] || continue
        if ! awk -v row="cap-$key" '$1 == row { found = 1 } END { exit !found }' <<< "$RATCHETS"; then
            echo "Caps: the key $key in $CAPS_FILE has no row cap-$key, so nothing stops it going up. FAILS: add the row"
            CHECKS_FAILED=1
        fi
    done <<< "$KEYS"
fi

OUTSIDE=$(uncovered "$HEAD_SHA")
if [ -n "$OUTSIDE" ]; then
    echo "Coverage: these tracked source files lie outside every path the rows count. FAILS: add the folder to SOURCE_PATHS, TEST_PATHS or FRONTEND_PATHS in $SELF, or to UNCOUNTED_PATHS when it is deliberately not counted"
    printf '%s\n' "$OUTSIDE" | sed 's/^/  /'
    CHECKS_FAILED=1
fi

if [ "$FAILED" -ne 0 ]; then
    echo "A ratchet moved the wrong way, or a row was redefined or removed. A row that is at 0 takes no override unless it is in OVERRIDE_AT_ZERO: fix the entries. Other rows can be explained in a commit that touches that row's files, or this script for a redefined or removed row:"
    echo "  [ratchet: <name>] <reason>"
fi
if [ "$FAILED" -ne 0 ] || [ "$CHECKS_FAILED" -ne 0 ]; then
    echo "A tag counts only at the START OF A LINE of a commit message: the subject line counts, the middle of a line does not. A squash keeps only the tags written in the squash message: list every [ratchet: ...] line again."
    # A tag inside a line is the usual reason an override does not apply: name the commits that hold one.
    MISPLACED=$(for commit in $(git log --no-merges --format=%h "$BASE..$HEAD_SHA"); do
        git log -1 --format=%B "$commit" | { grep -E '\[ratchet: [^]]+\]' || [ $? -eq 1 ]; } | { grep -v -E '^\[ratchet: ' || [ $? -eq 1 ]; } | awk -v c="$commit" 'NR == 1 { print "  " c ": " substr($0, 1, 100) }'
    done | awk 'NR <= 5')
    if [ -n "$MISPLACED" ]; then
        echo "These commits hold a [ratchet: ...] tag inside a line, which is no override (move it to the start of its own line):"
        printf '%s\n' "$MISPLACED"
    fi
fi

[ "$FAILED" -eq 0 ] && [ "$CHECKS_FAILED" -eq 0 ]
