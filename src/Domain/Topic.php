<?php

declare(strict_types=1);

namespace Cms89\Classifieds\Domain;

use App\Shared\Error\UserFacingError;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'plugin_classifieds_topics')]
final class Topic
{
    public const string SLUG = '[a-z0-9]+(?:-[a-z0-9]+)*';
    public const int FIELD_LIMIT = 20;

    /** @var array<string, array{label: string, type: string, required: bool, choices: list<string>}> */
    #[ORM\Column(type: Types::JSON)]
    private array $fields = [];

    #[ORM\Version]
    #[ORM\Column(type: Types::INTEGER, options: ['default' => 1])]
    private int $version = 1;

    public function __construct(
        #[ORM\Id]
        #[ORM\Column(length: 80)]
        private string $slug,
        #[ORM\Column(length: 80)]
        private string $label,
        #[ORM\Column(length: 320)]
        private string $description = '',
        #[ORM\Column]
        private bool $active = true,
    ) {
        if (strlen($slug) > 80 || !preg_match('/\A'.self::SLUG.'\z/', $slug)) {
            throw new UserFacingError('Invalid topic slug.');
        }
        $this->revise($label, $description, $active);
    }

    public function getSlug(): string
    {
        return $this->slug;
    }

    public function getLabel(): string
    {
        return $this->label;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function isActive(): bool
    {
        return $this->active;
    }

    public function getVersion(): int
    {
        return $this->version;
    }

    /** @return array<string, TopicField> */
    public function getFields(): array
    {
        $fields = [];
        foreach ($this->fields as $key => $definition) {
            $fields[$key] = new TopicField($key, ...$definition);
        }

        return $fields;
    }

    public function revise(string $label, string $description, bool $active): void
    {
        $label = trim($label);
        $description = trim($description);
        if ('' === $label || mb_strlen($label) > 80 || mb_strlen($description) > 320) {
            throw new UserFacingError('Invalid topic label or description.');
        }

        $this->label = $label;
        $this->description = $description;
        $this->active = $active;
    }

    public function setField(TopicField $field): void
    {
        if (!isset($this->fields[$field->key]) && count($this->fields) >= self::FIELD_LIMIT) {
            throw new UserFacingError('A topic cannot have more than '.self::FIELD_LIMIT.' additional fields.');
        }

        $this->fields[$field->key] = $field->definition();
    }

    /**
     * @param array<string, string|null> $values
     * @param array<string, string>      $previous
     *
     * @return array<string, string>
     */
    public function normalizeValues(array $values, array $previous): array
    {
        if ([] !== array_diff_key($values, $this->fields)) {
            throw new UserFacingError('This topic does not define some of the submitted fields.');
        }

        $normalized = [];
        foreach ($this->getFields() as $key => $field) {
            $value = $field->normalize($values[$key] ?? null, $previous[$key] ?? null);
            if (null !== $value) {
                $normalized[$key] = $value;
            }
        }

        return $normalized;
    }
}
