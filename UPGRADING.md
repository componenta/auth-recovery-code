# Auth 4 upgrade: recovery-code serialization

The database adapter now requires `auth_recovery_code_subject_locks` in addition
to `auth_recovery_codes`. Apply a generated application migration matching the
appropriate reference schema in `resources/schema` **before deploying the new
adapter**. Existing code hashes and batches need no conversion. This repository
does not generate or apply the application's migrations.

The stable subject row serializes regeneration and revocation, including the
first batch. Do not periodically delete lock rows: that can create two different
mutex rows for the same subject while transactions are running. Custom table
names can be supplied through `table` and `subjectLockTable`; the database prefix
applies to both.

`remaining()` reads from the writer. Regeneration must be called within a short
transaction, without network calls or user interaction. Concurrent requests for
the same subject are serialized; only the last committed batch remains active.
An earlier response can therefore contain an already-superseded batch. The UI
should prevent duplicate regeneration submissions and never merge code batches.

The bundled HTTP regeneration handler also requires the explicit
`FactorManagementGuard`. Use an authoritative session registry, a shared
`AuthenticationAdmission`, a CSRF key and a bounded `AssuranceRequirement` for an
existing permitted factor. Bootstrap and replacement policies are application
choices, not an implicit allow for any authenticated session.

Custom `RecoveryCodeManagerInterface` implementations must accept the optional
third `?Closure $prepare` argument of `regenerate()` and invoke it once with the
proposed batch before modifying persistent state. If preparation throws, the
current batch must remain unchanged. The callback must only stage output; never
publish a response or modify recovery state inside it. After preparation, commit
the replacement atomically. Failed database writes also require discarding the
staged response. Ordinary callers that omit the callback keep their original
call syntax.
