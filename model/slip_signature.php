<?php

declare(strict_types=1);

if (!function_exists('slipHmacConfig')) {
    /**
     * @return array<string, mixed>
     */
    function slipHmacConfig(): array
    {
        static $cfg = null;
        if (is_array($cfg)) {
            return $cfg;
        }

        $loaded = require __DIR__ . '/../config/slip_hmac.php';
        $cfg = is_array($loaded) ? $loaded : [];

        return $cfg;
    }
}

if (!function_exists('slipHmacSecret')) {
    function slipHmacSecret(): string
    {
        $cfg = slipHmacConfig();
        return trim((string) ($cfg['secret'] ?? ''));
    }
}

if (!function_exists('generateSlipVerificationCode')) {
    function generateSlipVerificationCode(): string
    {
        try {
            $bytes = random_bytes(12);
        } catch (\Throwable $e) {
            $bytes = substr(hash('sha256', uniqid('', true), true), 0, 12);
        }
        return 'S' . strtoupper(bin2hex($bytes)); // 25 chars total (fits easily in QR)
    }
}

if (!function_exists('computeSlipMarksDigest')) {
    /**
     * @param array<int, array<string, mixed>> $normalizedMarks
     */
    function computeSlipMarksDigest(array $normalizedMarks): string
    {
        $rows = [];
        foreach ($normalizedMarks as $m) {
            $rows[] = implode(':', [
                strtoupper(trim((string) ($m['coursecode'] ?? ''))),
                number_format((float) ($m['ca'] ?? 0), 2, '.', ''),
                number_format((float) ($m['exam'] ?? 0), 2, '.', ''),
                number_format((float) ($m['total'] ?? 0), 2, '.', ''),
                number_format((float) ($m['creditvalue'] ?? 0), 2, '.', ''),
                strtoupper(trim((string) ($m['grade'] ?? ''))),
            ]);
        }
        sort($rows, SORT_STRING);
        return hash('sha256', implode("\n", $rows));
    }
}

if (!function_exists('buildSlipPayload')) {
    /**
     * @param array<string, mixed> $data
     */
    function buildSlipPayload(array $data): string
    {
        return implode('|', [
            (string) ($data['version'] ?? 'v1'),
            strtoupper(trim((string) ($data['verification_code'] ?? ''))),
            strtoupper(trim((string) ($data['matnum'] ?? ''))),
            trim((string) ($data['acadyear'] ?? '')),
            (string) ((int) ($data['semester'] ?? 0)),
            number_format((float) ($data['gpa'] ?? 0), 2, '.', ''),
            number_format((float) ($data['credits_attempted'] ?? 0), 2, '.', ''),
            number_format((float) ($data['credits_earned'] ?? 0), 2, '.', ''),
            (string) ((int) ($data['courses_count'] ?? 0)),
            strtolower(trim((string) ($data['marks_digest'] ?? ''))),
            trim((string) ($data['issued_at'] ?? '')),
        ]);
    }
}

if (!function_exists('signSlipPayload')) {
    function signSlipPayload(string $payload, ?string $secret = null): string
    {
        return hash_hmac('sha256', $payload, ($secret !== null && $secret !== '') ? $secret : slipHmacSecret());
    }
}

if (!function_exists('verifySlipSignature')) {
    function verifySlipSignature(string $payload, string $signature, ?string $secret = null): bool
    {
        $cleanSig = strtolower(trim($signature));
        if (!preg_match('/^[a-f0-9]{64}$/', $cleanSig)) {
            return false;
        }
        $expected = strtolower(signSlipPayload($payload, $secret));
        return hash_equals($expected, $cleanSig);
    }
}

if (!function_exists('buildSlipVerificationUrl')) {
    function buildSlipVerificationUrl(string $verificationCode): string
    {
        $scheme = (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
            ? 'https'
            : 'http';

        if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO'])) {
            $proto = strtolower(trim(explode(',', (string) $_SERVER['HTTP_X_FORWARDED_PROTO'])[0]));
            if ($proto === 'http' || $proto === 'https') {
                $scheme = $proto;
            }
        }

        $host = trim((string) ($_SERVER['HTTP_HOST'] ?? 'localhost'));
        $scriptName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
        $dir = $scriptName !== '' ? dirname($scriptName) : '';

        $baseDir = '';
        if (preg_match('#^(.*?)/view$#', $dir, $m)) {
            $baseDir = $m[1];
        } elseif ($dir !== '/' && $dir !== '.' && $dir !== '') {
            $baseDir = $dir;
        }

        return $scheme . '://' . $host . $baseDir . '/verify_slip.php?c=' . rawurlencode($verificationCode);
    }
}

