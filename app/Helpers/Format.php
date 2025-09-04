<?php
// app/Helpers/Format.php
class Format {
    /**
     * Formatiert ein Datum (Y-m-d / beliebig, von strtotime verstanden) als d.m.Y.
     * Gibt „–“ zurück, wenn leer/ungültig.
     */
    public static function dmy(?string $date, string $fallback = '–'): string {
        if (!$date) return $fallback;
        $ts = strtotime($date);
        if ($ts === false) return $fallback;
        return date('d.m.Y', $ts);
    }
}
