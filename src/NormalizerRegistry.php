<?php

/*
 * This file is part of package ang3/php-normalizer
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Ang3\Component\Normalizer;

/**
 * Normalizers by name, e.g. to normalize values with normalizers chosen by a configuration.
 */
final class NormalizerRegistry
{
    /**
     * @var array<string, NormalizerInterface>
     */
    private array $normalizers = [];

    /**
     * @param iterable<NormalizerInterface> $normalizers
     */
    public function __construct(iterable $normalizers = [])
    {
        foreach ($normalizers as $normalizer) {
            $this->add($normalizer);
        }
    }

    /**
     * Adds a normalizer, replacing the one of the same name.
     */
    public function add(NormalizerInterface $normalizer): self
    {
        $this->normalizers[$normalizer->name()] = $normalizer;

        return $this;
    }

    public function has(string $name): bool
    {
        return isset($this->normalizers[$name]);
    }

    /**
     * @throws \OutOfBoundsException when no normalizer has this name
     */
    public function get(string $name): NormalizerInterface
    {
        return $this->normalizers[$name] ?? throw new \OutOfBoundsException(sprintf('No normalizer named "%s" (available: "%s").', $name, implode('", "', array_keys($this->normalizers))));
    }

    /**
     * @return array<string, NormalizerInterface>
     */
    public function all(): array
    {
        return $this->normalizers;
    }

    /**
     * @param array<array-key, mixed> $options
     */
    public function normalize(string $name, mixed $value, array $options = []): mixed
    {
        return $this->get($name)->normalize($value, $options);
    }
}
