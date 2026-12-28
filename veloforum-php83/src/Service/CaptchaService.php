<?php

declare(strict_types=1);

namespace VeloForum\Service;

/**
 * Wzmocniony serwerowy generator i walidator wyzwań CAPTCHA (domyślnie 6-znakowy kod alfanumeryczny).
 * Renderuje obraz PNG z falami i zniekształceniem przez GD lub wektorowe ścieżki <path> (zero jawnego <text> w SVG),
 * wiąże token z sesją i skrótem IP, wymusza minimalny czas wypełniania oraz limit odświeżeń.
 */
final class CaptchaService
{
    private const SESSION_KEY = '_vf_reg_captcha';
    private const REFRESH_SESSION_KEY = '_vf_reg_captcha_refreshes';
    private const TTL_SECONDS = 300;
    private const MIN_HUMAN_SECONDS = 2;
    private const REFRESH_WINDOW_SECONDS = 600;
    private const MAX_REFRESHES_PER_WINDOW = 25;

    /**
     * Sprawdza i rejestruje limit odświeżeń CAPTCHA w bieżącej sesji.
     */
    public function allowRefresh(): bool
    {
        $now = time();
        $cutoff = $now - self::REFRESH_WINDOW_SECONDS;
        $history = $_SESSION[self::REFRESH_SESSION_KEY] ?? [];
        if (!is_array($history)) {
            $history = [];
        }
        $recent = array_values(array_filter(
            $history,
            static fn ($ts): bool => is_int($ts) && $ts >= $cutoff
        ));
        if (count($recent) >= self::MAX_REFRESHES_PER_WINDOW) {
            $_SESSION[self::REFRESH_SESSION_KEY] = $recent;
            return false;
        }
        $recent[] = $now;
        $_SESSION[self::REFRESH_SESSION_KEY] = $recent;
        return true;
    }

    /**
     * Generuje nowe wyzwanie CAPTCHA i zapisuje jego skrót w sesji.
     *
     * @return array{svg: string, prompt: string, token: string, type: string}
     */
    public function generate(string $type = 'code'): array
    {
        $mode = $type === 'math' ? 'math' : 'code';
        $token = bin2hex(random_bytes(16));

        if ($mode === 'code') {
            $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
            $answer = '';
            $maxIdx = strlen($alphabet) - 1;
            for ($i = 0; $i < 6; $i++) {
                $answer .= $alphabet[random_int(0, $maxIdx)];
            }
            $displayChars = str_split($answer);
            $prompt = 'Przepisz 6 znaków z obrazka';
        } else {
            $opChoice = random_int(0, 2);
            if ($opChoice === 2) {
                $a = random_int(2, 9);
                $b = random_int(2, 8);
                $expr = "{$a}x{$b}=?";
                $answer = (string) ($a * $b);
            } elseif ($opChoice === 1) {
                $a = random_int(8, 24);
                $b = random_int(2, $a - 1);
                $expr = "{$a}-{$b}=?";
                $answer = (string) ($a - $b);
            } else {
                $a = random_int(4, 19);
                $b = random_int(3, 18);
                $expr = "{$a}+{$b}=?";
                $answer = (string) ($a + $b);
            }
            $displayChars = str_split($expr);
            $prompt = 'Wpisz wynik działania z obrazka';
        }

        $markup = $this->canRenderGdPng()
            ? $this->renderGdPngDataImg($displayChars)
            : $this->renderVectorPathSvg($displayChars);

        $_SESSION[self::SESSION_KEY] = [
            'token'       => $token,
            'answer_hash' => hash('sha256', strtoupper(trim($answer)) . '|' . $token),
            'ip_hash'     => $this->clientIpHash(),
            'created_at'  => time(),
            'type'        => $mode,
        ];

        return [
            'svg'    => $markup,
            'prompt' => $prompt,
            'token'  => $token,
            'type'   => $mode,
        ];
    }

