<?php

declare(strict_types=1);

namespace GalacticShrine\Ender\Routing;

use GalacticShrine\Ender\Routing\Exception\RouteNotFoundException;
use GalacticShrine\Ender\Routing\Exception\MethodNotAllowedException;

final class Router
{
    /** @var list<Route> */
    private array $Routes = [];
    /** @var array<string,Route> */
    private array $NamedRoutes = [];

    /** @param list<string> $Methods */
    public function Add(array $Methods, string $Path, \Closure $Handler, ?string $Name = null): void
    {
        if ($Methods === []) { throw new \InvalidArgumentException('Route requires a method.'); }
        $NormalizedMethods = array_values(array_unique(array_map('strtoupper', $Methods)));
        foreach ($NormalizedMethods as $Method) {
            if (!preg_match('/\A[A-Z]+\z/D', $Method)) { throw new \InvalidArgumentException('Invalid HTTP method.'); }
        }
        if ($Name !== null && ($Name === '' || isset($this->NamedRoutes[$Name]))) {
            throw new \InvalidArgumentException('Duplicate or invalid route name.');
        }
        $Route = new Route($NormalizedMethods, $Path, $Handler, $Name);
        $this->Routes[] = $Route;
        if ($Name !== null) { $this->NamedRoutes[$Name] = $Route; }
    }

    /** @return list<string> */
    public function AllowedMethods(string $Path): array
    {
        $Allowed = [];
        foreach ($this->Routes as $Route) {
            if ($Route->MatchPath($Path) === null) { continue; }
            $Allowed = [...$Allowed, ...$Route->Methods];
        }
        if (in_array('GET', $Allowed, true)) { $Allowed[] = 'HEAD'; }
        if ($Allowed !== []) { $Allowed[] = 'OPTIONS'; }
        return array_values(array_unique($Allowed));
    }

    public function Match(string $Method, string $Path): RouteMatch
    {
        $Normalized = strtoupper($Method);
        foreach ($this->Routes as $Route) {
            $Parameters = $Route->MatchPath($Path);
            if ($Parameters !== null && in_array($Normalized, $Route->Methods, true)) {
                return new RouteMatch($Route->Handler, $Parameters, $Route->Name, $Route->Path);
            }
        }
        if ($Normalized === 'HEAD') {
            foreach ($this->Routes as $Route) {
                $Parameters = $Route->MatchPath($Path);
                if ($Parameters !== null && in_array('GET', $Route->Methods, true)) {
                    return new RouteMatch($Route->Handler, $Parameters, $Route->Name, $Route->Path);
                }
            }
        }
        $Allowed = $this->AllowedMethods($Path);
        if ($Allowed !== []) { throw new MethodNotAllowedException($Allowed); }
        throw new RouteNotFoundException('No route found.');
    }

    /** @param array<string,scalar> $Parameters */
    public function Generate(string $RouteName, array $Parameters = []): string
    {
        return ($this->NamedRoutes[$RouteName] ?? throw new RouteNotFoundException('Unknown route name.'))
            ->Generate($Parameters);
    }
}
