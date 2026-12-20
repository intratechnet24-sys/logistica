<?php

if (!function_exists('contraste_texto')) {
    /**
     * Clase Bootstrap de texto (oscuro/claro) según la luminancia del color
     * de fondo dado (formato '#RRGGBB').
     */
    function contraste_texto(?string $colorHex): string
    {
        if (!$colorHex || strlen($colorHex) !== 7) {
            return 'text-dark';
        }
        $r = hexdec(substr($colorHex, 1, 2));
        $g = hexdec(substr($colorHex, 3, 2));
        $b = hexdec(substr($colorHex, 5, 2));
        $luminancia = (0.299 * $r) + (0.587 * $g) + (0.114 * $b);
        return $luminancia > 150 ? 'text-dark' : 'text-white';
    }
}
