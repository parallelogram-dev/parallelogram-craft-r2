<?php

declare(strict_types=1);

namespace parallelogram\r2;

use Craft;
use craft\behaviors\EnvAttributeParserBehavior;
use craft\flysystem\base\FlysystemFs;
use craft\helpers\App;
use craft\web\View;
use League\Flysystem\FilesystemAdapter;
use Override;
use Twig\Error\LoaderError;
use Twig\Error\RuntimeError;
use Twig\Error\SyntaxError;
use yii\base\Exception;

use function is_string;
use function trim;

/**
 * A Cloudflare R2 bucket, or a subfolder of one, as a Craft filesystem.
 *
 * Every setting may reference an environment variable, and is nullable
 * because validation briefly replaces it with the variable's value, which is
 * null when the variable is unset. Files have URLs only when a public base
 * URL (the bucket's custom domain) is set, and Craft's own URL settings are
 * hidden in favour of it. R2 has no object ACLs, so nothing is sent about
 * visibility and there is no CDN to invalidate.
 *
 * @api
 */
final class Fs extends FlysystemFs
{
    protected static bool $showHasUrlSetting = false;

    protected static bool $showUrlSetting = false;

    public ?string $accessKeyId = '';

    /**
     * Needed unless an endpoint is set: it names the account's R2 endpoint.
     */
    public ?string $accountId = '';

    public ?string $bucket = '';

    /**
     * An S3 endpoint to use instead of `https://{accountId}.r2.cloudflarestorage.com`,
     * e.g. the account's EU jurisdiction endpoint.
     */
    public ?string $endpoint = '';

    /**
     * The bucket's custom domain, e.g. `https://cdn.example.com`. Files have
     * no URLs while it is empty.
     */
    public ?string $publicBaseUrl = '';

    public ?string $region = Account::DEFAULT_REGION;

    public ?string $secretAccessKey = '';

    /**
     * A folder within the bucket to treat as this filesystem's root, e.g.
     * `uploads`. It is added to the public base URL.
     */
    public ?string $subfolder = '';

    #[Override]
    public static function displayName(): string
    {
        return 'Cloudflare R2';
    }

    private static function parsed(?string $value): string
    {
        $parsed = App::parseEnv($value);

        return is_string($parsed) ? trim($parsed) : '';
    }

    /**
     * The settings that say how to reach R2, with their environment
     * references resolved.
     */
    public function account(): Account
    {
        return new Account(
            accountId: self::parsed($this->accountId),
            accessKeyId: self::parsed($this->accessKeyId),
            secretAccessKey: self::parsed($this->secretAccessKey),
            endpoint: self::parsed($this->endpoint),
            region: self::parsed($this->region),
        );
    }

    /**
     * @return array<string, string>
     */
    #[Override]
    public function attributeLabels(): array
    {
        return [
            ...parent::attributeLabels(),
            'accessKeyId'     => Craft::t('p-r2', 'Access Key ID'),
            'accountId'       => Craft::t('p-r2', 'Account ID'),
            'bucket'          => Craft::t('p-r2', 'Bucket'),
            'endpoint'        => Craft::t('p-r2', 'Endpoint'),
            'publicBaseUrl'   => Craft::t('p-r2', 'Public Base URL'),
            'region'          => Craft::t('p-r2', 'Region'),
            'secretAccessKey' => Craft::t('p-r2', 'Secret Access Key'),
            'subfolder'       => Craft::t('p-r2', 'Subfolder'),
        ];
    }

    /**
     * Validates the settings with their environment references resolved.
     *
     * @return array<array-key, array{'class': class-string, ...}|class-string>
     */
    #[Override]
    public function behaviors(): array
    {
        return [
            ...parent::behaviors(),
            'parser' => [
                'class'      => EnvAttributeParserBehavior::class,
                'attributes' => [
                    'accessKeyId',
                    'accountId',
                    'bucket',
                    'endpoint',
                    'publicBaseUrl',
                    'region',
                    'secretAccessKey',
                    'subfolder',
                ],
            ],
        ];
    }

    #[Override]
    public function getRootUrl(): ?string
    {
        return $this->location()->rootUrl();
    }

    /**
     * @throws Exception
     * @throws LoaderError
     * @throws RuntimeError
     * @throws SyntaxError When the settings template is broken.
     */
    #[Override]
    public function getSettingsHtml(): ?string
    {
        /** @var View $view Craft's view is always its web view, in console requests too. */
        $view = Craft::$app->getView();

        return $view->renderTemplate('p-r2/fsSettings', ['fs' => $this]);
    }

    /**
     * Craft reads `hasUrls` straight from the property and, with its setting
     * hidden, never stores it, so it follows the public base URL.
     */
    #[Override]
    public function init(): void
    {
        parent::init();

        $this->hasUrls = $this->location()->hasUrls();
    }

    /**
     * The settings that say where the files are, with their environment
     * references resolved.
     */
    public function location(): Location
    {
        return new Location(
            bucket: self::parsed($this->bucket),
            subfolder: self::parsed($this->subfolder),
            publicBaseUrl: self::parsed($this->publicBaseUrl),
        );
    }

    #[Override]
    protected function createAdapter(): FilesystemAdapter
    {
        $location = $this->location();

        return new R2Adapter(
            (new ClientFactory())->create($this->account()),
            $location->bucket,
            $location->prefix(),
            $this->visibility(),
        );
    }

    /**
     * @return array<array-key, mixed>
     */
    #[Override]
    protected function defineRules(): array
    {
        $rules   = parent::defineRules();
        $rules[] = [['accessKeyId', 'secretAccessKey', 'bucket'], 'required'];
        $rules[] = ['accountId', 'required', 'when' => static fn(self $fs): bool => '' === self::parsed($fs->endpoint)];

        return $rules;
    }

    #[Override]
    protected function invalidateCdnPath(string $path): bool
    {
        return false;
    }
}
