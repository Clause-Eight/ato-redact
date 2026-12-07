<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Detector;

final class Detectors
{
    /** The countries whose national numbers each detector finds. Detectors not listed work in every country. */
    private const COUNTRIES = [
        'at-social-insurance' => ['AT'],
        'at-tax-number' => ['AT'],
        'be-id-card' => ['BE'],
        'be-national-register' => ['BE'],
        'bg-egn' => ['BG'],
        'bg-id-card' => ['BG'],
        'bg-lnch' => ['BG'],
        'cy-id-card' => ['CY'],
        'cy-tic' => ['CY'],
        'cz-bank-account' => ['CZ'],
        'cz-birth-number' => ['CZ', 'SK'],
        'de-id-card' => ['DE'],
        'de-kvnr' => ['DE'],
        'de-pension' => ['DE'],
        'de-stnr' => ['DE'],
        'de-tax-id' => ['DE'],
        'ee-isikukood' => ['EE'],
        'es-cadastral-reference' => ['ES'],
        'es-ccc' => ['ES'],
        'es-cups' => ['ES'],
        'es-dni' => ['ES'],
        'es-nie' => ['ES'],
        'es-nss' => ['ES'],
        'fi-hetu' => ['FI'],
        'fi-veronumero' => ['FI'],
        'fr-id-card' => ['FR'],
        'fr-nir' => ['FR'],
        'fr-spi' => ['FR'],
        'gr-afm' => ['GR'],
        'gr-amka' => ['GR'],
        'gr-id-card' => ['GR'],
        'hr-mbo' => ['HR'],
        'hr-oib' => ['HR'],
        'hu-id-card' => ['HU'],
        'hu-personal-id' => ['HU'],
        'hu-taj' => ['HU'],
        'hu-tax-id' => ['HU'],
        'ie-eircode' => ['IE'],
        'ie-ppsn' => ['IE'],
        'it-fiscal-code' => ['IT'],
        'lt-asmens-kodas' => ['LT'],
        'lu-national-id' => ['LU'],
        'lv-personal-code' => ['LV'],
        'lv-personal-code-new' => ['LV'],
        'mt-id-card' => ['MT'],
        'nl-bsn' => ['NL'],
        'nl-id-card' => ['NL'],
        'nl-onderwijsnummer' => ['NL'],
        'pl-id-card' => ['PL'],
        'pl-nip' => ['PL'],
        'pl-nrb' => ['PL'],
        'pl-pesel' => ['PL'],
        'pl-regon' => ['PL'],
        'pt-citizen-card' => ['PT'],
        'pt-nif' => ['PT'],
        'pt-niss' => ['PT'],
        'ro-cei' => ['RO'],
        'ro-cnp' => ['RO'],
        'ro-id-card' => ['RO'],
        'se-personnummer' => ['SE'],
        'si-emso' => ['SI'],
        'si-tax-number' => ['SI'],
    ];

    /** Alternative codes: the EU writes Greece as EL. */
    private const COUNTRY_ALIASES = ['EL' => 'GR'];

