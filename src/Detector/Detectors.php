<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Detector;

final class Detectors
{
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
