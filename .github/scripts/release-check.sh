#!/usr/bin/env bash
#
# Release checks shared by CI (on every pull request) and the release workflow (on a tag),
# so a mistake fails the pull request instead of leaving a tag with no release.
#
#   release-check.sh pr <ref>          Checks against <ref>, the last release (origin/main):
#                                      - CHANGES.md has a section for version.php's release.
#                                      - If version.php's version changed, it went up.
#                                      - If the release changed, the version went up too, and
#                                        the release isn't one that's already tagged.
#   release-check.sh tag <tag>         The tag is v<release>, it points at a commit on origin/main,
#                                      and CHANGES.md has a section for it.
#   release-check.sh notes <file>      Writes the release's CHANGES.md section to <file>.
#
# Run from the repository root.

set -euo pipefail

# Reads $plugin->release or $plugin->version from a version.php given on stdin.
release_of() { sed -n "s/^\$plugin->release *= *'\(.*\)';.*/\1/p"; }
version_of() { sed -n 's/^\$plugin->version *= *\([0-9]*\);.*/\1/p'; }

fail() {
    echo "::error::$1"
    exit 1
}

release=$(release_of < version.php)
version=$(version_of < version.php)
[ -n "$release" ] || fail "version.php has no \$plugin->release"
[ -n "$version" ] || fail "version.php has no \$plugin->version"

# Prints the body of the "## <release>" section of CHANGES.md: everything up to the next "## ".
notes() {
    awk -v h="## $release" '
        $0 == h || index($0, h " ") == 1 { found = 1; next }
        found && /^## / { exit }
        found { print }
    ' CHANGES.md
}

check_notes() {
    if [ -z "$(notes | tr -d '[:space:]')" ]; then
        fail "CHANGES.md has no section for ${release}. Add a '## ${release} (YYYY-MM-DD)' heading with the changes."
    fi
}

mode=${1:-}
arg=${2:-}

case "$mode" in
    pr)
        [ -n "$arg" ] || fail "usage: release-check.sh pr <ref>"
        check_notes

        basefile=$(git show "${arg}:version.php") || fail "can't read version.php at ${arg}"
        baserelease=$(release_of <<< "$basefile")
        baseversion=$(version_of <<< "$basefile")

        if [ "$version" != "$baseversion" ] && [ "$version" -le "$baseversion" ]; then
            fail "\$plugin->version went down: ${version} here, ${baseversion} on ${arg}. It must only go up."
        fi
        if [ "$release" != "$baserelease" ]; then
            if [ "$version" -le "$baseversion" ]; then
                fail "\$plugin->release changed (${baserelease} → ${release}) but \$plugin->version didn't go up (${version})."
            fi
            if git rev-parse -q --verify "refs/tags/v${release}" > /dev/null; then
                fail "Release ${release} is already tagged (v${release}). Use a new release number."
            fi
        fi
        echo "Release checks passed: release ${release}, version ${version} (${arg}: ${baserelease}, ${baseversion})."
        ;;

    tag)
        [ -n "$arg" ] || fail "usage: release-check.sh tag <tag>"
        if [ "v${release}" != "$arg" ]; then
            fail "Tag ${arg} does not match version.php release ${release}"
        fi
        # GitHub tag rulesets can't say which branch a tag points at, so this is the guard
        # that only code merged into main gets released.
        if ! git merge-base --is-ancestor "${arg}^{commit}" origin/main; then
            fail "Tag ${arg} points at a commit that isn't on main. Release tags must be on main."
        fi
        check_notes
        echo "Release checks passed: tag ${arg} matches release ${release}."
        ;;

    notes)
        [ -n "$arg" ] || fail "usage: release-check.sh notes <file>"
        check_notes
        notes > "$arg"
        ;;

    *)
        fail "usage: release-check.sh pr <ref> | tag <tag> | notes <file>"
        ;;
esac