    /**
     * Weryfikuje odpowiedź użytkownika i natychmiast unieważnia użyte wyzwanie (single-use).
     *
     * @return array{ok: bool, error?: string}
     */
    public function verify(?string $userInput, ?string $submittedToken, ?string $honeypot = ''): array
    {
        $stored = $_SESSION[self::SESSION_KEY] ?? null;
        unset($_SESSION[self::SESSION_KEY]);

        if (trim((string) $honeypot) !== '') {
            return ['ok' => false, 'error' => 'Weryfikacja anty-bot nie powiodła się.'];
        }

        if (!is_array($stored) || empty($stored['token']) || empty($stored['answer_hash'])) {
            return ['ok' => false, 'error' => 'Wyzwanie CAPTCHA wygasło. Spróbuj ponownie.'];
        }

        $expectedIpHash = (string) ($stored['ip_hash'] ?? '');
        if ($expectedIpHash !== '' && !hash_equals($expectedIpHash, $this->clientIpHash())) {
            return ['ok' => false, 'error' => 'Sesja CAPTCHA zmieniła adres IP. Wygenerowano nowe zadanie.'];
        }

        $now = time();
        $createdAt = (int) ($stored['created_at'] ?? 0);
        if (($now - $createdAt) > self::TTL_SECONDS) {
            return ['ok' => false, 'error' => 'Kod CAPTCHA wygasł (limit 5 minut). Rozwiąż nowy.'];
        }

        if (($now - $createdAt) < self::MIN_HUMAN_SECONDS) {
            return ['ok' => false, 'error' => 'Formularz został wysłany zbyt szybko. Potwierdź kod CAPTCHA ponownie.'];
        }

        $token = (string) ($submittedToken ?? '');
        if (!hash_equals((string) $stored['token'], $token)) {
            return ['ok' => false, 'error' => 'Nieprawidłowy token CAPTCHA. Odśwież i spróbuj ponownie.'];
        }

        $normalized = strtoupper(preg_replace('/\s+/', '', (string) ($userInput ?? '')) ?? '');
        if ($normalized === '') {
            return ['ok' => false, 'error' => 'Wpisz rozwiązanie weryfikacji CAPTCHA.'];
        }

        $candidateHash = hash('sha256', $normalized . '|' . (string) $stored['token']);
        if (!hash_equals((string) $stored['answer_hash'], $candidateHash)) {
            return ['ok' => false, 'error' => 'Niepoprawna odpowiedź CAPTCHA. Wygenerowano nowe zadanie.'];
        }

        return ['ok' => true];
    }

    private function clientIpHash(): string
    {
        $raw = trim((string) ($_SERVER['REMOTE_ADDR'] ?? ''));
        return hash('sha256', $raw !== '' ? $raw : 'unknown');
    }

    private function canRenderGdPng(): bool
    {
        return extension_loaded('gd')
            && function_exists('imagecreatetruecolor')
            && function_exists('imagepng')
            && function_exists('imageline')
            && function_exists('imagesetpixel');
    }

