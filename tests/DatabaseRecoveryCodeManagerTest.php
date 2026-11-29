<?php

declare(strict_types=1);

namespace Componenta\Auth\RecoveryCode\Tests;

use Componenta\Auth\RecoveryCode\DatabaseRecoveryCodeManager;
use Componenta\Auth\RecoveryCode\RecoveryCode;
use Componenta\Auth\RecoveryCode\RecoveryCodeBatch;
use Componenta\Auth\RecoveryCode\Tests\Support\SqliteDatabaseFixture;
use Componenta\Clock\FrozenClock;
use Componenta\Identity\Uuid;
use PHPUnit\Framework\TestCase;

final class DatabaseRecoveryCodeManagerTest extends TestCase
{
    public function testCodesAreHashedSingleUseAndRegenerationInvalidatesOldBatch(): void
    {
        self::requireSqlite();
        $database = SqliteDatabaseFixture::create();
        $manager = new DatabaseRecoveryCodeManager(
            $database,
            new FrozenClock('2030-01-01T00:00:00+00:00', 'UTC'),
        );
        $subject = Uuid::fromString(
            '018f6d5d-3f7a-7a9b-8c2f-123456789abc',
        );

        $first = $manager->regenerate($subject, 3);
        self::assertSame(3, $manager->remaining($subject));

        $row = $database->select()
            ->from('auth_recovery_codes')
            ->run()
            ->fetch();
        self::assertIsArray($row);
        $serialized = json_encode($row, JSON_THROW_ON_ERROR);
        self::assertStringNotContainsString(
            $first->codes[0]->toString(),
            $serialized,
        );

        self::assertTrue(
            $manager->consume($subject, $first->codes[0]),
        );
        self::assertFalse(
            $manager->consume($subject, $first->codes[0]),
        );
        self::assertSame(2, $manager->remaining($subject));

        $second = $manager->regenerate($subject, 2);
        self::assertSame(2, $manager->remaining($subject));
        self::assertFalse(
            $manager->consume($subject, $first->codes[1]),
        );
        self::assertTrue(
            $manager->consume($subject, $second->codes[0]),
        );
    }

    public function testFailedPreparationLeavesExistingCodesAndNeverActivatesProposedCodes(): void
    {
        self::requireSqlite();
        $manager = new DatabaseRecoveryCodeManager(
            SqliteDatabaseFixture::create(),
            new FrozenClock('2030-01-01T00:00:00Z', 'UTC'),
        );
        $subject = Uuid::fromString('018f6d5d-3f7a-7a9b-8c2f-123456789abc');
        $existing = $manager->regenerate($subject, 3);
        self::assertTrue($manager->consume($subject, $existing->codes[0]));
        $proposed = null;
        $failure = new \RuntimeException('Response preparation failed.');

        try {
            $manager->regenerate($subject, 2, static function (RecoveryCodeBatch $batch) use (&$proposed, $failure): void {
                $proposed = $batch;
                throw $failure;
            });
            self::fail('Preparation failure must be propagated.');
        } catch (\RuntimeException $observed) {
            self::assertSame($failure, $observed);
        }

        self::assertInstanceOf(RecoveryCodeBatch::class, $proposed);
        self::assertCount(2, $proposed->codes);
        self::assertSame(2, $manager->remaining($subject));
        foreach ($proposed->codes as $code) {
            self::assertFalse($manager->consume($subject, $code));
        }
        self::assertFalse($manager->consume($subject, $existing->codes[0]));
        self::assertTrue($manager->consume($subject, $existing->codes[1]));
        self::assertTrue($manager->consume($subject, $existing->codes[2]));
    }

    public function testSuccessfulPreparationAndCommitActivateExactlyThePreparedBatch(): void
    {
        self::requireSqlite();
        $manager = new DatabaseRecoveryCodeManager(
            SqliteDatabaseFixture::create(),
            new FrozenClock('2030-01-01T00:00:00Z', 'UTC'),
        );
        $subject = Uuid::fromString('018f6d5d-3f7a-7a9b-8c2f-123456789abc');
        $existing = $manager->regenerate($subject, 3);
        $prepared = [];
        $batch = $manager->regenerate($subject, 2, static function (RecoveryCodeBatch $candidate) use ($manager, $subject, &$prepared): void {
            self::assertSame(3, $manager->remaining($subject));
            foreach ($candidate->codes as $code) {
                $prepared[] = $code->toString();
            }
        });

        self::assertCount(2, $prepared);
        self::assertSame(2, $manager->remaining($subject));
        foreach ($existing->codes as $code) {
            self::assertFalse($manager->consume($subject, $code));
        }
        self::assertSame($prepared, array_map(static fn(RecoveryCode $code): string => $code->toString(), $batch->codes));
        foreach ($prepared as $code) {
            self::assertTrue($manager->consume($subject, RecoveryCode::fromString($code)));
        }
    }

    public function testPersistenceFailureAfterPreparationLeavesThePreviousBatchActive(): void
    {
        self::requireSqlite();
        $database = SqliteDatabaseFixture::create();
        $manager = new DatabaseRecoveryCodeManager(
            $database,
            new FrozenClock('2030-01-01T00:00:00Z', 'UTC'),
        );
        $subject = Uuid::fromString('018f6d5d-3f7a-7a9b-8c2f-123456789abc');
        $existing = $manager->regenerate($subject, 2);
        $database->execute(
            "CREATE TRIGGER reject_recovery_insert BEFORE INSERT ON auth_recovery_codes "
            . "BEGIN SELECT RAISE(ABORT, 'synthetic-recovery-insert-failure'); END",
        );
        $proposed = null;
        $failure = null;

        try {
            $manager->regenerate($subject, 3, static function (RecoveryCodeBatch $batch) use (&$proposed): void {
                $proposed = $batch;
            });
        } catch (\Throwable $observed) {
            $failure = $observed;
        }

        self::assertInstanceOf(\Throwable::class, $failure);
        $messages = [];
        do {
            $messages[] = $failure->getMessage();
            $failure = $failure->getPrevious();
        } while ($failure !== null);
        self::assertStringContainsString('synthetic-recovery-insert-failure', implode("\n", $messages));
        self::assertInstanceOf(RecoveryCodeBatch::class, $proposed);
        self::assertCount(3, $proposed->codes);
        self::assertSame(2, $manager->remaining($subject));
        foreach ($proposed->codes as $code) {
            self::assertFalse($manager->consume($subject, $code));
        }
        foreach ($existing->codes as $code) {
            self::assertTrue($manager->consume($subject, $code));
        }
    }

    private static function requireSqlite(): void
    {
        if (!extension_loaded('pdo_sqlite')) {
            self::markTestSkipped('pdo_sqlite is required.');
        }
    }
}
