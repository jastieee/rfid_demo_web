<?php

namespace App\Services;

use InvalidArgumentException;

/**
 * Gs1Codec — SGTIN-96 / GIAI-96 EPC encoder & decoder.
 *
 * Authoritative server-side port of the GS1 Encoding Helper tool.
 * Uses string-based binary math (no GMP / BCMath extension required) so it
 * runs on any PHP 8+ install. All 96-bit values are handled as binary strings;
 * the only place a native int is used is the 38-bit SGTIN serial, which fits
 * safely inside PHP's 64-bit integer.
 *
 * Public API:
 *   encode(array $fields): array   — build a 96-bit EPC from structured fields
 *   decode(string $hex24): array   — reverse a 96-bit EPC back to its fields
 *   validateGtin(string $cp, string $itemRefWithIndicator): bool
 *   computeCheckDigit(string $digits13): int
 */
class Gs1Codec
{
    public const SCHEME_SGTIN = 'SGTIN-96';
    public const SCHEME_GIAI  = 'GIAI-96';

    /** Header byte per scheme (8 bits). */
    private const HEADER_BITS = [
        self::SCHEME_SGTIN => ['hex' => 0x30, 'bin' => '00110000'],
        self::SCHEME_GIAI  => ['hex' => 0x34, 'bin' => '00110100'],
    ];

    /** SGTIN partition table: partition => [M_bits (company prefix), L_digits]. */
    private const PARTITIONS_SGTIN = [
        0 => [40, 12], 1 => [37, 11], 2 => [34, 10], 3 => [30, 9],
        4 => [27, 8],  5 => [24, 7],  6 => [20, 6],
    ];

    /** GIAI partition table: partition => [M_bits, L_digits, N_bits, IAR_digits]. */
    private const PARTITIONS_GIAI = [
        0 => [40, 12, 42, 12], 1 => [37, 11, 45, 13], 2 => [34, 10, 48, 14],
        3 => [30, 9, 52, 15],  4 => [27, 8, 55, 16],  5 => [24, 7, 58, 17],
        6 => [20, 6, 62, 18],
    ];

    public const SERIAL_BITS = 38;          // SGTIN serial field width
    public const SERIAL_MAX   = 274877906943; // 2^38 - 1

    // ─────────────────────────────────────────────────────────────
    //  Partition resolution
    // ─────────────────────────────────────────────────────────────

    /**
     * Resolve the four field widths for a scheme + partition.
     * Returns [M (CP bits), L (CP digits), N (other bits), dOther (other digits)].
     */
    public function partitionRule(string $scheme, int $partition): array
    {
        if ($scheme === self::SCHEME_SGTIN) {
            if (!isset(self::PARTITIONS_SGTIN[$partition])) {
                throw new InvalidArgumentException("Invalid SGTIN partition: {$partition}");
            }
            [$M, $L] = self::PARTITIONS_SGTIN[$partition];
            $N      = 44 - $M;   // ItemRef+Indicator bits
            $dOther = 13 - $L;   // ItemRef+Indicator digits
            return [$M, $L, $N, $dOther];
        }

        if ($scheme === self::SCHEME_GIAI) {
            if (!isset(self::PARTITIONS_GIAI[$partition])) {
                throw new InvalidArgumentException("Invalid GIAI partition: {$partition}");
            }
            return self::PARTITIONS_GIAI[$partition]; // [M, L, N, dOther]
        }

        throw new InvalidArgumentException("Unknown scheme: {$scheme}");
    }

    // ─────────────────────────────────────────────────────────────
    //  Binary / hex helpers (string-based, 96-bit safe)
    // ─────────────────────────────────────────────────────────────

    /** Convert a non-negative decimal string to a fixed-width binary string. */
    public function decStrToBits(string $dec, int $bitLen): string
    {
        $dec = ltrim($dec, '0');
        if ($dec === '') {
            return str_repeat('0', $bitLen);
        }

        $bits = '';
        $n = $dec;
        // Repeated division by 2 on the decimal string (handles arbitrary length).
        while ($n !== '0' && $n !== '') {
            $carry = 0;
            $next  = '';
            $len   = strlen($n);
            for ($i = 0; $i < $len; $i++) {
                $cur   = $carry * 10 + (int) $n[$i];
                $next .= intdiv($cur, 2);
                $carry = $cur % 2;
            }
            $bits  = ((string) $carry) . $bits;
            $n     = ltrim($next, '0');
            if ($n === '') {
                $n = '0';
            }
        }

        if (strlen($bits) > $bitLen) {
            throw new InvalidArgumentException("Value exceeds {$bitLen} bits");
        }
        return str_pad($bits, $bitLen, '0', STR_PAD_LEFT);
    }