    /**
     * Renderuje zniekształcony obraz PNG (data URI) z falami sinusoidalnymi i szumem, bez użycia zewnętrznych fontów TTF.
     *
     * @param array<int, string> $chars
     */
    private function renderGdPngDataImg(array $chars): string
    {
        $w = 192;
        $h = 54;
        $src = @imagecreatetruecolor($w, $h);
        $dst = @imagecreatetruecolor($w, $h);
        if (!$src || !$dst) {
            return $this->renderVectorPathSvg($chars);
        }

        if (function_exists('imageantialias')) {
            @imageantialias($src, true);
        }

        $bgColor = imagecolorallocate($src, 15, 20, 29);
        $dstBg = imagecolorallocate($dst, 15, 20, 29);
        imagefilledrectangle($src, 0, 0, $w, $h, $bgColor);
        imagefilledrectangle($dst, 0, 0, $w, $h, $dstBg);

        // Subtelna siatka + zakłócenia w tle
        $gridCol = imagecolorallocate($src, 30, 41, 59);
        for ($gx = random_int(8, 18); $gx < $w; $gx += random_int(18, 26)) {
            imageline($src, $gx, 0, $gx + random_int(-6, 6), $h, $gridCol);
        }
        for ($gy = random_int(10, 18); $gy < $h; $gy += random_int(14, 20)) {
            imageline($src, 0, $gy, $w, $gy + random_int(-4, 4), $gridCol);
        }

        for ($d = 0; $d < 130; $d++) {
            $dotCol = imagecolorallocate(
                $src,
                random_int(45, 95),
                random_int(58, 112),
                random_int(76, 138)
            );
            imagesetpixel($src, random_int(0, $w - 1), random_int(0, $h - 1), $dotCol);
        }

        $rgbPalette = [
            [96, 165, 250],  // blue
            [52, 211, 153],  // emerald
            [251, 191, 36],  // amber
            [244, 114, 182], // pink
            [167, 139, 250], // violet
            [56, 189, 248],  // sky
        ];

        $count = max(1, count($chars));
        $marginX = 12.0;
        $usableW = $w - ($marginX * 2.0);
        $slotW = $usableW / $count;
        $glyphScaleX = min(2.0, ($slotW * 0.68) / 10.0);
        $glyphScaleY = min(2.15, ($h * 0.56) / 14.0);

        imagesetthickness($src, 3);

        foreach ($chars as $idx => $ch) {
            $strokes = self::glyphStrokes($ch);
            if ($strokes === []) {
                continue;
            }
            $rgb = $rgbPalette[($idx + random_int(0, count($rgbPalette) - 1)) % count($rgbPalette)];
            $col = imagecolorallocate($src, $rgb[0], $rgb[1], $rgb[2]);

            $cx = $marginX + ($idx * $slotW) + ($slotW * 0.5) + (random_int(-20, 20) / 10.0);
            $cy = ($h * 0.5) + (random_int(-40, 40) / 10.0);
            $angle = deg2rad((float) random_int(-16, 16));
            $shear = random_int(-14, 14) / 100.0;
            $cos = cos($angle);
            $sin = sin($angle);

            foreach ($strokes as $poly) {
                $ptsCount = count($poly);
                for ($p = 0; $p < $ptsCount - 1; $p++) {
                    [$x1, $y1] = $this->transformGlyphPoint($poly[$p][0], $poly[$p][1], $cx, $cy, $glyphScaleX, $glyphScaleY, $cos, $sin, $shear);
                    [$x2, $y2] = $this->transformGlyphPoint($poly[$p + 1][0], $poly[$p + 1][1], $cx, $cy, $glyphScaleX, $glyphScaleY, $cos, $sin, $shear);
                    imageline($src, (int) round($x1), (int) round($y1), (int) round($x2), (int) round($y2), $col);
                }
            }
        }

        // Przecinające linie zakłócające o kontrastowym ale czytelnym kolorze
        imagesetthickness($src, 1);
        for ($l = 0; $l < 5; $l++) {
            $nCol = imagecolorallocate($src, random_int(75, 130), random_int(90, 145), random_int(115, 170));
            $yStart = random_int(6, $h - 6);
            $yEnd = random_int(6, $h - 6);
            imageline($src, random_int(0, 28), $yStart, random_int($w - 28, $w - 1), $yEnd, $nCol);
        }

        // Zniekształcenie falą sinusoidalną (utrudnia prosty OCR)
        $ampX = random_int(14, 24) / 10.0;
        $ampY = random_int(12, 22) / 10.0;
        $periodX = random_int(16, 26) / 1.0;
        $periodY = random_int(24, 38) / 1.0;
        $phaseX = random_int(0, 628) / 100.0;
        $phaseY = random_int(0, 628) / 100.0;

        for ($y = 0; $y < $h; $y++) {
            $dx = (int) round(sin(($y / $periodX) + $phaseX) * $ampX);
            for ($x = 0; $x < $w; $x++) {
                $dy = (int) round(sin(($x / $periodY) + $phaseY) * $ampY);
                $sx = $x + $dx;
                $sy = $y + $dy;
                if ($sx >= 0 && $sx < $w && $sy >= 0 && $sy < $h) {
                    imagesetpixel($dst, $x, $y, imagecolorat($src, $sx, $sy));
                }
            }
        }

        ob_start();
        imagepng($dst, null, 6);
        $pngBytes = (string) ob_get_clean();
        imagedestroy($src);
        imagedestroy($dst);

        if ($pngBytes === '') {
            return $this->renderVectorPathSvg($chars);
        }

        return '<img src="data:image/png;base64,' . base64_encode($pngBytes)
            . '" width="192" height="54" alt="Kod weryfikacyjny CAPTCHA" class="vf-captcha-img" decoding="async">';
    }

