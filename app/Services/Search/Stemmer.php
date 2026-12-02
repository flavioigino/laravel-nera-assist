<?php

namespace App\Services\Search;

/**
 * Stemmer leve para português, determinístico e sem dependências externas.
 * Recebe tokens já normalizados (minúsculos, sem acentos).
 */
class Stemmer
{
    private const MAX_LENGTH = 7;

    public static function stem(string $token): string
    {
        $t = $token;
        if (strlen($t) <= 3 || ctype_digit($t)) {
            return $t;
        }

        // Plurais mais comuns: imoveis -> imovel, contratos -> contrato, acoes -> acao.
        if (str_ends_with($t, 'coes')) {
            $t = substr($t, 0, -4) . 'cao';
        } elseif (str_ends_with($t, 'aes') || str_ends_with($t, 'oes')) {
            $t = substr($t, 0, -3) . 'ao';
        } elseif (strlen($t) > 4 && str_ends_with($t, 'eis')) {
            $t = substr($t, 0, -3) . 'el';
        } elseif (strlen($t) > 4 && str_ends_with($t, 'ais')) {
            $t = substr($t, 0, -3) . 'al';
        } elseif (strlen($t) > 4 && str_ends_with($t, 'res')) {
            $t = substr($t, 0, -2);
        } elseif (str_ends_with($t, 's') && !preg_match('/(?:ss|us|is)$/', $t)) {
            $t = substr($t, 0, -1);
        }

        // Radical curto: aproxima cadastrar/cadastro/cadastrado sem depender de dicionário.
        return strlen($t) > self::MAX_LENGTH ? substr($t, 0, self::MAX_LENGTH) : $t;
    }
}
