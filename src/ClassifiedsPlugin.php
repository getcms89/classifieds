<?php

declare(strict_types=1);

namespace Cms89\Classifieds;

use Cms89\Cms\Plugins\Contracts\AiModerationSettings;
use Cms89\Cms\Plugins\Contracts\PluginDefinition;
use Cms89\Cms\Plugins\Contracts\PluginProvider;
use Cms89\Cms\Shared\Error\UserFacingError;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('cms89.plugin')]
final class ClassifiedsPlugin implements PluginProvider
{
    public const string ID = 'classifieds';
    public const string LISTINGS_BLOCK = 'classifieds.listings';

    public function definition(): PluginDefinition
    {
        return new PluginDefinition(
            id: self::ID,
            name: 'Classifieds',
            package: 'cms89/classifieds', apiVersion: 3,
            description: 'Moderated listings with photos, expiry and private replies.',
            settingsRoute: 'admin_classifieds',
            stylesheets: ['bundles/cms89classifieds/classifieds.css'],
        );
    }

    public function normalizeSettings(array $settings): array
    {
        $defaults = ['title' => 'Classifieds', 'intro' => '', 'lifetime' => 45, 'currency' => 'EUR', 'locale' => 'en'] + AiModerationSettings::DEFAULTS;
        if ([] !== array_diff_key($settings, $defaults)) {
            throw new UserFacingError('Unknown classifieds setting.');
        }
        $settings += $defaults;
        if (!is_string($settings['title']) || '' === trim($settings['title']) || mb_strlen($settings['title']) > 120
            || !is_string($settings['intro']) || mb_strlen($settings['intro']) > 500) {
            throw new UserFacingError('Enter a board title and an optional introduction.');
        }
        if (!is_int($settings['lifetime']) || $settings['lifetime'] < 1 || $settings['lifetime'] > 365) {
            throw new UserFacingError('Choose a listing lifetime between 1 and 365 days.');
        }
        if (!is_string($settings['currency']) || !in_array($settings['currency'], ['EUR', 'USD', 'GBP', 'CAD', 'CHF'], true)
            || !in_array($settings['locale'], ['en', 'fr'], true)) {
            throw new UserFacingError('Choose a supported currency and language.');
        }
        AiModerationSettings::validate($settings);
        $settings['title'] = trim($settings['title']);
        $settings['intro'] = trim($settings['intro']);

        return $settings;
    }
}
