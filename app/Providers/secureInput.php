<?php
namespace App\Providers;
class secureInput
{
    public static function clean(array $input, array $rules = [])
    {
        $instance = new self();
        if ($instance->detectHackingSQL($input)) {
            throw new \Exception("Security Alert: Malicious input detected.");
        }
        $sanitized = self::sanitize($input);
        return $sanitized;
    }
    /**
     * Sanitize input from XSS / HTML injections
     */
    public static function sanitize($input)
    {
        if (is_array($input)) {
            return array_map([self::class, 'sanitize'], $input);
        }
        return htmlspecialchars(strip_tags(trim($input)), ENT_QUOTES, 'UTF-8');
    }
    /**
     * Extreme SQL Injection Detection ( UNION SELECT DROP etc )
     */
    protected function detectHackingSQL($input)
    {
        $pattern = '/\b(union|select|insert|update|delete|drop|alter|create|truncate|replace|rename)\b|--|#|\/\*|\*|;|sleep\(|benchmark\(/i';
        if (is_array($input)) {
            foreach ($input as $value) {
                if (preg_match($pattern, $value)) {
                    return true;
                }
            }
            return false;
        }
        return preg_match($pattern, $input) === 1;
    }
}

/**
 * 
 * End secureInput.php
 * 
 * **/ 