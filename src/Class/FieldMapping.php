<?php

namespace Wexample\SymfonyDataSync\Class;

use Wexample\SymfonyDataSync\Enum\FieldDirection;

/**
 * A local field and the remote field it is kept in step with, which way
 * (`direction`); or only given when one side's item is created from the
 * other's, never compared after (`onCreate`): a value the other side holds
 * true at first and no longer once its own meaning drifts.
 */
final readonly class FieldMapping
{
    public function __construct(
        public string $localField,
        public string $remoteField,
        public FieldDirection $direction = FieldDirection::LocalToRemote,
        public bool $onCreate = false,
    ) {
    }
}