    /**
     * Fallback bez GD: rysuje znaki jako zniekształcone ścieżki wektorowe <path> (zero elementów <text> w SVG).
     *
     * @param array<int, string> $chars
     */
    private function renderVectorPathSvg(array $chars): string
    {
        $w = 192;
        $h = 54;
        $palette = ['#60a5fa', '#34d399', '#fbbf24', '#f472b6', '#a78bfa', '#38bdf8'];

        $parts = [];
        $parts[] = '<svg xmlns="http://www.w3.org/2000/svg" width="192" height="54" viewBox="0 0 192 54" role="img" aria-label="Kod weryfikacyjny CAPTCHA">';
        $parts[] = '<rect width="192" height="54" rx="8" fill="#0f141d"/>';

        // Szum tła: krzywe Beziera + punkty
        for ($l = 0; $l < 6; $l++) {
            $x1 = random_int(2, 34);
            $y1 = random_int(4, $h - 4);
            $cx = random_int(52, 140);
            $cy = random_int(2, $h - 2);
            $x2 = random_int(156, $w - 2);
            $y2 = random_int(4, $h - 4);
            $op = number_format(random_int(18, 34) / 100, 2, '.', '');
            $parts[] = sprintf(
                '<path d="M%d %d Q%d %d %d %d" fill="none" stroke="#64748b" stroke-width="1.2" opacity="%s"/>',
                $x1,
                $y1,
                $cx,
                $cy,
                $x2,
                $y2,
                $op
            );
        }
        for ($d = 0; $d < 18; $d++) {
            $parts[] = sprintf(
                '<circle cx="%d" cy="%d" r="1" fill="#475569" opacity="0.45"/>',
                random_int(6, $w - 6),
                random_int(6, $h - 6)
            );
        }

        $count = max(1, count($chars));
        $marginX = 12.0;
        $slotW = ($w - ($marginX * 2.0)) / $count;
        $glyphScaleX = min(2.0, ($slotW * 0.68) / 10.0);
        $glyphScaleY = min(2.1, ($h * 0.56) / 14.0);

        foreach ($chars as $idx => $ch) {
            $strokes = self::glyphStrokes($ch);
            if ($strokes === []) {
                continue;
            }
            $color = $palette[($idx + random_int(0, count($palette) - 1)) % count($palette)];
            $cx = $marginX + ($idx * $slotW) + ($slotW * 0.5) + (random_int(-18, 18) / 10.0);
            $cy = ($h * 0.5) + (random_int(-36, 36) / 10.0);
            $angle = deg2rad((float) random_int(-15, 15));
            $shear = random_int(-12, 12) / 100.0;
            $cos = cos($angle);
            $sin = sin($angle);

            $dCommands = [];
            foreach ($strokes as $poly) {
                foreach ($poly as $pIdx => $pt) {
                    $jx = $pt[0] + (random_int(-4, 4) / 10.0);
                    $jy = $pt[1] + (random_int(-4, 4) / 10.0);
                    [$px, $py] = $this->transformGlyphPoint($jx, $jy, $cx, $cy, $glyphScaleX, $glyphScaleY, $cos, $sin, $shear);
                    $cmd = $pIdx === 0 ? 'M' : 'L';
                    $dCommands[] = sprintf('%s%.1f %.1f', $cmd, $px, $py);
                }
            }
            $parts[] = sprintf(
                '<path d="%s" fill="none" stroke="%s" stroke-width="2.7" stroke-linecap="round" stroke-linejoin="round"/>',
                implode(' ', $dCommands),
                $color
            );
        }

        $parts[] = '</svg>';
        return implode('', $parts);
    }

    /**
     * @return array{0: float, 1: float}
     */
    private function transformGlyphPoint(
        float $gx,
        float $gy,
        float $cx,
        float $cy,
        float $scaleX,
        float $scaleY,
        float $cos,
        float $sin,
        float $shear
    ): array {
        $lx = ($gx - 5.0) * $scaleX;
        $ly = ($gy - 7.0) * $scaleY;
        $lx += $ly * $shear;
        $rx = ($lx * $cos) - ($ly * $sin);
        $ry = ($lx * $sin) + ($ly * $cos);
        return [$cx + $rx, $cy + $ry];
    }

