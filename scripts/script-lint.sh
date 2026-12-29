#!/usr/bin/env bash

# Runs ShellCheck over the shell scripts and actionlint over the workflows, with a committed baseline that only shrinks.
# Copy to scripts/script-lint.sh, next to keyed-baseline.sh.
#
#   bash scripts/script-lint.sh            fails on a finding the baseline lacks, and on a baseline line that is no longer found
#   bash scripts/script-lint.sh --write    drops the fixed lines from the baseline (it never adds one)
#   bash scripts/script-lint.sh --init     the first write of the baseline
#
# The guards are shell and YAML themselves: a quoting defect in one of them is a check that does not check. A tool that is missing,
# that stops with an error, that prints something this script cannot read, or a run that finds no file to lint, fails.

# >>> config: the project sets every value in this block
# The shell scripts: path patterns for "git ls-files", separated by spaces. Tracked files only.
SHELL_FILES="*.sh"
# The workflow folder of the host, linted with actionlint. Empty on a host without GitHub Actions: then only shellcheck runs.
WORKFLOW_DIR=".github/workflows"
# The committed baseline, one line per finding. Keep it under KEYED_BASELINES of ci-ratchets.sh, so the row type-baseline counts it.
LINT_BASELINE_FILE="baselines/script-lint.txt"
# The lowest severity shellcheck reports: error, warning, info or style.
SHELL_SEVERITY="style"
# <<< config

set -euo pipefail

case "${1:-}" in
    "" | --write | --init) ;;
    *)
        echo "Usage: bash scripts/script-lint.sh [--write | --init]" >&2
        exit 64
        ;;
esac
MODE="${1:-}"

HERE="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"

fail() {
    echo "Script lint: $1. FAILS" >&2
    exit 1
}

[ -r "$HERE/keyed-baseline.sh" ] || fail "cannot read $HERE/keyed-baseline.sh: it belongs next to this script"
command -v git > /dev/null 2>&1 || fail "git is not installed"
command -v shellcheck > /dev/null 2>&1 || fail "shellcheck is not installed: install the version the pipeline pins"

ROOT=$(git rev-parse --show-toplevel 2> /dev/null) || fail "this is not a git repository"
cd "$ROOT"

WORK=$(mktemp -d)
trap 'rm -rf "$WORK"' EXIT

set -f
# The patterns are split on spaces and reach git unexpanded.
# shellcheck disable=SC2086
git -c core.quotePath=false ls-files -- $SHELL_FILES > "$WORK/shell" || fail "git ls-files failed"
set +f
SHELLS=()
while IFS= read -r file; do
    [ ! -f "$file" ] || SHELLS+=("$file")
done < "$WORK/shell"
[ "${#SHELLS[@]}" -gt 0 ] || fail "no tracked file matches SHELL_FILES=\"$SHELL_FILES\", so nothing was linted"

: > "$WORK/findings"

# lint <name> <command...>: exit 0 is clean, exit 1 is findings; any other exit, or exit 1 without output, is a broken run. Every line
# must be a finding "file:line:column: message", so output this script cannot read never counts as clean.
lint() {
    local name="$1" status=0 bad
    shift
    "$@" > "$WORK/out" 2> "$WORK/err" || status=$?
    if [ "$status" -gt 1 ]; then
        cat "$WORK/out" "$WORK/err" >&2
        fail "$name stopped with exit $status, so its result is incomplete"
    fi
    if [ "$status" -eq 1 ] && [ ! -s "$WORK/out" ]; then
        cat "$WORK/err" >&2
        fail "$name failed without a finding"
    fi
    bad=$(awk 'NF && $0 !~ /^[^:]+:[0-9]+:[0-9]+: / { print }' "$WORK/out")
    if [ -n "$bad" ]; then
        printf '%s\n' "$bad" >&2
        fail "$name printed lines that are no findings"
    fi
    awk 'NF' "$WORK/out" >> "$WORK/findings"
}

# --norc: a .shellcheckrc could switch rules off without a trace in the baseline.
lint shellcheck shellcheck --norc --format=gcc --severity="$SHELL_SEVERITY" "${SHELLS[@]}"

FLOWS=()
if [ -n "$WORKFLOW_DIR" ]; then
    for file in "$WORKFLOW_DIR"/*.yml "$WORKFLOW_DIR"/*.yaml; do
        [ ! -f "$file" ] || FLOWS+=("$file")
    done
    [ "${#FLOWS[@]}" -gt 0 ] || fail "no workflow file in $WORKFLOW_DIR (set WORKFLOW_DIR=\"\" on a host without GitHub Actions)"
    command -v actionlint > /dev/null 2>&1 || fail "actionlint is not installed: install the version the pipeline pins"
    # -shellcheck names the binary, so the run: blocks are never skipped silently; pyflakes is off so the result does not depend on
    # whether the machine happens to have it.
    lint actionlint actionlint -no-color -oneline -shellcheck="$(command -v shellcheck)" -pyflakes= "${FLOWS[@]}"
fi

echo "Script lint: ${#SHELLS[@]} shell file(s) and ${#FLOWS[@]} workflow file(s)."
# Not quoted on purpose: an empty MODE adds no argument.
# shellcheck disable=SC2086
bash "$HERE/keyed-baseline.sh" "$LINT_BASELINE_FILE" $MODE --format lint -- cat "$WORK/findings"
