<?php

declare(strict_types=1);

namespace Dashworthy\Foundry\Tests\Fixtures;

use Dashworthy\Foundry\Data\Data;

final readonly class RenameWidgetData extends Data
{
    public function __construct(
        public Widget $widget,
        public string $name,
    ) {}
}
