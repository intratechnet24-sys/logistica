<?php

namespace App\Validation;

/**
 * Reglas de validación propias de Acces, registradas en Config\Validation::$ruleSets.
 */
class AccesRules
{
    /**
     * Valida el dígito verificador de un CUIT/CUIL (11 dígitos, formato
     * NN-NNNNNNNN-N o solo números). Si el valor no tiene 11 dígitos se
     * considera un DNI simple y se deja pasar sin chequeo (el campo
     * "cuit_cuil_dni" de Proveedores acepta ambos).
     */
    public function cuitValido(?string $str, ?string &$error = null): bool
    {
        if ($str === null || trim($str) === '') {
            return true;
        }

        $digits = preg_replace('/\D/', '', $str);

        if (strlen($digits) !== 11) {
            return true;
        }

        $pesos = [5, 4, 3, 2, 7, 6, 5, 4, 3, 2];
        $suma  = 0;
        for ($i = 0; $i < 10; $i++) {
            $suma += (int) $digits[$i] * $pesos[$i];
        }

        $resto        = $suma % 11;
        $verificador  = 11 - $resto;
        if ($verificador === 11) $verificador = 0;

        if ($verificador === 10 || (int) $digits[10] !== $verificador) {
            $error = 'El CUIT/CUIL ingresado no es válido (dígito verificador incorrecto).';
            return false;
        }

        return true;
    }
}