    /** Convert a binary string back to a decimal string (arbitrary length). */
    public function bitsToDecStr(string $bits): string
    {
        $dec = '0';
        $len = strlen($bits);
        for ($i = 0; $i < $len; $i++) {
            // dec = dec * 2 + bit
            $dec   = $this->mulBy2($dec);
            if ($bits[$i] === '1') {
                $dec = $this->addOne($dec);
            }
        }
        return $dec;
    }

    private function mulBy2(string $dec): string
    {
        $carry = 0;
        $out   = '';
        for ($i = strlen($dec) - 1; $i >= 0; $i--) {
            $cur   = (int) $dec[$i] * 2 + $carry;
            $out   = ((string) ($cur % 10)) . $out;
            $carry = intdiv($cur, 10);
        }
        if ($carry > 0) {
            $out = ((string) $carry) . $out;
        }
        return ltrim($out, '0') ?: '0';
    }

    private function addOne(string $dec): string
    {
        $out   = '';
        $carry = 1;
        for ($i = strlen($dec) - 1; $i >= 0; $i--) {
            $cur   = (int) $dec[$i] + $carry;
            $out   = ((string) ($cur % 10)) . $out;
            $carry = intdiv($cur, 10);
        }
        if ($carry > 0) {
            $out = ((string) $carry) . $out;
        }
        return ltrim($out, '0') ?: '0';
    }

    /** 96-bit binary string -> 24-char uppercase hex. */
    public function bin96ToHex(string $bin): string
    {
        if (strlen($bin) !== 96) {
            throw new InvalidArgumentException('Binary must be exactly 96 bits');
        }
        $hex = '';
        for ($i = 0; $i < 96; $i += 4) {
            $hex .= strtoupper(dechex(bindec(substr($bin, $i, 4))));
        }
        return $hex;
    }

    /** 24-char hex -> 96-bit binary string. */
    public function hexToBin96(string $hex): string
    {
        $hex = strtoupper(preg_replace('/\s+/', '', $hex));
        if (!preg_match('/^[0-9A-F]{24}$/', $hex)) {
            throw new InvalidArgumentException('EPC must be exactly 24 hex characters');
        }
        $bin = '';
        for ($i = 0; $i < 24; $i++) {
            $bin .= str_pad(decbin(hexdec($hex[$i])), 4, '0', STR_PAD_LEFT);
        }
        return $bin;
    }

    // ─────────────────────────────────────────────────────────────
    //  GTIN check digit (GS1 mod-10)
    // ─────────────────────────────────────────────────────────────

    /**
     * Compute the GS1 mod-10 check digit for a 13-digit body
     * (indicator + company prefix + item reference, left-padded to 13).
     */
    public function computeCheckDigit(string $digits13): int
    {
        $digits13 = str_pad($digits13, 13, '0', STR_PAD_LEFT);
        if (strlen($digits13) !== 13 || !ctype_digit($digits13)) {
            throw new InvalidArgumentException('Check-digit body must be 13 digits');
        }
        $sum = 0;
        // GS1: from the rightmost body digit, weights alternate 3,1,3,1...
        for ($i = 0; $i < 13; $i++) {
            $d      = (int) $digits13[12 - $i];
            $weight = ($i % 2 === 0) ? 3 : 1;
            $sum   += $d * $weight;
        }
        return (10 - ($sum % 10)) % 10;
    }

    /**
     * Validate that companyPrefix + itemRefWithIndicator forms a valid GTIN-14.
     * itemRefWithIndicator is the SGTIN "ItemRef+Indicator" field (indicator digit
     * first). The combined CP + IRI must be 13 digits; the 14th is the check digit.
     *
     * @return array{valid:bool, gtin14:?string, check_digit:?int, reason:?string}
     */
    public function validateGtin(string $companyPrefix, string $itemRefWithIndicator, int $expectedCheckDigit = null): array
    {
        if (!ctype_digit($companyPrefix) || !ctype_digit($itemRefWithIndicator)) {
            return ['valid' => false, 'gtin14' => null, 'check_digit' => null, 'reason' => 'Company Prefix and ItemRef must be digits only'];
        }

        $body = $companyPrefix . $itemRefWithIndicator;
        if (strlen($body) > 13) {
            return ['valid' => false, 'gtin14' => null, 'check_digit' => null, 'reason' => 'Company Prefix + ItemRef exceeds 13 digits'];
        }
        $body13 = str_pad($body, 13, '0', STR_PAD_LEFT);
        $check  = $this->computeCheckDigit($body13);
        $gtin14 = $body13 . $check;

        if ($expectedCheckDigit !== null && $expectedCheckDigit !== $check) {
            return [
                'valid'       => false,
                'gtin14'      => $gtin14,
                'check_digit' => $check,
                'reason'      => "Check digit mismatch: expected {$check}, got {$expectedCheckDigit}",
            ];
        }

        return ['valid' => true, 'gtin14' => $gtin14, 'check_digit' => $check, 'reason' => null];
    }

