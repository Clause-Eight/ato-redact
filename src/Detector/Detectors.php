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
     * @param list<string>|null $ids null for all
     *
     * @return list<Detector>
     */
    public static function create(?array $ids = null): array
    {
        $available = self::available();
        $ids ??= array_keys($available);

        return array_map(static function (string $id) use ($available): Detector {
            if (! isset($available[$id])) {
                throw new \InvalidArgumentException(\sprintf('Unknown detector "%s"; available: %s.', $id, implode(', ', array_keys($available))));
            }

            return new $available[$id]();
        }, $ids);
    }
}
