<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

class PaystackEmail implements ValidationRule
{
    /** @var list<string> */
    private const RESERVED_DOMAINS = [
        'example.com',
        'example.net',
        'example.org',
        'localhost',
    ];

    /** @var list<string> */
    private const RESERVED_SUFFIXES = [
        '.example',
        '.invalid',
        '.localhost',
        '.test',
    ];

    /**
     * Run the validation rule.
     *
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! self::accepts($value)) {
            $fail('Enter a real email address that can receive Paystack payment updates.');
        }
    }

    public static function accepts(string $email): bool
    {
        $domain = mb_strtolower((string) strrchr(trim($email), '@'));
        $domain = ltrim($domain, '@');

        if ($domain === '' || in_array($domain, self::RESERVED_DOMAINS, true)) {
            return false;
        }

        foreach (self::RESERVED_SUFFIXES as $suffix) {
            if (str_ends_with($domain, $suffix)) {
                return false;
            }
        }

        return true;
    }
}
