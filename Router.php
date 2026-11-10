<?php

declare(strict_types=1);

namespace GalacticShrine\Ender\Routing;

use GalacticShrine\Ender\Routing\Exception\RouteNotFoundException;
use GalacticShrine\Ender\Routing\Exception\MethodNotAllowedException;

final class Router
{
    /** @var list<Route> */
    private array $Routes = [];

    /** @param list<string> $Methods */
    public function Add(array $Methods, string $Path, \Closure $Handler): void
    {
        if ($Methods === []) { throw new \InvalidArgumentException('Route requires a method.'); }
        $NormalizedMethods = array_map('strtoupper', $Methods);
        foreach ($NormalizedMethods as $Method) {
            if (!preg_match('/\A[A-Z]+\z/D', $Method)) { throw new \InvalidArgumentException('Invalid HTTP method.'); }
        }
        $this->Routes[] = new Route($NormalizedMethods, $Path, $Handler);
    }

    public function Match(string $Method, string $Path): RouteMatch
    {
        $Allowed = [];
        foreach ($this->Routes as $Route) {
            $Parameters = $Route->MatchPath($Path);
            if ($Parameters === null) { continue; }
            if (in_array(strtoupper($Method), $Route->Methods, true)) {
                return new RouteMatch($Route->Handler, $Parameters);
            }
            $Allowed = [...$Allowed, ...$Route->Methods];
        }
        if ($Allowed !== []) { throw new MethodNotAllowedException(array_values(array_unique($Allowed))); }
        throw new RouteNotFoundException('No route found.');
    }
}
