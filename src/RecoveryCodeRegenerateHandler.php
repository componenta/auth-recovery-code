<?php

declare(strict_types=1);

namespace Componenta\Auth\RecoveryCode;

use Componenta\Auth\Http\JsonResponseBody;
use Componenta\Auth\Session\Http\FactorManagementGuard;
use Componenta\Identity\IdentityInterface;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

final readonly class RecoveryCodeRegenerateHandler implements
    RequestHandlerInterface
{
    public function __construct(
        private RecoveryCodeManagerInterface $codes,
        private ResponseFactoryInterface $responses,
        private FactorManagementGuard $guard,
        private int $count = 10,
    ) {}

    #[\Override]
    public function handle(
        #[\SensitiveParameter]
        ServerRequestInterface $request,
    ): ResponseInterface {
        if (($denial = $this->guard->check($request)) !== null) {
            return $denial;
        }

        $identity = $request->getAttribute(IdentityInterface::class);

        if (!$identity instanceof IdentityInterface) {
            return $this->responses->createResponse(401);
        }

        // Prepare the response before invalidating the user's previous batch.
        $response = $this->responses->createResponse(200)
            ->withHeader('Content-Type', 'application/json')
            ->withHeader('Cache-Control', 'no-store')
            ->withHeader('Pragma', 'no-cache');
        $this->codes->regenerate(
            $identity->uuid,
            $this->count,
            static function (#[\SensitiveParameter] RecoveryCodeBatch $batch) use ($response): void {
                JsonResponseBody::write($response, [
                    'codes' => array_map(
                        static fn(RecoveryCode $code): string => $code->toString(),
                        $batch->codes,
                    ),
                ]);
            },
        );

        return $response;
    }
}
