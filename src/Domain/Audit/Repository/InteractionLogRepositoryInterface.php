<?php

declare(strict_types=1);

namespace Domain\Audit\Repository;

use Domain\Audit\Entity\InteractionLog;

/**
 * Puerto de salida: persistencia del registro de interacciones.
 */
interface InteractionLogRepositoryInterface
{
    /**
     * Guarda el registro y lo devuelve con su ID asignado.
     */
    public function save(InteractionLog $log): InteractionLog;
}
