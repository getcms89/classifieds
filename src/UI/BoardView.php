<?php

declare(strict_types=1);

namespace Cms89\Classifieds\UI;

use App\Plugins\Contracts\PluginManager;
use App\Site\Contracts\SiteIdentityProvider;
use Cms89\Classifieds\ClassifiedsPlugin;
use Cms89\Classifieds\Domain\Topic;
use Cms89\Classifieds\Infrastructure\ListingRepository;
use Cms89\Classifieds\Infrastructure\TopicRepository;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final readonly class BoardView
{
    /** @param PluginManager $plugins plugin enablement and validated settings */
    public function __construct(
        private PluginManager $plugins,
        private ListingRepository $listings,
        private TopicRepository $topics,
        private UrlGeneratorInterface $urls,
        private RequestStack $requests,
        private ValidatorInterface $validator,
        private SiteIdentityProvider $site,
    ) {
    }

    /** @return array{title: string, intro: string, lifetime: int, currency: string, locale: string} */
    public function settings(): array
    {
        if (!$this->plugins->isEnabled(ClassifiedsPlugin::ID)) {
            throw new NotFoundHttpException();
        }

        return $this->plugins->settings(ClassifiedsPlugin::ID);
    }

    public function blockQuery(): BrowseQuery
    {
        $parameters = $this->requests->getCurrentRequest()?->query;
        if (null === $parameters) {
            return new BrowseQuery();
        }
        $query = new BrowseQuery(
            $parameters->getString('classifiedsSearch'),
            $parameters->getInt('classifiedsPage', 1),
            $parameters->getString('classifiedsPeriod'),
            $parameters->getString('classifiedsSort'),
            $parameters->getString('classifiedsSubject'),
        );
        if (count($this->validator->validate($query)) > 0) {
            return new BrowseQuery();
        }

        return $query;
    }

    public function collection(BrowseQuery $query, ?string $base = null, bool $preview = false): array
    {
        $settings = $this->settings();
        $base ??= $this->urls->generate('cms89_classifieds_index');
        $url = static fn (array $params): string => [] === $params
            ? $base
            : $base.(str_contains($base, '?') ? '&' : '?').http_build_query($params, arg_separator: '&', encoding_type: PHP_QUERY_RFC3986);

        $now = new \DateTimeImmutable();
        $timezone = $this->site->get()['timezone'] ?? 'UTC';
        $search = trim($query->classifiedsSearch);
        $since = $query->since($now, $timezone);
        $subject = '' !== $query->classifiedsSubject ? $query->classifiedsSubject : null;
        $results = $this->listings->browse($now, $search, $query->classifiedsPage, $since, 'oldest' === $query->classifiedsSort, $subject);
        $allTopics = $preview ? [] : $this->topics->all();
        $topicCounts = [] === $allTopics ? [] : $this->listings->topicCounts($now, $search, $since);
        $topics = array_filter($allTopics, static fn (Topic $topic): bool => $topic->isActive() || isset($topicCounts[$topic->getSlug()]) || $subject === $topic->getSlug());

        $params = $query->parameters(1);
        $active = [];
        foreach ([
            'classifiedsSearch' => $search,
            'classifiedsSubject' => $query->classifiedsSubject,
            'classifiedsPeriod' => $query->classifiedsPeriod,
        ] as $key => $value) {
            if ('' !== $value) {
                $label = ('classifiedsSubject' === $key ? $this->topics->find($value)?->getLabel() : null) ?? $value;
                $active[] = ['key' => $key, 'value' => $value, 'label' => $label, 'url' => $url($query->parameters(1, [$key]))];
            }
        }

        return [
            'board' => $settings, 'query' => $query, 'base' => $base, 'preview' => $preview,
            'topics' => $topics, 'hasTopics' => [] !== $allTopics, 'topicCounts' => $topicCounts,
            'activeFilters' => $active, 'timezone' => $timezone,
            'clearFilters' => $url(array_intersect_key($params, ['classifiedsSort' => true])),
            'listings' => $results['items'], 'total' => $results['total'],
            'pageCount' => max(1, (int) ceil($results['total'] / ListingRepository::PAGE_SIZE)),
            'previous' => $query->classifiedsPage > 1 ? $url($query->parameters($query->classifiedsPage - 1)) : null,
            'next' => $results['total'] > $query->classifiedsPage * ListingRepository::PAGE_SIZE ? $url($query->parameters($query->classifiedsPage + 1)) : null,
        ];
    }
}
