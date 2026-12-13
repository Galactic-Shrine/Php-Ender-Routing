<?php declare(strict_types=1);
namespace GalacticShrine\Ender\Routing\Attribute;

use GalacticShrine\Translation\Contracts\ExceptionMessages;

/**
 * [EN] Named endpoint on a discovered or explicitly registered action.
 * [FR] Point d'entrée nommé d'une action découverte ou inscrite explicitement.
 */
#[\Attribute(\Attribute::TARGET_METHOD | \Attribute::IS_REPEATABLE)]
final readonly class Route {

    /**
     * @param list<string> $methods [EN] Allowed HTTP methods in uppercase.
     *                              [FR] Méthodes HTTP autorisées en majuscules.
     */
    public function __construct(
        public string $path,
        public string $name,
        public array $methods = ['GET'],
    ) {

        if ($path === '' || !str_starts_with($path, '/') || $name === '' || $methods === [] || !array_is_list($methods)) {

            throw ExceptionMessages::Attach(
                new \InvalidArgumentException('A route attribute requires a path, a unique name and HTTP methods.'),
                'ender.routing.attribute_invalid',
            );
        }

        foreach ($methods as $Method) {

            if (!is_string($Method) || preg_match('/\A[A-Z]+\z/', $Method) !== 1) {

                throw ExceptionMessages::Attach(
                    new \InvalidArgumentException('Route attribute methods must be uppercase HTTP methods.'),
                    'ender.routing.method_invalid',
                );
            }
        }
    }
}
