<?php

declare(strict_types=1);

namespace GalacticShrine\Ender\Worker;

final readonly class WorkerReport
{
    public function __construct(public int $Processed, public int $Failed) {}
}
