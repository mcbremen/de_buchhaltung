<?php
// app/Helpers/Files.php

class Files
{
    /**
     * Ermittelt den Upload-Basisordner aus der Config.
     * - Unterstützt absolute Pfade (beginnen mit / oder Laufwerksbuchstaben)
     * - Relative Pfade werden zum Projektroot (…/buchhaltung) aufgelöst
     */
    private static function baseDir() {
        $cfg = require __DIR__ . '/../../config/config.php';
        $dir = isset($cfg['upload_dir_contracts']) ? $cfg['upload_dir_contracts'] : 'uploads/contracts';

        // Absolut? (Unix: '/', Windows: 'C:\')
        $isAbsolute = (isset($dir[0]) && $dir[0] === '/') || preg_match('/^[A-Za-z]:\\\\/', $dir);
        if (!$isAbsolute) {
            // Projektroot: .../buchhaltung
            $projectRoot = dirname(__DIR__, 2);
            $dir = $projectRoot . '/' . ltrim($dir, '/');
        }
        return rtrim($dir, '/');
    }

    private static function detectMime($path) {
        $fi = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($fi, $path) ?: 'application/octet-stream';
        finfo_close($fi);
        return $mime;
    }

    // PHP 7-kompatibel (statt match)
    private static function extFromMime($mime) {
        switch ($mime) {
            case 'application/pdf': return 'pdf';
            case 'image/jpeg':      return 'jpg';
            case 'image/png':       return 'png';
            case 'image/webp':      return 'webp';
            default:                return 'bin';
        }
    }

    private static function randomName($ext = '') {
        $r = bin2hex(random_bytes(16));
        return $ext ? ($r . '.' . $ext) : $r;
    }

    /**
     * Speichert EINE hochgeladene Datei zu einem Vertrag und liefert Metadaten zurück.
     * @throws RuntimeException bei Validierungs-/Schreibfehlern
     */
    public static function storeUploaded($contractId, array $file) {
        if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
            throw new RuntimeException('Ungültiger Upload.');
        }
        if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Upload-Fehlercode: '.$file['error']);
        }
        if (($file['size'] ?? 0) <= 0 || $file['size'] > 10*1024*1024) {
            throw new RuntimeException('Datei zu groß (max. 10 MB) oder leer.');
        }

        $tmp   = $file['tmp_name'];
        $mime  = self::detectMime($tmp);
        $allow = ['application/pdf','image/jpeg','image/png','image/webp'];
        if (!in_array($mime, $allow, true)) {
            throw new RuntimeException('Dateityp nicht erlaubt: '.$mime);
        }

        $ext      = self::extFromMime($mime);
        $stored   = self::randomName($ext);
        $original = isset($file['name']) ? $file['name'] : 'datei';
        $size     = (int)$file['size'];
        $checksum = hash_file('sha256', $tmp);

        $dir = self::baseDir() . '/' . (int)$contractId;
        if (!is_dir($dir) && !mkdir($dir, 0770, true)) {
            throw new RuntimeException('Upload-Verzeichnis nicht beschreibbar.');
        }
        $target = $dir . '/' . $stored;

        if (!move_uploaded_file($tmp, $target)) {
            throw new RuntimeException('Konnte Datei nicht speichern.');
        }
        @chmod($target, 0640);

        return [
            'stored_name'   => $stored,
            'original_name' => $original,
            'mime'          => $mime,
            'size'          => $size,
            'checksum'      => $checksum,
            'abs_path'      => $target,
        ];
    }

    /** Absoluten Pfad für gespeicherte Datei liefern */
    public static function absolutePath($contractId, $storedName) {
        return self::baseDir() . '/' . (int)$contractId . '/' . $storedName;
    }

    /** Datei im FS löschen (still, wenn sie fehlt) */
    public static function deleteFile($contractId, $storedName) {
        $p = self::absolutePath($contractId, $storedName);
        if (is_file($p)) @unlink($p);
    }
}
