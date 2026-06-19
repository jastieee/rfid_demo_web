// gs1.js — GS1 SGTIN-96 / GIAI-96 encoder for in-browser live preview.
//
// Ported from the GS1 Encoding Helper tool. This is PREVIEW ONLY — the
// PHP App\Services\Gs1Codec is authoritative. Use this to show the technician
// an instant breakdown as they type; the server re-encodes on commission.
//
// Usage in a Vue component:
//   import { encode, decode, partitionRule, SCHEMES, PARTITION_OPTIONS } from "./gs1";
//   const out = encode({ scheme: "SGTIN-96", filter: 3, partition: 5,
//                        companyPrefix: "0614141", other: "812345", serial: 1234567 });
//   // out.hex, out.bin, out.gtin14, out.segments

export const SCHEMES = { SGTIN: "SGTIN-96", GIAI: "GIAI-96" };

const HEADER_BITS = {
    "SGTIN-96": { hex: 0x30, bin: "00110000" },
    "GIAI-96": { hex: 0x34, bin: "00110100" },
};

// partition: [M_bits, L_digits]
const PARTITIONS_SGTIN = {
    0: [40, 12], 1: [37, 11], 2: [34, 10], 3: [30, 9],
    4: [27, 8], 5: [24, 7], 6: [20, 6],
};
// partition: [M_bits, L_digits, N_bits, IAR_digits]
const PARTITIONS_GIAI = {
    0: [40, 12, 42, 12], 1: [37, 11, 45, 13], 2: [34, 10, 48, 14],
    3: [30, 9, 52, 15], 4: [27, 8, 55, 16], 5: [24, 7, 58, 17],
    6: [20, 6, 62, 18],
};

export const SERIAL_BITS = 38;
export const SERIAL_MAX = 2n ** 38n - 1n;

// ── helpers ───────────────────────────────────────────────────
function toBitsFixed(value, bitLen) {
    if (value < 0n) throw new Error("Negative value not allowed");
    let b = value.toString(2);
    if (b.length > bitLen) throw new Error(`Value exceeds ${bitLen} bits`);
    return b.padStart(bitLen, "0");
}

function binToHex96(binStr) {
    if (binStr.length !== 96) throw new Error("Binary must be 96 bits");
    let hex = "";
    for (let i = 0; i < 96; i += 4) {
        hex += parseInt(binStr.slice(i, i + 4), 2).toString(16).toUpperCase();
    }
    return hex;
}

function hexToBin96(hex) {
    hex = hex.replace(/\s+/g, "").toUpperCase();
    if (!/^[0-9A-F]{24}$/.test(hex)) throw new Error("EPC must be 24 hex characters");
    let bin = "";
    for (let i = 0; i < 24; i++) {
        bin += parseInt(hex[i], 16).toString(2).padStart(4, "0");
    }
    return bin;
}

function isDigits(s) {
    return /^\d*$/.test(s);
}

export function partitionRule(scheme, partition) {
    if (scheme === SCHEMES.SGTIN) {
        const [M, L] = PARTITIONS_SGTIN[partition];
        return [M, L, 44 - M, 13 - L]; // [M, L, N, dOther]
    }
    return PARTITIONS_GIAI[partition];
}

/** Dropdown options for the partition <select>, matching the helper tool. */
export function partitionOptions(scheme) {
    const table = scheme === SCHEMES.SGTIN ? PARTITIONS_SGTIN : PARTITIONS_GIAI;
    return Object.keys(table).map((p) => {
        if (scheme === SCHEMES.SGTIN) {
            const [M, L] = table[p];
            const N = 44 - M, iri = 13 - L;
            return { value: Number(p), label: `${p}  (CP ${L} digits, ${M}b; IRI ${iri} digits, ${N}b)` };
        }
        const [M, L, N, iar] = table[p];
        return { value: Number(p), label: `${p}  (CP ${L} digits, ${M}b; Asset ${iar} digits, ${N}b)` };
    });
}

// ── GTIN check digit (GS1 mod-10) ─────────────────────────────
export function computeCheckDigit(body13) {
    const d = String(body13).padStart(13, "0");
    let sum = 0;
    for (let i = 0; i < 13; i++) {
        const digit = Number(d[12 - i]);
        sum += digit * (i % 2 === 0 ? 3 : 1);
    }
    return (10 - (sum % 10)) % 10;
}

export function buildGtin14(companyPrefix, itemRefWithIndicator) {
    const body = String(companyPrefix) + String(itemRefWithIndicator);
    const body13 = body.padStart(13, "0");
    return body13 + computeCheckDigit(body13);
}

// ── ENCODE ────────────────────────────────────────────────────
/**
 * @param {object} f { scheme, filter, partition, companyPrefix, other, serial? }
 * @returns {object} { hex, bin, scheme, gtin14, segments }
 */