    // ─────────────────────────────────────────────────────────────
    //  ENCODE
    // ─────────────────────────────────────────────────────────────

    /**
     * Build a 96-bit EPC.
     *
     * @param array $f Keys:
     *   scheme         (string)  SGTIN-96 | GIAI-96
     *   filter         (int)     0..7
     *   partition      (int)     0..6
     *   company_prefix (string)  decimal digits
     *   other          (string)  SGTIN: ItemRef+Indicator | GIAI: Individual Asset Ref
     *   serial         (int)     SGTIN only, 0..2^38-1
     *   enforce_gtin   (bool)    SGTIN only, default false
     *
     * @return array{hex:string, bin:string, scheme:string, fields:array, gtin14:?string, segments:array}
     */
    public function encode(array $f): array
    {
        $scheme = $f['scheme'] ?? self::SCHEME_SGTIN;
        if (!isset(self::HEADER_BITS[$scheme])) {
            throw new InvalidArgumentException("Unknown scheme: {$scheme}");
        }

        $filter    = (int) ($f['filter'] ?? 0);
        $partition = (int) ($f['partition'] ?? 0);
        if ($filter < 0 || $filter > 7) {
            throw new InvalidArgumentException('Filter must be 0..7');
        }

        [$M, $L, $N, $dOther] = $this->partitionRule($scheme, $partition);

        // Company prefix
        $cp = trim((string) ($f['company_prefix'] ?? ''));
        if ($cp === '') {
            $cp = '0';
        }
        if (!ctype_digit($cp)) {
            throw new InvalidArgumentException('Company Prefix must be decimal digits only');
        }
        if (strlen($cp) > $L) {
            throw new InvalidArgumentException("Company Prefix must be at most {$L} digits");
        }
        $cpPadded = str_pad($cp, $L, '0', STR_PAD_LEFT);
        $cpBits   = $this->decStrToBits($cpPadded, $M);

        $other = trim((string) ($f['other'] ?? ''));
        if ($other === '') {
            $other = '0';
        }
        if (!ctype_digit($other)) {
            throw new InvalidArgumentException('Reference field must be decimal digits only');
        }

        $gtin14 = null;
        $segments = [
            ['Header',    self::HEADER_BITS[$scheme]['bin'], 8],
            ['Filter',    $this->decStrToBits((string) $filter, 3), 3],
            ['Partition', $this->decStrToBits((string) $partition, 3), 3],
            ['CompanyPrefix', $cpBits, $M],
        ];

        if ($scheme === self::SCHEME_SGTIN) {
            if (strlen($other) > $dOther) {
                throw new InvalidArgumentException("ItemRef+Indicator must be at most {$dOther} digits");
            }
            $otherPadded = str_pad($other, $dOther, '0', STR_PAD_LEFT);
            $otherBits   = $this->decStrToBits($otherPadded, $N);

            // Optional GTIN check-digit enforcement
            if (!empty($f['enforce_gtin'])) {
                $check = $f['gtin_check_digit'] ?? null;
                $res   = $this->validateGtin($cpPadded, $otherPadded, $check !== null ? (int) $check : null);
                if (!$res['valid']) {
                    throw new InvalidArgumentException('GTIN validation failed: ' . $res['reason']);
                }
                $gtin14 = $res['gtin14'];
            } else {
                $gtin14 = $this->validateGtin($cpPadded, $otherPadded)['gtin14'];
            }

            $serial = (int) ($f['serial'] ?? 0);
            if ($serial < 0 || $serial > self::SERIAL_MAX) {
                throw new InvalidArgumentException('Serial out of range (0 .. 2^38-1)');
            }
            $serialBits = $this->decStrToBits((string) $serial, self::SERIAL_BITS);

            $segments[] = ['ItemRef+Indicator', $otherBits, $N];
            $segments[] = ['Serial', $serialBits, self::SERIAL_BITS];

            $fields = [
                'company_prefix'   => $cpPadded,
                'item_reference'   => $otherPadded,
                'serial'           => $serial,
            ];
        } else { // GIAI
            if (strlen($other) > $dOther) {
                throw new InvalidArgumentException("Asset Ref must be at most {$dOther} digits");
            }
            if (strlen($other) > 1 && $other[0] === '0') {
                throw new InvalidArgumentException("Asset Ref cannot have leading zeros (except single '0')");
            }
            $otherBits = $this->decStrToBits($other, $N);
            $segments[] = ['IndividualAssetRef', $otherBits, $N];

            $fields = [
                'company_prefix'      => $cpPadded,
                'individual_asset_ref'=> $other,
            ];
        }

        $bin = implode('', array_map(fn ($s) => $s[1], $segments));
        if (strlen($bin) !== 96) {
            throw new InvalidArgumentException('Internal error: bit length = ' . strlen($bin));
        }
        $hex = $this->bin96ToHex($bin);

        return [
            'hex'      => $hex,
            'bin'      => $bin,
            'scheme'   => $scheme,
            'filter'   => $filter,
            'partition'=> $partition,
            'fields'   => $fields,
            'gtin14'   => $gtin14,
            'segments' => $this->describeSegments($segments, $scheme, $filter, $partition, $fields),
        ];
    }

