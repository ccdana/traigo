<?php

namespace App\Support;

use Closure;
use libphonenumber\NumberParseException;
use libphonenumber\PhoneNumber;
use libphonenumber\PhoneNumberFormat;
use libphonenumber\PhoneNumberType;
use libphonenumber\PhoneNumberUtil;
use Locale;

/** Numeración móvil para los formularios web. */
final class WebPhone
{
    public const DEFAULT_REGION = 'BO';

    /** @return array<string, array{name: string, code: int, lengths: list<int>}> */
    public static function regions(): array
    {
        static $regions;
        if ($regions !== null) {
            return $regions;
        }

        $util = PhoneNumberUtil::getInstance();
        $regions = [];
        foreach ($util->getSupportedRegions() as $region) {
            $metadata = $util->getMetadataForRegion($region);
            $lengths = $metadata->getMobile()?->getPossibleLength() ?: $metadata->getGeneralDesc()?->getPossibleLength();
            $lengths = array_values(array_filter($lengths ?? [], fn (int $length) => $length > 0));
            if ($lengths === [] || ! in_array(PhoneNumberType::MOBILE, $util->getSupportedTypesForRegion($region), true)) {
                continue;
            }

            $regions[$region] = [
                'name' => class_exists(Locale::class) ? (Locale::getDisplayRegion('und_'.$region, 'es') ?: $region) : $region,
                'code' => $util->getCountryCodeForRegion($region),
                'lengths' => $lengths,
            ];
        }

        uasort($regions, fn (array $a, array $b) => strcoll($a['name'], $b['name']));

        return $regions;
    }

    public static function validateFor(mixed $region, string $legacyPattern, string $legacyError): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($region, $legacyPattern, $legacyError): void {
            if (! is_string($value)) {
                return;
            }
            if ($region === null) {
                if (! preg_match($legacyPattern, $value)) {
                    $fail($legacyError);

                    return;
                }

                [$region, $value] = self::split($value);
            }

            $country = is_string($region) ? (self::regions()[$region] ?? null) : null;
            if ($country === null) {
                $fail('Selecciona un país para tu número de WhatsApp.');
            } elseif (! preg_match('/\A[0-9]+\z/', $value)) {
                $fail('Escribe solo números, sin espacios ni código de país.');
            } elseif (! in_array(strlen($value), $country['lengths'], true)) {
                $lengths = implode(' o ', $country['lengths']);
                $fail("El celular para {$country['name']} (+{$country['code']}) debe tener {$lengths} dígitos después del código.");
            } else {
                $util = PhoneNumberUtil::getInstance();
                $number = self::parse('+'.$country['code'].$value);
                if ($number === null || ! $util->isValidNumberForRegion($number, $region)
                    || $util->getNationalSignificantNumber($number) !== $value
                    || ! in_array($util->getNumberType($number), [PhoneNumberType::MOBILE, PhoneNumberType::FIXED_LINE_OR_MOBILE], true)) {
                    $fail("Escribe un número de celular válido para {$country['name']} (+{$country['code']}).");
                }
            }
        };
    }

    /** Las cuentas bolivianas conservan el formato local que ya usa la tienda. */
    public static function format(string $number, mixed $region, bool $keepLocalBolivian = false): string
    {
        if (! is_string($region) || ($keepLocalBolivian && $region === self::DEFAULT_REGION)) {
            return $number;
        }

        return '+'.self::regions()[$region]['code'].$number;
    }

    /** @return array{string, string} País y número nacional para volver a editar. */
    public static function split(?string $stored): array
    {
        $raw = preg_replace('/[\s().-]/', '', $stored ?? '');
        $util = PhoneNumberUtil::getInstance();
        $number = str_starts_with($raw, '+') || strlen($raw) <= 8
            ? self::parse($raw, self::DEFAULT_REGION)
            : self::parse('+'.$raw);
        $region = $number === null ? null : $util->getRegionCodeForNumber($number);

        return $region !== null && isset(self::regions()[$region])
            ? [$region, $util->getNationalSignificantNumber($number)]
            : [self::DEFAULT_REGION, preg_replace('/\D/', '', $raw)];
    }

    private static function parse(string $number, ?string $region = null): ?PhoneNumber
    {
        try {
            return PhoneNumberUtil::getInstance()->parse($number, $region);
        } catch (NumberParseException) {
            return null;
        }
    }
}
