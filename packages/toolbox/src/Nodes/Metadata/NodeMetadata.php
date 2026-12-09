<?php

namespace Agent1o1\Toolbox\Nodes\Metadata;

use Agent1o1\Toolbox\Nodes\Attributes\Integration;
use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use BackedEnum;
use LogicException;
use ReflectionAttribute;
use ReflectionClass;
use ReflectionMethod;
use ReflectionParameter;

/**
 * Everything a node's attributes say about it, read once per class.
 *
 * `NodeManifest` seeds this from the cache file, so a cached app never reads
 * attributes at run time.
 */
final class NodeMetadata
{
    /**
     * @var array<class-string, self>
     */
    private static array $resolved;

    public function __construct(
        public readonly string $class,
        public readonly string $type,
        public readonly string $name,
        public readonly string $description,
        public readonly ?string $category,
        public readonly ?BackedEnum $effect,
        public readonly ?Trigger $trigger,
        public readonly ?Integration $integration,
    ) {}

    /**
     * @param  class-string  $class
     */
    public static function for(string $class): self
    {
        self::$resolved ??= [];

        return self::$resolved[$class] ??= self::read($class);
    }

    /**
     * Whether the class is a node described by attributes.
     *
     * @param  class-string  $class
     */
    public static function describes(string $class): bool
    {
        if (isset(self::$resolved[$class])) {
            return true;
        }

        $reflection = new ReflectionClass($class);

        return ! $reflection->isAbstract() && $reflection->getAttributes(Node::class) !== [];
    }

    /**
     * Seeds the cache with metadata read earlier, such as from the cache file.
     */
    public static function remember(self $metadata): void
    {
        self::$resolved ??= [];
        self::$resolved[$metadata->class] = $metadata;
    }

    /**
     * Forgets everything read so far.
     */
    public static function flush(): void
    {
        self::$resolved = [];
    }

    /**
     * The name people see: "Slack: Add Reaction", or just the node's own name
     * outside an integration.
     */
    public function displayName(): string
    {
        return $this->integration === null ? $this->name : $this->integration->name.': '.$this->name;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'class' => $this->class,
            'type' => $this->type,
            'name' => $this->name,
            'description' => $this->description,
            'category' => $this->category,
            'effect' => $this->effect === null ? null : [$this->effect::class, $this->effect->name],
            'trigger' => $this->trigger === null ? null : [
                'name' => $this->trigger->name,
                'description' => $this->trigger->description,
                'itemsPath' => $this->trigger->itemsPath,
                'pollMinutes' => $this->trigger->pollMinutes,
                'newestFirst' => $this->trigger->newestFirst,
            ],
            'integration' => $this->integration === null ? null : [
                'key' => $this->integration->key,
                'name' => $this->integration->name,
                'typePrefix' => $this->integration->typePrefix,
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $effect = null;

        if ($data['effect'] !== null) {
            [$enum, $case] = $data['effect'];
            $effect = constant($enum.'::'.$case);
        }

        return new self(
            class: $data['class'],
            type: $data['type'],
            name: $data['name'],
            description: $data['description'],
            category: $data['category'],
            effect: $effect,
            trigger: $data['trigger'] === null ? null : new Trigger(...$data['trigger']),
            integration: $data['integration'] === null ? null : new Integration(...$data['integration']),
        );
    }

    /**
     * A node that extends another node inherits the parent's effect, category
     * and trigger settings, and replaces only the ones it gives itself.
     *
     * @param  class-string  $class
     */
    private static function read(string $class): self
    {
        $reflection = new ReflectionClass($class);
        $own = $reflection->getAttributes(Node::class)[0]
            ?? throw new LogicException("[{$class}] has no #[Node] attribute.");
        $node = new Node(...[
            ...array_intersect_key(self::inheritedArguments($reflection->getParentClass(), Node::class), array_flip(['effect', 'category'])),
            ...self::namedArguments($own),
        ]);
        $triggerArguments = self::inheritedArguments($reflection, Trigger::class);
        $integration = self::inherited($reflection, Integration::class);

        return new self(
            class: $class,
            type: $node->type ?? TypeNamer::typeFor($class, $integration),
            name: $node->name,
            description: $node->description,
            category: $node->category instanceof BackedEnum ? (string) $node->category->value : ($node->category ?? $integration?->key),
            effect: $node->effect,
            trigger: $triggerArguments === [] ? null : new Trigger(...$triggerArguments),
            integration: $integration,
        );
    }

    /**
     * The arguments written in an attribute on the class and its parents,
     * nearer classes winning.
     *
     * @param  ReflectionClass<object>|false  $reflection
     * @param  class-string  $attribute
     * @return array<string, mixed>
     */
    private static function inheritedArguments(ReflectionClass|false $reflection, string $attribute): array
    {
        if ($reflection === false) {
            return [];
        }

        $own = $reflection->getAttributes($attribute)[0] ?? null;

        return [
            ...self::inheritedArguments($reflection->getParentClass(), $attribute),
            ...($own === null ? [] : self::namedArguments($own)),
        ];
    }

    /**
     * The arguments written in an attribute, keyed by parameter name.
     *
     * @param  ReflectionAttribute<object>  $attribute
     * @return array<string, mixed>
     */
    private static function namedArguments(ReflectionAttribute $attribute): array
    {
        $parameters = array_map(
            fn (ReflectionParameter $parameter): string => $parameter->getName(),
            (new ReflectionMethod($attribute->getName(), '__construct'))->getParameters(),
        );
        $named = [];

        foreach ($attribute->getArguments() as $key => $value) {
            $named[is_int($key) ? $parameters[$key] : $key] = $value;
        }

        return $named;
    }

    /**
     * @template T of object
     *
     * @param  ReflectionClass<object>  $reflection
     * @param  class-string<T>  $attribute
     * @return T|null
     */
    private static function attribute(ReflectionClass $reflection, string $attribute): ?object
    {
        return ($reflection->getAttributes($attribute)[0] ?? null)?->newInstance();
    }

    /**
     * The attribute on the class or its nearest parent that has it.
     *
     * @template T of object
     *
     * @param  ReflectionClass<object>  $reflection
     * @param  class-string<T>  $attribute
     * @return T|null
     */
    private static function inherited(ReflectionClass $reflection, string $attribute): ?object
    {
        for ($current = $reflection; $current !== false; $current = $current->getParentClass()) {
            if (($found = self::attribute($current, $attribute)) !== null) {
                return $found;
            }
        }

        return null;
    }
}
