<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Str;

class ValidMerchantReturnUrl implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === null || $value === '') {
            return;
        }

        if (! is_string($value) || ! filter_var($value, FILTER_VALIDATE_URL)) {
            $fail('The :attribute must be a valid URL.');

            return;
        }

        $scheme = strtolower((string) parse_url($value, PHP_URL_SCHEME));
        if (! in_array($scheme, ['http', 'https'], true)) {
            $fail('The :attribute must use http or https.');

            return;
        }

        $host = strtolower((string) parse_url($value, PHP_URL_HOST));
        if ($host === '') {
            $fail('The :attribute host is invalid.');

            return;
        }

        $blockedHosts = array_map('strtolower', (array) config('billing.blocked_return_hosts', []));
        if (in_array($host, $blockedHosts, true)) {
            $fail('The :attribute cannot use placeholder domains like merchant.example.');

            return;
        }

        $blockedSuffixes = array_map('strtolower', (array) config('billing.blocked_return_host_suffixes', ['example', 'invalid', 'test']));
        $tld = strtolower(Str::afterLast($host, '.'));

        if (in_array($tld, $blockedSuffixes, true)) {
            $fail('The :attribute cannot use placeholder domains like merchant.example.');
        }
    }
}

