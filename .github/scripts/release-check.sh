#!/usr/bin/env bash
#
# Release checks shared by CI and the release workflows, so the rules live in one place.
#
#   release-check.sh pr <ref> [<branch>]   On a release pull request into main, against <ref> (origin/main,
#                                          the last release):
#                                          - The branch is release/<release> (when <branch> is given).
#                                          - $plugin->release changed, and isn't one that's already tagged.
#                                          - $plugin->version went up.
#                                          - CHANGES.md has a section, with notes, for the release.
#   release-check.sh next                  Before tagging main: the release isn't tagged yet and CHANGES.md
#                                          has notes for it. Prints the tag to create, v<release>.
#   release-check.sh tag <tag>             Before publishing: the tag is v<release>, it points at a commit on
#                                          origin/main, and CHANGES.md has notes for it.
#   release-check.sh notes <file>          Writes the release's CHANGES.md section to <file>.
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
        [ -n "$arg" ] || fail "usage: release-check.sh pr <ref> [<branch>]"
        branch=${3:-}

        basefile=$(git show "${arg}:version.php") || fail "can't read version.php at ${arg}"
        baserelease=$(release_of <<< "$basefile")
        baseversion=$(version_of <<< "$basefile")
        [ -n "$baserelease" ] || fail "version.php at ${arg} has no \$plugin->release"
        [ -n "$baseversion" ] || fail "version.php at ${arg} has no \$plugin->version"

        if [ -n "$branch" ] && [ "$branch" != "release/${release}" ]; then
            fail "Pull requests into main come from release/<release>: this is ${branch}, but version.php's release is ${release}, so the branch should be release/${release}."
        fi
        if [ "$release" = "$baserelease" ]; then
            fail "\$plugin->release is still ${release}, as on ${arg}. A release pull request sets it to the new release."
        fi
        if git rev-parse -q --verify "refs/tags/v${release}" > /dev/null; then
            fail "Release ${release} is already tagged (v${release}). Use a new release number."
        fi
        if [ "$version" -le "$baseversion" ]; then
            fail "\$plugin->version must go up for a release: ${version} here, ${baseversion} on ${arg}."
        fi
        check_notes
        echo "Release checks passed: release ${release}, version ${version} (${arg}: ${baserelease}, ${baseversion})."
        ;;

    next)
        if git rev-parse -q --verify "refs/tags/v${release}" > /dev/null; then
            fail "Release ${release} is already tagged (v${release}). Bump \$plugin->release in a release pull request first."
        fi
        check_notes
        echo "v${release}"
        ;;

    tag)
        [ -n "$arg" ] || fail "usage: release-check.sh tag <tag>"
        if [ "v${release}" != "$arg" ]; then
            fail "Tag ${arg} does not match version.php release ${release}"
        fi
        # The create-release workflow only tags main, but a tag pushed by hand or a manual run
        # can name any tag, and GitHub tag rulesets can't say which branch a tag points at.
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
        fail "usage: release-check.sh pr <ref> [<branch>] | next | tag <tag> | notes <file>"
        ;;
esac
