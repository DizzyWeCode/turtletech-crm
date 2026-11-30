#!/usr/bin/env bash
set -euo pipefail

validator="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)/validate-skills.sh"
fixture=$(mktemp -d)
trap 'rm -rf "$fixture"' EXIT

mkdir -p "$fixture/.github/skills/example"
printf '%s\n' '---' 'name: example' 'description: Validator fixture' '---' > "$fixture/.github/skills/example/SKILL.md"
for agent in .ai .claude .codex .cursor .kilocode; do
    mkdir -p "$fixture/$agent"
    ln -s ../.github/skills "$fixture/$agent/skills"
done

cd "$fixture"

assert_valid() {
    if ! bash "$validator" > output.log 2>&1; then
        cat output.log
        echo "FAIL: $1"
        exit 1
    fi
}

assert_invalid() {
    if bash "$validator" > output.log 2>&1; then
        echo "FAIL: $1"
        exit 1
    fi
    if ! grep -Fq " - ./$2/SKILL.md" output.log; then
        cat output.log
        echo "FAIL: misplaced skill was not reported"
        exit 1
    fi
}

assert_valid 'canonical skills and agent symlinks should pass'

for dependency in node_modules vendor .git; do
    for parent in . packages/Webkul/Example packages/Webkul/Example/tools/deep; do
        directory="$parent/$dependency/tool/skills/example"
        mkdir -p "$directory"
        touch "$directory/SKILL.md"
    done
done

assert_valid 'dependency directories must be pruned at every depth'

for directory in misplaced packages/Webkul/Example/skills/example packages/Webkul/Example/node_modules-extra/example packages/Webkul/Example/vendor-extra/example; do
    mkdir -p "$directory"
    touch "$directory/SKILL.md"
    assert_invalid 'non-dependency skills outside the canonical source must fail' "$directory"
    rm "$directory/SKILL.md"
done

echo '[skills] validator regression tests passed'
