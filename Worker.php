<?php

declare(strict_types=1);

namespace GalacticShrine\Ender\Worker;

use GalacticShrine\Ender\Messenger\MessageBus;
use GalacticShrine\Ender\Messenger\Transport\TransportInterface;
use Closure;
use Throwable;

/** Bounded cooperative worker. A real deployment needs durable transport and supervisor. */
final readonly class Worker
{
    /** @param (Closure(Throwable, \GalacticShrine\Ender\Messenger\Envelope): void)|null $OnError */
    public function __construct(
        private MessageBus $Messages,
        private ?Closure $OnError = null,
    ) {}

    /** @param (Closure(): bool)|null $ShouldStop */
    public function Run(TransportInterface $Transport, int $MaxMessages = 100, ?Closure $ShouldStop = null): WorkerReport
    {
        if ($MaxMessages < 1) { throw new \InvalidArgumentException('MaxMessages must be positive.'); }
        $Processed = 0;
        $Failed = 0;
        for ($Count = 0; $Count < $MaxMessages; ++$Count) {
            if ($ShouldStop !== null && $ShouldStop()) { break; }
            $Envelope = $Transport->Receive();
            if ($Envelope === null) { break; }
            try {
                if ($this->Messages->Dispatch($Envelope->Message) === 0) {
                    throw new \RuntimeException('No message handler registered.');
                }
                $Transport->Acknowledge($Envelope);
                ++$Processed;
            } catch (Throwable $Error) {
                $Transport->Reject($Envelope);
                ++$Failed;
                if ($this->OnError !== null) { ($this->OnError)($Error, $Envelope); }
            }
        }
        return new WorkerReport($Processed, $Failed);
    }
}
