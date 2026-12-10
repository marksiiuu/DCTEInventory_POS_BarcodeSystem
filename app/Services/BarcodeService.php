<?php

namespace App\Services;

class BarcodeService
{
    public const TYPE_UPC_A = 'upc_a';
    public const TYPE_UPC_E = 'upc_e';
    public const TYPE_EAN_13 = 'ean_13';
    public const TYPE_EAN_8 = 'ean_8';
    public const TYPE_CUSTOM = 'custom';

    public const LABELS = [
        self::TYPE_UPC_A => 'UPC-A',
        self::TYPE_UPC_E => 'UPC-E',
        self::TYPE_EAN_13 => 'EAN-13',
        self::TYPE_EAN_8 => 'EAN-8',
        self::TYPE_CUSTOM => 'Custom',
    ];

    public const BADGES = [
        self::TYPE_UPC_A => 'info',
        self::TYPE_UPC_E => 'info',
        self::TYPE_EAN_13 => 'primary',
        self::TYPE_EAN_8 => 'secondary',
        self::TYPE_CUSTOM => 'light text-dark border',
    ];

    /**
     * Automatically detect whether a barcode is EAN-13, EAN-8, UPC-A, UPC-E, or Custom.
     */
    public static function detectType(?string $code): string
    {
        $code = trim((string) $code);

        if ($code === '' || ! ctype_digit($code)) {
            return self::TYPE_CUSTOM;
        }

        return match (strlen($code)) {
            13 => self::TYPE_EAN_13,
            12 => self::TYPE_UPC_A,
            8 => self::isLikelyUpcE($code) ? self::TYPE_UPC_E : self::TYPE_EAN_8,
            default => self::TYPE_CUSTOM,
        };
    }

    public static function labelFor(?string $type): string
    {
        return self::LABELS[$type] ?? self::LABELS[self::TYPE_CUSTOM];
    }

    public static function badgeFor(?string $type): string
    {
        return self::BADGES[$type] ?? self::BADGES[self::TYPE_CUSTOM];
    }

    /**
     * Verify GS1 Mod-10 check digit for standard EAN/UPC lengths, or null for custom codes.
     */
    public static function hasValidCheckDigit(?string $code): ?bool
    {
        $code = trim((string) $code);
        $type = self::detectType($code);

        return match ($type) {
            self::TYPE_EAN_13, self::TYPE_UPC_A, self::TYPE_EAN_8 => self::passesGs1Mod10($code),
            self::TYPE_UPC_E => ($expanded = self::expandUpcE($code)) !== null && self::passesGs1Mod10($expanded),
            default => null,
        };
    }

    /**
     * Return lookup candidates in priority order (exact code first, then UPC-A/EAN-13 leading-zero equivalent).
     *
     * @return list<string>
     */
    public static function lookupCandidates(string $code): array
    {
        $code = trim($code);
        if ($code === '') {
            return [];
        }

        $candidates = [$code];

        if (ctype_digit($code)) {
            if (strlen($code) === 12) {
                $candidates[] = '0' . $code;
            } elseif (strlen($code) === 13 && str_starts_with($code, '0')) {
                $candidates[] = substr($code, 1);
            }
        }

        return array_values(array_unique($candidates));
    }

    /**
     * Normalize a raw list of barcodes into unique non-empty trimmed values preserving order.
     *
     * @param  iterable<mixed>  $codes
     * @return list<string>
     */
    public static function normalizeList(iterable $codes): array
    {
        $seen = [];
        $result = [];

        foreach ($codes as $raw) {
            $code = trim((string) $raw);
            if ($code === '') {
                continue;
            }
            $key = strtolower($code);
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $result[] = $code;
        }

        return $result;
    }

    private static function passesGs1Mod10(string $digits): bool
    {
        $len = strlen($digits);
        if ($len < 2 || ! ctype_digit($digits)) {
            return false;
        }

        $sum = 0;
        for ($i = $len - 2, $pos = 0; $i >= 0; $i--, $pos++) {
            $weight = ($pos % 2 === 0) ? 3 : 1;
            $sum += ((int) $digits[$i]) * $weight;
        }

        $expected = (10 - ($sum % 10)) % 10;

        return $expected === (int) $digits[$len - 1];
    }

    private static function isLikelyUpcE(string $code): bool
    {
        if (strlen($code) !== 8 || ! in_array($code[0], ['0', '1'], true)) {
            return false;
        }

        if (self::passesGs1Mod10($code)) {
            return false;
        }

        $expanded = self::expandUpcE($code);

        return $expanded !== null && self::passesGs1Mod10($expanded);
    }

    private static function expandUpcE(string $code): ?string
    {
        if (strlen($code) !== 8 || ! ctype_digit($code) || ! in_array($code[0], ['0', '1'], true)) {
            return null;
        }

        $ns = $code[0];
        $d1 = $code[1];
        $d2 = $code[2];
        $d3 = $code[3];
        $d4 = $code[4];
        $d5 = $code[5];
        $d6 = $code[6];
        $check = $code[7];

        $body = match ($d6) {
            '0', '1', '2' => "{$ns}{$d1}{$d2}{$d6}0000{$d3}{$d4}{$d5}",
            '3' => "{$ns}{$d1}{$d2}{$d3}00000{$d4}{$d5}",
            '4' => "{$ns}{$d1}{$d2}{$d3}{$d4}00000{$d5}",
            default => "{$ns}{$d1}{$d2}{$d3}{$d4}{$d5}0000{$d6}",
        };

        return $body . $check;
    }
}
