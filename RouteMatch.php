<?php

declare(strict_types=1);

namespace GalacticShrine\Ender\Routing;

final readonly class RouteMatch
{
    /** @param array<string,string> $Parameters */
    public function __construct(public \Closure $Handler, public array $Parameters, public ?string $Name = null, public ?string $Path = null) {}
}
