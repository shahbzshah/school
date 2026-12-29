<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use AshAllenDesign\EmailUtilities\Email;
use AshAllenDesign\EmailUtilities\Rules\EmailDomainIsNot;
class StrictEmailValidation implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $email = new Email($value);
        // Example strict checks
        if ($email->isDisposable()) {
            $fail("The {$attribute} must not be a disposable email address.");
            return;
        }

        $blockedDomains = ['example.com', 'demo.com', 'test.com']; // Add more domains as needed
        if (in_array(strtolower($email->domain()), $blockedDomains)) {
            $fail("The {$attribute} Should be real address.");
            return;
        }
    }
}