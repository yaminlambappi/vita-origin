#!/usr/bin/env bash
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT_DIR"

echo "============================================================"
echo " VITA-ORIGIN — PRE-LAUNCH AUTOMATED REGRESSION SUITE"
echo "============================================================"

echo "[1/3] Running Laravel Pint code style verification..."
./vendor/bin/pint --test

echo "[2/3] Running complete Pest Unit, Feature, ERP & QA Benchmark test suites..."
./vendor/bin/pest --colors=never

echo "[3/3] Verifying Vite production asset build..."
npm run build

echo "============================================================"
echo " ALL PRE-LAUNCH REGRESSION CHECKS PASSED (EXIT 0)"
echo "============================================================"
