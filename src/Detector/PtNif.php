<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Detector;

/** ATO detector "pt-nif": personal prefix (1, 2, 3 or 45) and a mod-11 check digit with weights 9 down to 2. */
final class PtNif extends AbstractDetector
{
    // Only personal ranges (Decreto-Lei n.º 14/2013, artigo 4.º): https://diariodarepublica.pt/dr/detalhe/decreto-lei/14-2013-257001
    private const WEIGHTS = [9, 8, 7, 6, 5, 4, 3, 2];

    public function id(): string
    {
        return 'pt-nif';
    }

    public function pattern(): string
    {
        return '/(?:[123]\d\d|45\d) ?\d{3} ?\d{3}/';
    }

    public function minDigits(): int
    {
        return 9;
    }

    public function normalize(string $candidate): string
    {
        return Check::digitsOnly($candidate);
    }

    /** About 3 in 100 random nine-digit numbers pass the check, so an unlabelled one is more likely something else. */
    public function policy(): Policy
    {
        return Policy::WithKeyword;
    }

    public function keywords(): array
    {
        return ['número de identificação fiscal', 'numero de identificacao fiscal', 'contribuinte', 'número de contribuinte', 'numero de contribuinte', 'nif_pt'];
    }

    public function valid(string $normalized): bool
    {
        $d = Check::digits($normalized);
        if ($d === null || \count($d) !== 9) {
            return false;
        }

        if ($d[0] < 1 || $d[0] > 4 || $d[0] === 4 && $d[1] !== 5) {
            return false;
        }

        $check = 11 - Check::weightedSum($d, self::WEIGHTS) % 11;

        return ($check >= 10 ? 0 : $check) === $d[8];
    }
}
