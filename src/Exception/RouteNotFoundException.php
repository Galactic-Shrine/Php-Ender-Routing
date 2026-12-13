<?php

declare(strict_types=1);

namespace GalacticShrine\Ender\Routing\Exception;

final class RouteNotFoundException extends \RuntimeException implements \GalacticShrine\Translation\Contracts\TranslatableExceptionInterface {

    use \GalacticShrine\Translation\Contracts\PublicException;
}
