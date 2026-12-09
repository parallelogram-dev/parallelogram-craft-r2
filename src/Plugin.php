<?php

declare(strict_types=1);

namespace parallelogram\r2;

use craft\base\Plugin as BasePlugin;
use craft\events\RegisterComponentTypesEvent;
use craft\services\Fs as FsService;
use Override;
use yii\base\Event;

/**
 * Parallelogram R2: a Cloudflare R2 filesystem type for Craft volumes.
 *
 * @api
 */
final class Plugin extends BasePlugin
{
    public string $schemaVersion = '0.1.0';

    public static function registerFilesystemType(RegisterComponentTypesEvent $event): void
    {
        $event->types[] = Fs::class;
    }

    #[Override]
    public function init(): void
    {
        parent::init();

        Event::on(
            FsService::class,
            FsService::EVENT_REGISTER_FILESYSTEM_TYPES,
            [self::class, 'registerFilesystemType'],
        );
    }
}
