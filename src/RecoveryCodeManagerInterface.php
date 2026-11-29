<?php

declare(strict_types=1);

namespace Componenta\Auth\RecoveryCode;

use Componenta\Identity\UuidInterface;

interface RecoveryCodeManagerInterface
{
    /**
     * Generate and atomically replace a subject's recovery codes.
     * The optional preparation callback receives the proposed batch before
     * any persistent change. If it throws, this call must not alter the
     * current batch. The callback must only prepare output, not publish it
     * or modify recovery state. The proposed codes become usable only after
     * successful persistence; a failed call's output must be discarded.
     *
     * @param (\Closure(RecoveryCodeBatch): void)|null $prepare
     */
    public function regenerate(
        UuidInterface $subjectId,
        int $count = 10,
        #[\SensitiveParameter] ?\Closure $prepare = null,
    ): RecoveryCodeBatch;

    public function consume(
        UuidInterface $subjectId,
        #[\SensitiveParameter]
        RecoveryCode $code,
    ): bool;

    public function remaining(UuidInterface $subjectId): int;

    public function revokeAll(UuidInterface $subjectId): void;
}
