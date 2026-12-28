<?php

declare(strict_types=1);

namespace VeloForum\Service;

/**
 * Bezpieczna obsługa uploadu avatarów użytkowników oraz załączników do postów.
 */
final class UploadService
{
    private const AVATAR_MAX_BYTES = 2097152; // 2 MB
    private const COVER_MAX_BYTES = 4194304;  // 4 MB
    private const ICON_MAX_BYTES = 524288;    // 512 KB (custom emoji / reakcje)
    private const ATTACH_MAX_BYTES = 5242880; // 5 MB na plik
    private const ATTACH_MAX_COUNT = 5;
    private const MAX_IMAGE_DIM = 8000;       // Ochrona przed dekompresyjnymi bombami graficznymi

    /** @var array<string, string> */
    private const IMAGE_MIME_MAP = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        'image/gif'  => 'gif',
    ];

    /** @var array<string, string[]> */
    private const ATTACHMENT_EXT_MIMES = [
        'jpg'  => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png'  => ['image/png'],
        'webp' => ['image/webp'],
        'gif'  => ['image/gif'],
        'pdf'  => ['application/pdf'],
        'txt'  => ['text/plain'],
        'log'  => ['text/plain'],
        'cfg'  => ['text/plain'],
        'ini'  => ['text/plain'],
        'json' => ['application/json', 'text/plain'],
        'xml'  => ['application/xml', 'text/xml', 'text/plain'],
        'sql'  => ['text/plain', 'application/sql'],
        'zip'  => ['application/zip', 'application/x-zip-compressed'],
    ];

    /**
     * @return array{ok: bool, url?: string, error?: string}
     */
    public function uploadAvatar(array $file, int $memberId, string $publicRoot): array
    {
        $err = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($err === UPLOAD_ERR_NO_FILE) {
            return ['ok' => false, 'error' => 'Nie wybrano pliku.'];
        }
        if ($err !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'error' => 'Błąd przesyłania avatara (kod ' . $err . ').'];
        }

        $tmp = (string) ($file['tmp_name'] ?? '');
        $size = (int) ($file['size'] ?? 0);
        if ($tmp === '' || !is_uploaded_file($tmp)) {
            return ['ok' => false, 'error' => 'Nieprawidłowy plik tymczasowy.'];
        }
        if ($size <= 0 || $size > self::AVATAR_MAX_BYTES) {
            return ['ok' => false, 'error' => 'Avatar może mieć maksymalnie 2 MB.'];
        }

        $mime = $this->detectMime($tmp);
        if (!isset(self::IMAGE_MIME_MAP[$mime])) {
            return ['ok' => false, 'error' => 'Dozwolone formaty avatara to JPG, PNG, WebP lub GIF.'];
        }

        $imgInfo = @getimagesize($tmp);
        if ($imgInfo === false || ($imgInfo[0] ?? 0) < 1 || ($imgInfo[1] ?? 0) < 1 || ($imgInfo[0] ?? 0) > self::MAX_IMAGE_DIM || ($imgInfo[1] ?? 0) > self::MAX_IMAGE_DIM) {
            return ['ok' => false, 'error' => 'Plik nie jest prawidłowym obrazem lub przekracza dopuszczalną rozdzielczość.'];
        }

        $dir = rtrim($publicRoot, '/\\') . '/uploads/avatars';
        if (!$this->ensureDirectory($dir)) {
            return ['ok' => false, 'error' => 'Katalog uploads/avatars nie jest zapisywalny.'];
        }

        $ext = self::IMAGE_MIME_MAP[$mime];
        $filename = sprintf('av_%d_%s.%s', $memberId, bin2hex(random_bytes(6)), $ext);
        $dest = $dir . '/' . $filename;

        if (!@move_uploaded_file($tmp, $dest)) {
            return ['ok' => false, 'error' => 'Nie udało się zapisać pliku na serwerze.'];
        }
        @chmod($dest, 0644);

        return ['ok' => true, 'url' => '/uploads/avatars/' . $filename];
    }

    /**
     * @return array{ok: bool, url?: string, error?: string}
     */
    public function uploadCover(array $file, int $memberId, string $publicRoot): array
    {
        $err = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($err === UPLOAD_ERR_NO_FILE) {
            return ['ok' => false, 'error' => 'Nie wybrano pliku tła.'];
        }
        if ($err !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'error' => 'Błąd przesyłania tła profilowego (kod ' . $err . ').'];
        }

        $tmp = (string) ($file['tmp_name'] ?? '');
        $size = (int) ($file['size'] ?? 0);
        if ($tmp === '' || !is_uploaded_file($tmp)) {
            return ['ok' => false, 'error' => 'Nieprawidłowy plik tymczasowy.'];
        }
        if ($size <= 0 || $size > self::COVER_MAX_BYTES) {
            return ['ok' => false, 'error' => 'Tło profilowe może mieć maksymalnie 4 MB.'];
        }

        $mime = $this->detectMime($tmp);
        if (!isset(self::IMAGE_MIME_MAP[$mime])) {
            return ['ok' => false, 'error' => 'Dozwolone formaty tła to JPG, PNG, WebP lub GIF.'];
        }

        $imgInfo = @getimagesize($tmp);
        if ($imgInfo === false || ($imgInfo[0] ?? 0) < 1 || ($imgInfo[1] ?? 0) < 1 || ($imgInfo[0] ?? 0) > self::MAX_IMAGE_DIM || ($imgInfo[1] ?? 0) > self::MAX_IMAGE_DIM) {
            return ['ok' => false, 'error' => 'Plik nie jest prawidłowym obrazem lub przekracza dopuszczalną rozdzielczość.'];
        }

        $dir = rtrim($publicRoot, '/\\') . '/uploads/covers';
        if (!$this->ensureDirectory($dir)) {
            return ['ok' => false, 'error' => 'Katalog uploads/covers nie jest zapisywalny.'];
        }

        $ext = self::IMAGE_MIME_MAP[$mime];
        $filename = sprintf('cov_%d_%s.%s', $memberId, bin2hex(random_bytes(6)), $ext);
        $dest = $dir . '/' . $filename;

        if (!@move_uploaded_file($tmp, $dest)) {
            return ['ok' => false, 'error' => 'Nie udało się zapisać pliku tła na serwerze.'];
        }
        @chmod($dest, 0644);

        return ['ok' => true, 'url' => '/uploads/covers/' . $filename];
    }

    /**
     * Bezpieczny upload grafiki dla własnych emoji oraz ikon reakcji (PNG/WebP/GIF/JPG, max 512 KB).
     *
     * @return array{ok: bool, url?: string, error?: string}
     */
    public function uploadCustomIcon(array $file, string $subFolder, string $prefix, string $publicRoot): array
    {
        $safeFolder = in_array($subFolder, ['emojis', 'reactions'], true) ? $subFolder : 'emojis';
        $err = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($err === UPLOAD_ERR_NO_FILE) {
            return ['ok' => false, 'error' => 'Nie wybrano pliku graficznego.'];
        }
        if ($err !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'error' => 'Błąd przesyłania grafiki (kod ' . $err . ').'];
        }

        $tmp = (string) ($file['tmp_name'] ?? '');
        $size = (int) ($file['size'] ?? 0);
        if ($tmp === '' || !is_uploaded_file($tmp)) {
            return ['ok' => false, 'error' => 'Nieprawidłowy plik tymczasowy.'];
        }
        if ($size <= 0 || $size > self::ICON_MAX_BYTES) {
            return ['ok' => false, 'error' => 'Ikona może mieć maksymalnie 512 KB.'];
        }

        $mime = $this->detectMime($tmp);
        if (!isset(self::IMAGE_MIME_MAP[$mime])) {
            return ['ok' => false, 'error' => 'Dozwolone formaty to PNG, WebP, GIF lub JPG.'];
        }

        $imgInfo = @getimagesize($tmp);
        if ($imgInfo === false || ($imgInfo[0] ?? 0) < 1 || ($imgInfo[1] ?? 0) < 1 || ($imgInfo[0] ?? 0) > 2048 || ($imgInfo[1] ?? 0) > 2048) {
            return ['ok' => false, 'error' => 'Plik nie jest prawidłowym obrazem (maks. 2048×2048 px).'];
        }

        $dir = rtrim($publicRoot, '/\\') . '/uploads/' . $safeFolder;
        if (!$this->ensureDirectory($dir)) {
            return ['ok' => false, 'error' => 'Katalog uploads/' . $safeFolder . ' nie jest zapisywalny.'];
        }

        $ext = self::IMAGE_MIME_MAP[$mime];
        $safePrefix = preg_replace('/[^a-z0-9_]+/i', '', $prefix) ?: 'icon';
        $filename = sprintf('%s_%s.%s', $safePrefix, bin2hex(random_bytes(6)), $ext);
        $dest = $dir . '/' . $filename;

        if (!@move_uploaded_file($tmp, $dest)) {
            return ['ok' => false, 'error' => 'Nie udało się zapisać grafiki na serwerze.'];
        }
        @chmod($dest, 0644);

        return ['ok' => true, 'url' => '/uploads/' . $safeFolder . '/' . $filename];
    }

    /**
     * Bezpieczny upload favicony witryny (ICO / PNG / WebP / GIF / sanitizowany SVG, maks. 512 KB).
     *
     * @return array{ok: bool, url?: string, error?: string}
     */
    public function uploadFavicon(array $file, string $publicRoot): array
    {
        $err = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($err === UPLOAD_ERR_NO_FILE) {
            return ['ok' => false, 'error' => 'Nie wybrano pliku favicony.'];
        }
        if ($err !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'error' => 'Błąd przesyłania pliku favicony (kod ' . $err . ').'];
        }

        $tmp = (string) ($file['tmp_name'] ?? '');
        $size = (int) ($file['size'] ?? 0);
        if ($tmp === '' || !is_uploaded_file($tmp)) {
            return ['ok' => false, 'error' => 'Nieprawidłowy plik tymczasowy favicony.'];
        }
        if ($size <= 0 || $size > self::ICON_MAX_BYTES) {
            return ['ok' => false, 'error' => 'Plik favicony może mieć maksymalnie 512 KB.'];
        }

        $origExt = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
        $mime = strtolower($this->detectMime($tmp));
        $dir = rtrim($publicRoot, '/\\') . '/uploads/branding';
        if (!$this->ensureDirectory($dir)) {
            return ['ok' => false, 'error' => 'Katalog uploads/branding nie jest zapisywalny.'];
        }

        // 1. Format ICO (sprawdzenie nagłówka binarnego 00 00 01 00 lub 00 00 02 00)
        $isIcoMime = in_array($mime, ['image/x-icon', 'image/vnd.microsoft.icon', 'image/ico', 'application/octet-stream'], true);
        if ($origExt === 'ico' || in_array($mime, ['image/x-icon', 'image/vnd.microsoft.icon', 'image/ico'], true)) {
            if (!$isIcoMime) {
                return ['ok' => false, 'error' => 'Plik .ico ma nieprawidłowy typ MIME.'];
            }
            $head = @file_get_contents($tmp, false, null, 0, 4);
            if ($head !== "\x00\x00\x01\x00" && $head !== "\x00\x00\x02\x00") {
                return ['ok' => false, 'error' => 'Plik .ico ma uszkodzony nagłówek binarny.'];
            }
            $filename = sprintf('favicon_%s.ico', bin2hex(random_bytes(6)));
            $dest = $dir . '/' . $filename;
            if (!@move_uploaded_file($tmp, $dest)) {
                return ['ok' => false, 'error' => 'Nie udało się zapisać favicony na serwerze.'];
            }
            @chmod($dest, 0644);
            return ['ok' => true, 'url' => '/uploads/branding/' . $filename];
        }

        // 2. Format SVG (sanitizacja skryptów, zdarzeń on* oraz foreignObject)
        if ($origExt === 'svg' || $mime === 'image/svg+xml') {
            $rawSvg = (string) @file_get_contents($tmp);
            if ($rawSvg === '' || stripos($rawSvg, '<svg') === false) {
                return ['ok' => false, 'error' => 'Plik SVG nie zawiera prawidłowego znacznika <svg>.'];
            }
            $cleanSvg = preg_replace('#<\s*(script|foreignObject|iframe|object|embed)\b[^>]*>.*?<\s*/\s*\1\s*>#is', '', $rawSvg) ?? '';
            $cleanSvg = preg_replace('#<\s*(script|foreignObject|iframe|object|embed)\b[^>]*/?\s*>#is', '', $cleanSvg) ?? '';
            $cleanSvg = preg_replace('/\son[a-z]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $cleanSvg) ?? '';
            $cleanSvg = preg_replace('/(?:javascript|vbscript|data\s*:\s*text\/html)\s*:/i', '', $cleanSvg) ?? '';
            if (stripos($cleanSvg, '<svg') === false) {
                return ['ok' => false, 'error' => 'Plik SVG został odrzucony przez filtr bezpieczeństwa.'];
            }
            $filename = sprintf('favicon_%s.svg', bin2hex(random_bytes(6)));
            $dest = $dir . '/' . $filename;
            if (@file_put_contents($dest, $cleanSvg) === false) {
                return ['ok' => false, 'error' => 'Nie udało się zapisać pliku SVG na serwerze.'];
            }
            @chmod($dest, 0644);
            return ['ok' => true, 'url' => '/uploads/branding/' . $filename];
        }

        // 3. Formaty rastrowe (PNG / WebP / GIF)
        $rasterMap = [
            'image/png'  => 'png',
            'image/webp' => 'webp',
            'image/gif'  => 'gif',
        ];
        if (!isset($rasterMap[$mime])) {
            return ['ok' => false, 'error' => 'Dozwolone formaty favicony to ICO, PNG, WebP, GIF lub SVG.'];
        }
        $imgInfo = @getimagesize($tmp);
        if ($imgInfo === false || ($imgInfo[0] ?? 0) < 16 || ($imgInfo[1] ?? 0) < 16 || ($imgInfo[0] ?? 0) > 1024 || ($imgInfo[1] ?? 0) > 1024) {
            return ['ok' => false, 'error' => 'Obraz favicony musi mieć wymiary od 16×16 do 1024×1024 px.'];
        }

        $ext = $rasterMap[$mime];
        $filename = sprintf('favicon_%s.%s', bin2hex(random_bytes(6)), $ext);
        $dest = $dir . '/' . $filename;
        if (!@move_uploaded_file($tmp, $dest)) {
            return ['ok' => false, 'error' => 'Nie udało się zapisać favicony na serwerze.'];
        }
        @chmod($dest, 0644);
        return ['ok' => true, 'url' => '/uploads/branding/' . $filename];
    }

    /**
     * Bezpieczny upload logo witryny (PNG / WebP / GIF / JPG / sanitizowany SVG, maks. 1 MB).
     *
     * @return array{ok: bool, url?: string, error?: string}
     */
    public function uploadBrandLogo(array $file, string $publicRoot): array
    {
        $err = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($err === UPLOAD_ERR_NO_FILE) {
            return ['ok' => false, 'error' => 'Nie wybrano pliku logo.'];
        }
        if ($err !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'error' => 'Błąd przesyłania pliku logo (kod ' . $err . ').'];
        }

        $tmp = (string) ($file['tmp_name'] ?? '');
        $size = (int) ($file['size'] ?? 0);
        if ($tmp === '' || !is_uploaded_file($tmp)) {
            return ['ok' => false, 'error' => 'Nieprawidłowy plik tymczasowy logo.'];
        }
        if ($size <= 0 || $size > 1048576) {
            return ['ok' => false, 'error' => 'Plik logo może mieć maksymalnie 1 MB.'];
        }

        $origExt = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
        $mime = strtolower($this->detectMime($tmp));
        $dir = rtrim($publicRoot, '/\\') . '/uploads/branding';
        if (!$this->ensureDirectory($dir)) {
            return ['ok' => false, 'error' => 'Katalog uploads/branding nie jest zapisywalny.'];
        }

        if ($origExt === 'svg' || $mime === 'image/svg+xml') {
            $rawSvg = (string) @file_get_contents($tmp);
            if ($rawSvg === '' || stripos($rawSvg, '<svg') === false) {
                return ['ok' => false, 'error' => 'Plik SVG nie zawiera prawidłowego znacznika <svg>.'];
            }
            $cleanSvg = preg_replace('#<\s*(script|foreignObject|iframe|object|embed)\b[^>]*>.*?<\s*/\s*\1\s*>#is', '', $rawSvg) ?? '';
            $cleanSvg = preg_replace('#<\s*(script|foreignObject|iframe|object|embed)\b[^>]*/?\s*>#is', '', $cleanSvg) ?? '';
            $cleanSvg = preg_replace('/\son[a-z]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $cleanSvg) ?? '';
            $cleanSvg = preg_replace('/(?:javascript|vbscript|data\s*:\s*text\/html)\s*:/i', '', $cleanSvg) ?? '';
            if (stripos($cleanSvg, '<svg') === false) {
                return ['ok' => false, 'error' => 'Plik SVG został odrzucony przez filtr bezpieczeństwa.'];
            }
            $filename = sprintf('logo_%s.svg', bin2hex(random_bytes(6)));
            $dest = $dir . '/' . $filename;
            if (@file_put_contents($dest, $cleanSvg) === false) {
                return ['ok' => false, 'error' => 'Nie udało się zapisać pliku SVG logo na serwerze.'];
            }
            @chmod($dest, 0644);
            return ['ok' => true, 'url' => '/uploads/branding/' . $filename];
        }

        if (!isset(self::IMAGE_MIME_MAP[$mime])) {
            return ['ok' => false, 'error' => 'Dozwolone formaty logo to PNG, WebP, GIF, JPG lub SVG.'];
        }
        $imgInfo = @getimagesize($tmp);
        if ($imgInfo === false || ($imgInfo[0] ?? 0) < 16 || ($imgInfo[1] ?? 0) < 16 || ($imgInfo[0] ?? 0) > 2048 || ($imgInfo[1] ?? 0) > 2048) {
            return ['ok' => false, 'error' => 'Obraz logo musi mieć wymiary od 16×16 do 2048×2048 px.'];
        }

        $ext = self::IMAGE_MIME_MAP[$mime];
        $filename = sprintf('logo_%s.%s', bin2hex(random_bytes(6)), $ext);
        $dest = $dir . '/' . $filename;
        if (!@move_uploaded_file($tmp, $dest)) {
            return ['ok' => false, 'error' => 'Nie udało się zapisać pliku logo na serwerze.'];
        }
        @chmod($dest, 0644);
        return ['ok' => true, 'url' => '/uploads/branding/' . $filename];
    }

    /**
     * @return array<int, array{original_name: string, stored_path: string, mime_type: string, file_size: int, is_image: int}>
     */
    public function uploadPostAttachments(array $files, int $memberId, string $publicRoot): array
    {
        if (!isset($files['name']) || !is_array($files['name'])) {
            return [];
        }

        $appRoot = dirname(rtrim($publicRoot, '/\\'));
        $privateDir = $appRoot . '/storage/attachments';
        $legacyDir = rtrim($publicRoot, '/\\') . '/uploads/attachments';
        $this->ensurePrivateDenyHtaccess($legacyDir);

        $usePrivateStorage = $this->ensurePrivateDirectory($privateDir);
        $dir = $usePrivateStorage ? $privateDir : $legacyDir;
        $storedPrefix = $usePrivateStorage ? 'storage/attachments/' : '/uploads/attachments/';
        if (!$usePrivateStorage && !$this->ensurePrivateDirectory($legacyDir)) {
            return [];
        }

        $saved = [];
        $count = count($files['name']);
        for ($i = 0; $i < $count; $i++) {
            if (count($saved) >= self::ATTACH_MAX_COUNT) {
                break;
            }
            $err = (int) ($files['error'][$i] ?? UPLOAD_ERR_NO_FILE);
            if ($err !== UPLOAD_ERR_OK) {
                continue;
            }
            $tmp = (string) ($files['tmp_name'][$i] ?? '');
            $size = (int) ($files['size'][$i] ?? 0);
            $rawName = (string) ($files['name'][$i] ?? '');
            if ($tmp === '' || !is_uploaded_file($tmp) || $size <= 0 || $size > self::ATTACH_MAX_BYTES) {
                continue;
            }

            $baseName = trim(basename(str_replace('\\', '/', $rawName)));
            if (preg_match('/\.(php|phtml|phar|shtml|cgi|pl|jsp|asp|aspx|exe|sh|svg|html?)(\.|$)/i', $baseName) === 1) {
                continue;
            }
            $ext = strtolower((string) pathinfo($baseName, PATHINFO_EXTENSION));
            if ($ext === '' || !isset(self::ATTACHMENT_EXT_MIMES[$ext])) {
                continue;
            }

            $mime = $this->detectMime($tmp);
            $allowedMimes = self::ATTACHMENT_EXT_MIMES[$ext];
            if ($mime === 'application/octet-stream') {
                // Pozwalamy na fallback wyłącznie dla plików archiwów/tekstowych, nigdy dla obrazów
                if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
                    continue;
                }
                $mime = $allowedMimes[0];
            } elseif (!in_array($mime, $allowedMimes, true)) {
                continue;
            }

            $isImage = isset(self::IMAGE_MIME_MAP[$mime]) ? 1 : 0;
            if ($isImage === 1) {
                $imgInfo = @getimagesize($tmp);
                if (
                    $imgInfo === false
                    || ($imgInfo[0] ?? 0) < 1
                    || ($imgInfo[1] ?? 0) < 1
                    || ($imgInfo[0] ?? 0) > self::MAX_IMAGE_DIM
                    || ($imgInfo[1] ?? 0) > self::MAX_IMAGE_DIM
                ) {
                    continue;
                }
            } elseif (in_array($ext, ['txt', 'log', 'cfg', 'ini', 'json', 'xml', 'sql'], true)) {
                $headSample = @file_get_contents($tmp, false, null, 0, 8192);
                if (is_string($headSample) && preg_match('/<\?(php|=)|<script\b/i', $headSample) === 1) {
                    continue;
                }
            }

            $safeOriginal = preg_replace('/[^\p{L}\p{N}._\-\s]+/u', '_', $baseName) ?? ('plik.' . $ext);
            $safeOriginal = mb_substr(trim($safeOriginal), 0, 180) ?: ('plik.' . $ext);

            $storedFilename = sprintf('att_%d_%d_%s.%s', $memberId, time(), bin2hex(random_bytes(16)), $ext);
            $dest = $dir . '/' . $storedFilename;

            if (!@move_uploaded_file($tmp, $dest)) {
                continue;
            }
            @chmod($dest, 0640);

            $saved[] = [
                'original_name' => $safeOriginal,
                'stored_path'   => $storedPrefix . $storedFilename,
                'mime_type'     => $mime,
                'file_size'     => $size,
                'is_image'      => $isImage,
            ];
        }

        return $saved;
    }

    public function removeLocalFile(string $publicRoot, ?string $relativeUrl): void
    {
        if ($relativeUrl === null || $relativeUrl === '') {
            return;
        }
        $cleanRel = str_replace(['..', '\\'], '', $relativeUrl);
        $publicBase = rtrim($publicRoot, '/\\');

        if (str_starts_with($cleanRel, '/uploads/')) {
            $realUploads = realpath($publicBase . '/uploads');
            $realTarget = realpath($publicBase . $cleanRel);
            if (
                $realUploads !== false
                && $realTarget !== false
                && str_starts_with($realTarget, $realUploads . DIRECTORY_SEPARATOR)
                && is_file($realTarget)
            ) {
                @unlink($realTarget);
            }
            return;
        }

        if (str_starts_with($cleanRel, 'storage/attachments/') || str_starts_with($cleanRel, '/storage/attachments/')) {
            $appRoot = dirname($publicBase);
            $relFromRoot = ltrim($cleanRel, '/');
            $realStorage = realpath($appRoot . '/storage/attachments');
            $realTarget = realpath($appRoot . '/' . $relFromRoot);
            if (
                $realStorage !== false
                && $realTarget !== false
                && str_starts_with($realTarget, $realStorage . DIRECTORY_SEPARATOR)
                && is_file($realTarget)
            ) {
                @unlink($realTarget);
            }
        }
    }

    private function detectMime(string $tmpPath): string
    {
        if (function_exists('finfo_open')) {
            $finfo = @finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo !== false) {
                $mime = (string) @finfo_file($finfo, $tmpPath);
                @finfo_close($finfo);
                if ($mime !== '') {
                    return strtolower(trim(explode(';', $mime)[0]));
                }
            }
        }
        if (function_exists('mime_content_type')) {
            $mime = (string) @mime_content_type($tmpPath);
            if ($mime !== '') {
                return strtolower(trim(explode(';', $mime)[0]));
            }
        }
        return 'application/octet-stream';
    }

    private function ensureDirectory(string $dir): bool
    {
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        if (!is_dir($dir) || !is_writable($dir)) {
            return false;
        }
        // Blokujemy wykonywanie skryptów PHP/CGI/HTML w katalogach z uploadami (bezpieczne dla LiteSpeed / Apache 2.4 / PHP-FPM)
        $htaccess = rtrim($dir, '/\\') . '/.htaccess';
        if (!is_file($htaccess)) {
            $rules = "Options -Indexes\n"
                . "<IfModule mod_php.c>\n    php_flag engine off\n</IfModule>\n"
                . "<IfModule mod_php8.c>\n    php_flag engine off\n</IfModule>\n"
                . "RemoveHandler .php .phtml .php3 .php4 .php5 .php7 .php8 .phar\n"
                . "<IfModule mod_rewrite.c>\n    RewriteEngine On\n    RewriteRule (?i)\\.(php[0-9]?|phtml|phar|inc|cgi|pl|py|sh|shtml|asp|aspx|jsp|svg|html?)$ - [F,L]\n</IfModule>\n"
                . "<FilesMatch \"(?i)\\.(php[0-9]?|phtml|phar|inc|cgi|pl|py|sh|shtml|asp|aspx|jsp|htaccess|svg|html?)$\">\n"
                . "    <IfModule mod_authz_core.c>\n        Require all denied\n    </IfModule>\n"
                . "    <IfModule !mod_authz_core.c>\n        Order allow,deny\n        Deny from all\n    </IfModule>\n"
                . "</FilesMatch>\n"
                . "<IfModule mod_headers.c>\n    Header set X-Content-Type-Options \"nosniff\"\n</IfModule>\n";
            @file_put_contents($htaccess, $rules);
        }
        return true;
    }

    private function ensurePrivateDirectory(string $dir): bool
    {
        if (!is_dir($dir)) {
            @mkdir($dir, 0750, true);
        }
        if (!is_dir($dir) || !is_writable($dir)) {
            return false;
        }
        $this->ensurePrivateDenyHtaccess($dir);
        return true;
    }

    private function ensurePrivateDenyHtaccess(string $dir): void
    {
        if (!is_dir($dir) || !is_writable($dir)) {
            return;
        }
        $htaccess = rtrim($dir, '/\\') . '/.htaccess';
        $denyMarker = 'Require all denied';
        $existing = is_file($htaccess) ? (string) @file_get_contents($htaccess) : '';
        if ($existing === '' || !str_contains($existing, $denyMarker) || str_contains($existing, '<FilesMatch')) {
            $rules = "Options -Indexes\n"
                . "<IfModule mod_authz_core.c>\n    Require all denied\n</IfModule>\n"
                . "<IfModule !mod_authz_core.c>\n    Order allow,deny\n    Deny from all\n</IfModule>\n"
                . "<IfModule mod_rewrite.c>\n    RewriteEngine On\n    RewriteRule ^ - [F,L]\n</IfModule>\n";
            @file_put_contents($htaccess, $rules);
        }
    }
}
