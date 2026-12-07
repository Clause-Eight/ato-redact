<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Detector;

final class Detectors
{
    /** @return array<string, class-string<Detector>> */
    public static function available(): array
    {
        return [
            'email' => Email::class,
            'iban' => Iban::class,
            'card' => Card::class,
            'ro-cnp' => RoCnp::class,
            'bg-egn' => BgEgn::class,
            'hu-tax-id' => HuTaxId::class,
            'hu-taj' => HuTaj::class,
        ];
    }

    /**
     * @param list<string>|null  $ids    detectors to run, built-in or custom; null for all
     * @param iterable<Detector> $custom detectors added by the app, run after the built-in ones
     *
     * @return list<Detector>
     */
    public static function create(?array $ids = null, iterable $custom = []): array
    {
        $all = array_map(static fn (string $class): Detector => new $class(), self::available());
        foreach ($custom as $detector) {
            $id = $detector->id();
            if (isset($all[$id])) {
                throw new \InvalidArgumentException(\sprintf('Detector id "%s" of %s is already used by %s.', $id, $detector::class, $all[$id]::class));
            }
            $all[$id] = $detector;
        }

        if ($ids === null) {
            return array_values($all);
        }

        return array_map(static function (string $id) use ($all): Detector {
            if (! isset($all[$id])) {
                throw new \InvalidArgumentException(\sprintf('Unknown detector "%s"; available: %s.', $id, implode(', ', array_keys($all))));
            }

            return $all[$id];
        }, $ids);
    }
}
