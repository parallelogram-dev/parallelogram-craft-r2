<?php

declare(strict_types=1);

namespace parallelogram\r2\test\Unit;

use craft\events\RegisterComponentTypesEvent;
use parallelogram\r2\Fs;
use parallelogram\r2\Plugin;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(Plugin::class)]
#[Group('unit')]
final class PluginTest extends TestCase
{
    #[Test]
    public function offersTheR2FilesystemType(): void
    {
        $event = new RegisterComponentTypesEvent(['types' => ['craft\fs\Local']]);

        Plugin::registerFilesystemType($event);

        static::assertSame(['craft\fs\Local', Fs::class], $event->types);
    }
}
