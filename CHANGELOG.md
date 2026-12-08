# Changelog

## v3.0.0 (2026-12-08)

### Dependency compatibility

- Require Componenta Auth 4, Auth Session 2 and Auth Session HTTP 3, including
  the CSRF 4 browser transport. Upgrade the authentication packages together;
  the previous Auth 3 and Session HTTP 2 dependency families are incompatible.
- Require `componenta/identity ^1.1.1`. The test matrix covers Clock 1.2 and 2.

### Correctness

- Preserve the current recovery-code batch when preparing the new JSON response
  fails. The manager's optional preparation callback runs before persistence.

### Migration

- Custom RecoveryCodeManagerInterface implementations must accept and honor the
  optional third preparation callback argument before replacing the batch.

- Recovery-code regeneration require an explicit
  `FactorManagementGuard` with an authoritative session registry, account
  admission, session-bound CSRF and a bounded assurance policy.
- Add the subject-lock table described in [UPGRADING.md](UPGRADING.md) before deploying the database adapter.

## v2.0.0 (2026-10-10)

### Dependency compatibility
- Upgrade required `componenta/auth-session-http` from `^1.0` to `^2.0.1`; this adopts `componenta/http-csrf-middleware ^3.0` transitively.
- Keep the single-use recovery-code authentication public contracts while sharing Componenta Auth sessions and their existing issuer.
- Update the main branch alias to `2.0.x-dev`.

### Migration
- Update the browser session transport and CSRF middleware as a compatible set; this major release cannot be installed with the old session-http 1.x family.
- Unsafe CSRF-protected browser operations require valid Origin/Referer and token validation; no permissive fallback is introduced.
- Verify actual session, account and CSRF flows after updating on PHP 8.4 / 8.5.

### Verification
- The release workflow checks Composer metadata, dependency advisories, PHPStan, and PHPUnit on PHP 8.4 and 8.5 before it publishes the stable GitHub tag.
