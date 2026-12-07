# Detectors

ato-redact runs 76 detectors, each a port of the [ATO](https://github.com/Clause-Eight/ato) detector with the same id and
tested against ATO's verdicts on synthetic values (`tests/ConformanceTest.php`). A value is masked as `[id]`, or
`[id:hash]` with a token key, only when its check passes and its rule allows it.

**Rules**

- **always**: masked wherever the check passes. Formats that cannot be anything else.
- **unless a reference word**: masked unless a word for a business number labels it and no keyword does: *order*,
  *invoice*, *request*, *trace*, *transaction*, *shipment*, *tracking*, *session*, *receipt*, *timestamp*, *created*,
  *updated*, *expires*, *duration* and similar, in the key or up to 48 bytes before the value, and *id* or *ref* in the key.
- **keyword only**: masked only with one of its keywords in the key or up to 48 bytes (plus the keyword) before the
  value. For numbers without a check digit, and for checks that pass for about 3 in 100 random numbers or more.

Keywords match whole words, case-insensitive, with any separator: `tax_id` also matches `taxId` and `tax-id`. A key
whose name is personal data (`email`, `cnp`, `telefon`) is masked whatever its value, by the field dictionary, so
these rules only decide values in free text and under neutral keys.

Detectors run in the order below: containers that hold other values first, then the identifiers with their own
check digit, then the broad ones (VAT, ICCID, IMEI, passport, phone) that would otherwise claim a national number.

## Everywhere

| Id | What | Check | Rule | Keywords |
|---|---|---|---|---|
| `jwt-personal` | JWT with personal claims | A JWT whose decoded payload holds a personal claim, or a claim value another detector confirms | always | `jwt`, `id_token`, `idtoken`, `access_token`, … |
| `mrz` | Machine readable zone of a passport or ID card (MRZ) | The TD3 lower or TD1 middle MRZ line, with valid dates and ICAO 9303 check digits | always | `mrz`, `machine readable zone` |
| `linkedin-profile` | LinkedIn profile URL | A linkedin.com/in/ profile address with a custom URL of 3 to 100 characters | always | `linkedin url`, `linkedin profile`, `linkedinurl`, `profile url`, … |
| `what3words` | what3words address | Three words after /// or in a w3w.co or what3words.com link | always | `what3words`, `w3w`, `3 word address`, `three word address` |
| `ga-client-id` | Google Analytics client ID (_ga cookie) | A _ga cookie GA1.<depth>.<random>.<first visit> with a plausible first-visit time | always | `ga cookie`, `ga client id`, `client id`, `clientid`, … |
| `meta-pixel-cookie` | Meta Pixel browser or click ID (_fbp, _fbc cookie) | A _fbp or _fbc cookie fb.<index>.<creation ms>.<id> with a plausible creation time | always | `fbp`, `fbc`, `fbclid`, `fb browser id`, … |
| `email` | Email address | A well-formed address; documentation and test domains (example.com, test) are left alone | always |  |
| `iban` | Bank account number (IBAN) | Country length, national account layout and the mod-97 check | always |  |
| `card` | Payment card number | A known brand prefix, a length the brand issues and the Luhn check. PCI DSS 3.4 | always | `card`, `pan`, `cc_number`, `ccnumber`, … |
| `eu-vat` | EU VAT number | A member-state prefix, that state's VAT format and its check digit or check letter | unless a reference word | `vat`, `tva`, `cui`, `cif`, … |
| `iccid` | SIM card number (ICCID) | SIM card number (ITU-T E.118), 89 then a European calling code, 19 or 20 digits, Luhn | unless a reference word | `iccid`, `sim card`, `sim number`, `sim serial`, … |
| `imei` | Mobile device identity (IMEI) | 15 digits, a GSMA reporting body, Luhn, and not also a valid payment card number | unless a reference word | `imei`, `imeisv` |
| `passport` | Passport number | Fits an issuing state's passport number layout; a German check digit is verified | keyword only | `passport no`, `passportno`, `passportnumber`, `passportnr`, … |
| `eu-phone` | Phone number | An international number that fits its member state's numbering plan, or a RO/BG national mobile | unless a reference word | `phone`, `tel`, `telefon`, `telephone`, … |

## Austria

| Id | What | Check | Rule | Keywords |
|---|---|---|---|---|
| `at-social-insurance` | Austrian social insurance number (Sozialversicherungsnummer) | Birth date (month 13-15 for unknown dates) and check digit (mod 11) | unless a reference word | `vsnr`, `sv-nr`, `sv-nummer`, `svnummer`, … |
| `at-tax-number` | Austrian tax number (Steuernummer) | Nine digits (tax office, taxpayer, check digit) passing the Luhn check | keyword only | `abgabenkontonummer`, `abgabenkonto`, `stnr`, `st.nr.`, … |

## Belgium

| Id | What | Check | Rule | Keywords |
|---|---|---|---|---|
| `be-id-card` | Belgian eID card number | Twelve digits whose last two are the first ten mod 97 (97 for 0) | keyword only | `eid-kaartnummer`, `kaartnummer identiteitskaart`, `numéro de la carte d'identité électronique`, `numéro de carte eid`, … |
| `be-national-register` | Belgian national register number (rijksregisternummer, numéro de registre national) | Serial, mod-97 check (with 2 in front from 2000) and birth date, bis numbers included | unless a reference word | `rijksregisternummer`, `rijksregister`, `registre national`, `numéro de registre national`, … |

## Bulgaria

| Id | What | Check | Rule | Keywords |
|---|---|---|---|---|
| `bg-egn` | Bulgarian personal number (EGN) | Birth date (months +20 for the 1800s, +40 for the 2000s) and check digit (mod 11) | unless a reference word | `egn`, `егн`, `personal_number`, `personalnumber`, … |
| `bg-id-card` | Bulgarian identity card number (лична карта) | Nine digits next to a keyword naming the card; there is no check digit | keyword only | `номер на лична карта`, `номер на личната карта`, `лична карта №`, `лична карта номер` |
| `bg-lnch` | Bulgarian foreigner number (LNCh) | Ten digits, check digit from weights 21,19,17,13,11,9,7,3,1 mod 10 | keyword only | `lnch`, `лнч` |

## Cyprus

| Id | What | Check | Rule | Keywords |
|---|---|---|---|---|
| `cy-id-card` | Cyprus identity card number | Six to eight digits next to a keyword naming the card; there is no check digit | keyword only | `αριθμός δελτίου ταυτότητας`, `αρ. δελτίου ταυτότητας`, `αριθμός ταυτότητας`, `αρ. ταυτότητας`, … |
| `cy-tic` | Cyprus tax identification code (TIC) | Eight digits starting 0, 6 or 9 and a check letter (odd places substituted, sum mod 26) | unless a reference word | `tic`, `tax identification code`, `αριθμός φορολογικής ταυτότητας`, `αρ. φορολογικής ταυτότητας`, … |

## Czechia and Slovakia

| Id | What | Check | Rule | Keywords |
|---|---|---|---|---|
| `cz-bank-account` | Czech bank account number (číslo účtu) | Prefix and root pass the mod-11 check and the bank code is assigned by the ČNB | unless a reference word | `číslo účtu`, `cislo uctu`, `č. ú.`, `č.ú.`, … |
| `cz-birth-number` | Czech or Slovak birth number (rodné číslo) | Birth date (month +50, +20 or +70) and, for ten digits, divisibility by 11 | keyword only | `rodné číslo`, `rodne cislo`, `rodne_cislo`, `rodnecislo`, … |

## Germany

| Id | What | Check | Rule | Keywords |
|---|---|---|---|---|
| `de-id-card` | German ID card number (Personalausweis) | Personalausweis document number alphabet and ICAO 9303 check digit (weights 7, 3, 1) | unless a reference word | `personalausweisnummer`, `ausweisnr`, `ausweis-nr`, `perso-nr` |
| `de-kvnr` | German health insurance number (Krankenversichertennummer, KVNR) | Capital letter (as 01-26), eight digits and a Luhn-style check digit (weights 1, 2) | unless a reference word | `krankenversichertennummer`, `versichertennummer`, `versicherten-nr`, `versichertennr`, … |
| `de-pension` | German pension insurance number (Rentenversicherungsnummer) | Area number, birth date and check digit (weights 2,1,2,5,7,1,2,1,2,1,2,1, digit sums mod 10) | always | `rentenversicherungsnummer`, `rentenversicherungs-nr`, `rv-nummer`, `rvnr`, … |
| `de-stnr` | German tax number (Steuernummer) | A state's Steuernummer layout, and the state code of the thirteen-digit federal form | keyword only | `st.-nr`, `st.nr`, `stnr`, `steuer-nr`, … |
| `de-tax-id` | German tax ID (steuerliche Identifikationsnummer) | Exactly one digit repeated (twice or thrice, never three in a row) and ISO 7064 MOD 11,10 | unless a reference word | `steuerliche identifikationsnummer`, `steuer-identifikationsnummer`, `steueridentifikationsnummer`, `steuer-idnr`, … |

## Estonia

| Id | What | Check | Rule | Keywords |
|---|---|---|---|---|
| `ee-isikukood` | Estonian personal code (isikukood) | Century digit, birth date and the two-pass mod-11 check digit | unless a reference word | `isikukood`, `isikukoodi`, `isikukoodiga` |

## Spain

| Id | What | Check | Rule | Keywords |
|---|---|---|---|---|
| `es-cadastral-reference` | Spanish cadastral reference (referencia catastral) | Both check letters (weights 13 … 1, mod 23) of the parcel and property | unless a reference word | `referencia catastral`, `ref. catastral`, `ref catastral`, `refcatastral`, … |
| `es-ccc` | Spanish bank account code (código cuenta cliente, CCC) | Both mod-11 check digits (bank and branch, then account number) | unless a reference word | `ccc`, `código cuenta cliente`, `codigo cuenta cliente`, `cuenta corriente`, … |
| `es-cups` | Spanish energy supply point code (CUPS) | ES prefix and two check letters (sixteen digits mod 529, as two base-23 digits) | always | `cups`, `código cups`, `codigo cups`, `punto de suministro`, … |
| `es-dni` | Spanish national ID (DNI) | Eight digits and the mod-23 check letter | unless a reference word | `dni`, `d.n.i.`, `nif`, `documento nacional de identidad` |
| `es-nie` | Spanish foreigner ID (NIE) | X, Y or Z (read as 0, 1, 2), seven digits and the DNI mod-23 check letter | unless a reference word | `nie`, `n.i.e.`, `número de identidad de extranjero`, `número de identificación de extranjero` |
| `es-nss` | Spanish social security number (NSS) | Province code (01-53, 66) and mod-97 check digits | unless a reference word | `nss`, `naf`, `nuss`, `número de la seguridad social`, … |

## Finland

| Id | What | Check | Rule | Keywords |
|---|---|---|---|---|
| `fi-hetu` | Finnish personal identity code (henkilötunnus) | Century sign, birth date, individual number and the mod-31 check character | always | `hetu`, `personbeteckning` |
| `fi-veronumero` | Finnish individual tax number (veronumero) | Twelve digits; there is no control digit, so a keyword is required | keyword only | `veronumero`, `veronro`, `vero numero`, `individual tax number`, … |

## France

| Id | What | Check | Rule | Keywords |
|---|---|---|---|---|
| `fr-id-card` | French national identity card number (CNI) | Month of issue (1995 card) or mixed letters and digits (2021 card); no control digit | keyword only | `numéro de carte d'identité`, `numéro de la carte d'identité`, `numéro cni`, `n° cni`, … |
| `fr-nir` | French social security number (NIR) | Sex, month, place of birth and the mod-97 check key (2A read as 19, 2B as 18) | unless a reference word | `nir`, `numéro de sécurité sociale`, `n° de sécurité sociale`, `numéro sécu`, … |
| `fr-spi` | French tax number (numéro fiscal, SPI) | First digit 0-3 and the last three digits are the first ten mod 511 | unless a reference word | `spi`, `numéro fiscal`, `numero fiscal de reference`, `n° fiscal`, … |

## Greece

| Id | What | Check | Rule | Keywords |
|---|---|---|---|---|
| `gr-afm` | Greek tax number (AFM) | Nine digits, the first eight weighted 2^8 … 2^1, sum mod 11 mod 10 is the ninth | keyword only | `αφμ`, `α.φ.μ.`, `afm`, `αριθμός φορολογικού μητρώου` |
| `gr-amka` | Greek social security number (AMKA) | DDMMYY birth date (1900s or 2000s) and a Luhn check digit | unless a reference word | `αμκα`, `α.μ.κ.α.`, `amka` |
| `gr-id-card` | Greek identity card number (ΑΔΤ) | One Greek letter or two of the shared Greek/Latin series, then six digits; no control digit | keyword only | `αριθμός αστυνομικής ταυτότητας`, `αρ. αστυνομικής ταυτότητας`, `αστυνομική ταυτότητα`, `αστυνομικής ταυτότητας`, … |

## Croatia

| Id | What | Check | Rule | Keywords |
|---|---|---|---|---|
| `hr-mbo` | Croatian health insurance number (MBO) | Nine digits, not all the same; there is no published control digit | keyword only | `mbo`, `matični broj osigurane osobe`, `maticni broj osigurane osobe`, `matični broj osiguranika`, … |
| `hr-oib` | Croatian personal ID (OIB) | Eleven digits with an ISO 7064 MOD 11,10 check digit | keyword only | `oib` |

## Hungary

| Id | What | Check | Rule | Keywords |
|---|---|---|---|---|
| `hu-id-card` | Hungarian identity card number (személyi igazolvány) | Six digits and two letters in either order; there is no check digit | keyword only | `okmányazonosító`, `személyi igazolvány száma`, `személyi igazolvány szám`, `személyi igazolványszám`, … |
| `hu-personal-id` | Hungarian personal identification number (személyi azonosító) | Sex and century digit, birth date and mod-11 check digit | unless a reference word | `személyi azonosító`, `szemelyi azonosito`, `személyi szám`, `szemelyi szam`, … |
| `hu-taj` | Hungarian social security number (TAJ) | Nine digits, weights 3 and 7, mod 10. One in ten numbers passes, so it needs a keyword | keyword only | `taj`, `társadalombiztosítási`, `tarsadalombiztositasi`, `social_security`, … |
| `hu-tax-id` | Hungarian tax ID (adóazonosító jel) | Starts with 8, digits 2-6 are days since 1 January 1867, check digit mod 11 | unless a reference word | `adóazonosító`, `adoazonosito`, `tax_id`, `taxid`, … |

## Ireland

| Id | What | Check | Rule | Keywords |
|---|---|---|---|---|
| `ie-eircode` | Irish Eircode | Routing key on Eircode's list of 139; there is no check character | unless a reference word | `eircode`, `éirchód` |
| `ie-ppsn` | Irish personal public service number (PPSN) | Seven digits weighted 8 to 2 plus the second letter weighted 9, mod 23 check letter | unless a reference word | `ppsn`, `pps`, `pps no`, `pps number`, … |

## Italy

| Id | What | Check | Rule | Keywords |
|---|---|---|---|---|
| `it-fiscal-code` | Italian tax code (codice fiscale) | Birth date, place code range and the odd/even check letter (mod 26), omocodia allowed | always | `codice fiscale`, `codicefiscale`, `cod fisc`, `cod. fisc.`, … |

## Lithuania

| Id | What | Check | Rule | Keywords |
|---|---|---|---|---|
| `lt-asmens-kodas` | Lithuanian personal code (asmens kodas) | Century digit, birth date and the Baltic mod-11 check digit (as Estonia's) | unless a reference word | `asmens kodas`, `asmens kodą`, `asmens kodo`, `asmenskodas` |

## Luxembourg

| Id | What | Check | Rule | Keywords |
|---|---|---|---|---|
| `lu-national-id` | Luxembourg national identification number (matricule) | Birth date, Luhn check digit and Verhoeff check digit of the first eleven digits | always | `matricule`, `numéro matricule`, `numéro de matricule`, `matricule national`, … |

## Latvia

| Id | What | Check | Rule | Keywords |
|---|---|---|---|---|
| `lv-personal-code` | Latvian personal code (personas kods) | Birth date DDMMYY, century digit and the check digit (1101 - weighted sum) mod 11 | unless a reference word | `personas kods`, `personas kodu`, `personas koda`, `personaskods` |
| `lv-personal-code-new` | Latvian personal code without birth date (personas kods, since 2017) | Eleven digits starting with 32 (codes since July 2017, no check digit) | keyword only | `personas kods`, `personas kodu`, `personas koda`, `personaskods` |

## Malta

| Id | What | Check | Rule | Keywords |
|---|---|---|---|---|
| `mt-id-card` | Malta identity card number | Up to seven digits and a group letter; L and H must end in a year that has come | keyword only | `karta tal-identità`, `karta tal-identita`, `numru tal-identità`, `numru tal-identita`, … |

## Netherlands

| Id | What | Check | Rule | Keywords |
|---|---|---|---|---|
| `nl-bsn` | Dutch citizen service number (BSN) | Nine digits passing the elfproef (9..2 weights, last digit -1, sum divisible by 11) | keyword only | `bsn`, `burgerservicenummer`, `sofinummer`, `sofi-nummer` |
| `nl-id-card` | Dutch identity card document number | Two letters, six letters or digits and a digit, never the letter O; no check digit | keyword only | `identiteitskaartnummer`, `nummer identiteitskaart`, `documentnummer identiteitskaart`, `id-kaartnummer` |
| `nl-onderwijsnummer` | Dutch education number (onderwijsnummer) | Nine digits starting with 10 whose elfproef sum leaves 5 mod 11 | unless a reference word | `onderwijsnummer`, `onderwijs nummer`, `onderwijs_nummer`, `leerlingnummer` |

## Poland

| Id | What | Check | Rule | Keywords |
|---|---|---|---|---|
| `pl-id-card` | Polish identity card number (dowód osobisty) | Three-letter series and six digits, weights 7,3,1,9,7,3,1,7,3 (A=10) mod 10; series AAA is not issued | keyword only | `dowód osobisty`, `dowod osobisty`, `numer dowodu`, `nr dowodu`, … |
| `pl-nip` | Polish tax identification number (NIP) | Ten digits, the first nine weighted 6,5,7,2,3,4,5,6,7 mod 11 give the tenth (10 is never issued) | keyword only | `nip`, `numer nip`, `nr nip`, `numer identyfikacji podatkowej` |
| `pl-nrb` | Polish bank account number (NRB) | 26 digits that form a valid IBAN (mod 97) once prefixed with PL | unless a reference word | `nrb`, `numer rachunku`, `nr rachunku`, `rachunek bankowy`, … |
| `pl-pesel` | Polish personal number (PESEL) | Birth date with the century in the month (+80, +0, +20, +40, +60) and a 1,3,7,9 weighted mod-10 check | unless a reference word | `pesel` |
| `pl-regon` | Polish business register number (REGON) | Nine or fourteen digits with mod-11 check digits (10 written as 0) over the first nine and all thirteen | keyword only | `regon`, `numer regon`, `nr regon` |

## Portugal

| Id | What | Check | Rule | Keywords |
|---|---|---|---|---|
| `pt-citizen-card` | Portuguese citizen card number (Cartão de Cidadão) | Civil ID, its check digit, a two-character version and a Luhn-like check over the whole number (A=10) | always | `cartão de cidadão`, `cartao de cidadao`, `cartao cidadao`, `citizen card`, … |
| `pt-nif` | Portuguese tax number (NIF) | Personal prefix (1, 2, 3 or 45) and a mod-11 check digit with weights 9 down to 2 | keyword only | `número de identificação fiscal`, `numero de identificacao fiscal`, `contribuinte`, `número de contribuinte`, … |
| `pt-niss` | Portuguese social security number (NISS) | Eleven digits starting with 1 or 2; the last is 9 minus the weighted sum (29 … 2) mod 10 | unless a reference word | `niss`, `número de identificação de segurança social`, `numero de identificacao de seguranca social`, `n.º de segurança social`, … |

## Romania

| Id | What | Check | Rule | Keywords |
|---|---|---|---|---|
| `ro-cei` | Romanian electronic identity card number (carte electronică de identitate, CEI) | Two-letter series and seven digits; there is no control digit, so it needs a keyword | keyword only | `carte electronică de identitate`, `carte electronica de identitate`, `cartea electronică de identitate`, `cartea electronica de identitate`, … |
| `ro-cnp` | Romanian personal number (CNP) | Birth date, county code and the weighted check digit (279146358279, mod 11) | always | `cnp`, `cod numeric`, `codnumeric`, `personal_code`, … |
| `ro-id-card` | Romanian identity card series and number (carte de identitate) | An issued county series and six digits; there is no check digit, so it needs a keyword | keyword only | `serie`, `seria`, `buletin`, `carte de identitate`, … |

## Sweden

| Id | What | Check | Rule | Keywords |
|---|---|---|---|---|
| `se-personnummer` | Swedish personal identity number (personnummer) | Birth date (day +60 for coordination numbers), birth number 001-999 and a Luhn check over ten digits | unless a reference word | `personnummer`, `personnr`, `samordningsnummer` |

## Slovenia

| Id | What | Check | Rule | Keywords |
|---|---|---|---|---|
| `si-emso` | Slovenian personal number (EMŠO) | DDMMYYY birth date, Slovenian register 50-59 and a mod-11 check digit (remainder 1 never issued) | unless a reference word | `emšo`, `emso`, `enotna matična številka`, `enotna maticna stevilka` |
| `si-tax-number` | Slovenian tax number (davčna številka) | Eight digits, the first seven weighted 8 down to 2; check is 11 minus the sum mod 11 (10 as 0, remainder 0 not issued) | keyword only | `davčna številka`, `davcna stevilka`, `davčna št.`, `davcna st.` |

## Not ported yet

ATO has 111 detectors. Not here yet: the ones that judge their surroundings (card expiry and security
code next to a card number, hashed email or phone), health codes that count only in a record about a person (ICD-10,
ICD-11, ATC, Italian AIC), and the ones ATO keeps off by default (names, street addresses, postcodes, IP and MAC
addresses, dates of birth, GPS coordinates, and the national numbers of Denmark, Iceland, Liechtenstein, Norway,
Switzerland and the UK).
