<?php

declare(strict_types=1);

namespace GalacticShrine\Ender\Routing;

final readonly class Route
{
    private string $Pattern;
    /** @var list<string> */
    private array $Names;

    /** @param list<string> $Methods */
    public function __construct(
        public array $Methods,
        public string $Path,
        public \Closure $Handler,
        public ?string $Name = null,
    ) {
        if ($Path === '' || $Path[0] !== '/') { throw new \InvalidArgumentException('Route must start with /.'); }
        $Parts = preg_split('/(\{[A-Za-z_][A-Za-z0-9_]*\})/', $Path, -1, PREG_SPLIT_DELIM_CAPTURE);
        if ($Parts === false) { throw new \InvalidArgumentException('Invalid route pattern.'); }
        $Pattern = '';
        $Names = [];
        foreach ($Parts as $Part) {
            if (preg_match('/\A\{([A-Za-z_][A-Za-z0-9_]*)\}\z/D', $Part, $Match)) {
                if (in_array($Match[1], $Names, true)) { throw new \InvalidArgumentException('Duplicate route parameter.'); }
                $Names[] = $Match[1];
                $Pattern .= '([^/]+)';
            } else { $Pattern .= preg_quote($Part, '~'); }
        }
        $this->Names = $Names;
        $this->Pattern = '~\A' . $Pattern . '\z~D';
    }

    /** @return array<string,string>|null */
    public function MatchPath(string $Path): ?array
    {
        if (!preg_match($this->Pattern, $Path, $Values)) { return null; }
        $Params = [];
        foreach ($this->Names as $Index => $Name) { $Params[$Name] = rawurldecode($Values[$Index + 1]); }
        return $Params;
    }

    private static function AssertQuery(array $Values, int $Depth = 0): void
    {
        if ($Depth > 16) { throw new \InvalidArgumentException('URL query nesting too deep.'); }
        foreach ($Values as $Value) {
            if (is_array($Value)) { self::AssertQuery($Value, $Depth + 1); }
            elseif ($Value !== null && (!is_scalar($Value) || is_float($Value) && !is_finite($Value))) {
                throw new \InvalidArgumentException('URL query values must be finite scalars, arrays or null.');
            }
        }
    }

    /** @param array<string,mixed> $Parameters Route values plus optional query values and _fragment. */
    public function Generate(array $Parameters): string
    {
        $Path = $this->Path;
        foreach ($this->Names as $Name) {
            if (!isset($Parameters[$Name]) || !is_scalar($Parameters[$Name])) {
                throw new \InvalidArgumentException('Missing route parameter: ' . $Name);
            }
            $Path = str_replace('{' . $Name . '}', rawurlencode((string) $Parameters[$Name]), $Path);
        }
        $Query = array_diff_key($Parameters, array_fill_keys($this->Names, true));
        $Fragment = $Query['_fragment'] ?? null;
        unset($Query['_fragment']);
        if ($Fragment !== null && !is_scalar($Fragment)) { throw new \InvalidArgumentException('URL fragment must be scalar.'); }
        self::AssertQuery($Query);
        $Encoded = http_build_query($Query, '', '&', PHP_QUERY_RFC3986);
        return $Path . ($Encoded === '' ? '' : '?' . $Encoded) . ($Fragment === null ? '' : '#' . rawurlencode((string)$Fragment));
    }
}
