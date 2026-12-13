<?php

declare(strict_types=1);

namespace GalacticShrine\Ender\Routing;

use GalacticShrine\Translation\Contracts\ExceptionMessages;
use GalacticShrine\Ender\Routing\Exception\RouteNotFoundException;
use GalacticShrine\Ender\Routing\Exception\MethodNotAllowedException;

final class Router {

    /** @var list<Route> */
    private array $Routes = [];

    /** @var array<string, Route> */
    private array $NamedRoutes = [];

    /**
     * @param list<string> $Methods [EN] Methods normalized before registration.
     *                              [FR] Méthodes normalisées avant l'enregistrement.
     */
    public function Add(array $Methods, string $Path, \Closure $Handler, ?string $Name = null): void {

        if ($Methods === []) {

            throw ExceptionMessages::Attach(
                new \InvalidArgumentException('Route requires a method.'),
                'ender.routing.method_required',
            );
        }

        $NormalizedMethods = array_values(array_unique(array_map('strtoupper', $Methods)));
        foreach ($NormalizedMethods as $Method) {

            if (!preg_match('/\A[A-Z]+\z/D', $Method)) {

                throw ExceptionMessages::Attach(
                    new \InvalidArgumentException('Invalid HTTP method.'),
                    'ender.routing.method_invalid',
                );
            }
        }

        if ($Name !== null && ($Name === '' || isset($this->NamedRoutes[$Name]))) {

            throw ExceptionMessages::Attach(
                new \InvalidArgumentException('Duplicate or invalid route name.'),
                'ender.routing.name_invalid_or_duplicate',
            );
        }

        $Route = new Route($NormalizedMethods, $Path, $Handler, $Name);
        $this->Routes[] = $Route;

        if ($Name !== null) {

            $this->NamedRoutes[$Name] = $Route;
        }
    }

    /**
     * @return list<string> [EN] Allowed methods, including implicit HEAD and OPTIONS when applicable.
     *                      [FR] Méthodes autorisées, dont HEAD et OPTIONS implicites le cas échéant.
     */
    public function AllowedMethods(string $Path): array {

        $Allowed = [];
        foreach ($this->Routes as $Route) {

            if ($Route->MatchPath($Path) === null) {

                continue;
            }
            $Allowed = [...$Allowed, ...$Route->Methods];
        }

        if (in_array('GET', $Allowed, true)) {

            $Allowed[] = 'HEAD';
        }
        if ($Allowed !== []) {

            $Allowed[] = 'OPTIONS';
        }

        return array_values(array_unique($Allowed));
    }

    /**
     * [EN] Search explicit routes first, then fall back from HEAD to GET.
     * [FR] Cherche d'abord les routes explicites, puis applique le repli de HEAD vers GET.
     */
    public function Match(string $Method, string $Path): RouteMatch {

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
        if ($Allowed !== []) {

            throw new MethodNotAllowedException($Allowed);
        }

        throw RouteNotFoundException::ForPublicMessage('ender.routing.not_found', 'Not Found', 'No route found.');
    }

    /**
     * @param array<string, mixed> $Parameters [EN] Path parameters and optional query and fragment values.
     *                                         [FR] Paramètres du chemin et valeurs facultatives de requête et de fragment.
     */
    public function Generate(string $RouteName, array $Parameters = []): string {

        return ($this->NamedRoutes[$RouteName] ?? throw RouteNotFoundException::ForPublicMessage('ender.routing.name_unknown',
            'The named route is unavailable.',
            'Unknown route name.',
        ))
            ->Generate($Parameters);
    }
}
