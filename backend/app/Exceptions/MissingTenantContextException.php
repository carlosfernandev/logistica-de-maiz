<?php

namespace App\Exceptions;

use RuntimeException;

class MissingTenantContextException extends RuntimeException
{
    public static function forModel(string $modelClass): self
    {
        return new self("No hay un contexto de tenant activo para operar sobre [{$modelClass}].");
    }
}
