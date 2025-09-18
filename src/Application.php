<?php
declare(strict_types=1);

namespace Passafe;

use Symfony\Component\Console\Application as BaseApplication;

final class Application extends BaseApplication
{
    /**
     * Entfernt alle Standard-Commands von Symfony (list, help, completion, about, _complete).
     */
    protected function getDefaultCommands(): array
    {
        return [];
    } 
}

