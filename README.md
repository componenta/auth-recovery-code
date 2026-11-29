# Componenta Auth Recovery Code

Single-use recovery codes for Componenta Auth 4.

Each recovery code contains 128 bits of CSPRNG entropy. Raw codes are returned
only when a new batch is generated; the database stores only domain-separated
SHA-256 hashes. Regenerating a batch invalidates all previous codes.

Recovery-code authentication is explicitly marked as recovery evidence and does
not claim phishing resistance.

## Requirements

PHP 8.4 or newer and the coordinated Componenta Auth 4 dependencies:
`componenta/auth ^4.0.0`, `componenta/auth-session ^2.0.0` and
`componenta/auth-session-http ^3.0.0`. The browser transport uses
`componenta/http-csrf-middleware ^4.0.0`. Unsafe CSRF-protected requests require
valid Origin/Referer evidence and an admitted CSRF token.

Upgrade these packages together. Session issuance uses the shared Componenta
Auth session APIs. See [CHANGELOG.md](CHANGELOG.md) for migration details.

See [UPGRADING.md](UPGRADING.md) for factor-management and storage migration requirements.

JSON response bodies use the shared `Componenta\Auth\Http\JsonResponseBody`.
Encoding and stream failures abort publication with sanitized exceptions;
credential lifecycle and compensation remain owned by the mechanism.

The regeneration endpoint stages the complete JSON body before replacing the
current recovery-code batch. If preparation fails, the manager leaves existing
codes unchanged. A response must not be delivered until regeneration returns
successfully; a later network delivery failure cannot be rolled back.

RecoveryCodeBatch requires a non-empty list of distinct RecoveryCode values.
It snapshots the list without retaining caller-owned references; malformed
or duplicate batches are rejected without exposing the submitted codes in
exception arguments. The manager separately enforces its issuance count limit.
