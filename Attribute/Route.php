<?php
declare(strict_types=1);
namespace GalacticShrine\Ender\Routing\Attribute;

/** A named endpoint. Registration remains explicit through framework.controllers. */
#[\Attribute(\Attribute::TARGET_METHOD | \Attribute::IS_REPEATABLE)]
final readonly class Route
{
    /** @param list<string> $methods */
    public function __construct(public string $path, public string $name, public array $methods = ['GET'])
    {
        if ($path === '' || !str_starts_with($path, '/') || $name === '' || $methods === [] || !array_is_list($methods)) {
            throw new \InvalidArgumentException('A route attribute requires a path, a unique name and HTTP methods.');
        }
        foreach ($methods as $method) {
            if (!is_string($method) || preg_match('/\A[A-Z]+\z/', $method) !== 1) {
                throw new \InvalidArgumentException('Route attribute methods must be uppercase HTTP methods.');
            }
        }
    }
}
