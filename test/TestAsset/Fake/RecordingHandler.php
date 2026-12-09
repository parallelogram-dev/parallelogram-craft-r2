<?php

declare(strict_types=1);

namespace parallelogram\r2\test\TestAsset\Fake;

use Aws\CommandInterface;
use Aws\Result;
use GuzzleHttp\Promise\Create;
use GuzzleHttp\Promise\PromiseInterface;
use LogicException;
use Psr\Http\Message\RequestInterface;

use function array_key_last;
use function array_shift;

/**
 * An SDK handler that answers each command from a queue of results and keeps
 * every request it was given, so tests can read what would have gone to R2.
 *
 * @internal
 */
final class RecordingHandler
{
    /**
     * @var list<array{command: string, request: RequestInterface}>
     */
    public array $calls = [];

    /**
     * @var list<Result>
     */
    private array $results;

    /**
     * @param list<Result> $results One per command, in order; an empty result once the queue runs out.
     */
    public function __construct(array $results = [])
    {
        $this->results = $results;
    }

    /**
     * @return list<string>
     */
    public function commandNames(): array
    {
        $names = [];

        foreach ($this->calls as $call) {
            $names[] = $call['command'];
        }

        return $names;
    }

    public function lastRequest(): RequestInterface
    {
        $last = array_key_last($this->calls);

        if (null === $last) {
            throw new LogicException('No command has been sent.');
        }

        return $this->calls[$last]['request'];
    }

    public function __invoke(CommandInterface $command, RequestInterface $request): PromiseInterface
    {
        $this->calls[] = [
            'command' => $command->getName(),
            'request' => $request,
        ];

        return Create::promiseFor(array_shift($this->results) ?? new Result());
    }
}
