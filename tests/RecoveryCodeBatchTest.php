<?php

declare(strict_types=1);

namespace Componenta\Auth\RecoveryCode\Tests;

use Componenta\Auth\RecoveryCode\RecoveryCode;
use Componenta\Auth\RecoveryCode\RecoveryCodeBatch;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class RecoveryCodeBatchTest extends TestCase
{
    /** @return iterable<string, array{array<array-key, mixed>, string}> */
    public static function invalidBatches(): iterable
    {
        $first = RecoveryCode::fromBytes(str_repeat('a', 16));
        $duplicate = RecoveryCode::fromString(strtoupper($first->toString()));

        yield 'empty' => [[], 'Recovery-code batch must be a non-empty list.'];
        yield 'associative' => [['code' => $first], 'Recovery-code batch must be a non-empty list.'];
        yield 'sparse' => [[1 => $first], 'Recovery-code batch must be a non-empty list.'];
        yield 'raw string' => [[$first->toString()], 'Recovery-code batch contains an invalid code.'];
        yield 'null member' => [[$first, null], 'Recovery-code batch contains an invalid code.'];
        yield 'duplicate instance' => [[$first, $first], 'Recovery-code batch contains duplicate codes.'];
        yield 'duplicate value' => [[$first, $duplicate], 'Recovery-code batch contains duplicate codes.'];
    }

    /** @param array<array-key, mixed> $codes */
    #[DataProvider('invalidBatches')]
    public function testRejectsMalformedBatches(array $codes, string $message): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage($message);

        // Deliberately exercise the runtime contract, not only its PHPDoc.
        new RecoveryCodeBatch($codes);
    }

    public function testBatchOwnsItsListAndPreservesOrder(): void
    {
        $first = RecoveryCode::fromBytes(str_repeat('a', 16));
        $second = RecoveryCode::fromBytes(str_repeat('b', 16));
        $reference = $first;
        $input = [&$reference, $second];
        $batch = new RecoveryCodeBatch($input);
        $reference = $second;
        $input[1] = $first;

        self::assertSame([$first, $second], $batch->codes);
        $encoded = json_encode($batch, JSON_THROW_ON_ERROR);
        self::assertSame(['codes' => '[REDACTED]'], json_decode($encoded, true, flags: JSON_THROW_ON_ERROR));
    }
}
