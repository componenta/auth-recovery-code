<?php

declare(strict_types=1);

namespace Componenta\Auth\RecoveryCode;

final readonly class RecoveryCodeBatch implements \JsonSerializable
{
    /** @var non-empty-list<RecoveryCode> */
    public array $codes;

    /** @param non-empty-list<RecoveryCode> $codes */
    public function __construct(#[\SensitiveParameter] array $codes)
    {
        $this->codes = self::snapshot($codes);
    }

    /**
     * @param array<array-key, mixed> $codes
     * @return non-empty-list<RecoveryCode>
     */
    private static function snapshot(#[\SensitiveParameter] array $codes): array
    {
        if ($codes === [] || !array_is_list($codes)) {
            throw new \InvalidArgumentException('Recovery-code batch must be a non-empty list.');
        }

        $snapshot = [];
        $seen = [];
        foreach ($codes as $code) {
            if (!$code instanceof RecoveryCode) {
                throw new \InvalidArgumentException('Recovery-code batch contains an invalid code.');
            }

            $value = $code->toString();
            if (isset($seen[$value])) {
                throw new \InvalidArgumentException('Recovery-code batch contains duplicate codes.');
            }

            $seen[$value] = true;
            // Copy values rather than preserving references owned by the caller.
            $snapshot[] = $code;
        }

        return $snapshot;
    }

    /** @return array{codes: string} */
    public function __debugInfo(): array
    {
        return ['codes' => '[REDACTED]'];
    }

    /** @return array{codes: string} */
    #[\Override]
    public function jsonSerialize(): array
    {
        return $this->__debugInfo();
    }
}
