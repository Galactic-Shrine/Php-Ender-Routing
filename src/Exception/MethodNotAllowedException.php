<?php

declare(strict_types=1);

namespace GalacticShrine\Ender\Routing\Exception;

final class MethodNotAllowedException extends \RuntimeException implements \GalacticShrine\Translation\Contracts\TranslatableExceptionInterface {

    /**
     * @param list<string> $Methods [EN] Allowed methods for the response's Allow header.
     *                              [FR] Méthodes autorisées à inclure dans l'en-tête Allow de la réponse.
     */
    public function __construct(public readonly array $Methods) {

        parent::__construct('Method not allowed.');
    }

    public function GetTranslatableMessage(): \GalacticShrine\Translation\Contracts\TranslatableMessage {

        return new \GalacticShrine\Translation\Contracts\TranslatableMessage(
            'ender.http.method_not_allowed',
            [],
            'Method Not Allowed',
            'http',
        );
    }
}