    // ─────────────────────────────────────────────────────────────
    //  DECODE
    // ─────────────────────────────────────────────────────────────

    /**
     * Reverse a 96-bit EPC hex string back to its structured fields.
     *
     * @return array{hex:string, bin:string, scheme:string, filter:int, partition:int, fields:array, gtin14:?string, segments:array}
     */
    public function decode(string $hex): array
    {
        $bin = $this->hexToBin96($hex);

        $headerBits = substr($bin, 0, 8);
        $scheme = null;
        foreach (self::HEADER_BITS as $name => $h) {
            if ($h['bin'] === $headerBits) {
                $scheme = $name;
                break;
            }
        }
        if ($scheme === null) {
            throw new InvalidArgumentException('Unrecognized EPC header: 0x' . strtoupper(dechex(bindec($headerBits))));
        }

        $filter    = bindec(substr($bin, 8, 3));
        $partition = bindec(substr($bin, 11, 3));
        [$M, $L, $N, $dOther] = $this->partitionRule($scheme, $partition);

        $cpBits = substr($bin, 14, $M);
        $cp     = str_pad($this->bitsToDecStr($cpBits), $L, '0', STR_PAD_LEFT);

        $offset = 14 + $M;

        if ($scheme === self::SCHEME_SGTIN) {
            $iriBits    = substr($bin, $offset, $N);
            $iri        = str_pad($this->bitsToDecStr($iriBits), $dOther, '0', STR_PAD_LEFT);
            $offset    += $N;
            $serialBits = substr($bin, $offset, self::SERIAL_BITS);
            $serial     = (int) $this->bitsToDecStr($serialBits);

            $gtin14 = $this->validateGtin($cp, $iri)['gtin14'];

            $fields = [
                'company_prefix' => $cp,
                'item_reference' => $iri,
                'serial'         => $serial,
            ];
        } else { // GIAI
            $iarBits = substr($bin, $offset, $N);
            $iar     = $this->bitsToDecStr($iarBits);
            $gtin14  = null;

            $fields = [
                'company_prefix'       => $cp,
                'individual_asset_ref' => $iar,
            ];
        }

        // Rebuild segment view for parity with encode()
        $segments = $this->encode(array_merge([
            'scheme'    => $scheme,
            'filter'    => $filter,
            'partition' => $partition,
            'company_prefix' => $cp,
        ], $scheme === self::SCHEME_SGTIN
            ? ['other' => $fields['item_reference'], 'serial' => $fields['serial']]
            : ['other' => $fields['individual_asset_ref']]
        ))['segments'];

        return [
            'hex'       => strtoupper(preg_replace('/\s+/', '', $hex)),
            'bin'       => $bin,
            'scheme'    => $scheme,
            'filter'    => $filter,
            'partition' => $partition,
            'fields'    => $fields,
            'gtin14'    => $gtin14,
            'segments'  => $segments,
        ];
    }

    // ─────────────────────────────────────────────────────────────
    //  Segment description (for UI tables / debugging)
    // ─────────────────────────────────────────────────────────────

    private function describeSegments(array $segments, string $scheme, int $filter, int $partition, array $fields): array
    {
        $out = [];
        foreach ($segments as [$name, $bits, $blen]) {
            $value = match ($name) {
                'Header'             => '0x' . strtoupper(str_pad(dechex(self::HEADER_BITS[$scheme]['hex']), 2, '0', STR_PAD_LEFT)),
                'Filter'             => (string) $filter,
                'Partition'          => (string) $partition,
                'CompanyPrefix'      => $fields['company_prefix'],
                'ItemRef+Indicator'  => $fields['item_reference'] ?? '',
                'IndividualAssetRef' => $fields['individual_asset_ref'] ?? '',
                'Serial'             => (string) ($fields['serial'] ?? ''),
                default              => '',
            };
            $hseg = ($blen % 4 === 0)
                ? strtoupper(str_pad(dechex(bindec($bits)), intdiv($blen, 4), '0', STR_PAD_LEFT))
                : '—';
            $out[] = [
                'field'  => $name,
                'value'  => $value,
                'bits'   => $blen,
                'binary' => $bits,
                'hex'    => $hseg,
            ];
        }
        return $out;
    }
}