    /**
     * In the order they run: containers that hold other values first (tokens, MRZ, URLs, cookies), then the
     * identifiers with their own check digit, then the broad ones that would claim a national number first.
     *
     * @return array<string, class-string<Detector>>
     */
    public static function available(): array
    {
        return [
            'jwt-personal' => JwtPersonal::class,
            'mrz' => Mrz::class,
            'linkedin-profile' => LinkedinProfile::class,
            'what3words' => What3words::class,
            'ga-client-id' => GaClientId::class,
            'meta-pixel-cookie' => MetaPixelCookie::class,
            'email' => Email::class,
            'iban' => Iban::class,
            'card' => Card::class,
            'at-social-insurance' => AtSocialInsurance::class,
            'at-tax-number' => AtTaxNumber::class,
            'be-id-card' => BeIdCard::class,
            'be-national-register' => BeNationalRegister::class,
            'bg-egn' => BgEgn::class,
            'bg-id-card' => BgIdCard::class,
            'bg-lnch' => BgLnch::class,
            'cy-id-card' => CyIdCard::class,
            'cy-tic' => CyTic::class,
            'cz-bank-account' => CzBankAccount::class,
            'cz-birth-number' => CzBirthNumber::class,
            'de-id-card' => DeIdCard::class,
            'de-kvnr' => DeKvnr::class,
            'de-pension' => DePension::class,
            'de-stnr' => DeStnr::class,
            'de-tax-id' => DeTaxId::class,
            'ee-isikukood' => EeIsikukood::class,
            'es-cadastral-reference' => EsCadastralReference::class,
            'es-ccc' => EsCcc::class,
            'es-cups' => EsCups::class,
            'es-dni' => EsDni::class,
            'es-nie' => EsNie::class,
            'es-nss' => EsNss::class,
            'fi-hetu' => FiHetu::class,
            'fi-veronumero' => FiVeronumero::class,
            'fr-id-card' => FrIdCard::class,
            'fr-nir' => FrNir::class,
            'fr-spi' => FrSpi::class,
            'gr-afm' => GrAfm::class,
            'gr-amka' => GrAmka::class,
            'gr-id-card' => GrIdCard::class,
            'hr-mbo' => HrMbo::class,
            'hr-oib' => HrOib::class,
            'hu-id-card' => HuIdCard::class,
            'hu-personal-id' => HuPersonalId::class,
            'hu-taj' => HuTaj::class,
            'hu-tax-id' => HuTaxId::class,
            'ie-eircode' => IeEircode::class,
            'ie-ppsn' => IePpsn::class,
            'it-fiscal-code' => ItFiscalCode::class,
            'lt-asmens-kodas' => LtAsmensKodas::class,
            'lu-national-id' => LuNationalId::class,
            'lv-personal-code' => LvPersonalCode::class,
            'lv-personal-code-new' => LvPersonalCodeNew::class,
            'mt-id-card' => MtIdCard::class,
            'nl-bsn' => NlBsn::class,
            'nl-id-card' => NlIdCard::class,
            'nl-onderwijsnummer' => NlOnderwijsnummer::class,
            'pl-id-card' => PlIdCard::class,
            'pl-nip' => PlNip::class,
            'pl-nrb' => PlNrb::class,
            'pl-pesel' => PlPesel::class,
            'pl-regon' => PlRegon::class,
            'pt-citizen-card' => PtCitizenCard::class,
            'pt-nif' => PtNif::class,
            'pt-niss' => PtNiss::class,
            'ro-cei' => RoCei::class,
            'ro-cnp' => RoCnp::class,
            'ro-id-card' => RoIdCard::class,
            'se-personnummer' => SePersonnummer::class,
            'si-emso' => SiEmso::class,
            'si-tax-number' => SiTaxNumber::class,
            'eu-vat' => EuVat::class,
            'iccid' => Iccid::class,
            'imei' => Imei::class,
            'passport' => Passport::class,
            'eu-phone' => EuPhone::class,
        ];
    }

    /**
     * @param list<string>|null  $ids       detectors to run, built-in or custom; null for all
     * @param iterable<Detector> $custom    detectors added by the app, run after the built-in ones
     * @param list<string>|null  $countries instead of $ids: the national detectors of these countries (ISO 3166 codes)
     *                                      and every detector that is not national, custom ones included
     *
     * @return list<Detector>
     */
    public static function create(?array $ids = null, iterable $custom = [], ?array $countries = null): array
    {
        if ($ids !== null && $countries !== null) {
            throw new \InvalidArgumentException('Choose detectors by id or by country, not both.');
        }

        $available = self::available();
        if ($countries !== null) {
            $wanted = self::countryCodes($countries);
            $available = array_filter(
                $available,
                static fn (string $id) => ! isset(self::COUNTRIES[$id]) || array_intersect(self::COUNTRIES[$id], $wanted) !== [],
                \ARRAY_FILTER_USE_KEY,
            );
        }

        $all = array_map(static fn (string $class): Detector => new $class(), $available);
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

    /** @return list<string> the countries with national detectors, as ISO 3166 codes */
    public static function countries(): array
    {
        $codes = array_values(array_unique(array_merge(...array_values(self::COUNTRIES))));
        sort($codes);

        return $codes;
    }

    /**
     * @param list<string> $countries
     *
     * @return list<string>
     */
    private static function countryCodes(array $countries): array
    {
        $known = self::countries();

        return array_map(static function (string $code) use ($known): string {
            $upper = strtoupper($code);
            $upper = self::COUNTRY_ALIASES[$upper] ?? $upper;
            if (! \in_array($upper, $known, true)) {
                throw new \InvalidArgumentException(\sprintf('No national detectors for country "%s"; available: %s.', $code, implode(', ', $known)));
            }

            return $upper;
        }, $countries);
    }
}