    /**
     * Wektorowe definicje znaków (siatka 10x14) — eliminują potrzebę użycia jawnego <text> oraz zewnętrznych fontów.
     *
     * @return array<int, array<int, array{0: float, 1: float}>>
     */
    private static function glyphStrokes(string $ch): array
    {
        return match (strtoupper($ch)) {
            'A' => [[[1.0, 14.0], [5.0, 0.2], [9.0, 14.0]], [[2.4, 9.6], [7.6, 9.6]]],
            'B' => [[[1.6, 0.4], [1.6, 13.8]], [[1.6, 0.4], [6.8, 0.4], [8.5, 2.0], [8.5, 5.2], [6.6, 6.8], [1.6, 6.8]], [[1.6, 6.8], [7.2, 6.8], [9.0, 8.6], [9.0, 12.0], [7.0, 13.8], [1.6, 13.8]]],
            'C' => [[[8.8, 2.6], [7.0, 0.5], [3.4, 0.5], [1.4, 3.0], [1.4, 11.0], [3.4, 13.6], [7.0, 13.6], [8.8, 11.4]]],
            'D' => [[[1.6, 0.4], [1.6, 13.8]], [[1.6, 0.4], [6.0, 0.4], [8.8, 3.0], [8.8, 11.2], [6.0, 13.8], [1.6, 13.8]]],
            'E' => [[[8.6, 0.4], [1.6, 0.4], [1.6, 13.8], [8.6, 13.8]], [[1.6, 7.0], [7.2, 7.0]]],
            'F' => [[[8.6, 0.4], [1.6, 0.4], [1.6, 13.8]], [[1.6, 7.0], [7.2, 7.0]]],
            'G' => [[[8.8, 2.6], [7.0, 0.5], [3.4, 0.5], [1.4, 3.0], [1.4, 11.0], [3.4, 13.6], [7.4, 13.6], [8.8, 11.4], [8.8, 7.6], [5.2, 7.6]]],
            'H' => [[[1.6, 0.4], [1.6, 13.8]], [[8.4, 0.4], [8.4, 13.8]], [[1.6, 7.0], [8.4, 7.0]]],
            'J' => [[[2.6, 0.4], [8.4, 0.4]], [[6.8, 0.4], [6.8, 11.2], [5.0, 13.6], [2.4, 13.6], [1.2, 11.2]]],
            'K' => [[[1.6, 0.4], [1.6, 13.8]], [[8.8, 0.4], [1.8, 7.2], [8.8, 13.8]]],
            'L' => [[[1.8, 0.4], [1.8, 13.8], [8.8, 13.8]]],
            'M' => [[[1.0, 13.8], [1.0, 0.4], [5.0, 8.2], [9.0, 0.4], [9.0, 13.8]]],
            'N' => [[[1.6, 13.8], [1.6, 0.4], [8.4, 13.8], [8.4, 0.4]]],
            'P' => [[[1.6, 13.8], [1.6, 0.4], [6.8, 0.4], [8.8, 2.2], [8.8, 5.8], [6.8, 7.8], [1.6, 7.8]]],
            'Q' => [[[5.0, 0.5], [2.0, 2.5], [1.3, 7.0], [2.0, 11.5], [5.0, 13.5], [8.0, 11.5], [8.7, 7.0], [8.0, 2.5], [5.0, 0.5]], [[5.8, 10.2], [9.4, 14.0]]],
            'R' => [[[1.6, 13.8], [1.6, 0.4], [6.8, 0.4], [8.8, 2.2], [8.8, 5.6], [6.8, 7.4], [1.6, 7.4]], [[5.4, 7.4], [8.8, 13.8]]],
            'S' => [[[8.6, 2.2], [6.8, 0.5], [3.2, 0.5], [1.4, 2.2], [1.4, 4.8], [3.2, 6.4], [6.8, 7.6], [8.6, 9.4], [8.6, 11.8], [6.8, 13.6], [3.2, 13.6], [1.4, 11.8]]],
            'T' => [[[1.0, 0.5], [9.0, 0.5]], [[5.0, 0.5], [5.0, 13.8]]],
            'U' => [[[1.6, 0.4], [1.6, 10.5], [3.4, 13.6], [6.6, 13.6], [8.4, 10.5], [8.4, 0.4]]],
            'V' => [[[1.0, 0.4], [5.0, 13.8], [9.0, 0.4]]],
            'W' => [[[0.8, 0.4], [2.8, 13.8], [5.0, 5.6], [7.2, 13.8], [9.2, 0.4]]],
            'X' => [[[1.4, 0.4], [8.6, 13.8]], [[8.6, 0.4], [1.4, 13.8]]],
            'Y' => [[[1.2, 0.4], [5.0, 6.8], [8.8, 0.4]], [[5.0, 6.8], [5.0, 13.8]]],
            'Z' => [[[1.4, 0.5], [8.6, 0.5], [1.4, 13.6], [8.6, 13.6]]],
            '0' => [[[5.0, 0.5], [2.0, 2.5], [1.4, 7.0], [2.0, 11.5], [5.0, 13.6], [8.0, 11.5], [8.6, 7.0], [8.0, 2.5], [5.0, 0.5]]],
            '1' => [[[2.8, 2.8], [5.4, 0.5], [5.4, 13.6]], [[2.4, 13.6], [8.2, 13.6]]],
            '2' => [[[1.6, 3.2], [3.2, 0.6], [7.0, 0.6], [8.6, 2.8], [8.6, 5.6], [1.6, 13.6], [8.8, 13.6]]],
            '3' => [[[1.6, 2.4], [3.6, 0.5], [7.2, 0.5], [8.6, 2.5], [8.6, 5.2], [6.6, 6.8], [4.2, 6.8]], [[6.6, 6.8], [8.8, 8.6], [8.8, 11.6], [7.0, 13.6], [3.4, 13.6], [1.6, 11.6]]],
            '4' => [[[7.4, 13.8], [7.4, 0.5], [1.2, 9.2], [9.2, 9.2]]],
            '5' => [[[8.4, 0.5], [2.0, 0.5], [1.6, 6.4], [6.8, 6.4], [8.6, 8.4], [8.6, 11.6], [6.8, 13.6], [3.0, 13.6], [1.4, 11.8]]],
            '6' => [[[8.2, 2.0], [6.4, 0.5], [3.4, 0.5], [1.6, 3.4], [1.6, 11.0], [3.4, 13.6], [7.0, 13.6], [8.6, 11.4], [8.6, 8.2], [6.8, 6.4], [1.8, 6.4]]],
            '7' => [[[1.4, 0.5], [8.8, 0.5], [3.6, 13.8]]],
            '8' => [[[5.0, 6.8], [2.2, 5.2], [1.8, 2.4], [3.6, 0.5], [6.4, 0.5], [8.2, 2.4], [7.8, 5.2], [5.0, 6.8], [1.8, 8.6], [1.6, 11.6], [3.6, 13.6], [6.4, 13.6], [8.4, 11.6], [8.2, 8.6], [5.0, 6.8]]],
            '9' => [[[8.4, 7.4], [3.2, 7.4], [1.4, 5.6], [1.4, 2.4], [3.2, 0.5], [6.8, 0.5], [8.4, 2.8], [8.4, 10.6], [6.4, 13.6], [2.8, 13.6], [1.8, 12.4]]],
            '+' => [[[5.0, 3.0], [5.0, 11.0]], [[1.4, 7.0], [8.6, 7.0]]],
            '-' => [[[1.6, 7.0], [8.4, 7.0]]],
            '=' => [[[1.6, 5.0], [8.4, 5.0]], [[1.6, 9.0], [8.4, 9.0]]],
            '?' => [[[2.0, 3.0], [3.4, 0.8], [7.0, 0.8], [8.4, 2.8], [8.4, 5.2], [5.0, 7.4], [5.0, 9.6]], [[5.0, 12.0], [5.0, 13.6]]],
            default => [],
        };
    }
}
