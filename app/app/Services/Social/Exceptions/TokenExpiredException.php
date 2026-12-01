<?php

namespace App\Services\Social\Exceptions;

/** Jeton expiré ou révoqué : reconnexion nécessaire. */
class TokenExpiredException extends ConnectorException {}