if (!function_exists('issueResultSlipVerification')) {
    /**
     * @param array<string, mixed> $slipData
     * @return array<string, mixed>|null
     */
    function issueResultSlipVerification(mysqli $link, array $slipData): ?array
    {
        $matnum = strtoupper(trim((string) ($slipData['matnum'] ?? '')));
        $acadyear = trim((string) ($slipData['acadyear'] ?? ''));
        $semester = (int) ($slipData['semester'] ?? 0);

        if ($matnum === '' || $acadyear === '' || $semester <= 0) {
            return null;
        }

        $verificationCode = generateSlipVerificationCode();
        $issuedAt = gmdate('Y-m-d\TH:i:s\Z');
        $gpa = round((float) ($slipData['gpa'] ?? 0), 2);
        $creditsAttempted = round((float) ($slipData['credits_attempted'] ?? 0), 2);
        $creditsEarned = round((float) ($slipData['credits_earned'] ?? 0), 2);
        $coursesCount = max(0, (int) ($slipData['courses_count'] ?? 0));
        $marksDigest = (string) ($slipData['marks_digest'] ?? hash('sha256', ''));

        $payload = buildSlipPayload([
            'version' => 'v1',
            'verification_code' => $verificationCode,
            'matnum' => $matnum,
            'acadyear' => $acadyear,
            'semester' => $semester,
            'gpa' => $gpa,
            'credits_attempted' => $creditsAttempted,
            'credits_earned' => $creditsEarned,
            'courses_count' => $coursesCount,
            'marks_digest' => $marksDigest,
            'issued_at' => $issuedAt,
        ]);

        $signature = signSlipPayload($payload);

        $safeCode = $link->real_escape_string($verificationCode);
        $safeMat = $link->real_escape_string($matnum);
        $safeYear = $link->real_escape_string($acadyear);
        $safeFaculty = $link->real_escape_string((string) ($slipData['faculty'] ?? ''));
        $safeDept = $link->real_escape_string((string) ($slipData['department'] ?? ''));
        $safeProg = $link->real_escape_string((string) ($slipData['programme'] ?? ''));
        $safeDigest = $link->real_escape_string($marksDigest);
        $safePayload = $link->real_escape_string($payload);
        $safeSig = $link->real_escape_string($signature);
        $safeIssuerType = $link->real_escape_string((string) ($slipData['issued_by_type'] ?? 'system'));
        $issuerIdRaw = trim((string) ($slipData['issued_by_id'] ?? ''));
        $safeIssuerId = $issuerIdRaw !== '' ? "'" . $link->real_escape_string($issuerIdRaw) . "'" : 'NULL';

        $sql = "INSERT INTO tbl_result_slip_verifications (
                    verification_code, matnum, acadyear, semester,
                    faculty, department, programme,
                    gpa, credits_attempted, credits_earned, courses_count,
                    marks_digest, payload, signature, status,
                    issued_by_type, issued_by_id
                ) VALUES (
                    '{$safeCode}', '{$safeMat}', '{$safeYear}', {$semester},
                    '{$safeFaculty}', '{$safeDept}', '{$safeProg}',
                    {$gpa}, {$creditsAttempted}, {$creditsEarned}, {$coursesCount},
                    '{$safeDigest}', '{$safePayload}', '{$safeSig}', 'active',
                    '{$safeIssuerType}', {$safeIssuerId}
                )";

        if (!@$link->query($sql)) {
            return null;
        }

        return [
            'id' => (int) $link->insert_id,
            'verification_code' => $verificationCode,
            'matnum' => $matnum,
            'acadyear' => $acadyear,
            'semester' => $semester,
            'gpa' => $gpa,
            'credits_attempted' => $creditsAttempted,
            'credits_earned' => $creditsEarned,
            'courses_count' => $coursesCount,
            'marks_digest' => $marksDigest,
            'payload' => $payload,
            'signature' => $signature,
            'issued_at' => $issuedAt,
            'verify_url' => buildSlipVerificationUrl($verificationCode),
        ];
    }
}

/* ---------------- Pure-PHP QR Code (Version 1-L / 2-L / 3-L Byte Mode) -> PNG Base64 ---------------- */

if (!function_exists('slipQrGfMul')) {
    function slipQrGfMul(int $a, int $b): int
    {
        $res = 0;
        while ($b > 0) {
            if ($b & 1) {
                $res ^= $a;
            }
            $a <<= 1;
            if ($a & 0x100) {
                $a ^= 0x11d;
            }
            $b >>= 1;
        }
        return $res & 0xff;
    }
}

