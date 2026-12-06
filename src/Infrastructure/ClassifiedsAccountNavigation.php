<?php

declare(strict_types=1);

namespace Cms89\Classifieds\Infrastructure;

use App\Identity\Contracts\MemberNavigationProvider;
use App\Plugins\Contracts\PluginManager;
use Cms89\Classifieds\ClassifiedsPlugin;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Contracts\Translation\TranslatorInterface;

#[AutoconfigureTag('app.member_navigation')]
final readonly class ClassifiedsAccountNavigation implements MemberNavigationProvider
{
    public function __construct(private PluginManager $plugins, private TranslatorInterface $translations)
    {
    }

    public function links(): array
    {
        if (!$this->plugins->isEnabled(ClassifiedsPlugin::ID)) {
            return [];
        }
        $locale = $this->plugins->settings(ClassifiedsPlugin::ID)['locale'];

        return [[
            'label' => $this->translations->trans('board.mine', domain: 'classifieds', locale: $locale),
            'route' => 'cms89_classifieds_mine',
        ]];
    }
}
