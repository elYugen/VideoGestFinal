<?php

namespace App\Services\Social\Exceptions;

/** Trop de requêtes : limite de débit atteinte. */
class RateLimitedException extends ConnectorException {}
