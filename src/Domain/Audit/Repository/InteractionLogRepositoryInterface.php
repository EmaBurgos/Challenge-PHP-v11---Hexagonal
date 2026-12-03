<?php

declare(strict_types=1);

namespace Domain\Audit\Repository;

use Domain\Audit\Entity\InteractionLog;

interface InteractionLogRepositoryInterface
{
    public function save(InteractionLog $log): InteractionLog;
}