if (!function_exists('slipQrRsGeneratorPoly')) {
    /** @return array<int, int> */
    function slipQrRsGeneratorPoly(int $ecLen): array
    {
        $poly = [1];
        $root = 1;
        for ($i = 0; $i < $ecLen; $i++) {
            $next = array_fill(0, count($poly) + 1, 0);
            for ($j = 0; $j < count($poly); $j++) {
                $next[$j] ^= slipQrGfMul($poly[$j], $root);
                $next[$j + 1] ^= $poly[$j];
            }
            $poly = $next;
            $root = slipQrGfMul($root, 2);
        }
        return $poly;
    }
}

if (!function_exists('slipQrRsEncode')) {
    /**
     * @param array<int, int> $data
     * @return array<int, int>
     */
    function slipQrRsEncode(array $data, int $ecLen): array
    {
        $gen = slipQrRsGeneratorPoly($ecLen);
        $ec = array_fill(0, $ecLen, 0);

        foreach ($data as $byteVal) {
            $factor = ($byteVal & 0xff) ^ $ec[0];
            array_shift($ec);
            $ec[] = 0;
            for ($i = 0; $i < $ecLen; $i++) {
                $ec[$i] ^= slipQrGfMul($gen[$ecLen - 1 - $i], $factor);
            }
        }
        return $ec;
    }
}

if (!function_exists('slipQrBuildMatrix')) {
    /**
     * Supports Version 1 (21x21, up to 17 bytes), Version 2 (25x25, up to 32 bytes),
     * and Version 3 (29x29, up to 53 bytes) with Low EC and Mask 0.
     *
     * @return array{size:int, modules:array<int, array<int, bool>>}|null
     */
    function slipQrBuildMatrix(string $text): ?array
    {
        $bytes = array_values(unpack('C*', $text) ?: []);
        $len = count($bytes);

        if ($len <= 17) {
            $version = 1;
            $size = 21;
            $dataCodewordsTotal = 19;
            $ecCodewordsTotal = 7;
        } elseif ($len <= 32) {
            $version = 2;
            $size = 25;
            $dataCodewordsTotal = 34;
            $ecCodewordsTotal = 10;
        } elseif ($len <= 53) {
            $version = 3;
            $size = 29;
            $dataCodewordsTotal = 55;
            $ecCodewordsTotal = 15;
        } else {
            return null;
        }

        // Format bits for EC Level L (01) + Mask 0 (000) => 0x77c4
        $formatBits = 0x77c4;

        $bits = [];
        $pushBits = static function (int $val, int $count) use (&$bits): void {
            for ($i = $count - 1; $i >= 0; $i--) {
                $bits[] = (($val >> $i) & 1) === 1 ? 1 : 0;
            }
        };

        $pushBits(0b0100, 4); // Byte mode
        $pushBits($len, 8);  // Character count
        foreach ($bytes as $b) {
            $pushBits($b, 8);
        }

        $maxDataBits = $dataCodewordsTotal * 8;
        $termLen = min(4, max(0, $maxDataBits - count($bits)));
        if ($termLen > 0) {
            $pushBits(0, $termLen);
        }
        while (count($bits) % 8 !== 0) {
            $bits[] = 0;
        }

        $dataBytes = [];
        for ($i = 0; $i < count($bits); $i += 8) {
            $byte = 0;
            for ($j = 0; $j < 8; $j++) {
                $byte = ($byte << 1) | ($bits[$i + $j] ?? 0);
            }
            $dataBytes[] = $byte;
        }

        $padToggle = 0;
        while (count($dataBytes) < $dataCodewordsTotal) {
            $dataBytes[] = ($padToggle % 2 === 0) ? 0xEC : 0x11;
            $padToggle++;
        }

        $ecBytes = slipQrRsEncode($dataBytes, $ecCodewordsTotal);
        $codewords = array_merge($dataBytes, $ecBytes);

        $modules = array_fill(0, $size, array_fill(0, $size, false));
        $reserved = array_fill(0, $size, array_fill(0, $size, false));

        $placeFinder = static function (int $top, int $left) use (&$modules, &$reserved, $size): void {
            for ($r = -1; $r <= 7; $r++) {
                for ($c = -1; $c <= 7; $c++) {
                    $rr = $top + $r;
                    $cc = $left + $c;
                    if ($rr < 0 || $rr >= $size || $cc < 0 || $cc >= $size) {
                        continue;
                    }
                    $isDark = ($r >= 0 && $r <= 6 && ($c === 0 || $c === 6))
                        || ($c >= 0 && $c <= 6 && ($r === 0 || $r === 6))
                        || ($r >= 2 && $r <= 4 && $c >= 2 && $c <= 4);
                    $modules[$rr][$cc] = $isDark;
                    $reserved[$rr][$cc] = true;
                }
            }
        };

        $placeFinder(0, 0);
        $placeFinder(0, $size - 7);
        $placeFinder($size - 7, 0);

        if ($version >= 2) {
            $alignCenter = ($version === 2) ? 18 : 22;
            for ($r = -2; $r <= 2; $r++) {
                for ($c = -2; $c <= 2; $c++) {
                    $rr = $alignCenter + $r;
                    $cc = $alignCenter + $c;
                    $modules[$rr][$cc] = (abs($r) === 2 || abs($c) === 2 || ($r === 0 && $c === 0));
                    $reserved[$rr][$cc] = true;
                }
            }
        }

        for ($i = 8; $i < $size - 8; $i++) {
            $dark = ($i % 2 === 0);
            if (!$reserved[6][$i]) {
                $modules[6][$i] = $dark;
                $reserved[6][$i] = true;
            }
            if (!$reserved[$i][6]) {
                $modules[$i][6] = $dark;
                $reserved[$i][6] = true;
            }
        }

        $modules[$size - 8][8] = true;
        $reserved[$size - 8][8] = true;

        for ($i = 0; $i < 8; $i++) {
            if ($i < 6) {
                $reserved[8][$i] = true;
                $reserved[$i][8] = true;
            } else {
                $reserved[8][$i + 1] = true;
                $reserved[$size - 1 - $i][8] = true;
            }
            $reserved[8][$size - 1 - $i] = true;
            if ($i < 7) {
                $reserved[$size - 7 + $i][8] = true;
            }
        }

        $bitIdx = 0;
        $totalBits = count($codewords) * 8;
        $goingUp = true;

        for ($col = $size - 1; $col >= 1; $col -= 2) {
            if ($col === 6) {
                $col--;
            }

            $rows = $goingUp ? range($size - 1, 0, -1) : range(0, $size - 1, 1);
            foreach ($rows as $row) {
                for ($offset = 0; $offset < 2; $offset++) {
                    $c = $col - $offset;
                    if ($reserved[$row][$c]) {
                        continue;
                    }
                    $bit = 0;
                    if ($bitIdx < $totalBits) {
                        $cwIndex = intdiv($bitIdx, 8);
                        $shift = 7 - ($bitIdx % 8);
                        $bit = (($codewords[$cwIndex] >> $shift) & 1);
                        $bitIdx++;
                    }
                    $maskDark = ((($row + $c) % 2) === 0) ? 1 : 0;
                    $modules[$row][$c] = (($bit ^ $maskDark) === 1);
                }
            }
            $goingUp = !$goingUp;
        }

        for ($i = 0; $i < 15; $i++) {
            $bit = (($formatBits >> (14 - $i)) & 1) === 1;
            if ($i < 6) {
                $modules[8][$i] = $bit;
            } elseif ($i === 6) {
                $modules[8][7] = $bit;
            } elseif ($i === 7) {
                $modules[8][8] = $bit;
            } elseif ($i === 8) {
                $modules[7][8] = $bit;
            } else {
                $modules[14 - $i][8] = $bit;
            }

            if ($i < 8) {
                $modules[$size - 1 - $i][8] = $bit;
            } else {
                $modules[8][$size - 15 + $i] = $bit;
            }
        }

        return [
            'size' => $size,
            'modules' => $modules,
        ];
    }
}

