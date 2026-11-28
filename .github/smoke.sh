#!/usr/bin/env bash
# Smoke test for the published demo under its sub-folder (story 22). It only
# reads: nothing is signed in to and no form is sent.
#
#   bash .github/smoke.sh https://codelaunch.nl/fingerprint
#   bash .github/smoke.sh http://127.0.0.1:8023/fingerprint
set -euo pipefail

base="${1%/}"
case "$base" in
  http://*/* | https://*/*) ;;
  *) echo "Usage: smoke.sh <the demo's address with its sub-folder>"; exit 2 ;;
esac

fail() {
  echo "::error::$1"
  exit 1
}

curl --fail --silent --show-error --max-time 30 "$base/up" > /dev/null \
  || fail "$base/up does not answer."

# A guest is sent to the sign-in page, inside the sub-folder.
location=$(curl --silent --show-error --max-time 30 --head "$base/" | tr -d '\r' \
  | sed -n 's/^[Ll]ocation: //p')
[ "$location" = "$base/login" ] \
  || fail "$base/ leads to '$location', not to $base/login."

page=$(curl --fail --silent --show-error --max-time 30 "$base/login")

# Inertia puts the page's data in the HTML, as JSON or as an attribute.
echo "$page" | grep -Eq '("|&quot;)demo("|&quot;):true' \
  || fail "The sign-in page is not in demo mode."

echo "$page" | grep -q 'http-equiv="Content-Security-Policy"' \
  || fail "The page has no Content-Security-Policy meta tag (ADR 0005)."

script=$(echo "$page" | grep -Eo "$base/build/assets/[A-Za-z0-9._-]+\.js" | head -n 1 || true)
[ -n "$script" ] || fail "The page loads no script from $base/build."
curl --fail --silent --show-error --max-time 30 --output /dev/null "$script" \
  || fail "$script does not load."

# The built scripts carry the route addresses; they must include the sub-folder.
path="/${base#*://*/}"
found=""
for asset in $(echo "$page" | grep -Eo "$base/build/assets/[A-Za-z0-9._-]+\.js" | sort -u); do
  if curl --fail --silent --show-error --max-time 30 "$asset" | grep -q "$path/demo/enter"; then
    found="yes"
    break
  fi
done
[ -n "$found" ] || fail "No script on the sign-in page posts to $path/demo/enter."

picture=$(echo "$page" | sed -n 's/.*property="og:image" content="\([^"]*\)".*/\1/p' | head -n 1)
curl --fail --silent --show-error --max-time 30 --output /dev/null "$picture" \
  || fail "The share picture '$picture' does not load."

echo "Smoke test passed for $base."
