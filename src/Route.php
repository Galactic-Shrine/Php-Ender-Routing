<?php

declare(strict_types=1);

namespace GalacticShrine\Ender\Routing;

use GalacticShrine\Translation\Contracts\ExceptionMessages;

final readonly class Route {

    private string $Pattern;
    /** @var list<string> */
    private array $Names;

    /**
     * @param list<string> $Methods [EN] HTTP methods accepted by this route.
     *                              [FR] Méthodes HTTP acceptées par cette route.
     */
    public function __construct(
        public array $Methods,
        public string $Path,
        public \Closure $Handler,
        public ?string $Name = null,
    ) {

        if ($Path === '' || $Path[0] !== '/') {

            throw ExceptionMessages::Attach(
                new \InvalidArgumentException('Route must start with /.'),
                'ender.routing.path_invalid',
            );
        }
        $Parts = preg_split('/(\{[A-Za-z_][A-Za-z0-9_]*\})/', $Path, -1, PREG_SPLIT_DELIM_CAPTURE);
        if ($Parts === false) {

            throw ExceptionMessages::Attach(
                new \InvalidArgumentException('Invalid route pattern.'),
                'ender.routing.pattern_invalid',
            );
        }
        $Pattern = '';
        $Names = [];

        foreach ($Parts as $Part) {

            if (preg_match('/\A\{([A-Za-z_][A-Za-z0-9_]*)\}\z/D', $Part, $Match)) {

                if (in_array($Match[1], $Names, true)) {

                    throw ExceptionMessages::Attach(
                        new \InvalidArgumentException('Duplicate route parameter.'),
                        'ender.routing.parameter_duplicate',
                    );
                }
                $Names[] = $Match[1];
                $Pattern .= '([^/]+)';
            } else {

                $Pattern .= preg_quote($Part, '~');
            }
        }

        $this->Names = $Names;
        $this->Pattern = '~\A' . $Pattern . '\z~D';
    }

    /**
     * @return array<string, string>|null [EN] Decoded path parameters, or null when the path does not match.
     *                                    [FR] Paramètres de chemin décodés, ou null si le chemin ne correspond pas.
     */
    public function MatchPath(string $Path): ?array {

        if (!preg_match($this->Pattern, $Path, $Values)) {

            return null;
        }

        $Params = [];
        foreach ($this->Names as $Index => $Name) {

            $Params[$Name] = rawurldecode($Values[$Index + 1]);
        }

        return $Params;
    }

    private static function AssertQuery(array $Values, int $Depth = 0): void {

        if ($Depth > 16) {

            throw ExceptionMessages::Attach(
                new \InvalidArgumentException('URL query nesting too deep.'),
                'ender.routing.query_too_deep',
            );
        }

        foreach ($Values as $Value) {

            if (is_array($Value)) {

                self::AssertQuery($Value, $Depth + 1);
            } elseif ($Value !== null && (!is_scalar($Value) || is_float($Value) && !is_finite($Value))) {

                throw ExceptionMessages::Attach(
                    new \InvalidArgumentException('URL query values must be finite scalars, arrays or null.'),
                    'ender.routing.query_invalid',
                );
            }
        }
    }

    /**
     * @param array<string, mixed> $Parameters [EN] Path parameters, optional query values and _fragment.
     *                                         [FR] Paramètres du chemin, valeurs de requête facultatives et _fragment.
     */
    public function Generate(array $Parameters): string {

        $Path = $this->Path;
        foreach ($this->Names as $Name) {

            if (!isset($Parameters[$Name]) || !is_scalar($Parameters[$Name])) {

                throw ExceptionMessages::Attach(
                    new \InvalidArgumentException('Missing route parameter: ' . $Name),
                    'ender.routing.parameter_missing',
                );
            }
            $Path = str_replace('{' . $Name . '}', rawurlencode((string) $Parameters[$Name]), $Path);
        }

        $Query = array_diff_key($Parameters, array_fill_keys($this->Names, true));
        $Fragment = $Query['_fragment'] ?? null;
        unset($Query['_fragment']);

        if ($Fragment !== null && !is_scalar($Fragment)) {

            throw ExceptionMessages::Attach(
                new \InvalidArgumentException('URL fragment must be scalar.'),
                'ender.routing.fragment_invalid',
            );
        }

        self::AssertQuery($Query);
        $Encoded = http_build_query($Query, '', '&', PHP_QUERY_RFC3986);

        return $Path . ($Encoded === '' ? '' : '?' . $Encoded)
            . ($Fragment === null ? '' : '#' . rawurlencode((string) $Fragment));
    }
}