if (!function_exists('generateQrCodePngBase64')) {
    function generateQrCodePngBase64(string $text, int $targetPx = 120): ?string
    {
        if (!function_exists('imagecreate') || !function_exists('imagepng')) {
            return null;
        }

        $qr = slipQrBuildMatrix($text);
        if (!$qr) {
            return null;
        }

        $quietZone = 2;
        $size = (int) $qr['size'];
        $gridSize = $size + ($quietZone * 2);
        $scale = max(3, (int) floor($targetPx / max(1, $gridSize)));
        $imgSize = $gridSize * $scale;

        $img = @imagecreate($imgSize, $imgSize);
        if (!$img) {
            return null;
        }

        $white = imagecolorallocate($img, 255, 255, 255);
        $black = imagecolorallocate($img, 15, 23, 42);
        imagefill($img, 0, 0, $white);

        /** @var array<int, array<int, bool>> $modules */
        $modules = $qr['modules'];

        for ($r = 0; $r < $size; $r++) {
            for ($c = 0; $c < $size; $c++) {
                if (!empty($modules[$r][$c])) {
                    $x1 = ($c + $quietZone) * $scale;
                    $y1 = ($r + $quietZone) * $scale;
                    $x2 = $x1 + $scale - 1;
                    $y2 = $y1 + $scale - 1;
                    imagefilledrectangle($img, $x1, $y1, $x2, $y2, $black);
                }
            }
        }

        ob_start();
        imagepng($img);
        $png = (string) ob_get_clean();
        imagedestroy($img);

        if ($png === '') {
            return null;
        }

        return 'data:image/png;base64,' . base64_encode($png);
    }
}
