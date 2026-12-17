<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class CpfOrCnpj implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! (self::isCpf($value) || self::isCnpj($value))) {
            $fail('O campo :attribute não é um CPF ou CNPJ válido.');
        }
    }

    public static function isCpf(string $value): bool
    {
        return preg_match('/^\d{11}$/D', $value) === 1
            && self::hasVariedCharacters($value)
            && self::checkDigits($value, 9, 11);
    }

    /** Aceita também o CNPJ alfanumérico (12 caracteres + 2 dígitos). */
    public static function isCnpj(string $value): bool
    {
        return preg_match('/^[A-Z0-9]{12}\d{2}$/D', $value) === 1
            && self::hasVariedCharacters($value)
            && self::checkDigits($value, 12, 9);
    }

    private static function hasVariedCharacters(string $value): bool
    {
        return count(array_unique(str_split($value))) > 1;
    }

    private static function checkDigits(string $value, int $baseLength, int $maxWeight): bool
    {
        foreach ([$baseLength, $baseLength + 1] as $length) {
            $sum = 0;
            $weight = 2;

            for ($i = $length - 1; $i >= 0; $i--) {
                // Nos dígitos isso dá 0 a 9; nas letras, o valor definido pela Receita (A = 17).
                $sum += (ord($value[$i]) - 48) * $weight;
                $weight = $weight === $maxWeight ? 2 : $weight + 1;
            }

            $remainder = $sum % 11;
            $digit = $remainder < 2 ? 0 : 11 - $remainder;

            if ((int) $value[$length] !== $digit) {
                return false;
            }
        }

        return true;
    }
}
