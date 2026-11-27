<?php

declare(strict_types=1);

namespace App\Domains\Staff\Services;

final class TemporaryPasswordService
{
    private const string UPPERCASE = 'ABCDEFGHJKLMNPQRSTUVWXYZ'; // exclude ambiguous I, O

    private const string LOWERCASE = 'abcdefghijkmnopqrstuvwxyz'; // exclude ambiguous l

    private const string NUMBERS = '23456789'; // exclude ambiguous 0, 1

    private const string SYMBOLS = '!@#$%&*-_=+';

    /**
     * Generates a cryptographically strong, random temporary password.
     * Guaranteed to contain at least 1 uppercase, 1 lowercase, 1 number, and 1 symbol.
     */
    public static function generate(int $length = 16): string
    {
        $length = max(14, $length);

        // Guarantee at least 1 character from each required character set
        $required = [
            self::UPPERCASE[random_int(0, strlen(self::UPPERCASE) - 1)],
            self::LOWERCASE[random_int(0, strlen(self::LOWERCASE) - 1)],
            self::NUMBERS[random_int(0, strlen(self::NUMBERS) - 1)],
            self::SYMBOLS[random_int(0, strlen(self::SYMBOLS) - 1)],
        ];

        // Fill remaining length from combined safe pool
        $pool = self::UPPERCASE.self::LOWERCASE.self::NUMBERS.self::SYMBOLS;
        $poolLength = strlen($pool);

        $remainingLength = $length - count($required);
        for ($i = 0; $i < $remainingLength; $i++) {
            $required[] = $pool[random_int(0, $poolLength - 1)];
        }

        // Shuffle cryptographically using Fisher-Yates
        for ($i = count($required) - 1; $i > 0; $i--) {
            $j = random_int(0, $i);
            $temp = $required[$i];
            $required[$i] = $required[$j];
            $required[$j] = $temp;
        }

        return implode('', $required);
    }
}
