<?php

declare(strict_types=1);

namespace GalacticShrine\Ender\Routing\Exception;

final class MethodNotAllowedException extends \RuntimeException
{
    /** @param list<string> $Methods */
    public function __construct(public readonly array $Methods)
    {
        parent::__construct('Method not allowed.');
    }
}
