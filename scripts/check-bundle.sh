#!/usr/bin/env bash
# Fails when the frontend bundle could carry a secret (standards: CI → bundle check).
#
# 1. No VITE_ variable whose name looks like a secret: Vite inlines every
#    import.meta.env.VITE_* value into the public JavaScript.
# 2. Gitleaks over the built bundle (public/build), so a key written into the
#    JavaScript or CSS by hand is found too.
#
# Usage: npm run build && scripts/check-bundle.sh [path to gitleaks]
set -euo pipefail

cd "$(dirname "$0")/.."
GITLEAKS="${1:-gitleaks}"
status=0

pattern='VITE_[A-Z0-9_]*(KEY|SECRET|TOKEN|PASSWORD|PASSWD|PRIVATE|CREDENTIAL|AUTH)[A-Z0-9_]*'
sources=(.env.example vite.config.js resources modules)
if hits=$(grep -rEno "$pattern" "${sources[@]}" --include='*.js' --include='*.ts' --include='*.vue' --include='*.blade.php' --include='.env.example' --include='vite.config.js' 2>/dev/null); then
    echo "::error title=Bundle check::VITE_ variables that look like secrets end up in the public bundle:"
    echo "$hits"
    status=1
fi

if [ ! -d public/build ]; then
    echo "::error title=Bundle check::public/build is missing – run npm run build first."
    exit 1
fi

if ! "$GITLEAKS" dir public/build --redact --no-banner --exit-code 1; then
    echo "::error title=Bundle check::Gitleaks found something that looks like a key in public/build."
    status=1
fi

[ "$status" -eq 0 ] && echo "Bundle check: no secrets found."
exit "$status"
