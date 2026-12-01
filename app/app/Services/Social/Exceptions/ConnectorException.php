<?php

namespace App\Services\Social\Exceptions;

use RuntimeException;

/**
 * Erreur métier d'un connecteur. `errorCode` reprend le code de la plateforme quand il existe.
 */
class ConnectorException extends RuntimeException
{
    public function __construct(string $message, public readonly ?string $errorCode = null)
    {
        parent::__construct($message);
    }
}
