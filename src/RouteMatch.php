<?php

declare(strict_types=1);

namespace GalacticShrine\Ender\Routing;

final readonly class RouteMatch {

    /**
     * @param array<string, string> $Parameters [EN] Decoded values from the matched path.
     *                                          [FR] Valeurs décodées du chemin correspondant.
     */
    public function __construct(
        public \Closure $Handler,
        public array $Parameters,
        public ?string $Name = null,
        public ?string $Path = null,
    ) {
    }
}
