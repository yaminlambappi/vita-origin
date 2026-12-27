# Upgrade Plan — Vita-Origin

**Purpose:** Track framework, dependency, and infrastructure upgrade paths (AGENTS §2.5).

**Status:** Dependency review required before release

2026-12-27 · The existing Composer lockfile returned 192 advisories across 37 packages. npm reported 18 vulnerabilities, including 3 critical. Both audits include development dependencies. These results supersede the historical baseline labels below. No dependency changed for the home hero editor. LamLab engineering should triage runtime exposure first, move affected locked packages to compatible patched releases in separate commits, check framework, upload validation and asset build compatibility, then repeat audits, the full suite and visual checks. Revert an unsuccessful upgrade with its matching lockfile and rebuild the previous release.

**Last reviewed:** 2026-12-27

---

## Current Stack (Phase 0 baseline)

| Component | Version | Status |
|---|---|---|
| PHP (host) | 8.4.27 | ✅ Current |
| PHP (composer) | ^8.2 | ✅ Current |
| Laravel | 12.0.1 | ✅ Current (latest major) |
| Livewire | 3.6.0 | ✅ Current |
| Vite | 5.3.1 | ✅ Current |
| Tailwind CSS | 3.4.4 | ✅ Current |
| Pest | 3.7.4 | ✅ Current |
| Node | (host version) | ✅ Check periodically |
| MySQL | (host version) | ✅ Check periodically |

---

## Dependency Audit

**Last run:** 2026-12-20 (Phase 0)

```bash
composer audit
npm audit
```

**Findings:** (Document any vulnerabilities or outdated packages here)

**Action required:** None for Phase 0

---

## Planned Upgrades

### None currently scheduled

**Next review:** After Phase 1 completion or Q1 2027 (whichever comes first)

---

## Upgrade Policy (from AGENTS §2.5)

**Process:**

1. **Identify upgrade:**
   - Security vulnerability discovered
   - Framework EOL approaching
   - Feature needed from newer version
   - Dependency conflict requiring upgrade

2. **Document upgrade plan:**
   - Current version → Target version
   - Breaking changes (review CHANGELOG, UPGRADE guides)
   - Test plan (full suite + visual regression)
   - Rollback plan (git revert, database restore if migrations)
   - Estimated effort and risk

3. **Execute in isolated commits:**
   - Upgrade in separate branch
   - Run full test suite
   - Run visual regression
   - Document any code changes required
   - Never mix upgrade with feature work

4. **Verify:**
   - All tests pass
   - No visual regressions
   - Build succeeds
   - Dev and staging environments tested
   - Rollback verified in isolated environment

5. **Document:**
   - Update this file with completed upgrade
   - Record any issues encountered
   - Update baseline if visual changes approved

---

## Example Upgrade Entry (Template)

### Laravel 12 → 13 (Future)

**Status:** Not started

**Trigger:** Laravel 13 released, Laravel 12 approaching EOL

**Breaking changes:**
- (Review official Laravel upgrade guide when available)
- (List specific changes affecting this codebase)

**Test plan:**
1. Create branch `upgrade/laravel-13`
2. Update `composer.json` dependencies
3. Run `composer update`
4. Review `UPGRADE.md` from Laravel
5. Update deprecated code
6. Run full test suite
7. Run visual regression
8. Test on dev environment
9. Test migrations on copy of staging DB

**Rollback plan:**
- Git: `git revert <commit>` or checkout previous commit
- Database: Restore from backup if migrations changed
- Dependencies: `composer install` from previous `composer.lock`

**Effort estimate:** 1–2 days + testing

**Risk:** Medium (major version upgrade)

**Assigned:** (Name/role)

**Completed:** (Date)

**Outcome:** (Success, issues encountered, etc.)

---

## Minor/Patch Upgrades

**Policy:** Apply minor and patch upgrades (e.g., 12.0.1 → 12.0.2) during regular maintenance windows.

**Process:**
1. Run `composer update` (or specific package)
2. Review CHANGELOG for any breaking changes (rare in patch releases)
3. Run test suite
4. Commit with message: `chore: upgrade <package> to <version>`

**Last minor/patch update:** 2026-12-20 (baseline capture; versions documented in REPO_AUDIT.md)

---

## Security Updates

**Policy:** Apply security updates immediately after verification in isolated environment.

**Process:**
1. Create hotfix branch
2. Apply security update
3. Run test suite
4. Merge to main/staging
5. Deploy to production (if approved)
6. Document in this file

**Security updates log:**
- None applied yet (baseline is current)

---

## Node/NPM Upgrades

**Current:** (Document Node and npm versions from host)

**Policy:** Keep Node LTS, upgrade npm as needed for security/features.

**Process:**
1. Check for outdated packages: `npm outdated`
2. Update `package.json` dependencies
3. Run `npm install`
4. Run `npm run build`
5. Test in browser
6. Commit `package.json` and `package-lock.json`

**Last npm update:** 2026-12-20 (baseline)

---

## Database Migrations

**Current:** 41 application migrations (see REPO_AUDIT.md §5)

**Policy:** New migrations only add; never alter production schema destructively without backup and rollback plan.

**Squash plan:** (Future consideration)
- After Phase 6 delivery, consider squashing pre-production migrations
- Document in separate migration plan
- Never squash after production deployment

---

## Infrastructure Upgrades

**Hosting:** (Document current hosting/infrastructure)

**PHP version:** 8.4.27
**MySQL version:** (Document)
**Redis version:** (Document if used)
**Queue/cache:** Database (see `.env.example`)

**Upgrade process:**
1. Test in staging with target versions
2. Schedule maintenance window
3. Backup database
4. Upgrade infrastructure
5. Deploy and verify
6. Rollback if issues

---

## Third-Party Service Upgrades

**Mail provider:** Log driver (dev), configure real provider for production
**Payment gateway:** None yet (feature flag off)
**SMS provider:** None yet (disabled)
**Analytics:** None yet (IDs empty)
**AI services:** Disabled (Gemini/Firebase keys empty)

**Policy:** Verify API version compatibility before enabling any third-party service.

---

## Upgrade History

### Baseline (2026-12-20)
- Captured current versions as Phase 0 baseline
- No upgrades performed (stack is current)

---

## Next Steps

1. **Monitor:** Set up automated dependency scanning (GitHub Dependabot, Snyk, or similar)
2. **Schedule:** Quarterly upgrade review (check for security updates, new major versions)
3. **Document:** Update this file with every upgrade

---

**Last updated:** 2026-12-20 (Phase 0 baseline)