export function encode(f) {
    const scheme = f.scheme || SCHEMES.SGTIN;
    if (!HEADER_BITS[scheme]) throw new Error(`Unknown scheme: ${scheme}`);

    const filter = Number(f.filter ?? 0);
    const partition = Number(f.partition ?? 0);
    if (filter < 0 || filter > 7) throw new Error("Filter must be 0..7");

    const [M, L, N, dOther] = partitionRule(scheme, partition);

    let cp = String(f.companyPrefix ?? "").trim() || "0";
    if (!isDigits(cp)) throw new Error("Company Prefix must be decimal digits only");
    if (cp.length > L) throw new Error(`Company Prefix must be at most ${L} digits`);
    const cpPadded = cp.padStart(L, "0");
    const cpBits = toBitsFixed(BigInt(cpPadded), M);

    let other = String(f.other ?? "").trim() || "0";
    if (!isDigits(other)) throw new Error("Reference field must be decimal digits only");

    const segments = [
        ["Header", HEADER_BITS[scheme].bin, 8],
        ["Filter", toBitsFixed(BigInt(filter), 3), 3],
        ["Partition", toBitsFixed(BigInt(partition), 3), 3],
        ["CompanyPrefix", cpBits, M],
    ];

    let gtin14 = null;
    const fields = { company_prefix: cpPadded };

    if (scheme === SCHEMES.SGTIN) {
        if (other.length > dOther) throw new Error(`ItemRef+Indicator must be at most ${dOther} digits`);
        const otherPadded = other.padStart(dOther, "0");
        const otherBits = toBitsFixed(BigInt(otherPadded), N);

        const serial = BigInt(f.serial ?? 0);
        if (serial < 0n || serial > SERIAL_MAX) throw new Error("Serial out of range (0 .. 2^38-1)");

        segments.push(["ItemRef+Indicator", otherBits, N]);
        segments.push(["Serial", toBitsFixed(serial, SERIAL_BITS), SERIAL_BITS]);

        gtin14 = buildGtin14(cpPadded, otherPadded);
        fields.item_reference = otherPadded;
        fields.serial = Number(serial);
    } else {
        if (other.length > dOther) throw new Error(`Asset Ref must be at most ${dOther} digits`);
        if (other.length > 1 && other[0] === "0") throw new Error("Asset Ref cannot have leading zeros");
        const otherBits = toBitsFixed(BigInt(other), N);
        segments.push(["IndividualAssetRef", otherBits, N]);
        fields.individual_asset_ref = other;
    }

    const bin = segments.map((s) => s[1]).join("");
    if (bin.length !== 96) throw new Error(`Internal error: bit length = ${bin.length}`);
    const hex = binToHex96(bin);

    return { hex, bin, scheme, filter, partition, gtin14, fields, segments: describe(segments, scheme, filter, partition, fields) };
}

// ── DECODE ────────────────────────────────────────────────────
export function decode(hexInput) {
    const bin = hexToBin96(hexInput);
    const headerBits = bin.slice(0, 8);

    let scheme = null;
    for (const [name, h] of Object.entries(HEADER_BITS)) {
        if (h.bin === headerBits) { scheme = name; break; }
    }
    if (!scheme) throw new Error("Unrecognized EPC header");

    const filter = parseInt(bin.slice(8, 11), 2);
    const partition = parseInt(bin.slice(11, 14), 2);
    const [M, L, N, dOther] = partitionRule(scheme, partition);

    const cp = BigInt("0b" + bin.slice(14, 14 + M)).toString().padStart(L, "0");
    let offset = 14 + M;

    const fields = { company_prefix: cp };
    let gtin14 = null;

    if (scheme === SCHEMES.SGTIN) {
        const iri = BigInt("0b" + bin.slice(offset, offset + N)).toString().padStart(dOther, "0");
        offset += N;
        const serial = Number(BigInt("0b" + bin.slice(offset, offset + SERIAL_BITS)));
        gtin14 = buildGtin14(cp, iri);
        fields.item_reference = iri;
        fields.serial = serial;
    } else {
        const iar = BigInt("0b" + bin.slice(offset, offset + N)).toString();
        fields.individual_asset_ref = iar;
    }

    return { hex: hexInput.replace(/\s+/g, "").toUpperCase(), bin, scheme, filter, partition, gtin14, fields };
}

// ── segment description for table rendering ───────────────────
function describe(segments, scheme, filter, partition, fields) {
    return segments.map(([name, bits, blen]) => {
        let value = "";
        if (name === "Header") value = `0x${HEADER_BITS[scheme].hex.toString(16).padStart(2, "0").toUpperCase()}`;
        else if (name === "Filter") value = String(filter);
        else if (name === "Partition") value = String(partition);
        else if (name === "CompanyPrefix") value = fields.company_prefix;
        else if (name === "ItemRef+Indicator") value = fields.item_reference ?? "";
        else if (name === "IndividualAssetRef") value = fields.individual_asset_ref ?? "";
        else if (name === "Serial") value = String(fields.serial ?? "");

        const hex = blen % 4 === 0
            ? parseInt(bits, 2).toString(16).toUpperCase().padStart(blen / 4, "0")
            : "—";
        return { field: name, value, bits: blen, binary: bits, hex };
    });
}
