#!/usr/bin/env bash
# Applies the common mylisterhub repo settings (merge options, Main Branch ruleset, Actions, team access) to a repo.
# Usage: scripts/setup-repo.sh [OWNER/REPO]   (defaults to the current checkout's repo)
set -euo pipefail

repo=${1:-$(gh repo view --json nameWithOwner -q .nameWithOwner)}
ruleset="$(cd "$(dirname "$0")/.." && pwd)/.github/repo-settings/ruleset.json"

echo "Merge settings"
gh api -X PATCH "repos/$repo" --silent \
  -F allow_squash_merge=true -F allow_merge_commit=true -F allow_rebase_merge=true \
  -F allow_auto_merge=false -F delete_branch_on_merge=true -F allow_update_branch=true \
  -f squash_merge_commit_title=PR_TITLE -f squash_merge_commit_message=COMMIT_MESSAGES \
  -f merge_commit_title=PR_TITLE -f merge_commit_message=PR_BODY \
  -F has_issues=true -F has_projects=false -F has_wiki=false

echo "Actions workflow permissions"
gh api -X PUT "repos/$repo/actions/permissions/workflow" --silent \
  -f default_workflow_permissions=write -F can_approve_pull_request_reviews=true

name=$(jq -r .name "$ruleset")
echo "Ruleset: $name"
id=$(gh api "repos/$repo/rulesets" --jq ".[] | select(.source_type == \"Repository\" and .name == \"$name\") | .id")
if [[ -n $id ]]; then
  gh api -X PUT "repos/$repo/rulesets/$id" --input "$ruleset" --silent
else
  gh api -X POST "repos/$repo/rulesets" --input "$ruleset" --silent
fi

echo "Team access"
gh api -X PUT "orgs/${repo%%/*}/teams/mylisterhub-app/repos/$repo" -f permission=pull --silent

# Prompts need a terminal; without one (CI, piped) every question answers no.
tty=false; { exec 3</dev/tty; } 2>/dev/null && tty=true
ask() { $tty && read -r -u 3 -p "$1 [y/N] " a && [[ $a == [yY]* ]]; }

# File changes only happen in a checkout of the target repo, and never in the template itself.
root=$(cd "$(dirname "$0")/.." && pwd)
checkout=$(cd "$root" && gh repo view --json nameWithOwner -q .nameWithOwner 2>/dev/null || true)
in_checkout=false
[[ $checkout == "$repo" && $(gh api "repos/$repo" --jq .is_template) == false ]] && in_checkout=true
private_source=$(gh api "repos/$repo" --jq '.private and (.fork | not)')

# Usage: add_caller <name> <workflow file>, caller YAML on stdin.
add_caller() {
  local caller="$root/.github/workflows/$2" yaml s have exists=false
  yaml=$(cat)
  echo "$1"
  # Org secrets only reach private repos, and fork PRs are never reviewed.
  if ! $private_source; then echo "  skipped: public or forked repo"; return; fi
  if [[ ! -f $caller ]] && $in_checkout && ask "Add $1 (FmTod/workflows $2; uses FmTod org secrets)?"; then
    mkdir -p "$(dirname "$caller")"
    printf '%s\n' "$yaml" >"$caller"
    git -C "$root" add "$caller"
    git -C "$root" commit -qm "ci: add $1" -- "$caller"
    echo "  added and committed locally"
  fi
  # Outside a checkout of the target, the local file belongs to another repo.
  if $in_checkout; then
    [[ -f $caller ]] && exists=true
  else
    gh api "repos/$repo/contents/.github/workflows/$2" --silent 2>/dev/null && exists=true
  fi
  if $exists; then
    if ! have=$(gh secret list -R "$repo" --json name -q '.[].name' && gh api "repos/$repo/actions/organization-secrets" --jq '.secrets[].name'); then
      echo "WARN: could not list the secrets visible to $repo; check by hand that $1 can read them"
      return
    fi
    for s in TS_OAUTH_CLIENT_ID TS_OAUTH_SECRET CLIPROXY_API_KEY PR_AGENT_APP_ID PR_AGENT_APP_PRIVATE_KEY; do
      grep -qx "$s" <<<"$have" || echo "WARN: org secret $s not visible to $repo (public repo?); $1 will fail until it is"
    done
  else
    echo "  not added (see README to add it later)"
  fi
}

add_caller "PR Agent" pr-agent.yml <<'YAML'
name: PR Agent

on:
  pull_request:
    types: [opened, reopened, ready_for_review]
  issue_comment:
    types: [created]
  pull_request_review_comment:
    types: [created]

jobs:
  pr-agent:
    uses: FmTod/workflows/.github/workflows/pr-agent.yml@main
    secrets: inherit
    permissions:
      contents: read
YAML

add_caller "Open Code Review" ocr-review.yml <<'YAML'
name: Open Code Review

on:
  pull_request:
    types: [opened, reopened, ready_for_review]
  issue_comment:
    types: [created]

jobs:
  ocr-review:
    uses: FmTod/workflows/.github/workflows/ocr-review.yml@main
    secrets: inherit
    permissions:
      contents: read
YAML

echo "Done: $repo"

if $in_checkout && ask "Delete scripts/setup-repo.sh and .github/repo-settings/ (no re-sync needed)?"; then
  git -C "$root" rm -rqf scripts/setup-repo.sh .github/repo-settings
  rm -rf "$root/.github/repo-settings"
  git -C "$root" commit -qm "chore: remove repo setup files" -- scripts/setup-repo.sh .github/repo-settings
  echo "Removed and committed locally; push when ready."
fi
