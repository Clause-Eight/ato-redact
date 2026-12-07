<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Detector;

/** ATO detector "pt-citizen-card": civil ID, its check digit, a two-character version and a Luhn-like check over the whole number (A=10). */
final class PtCitizenCard extends AbstractDetector
{
    public function id(): string
    {
        return 'pt-citizen-card';
    }

    public function pattern(): string
    {
        return '/\d{8} ?\d ?(?:[A-Z][A-Z0-9]|\d[A-Z]) ?\d/';
    }

    public function minDigits(): int
    {
        return 10;
    }

    public function normalize(string $candidate): string
    {
        return str_replace(' ', '', $candidate);
    }

    public function keywords(): array
    {
        return ['cartão de cidadão', 'cartao de cidadao', 'cartao cidadao', 'citizen card', 'citizen_card'];
    }

    // Source: AMA, "Validação de Número de Documento do Cartão de Cidadão", v1.0, 26 January 2009,
    // https://www.autenticacao.gov.pt/documents/10179/11463/Valida%C3%A7%C3%A3o+de+N%C3%BAmero+de+Documento+do+Cart%C3%A3o+de+Cidad%C3%A3o/0dbc446b-3718-41e5-b982-551a72f8b8a8
    public function valid(string $normalized): bool
    {
        if (\strlen($normalized) !== 12) {
            return false;
        }

        $sum = 0;
        for ($i = 0; $i < 12; ++$i) {
            $c = $normalized[$i];
            if ($c >= '0' && $c <= '9') {
                $v = (int) $c;
            } elseif ($c >= 'A' && $c <= 'Z' && ($i === 9 || $i === 10)) {
                $v = \ord($c) - 55;
            } else {
                return false;
            }
            if ((11 - $i) % 2 === 1) {
                $v *= 2;
                if ($v > 9) {
                    $v -= 9;
                }
            }
            $sum += $v;
        }

        return $sum % 10 === 0;
    }
}
