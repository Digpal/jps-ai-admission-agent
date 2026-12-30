<?php
if (!defined('ABSPATH')) {
    exit;
}

class JPS_Agent_Security
{
    public static function client_ip()
    {
        $ip = isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])) : 'unknown';
        return $ip !== '' ? $ip : 'unknown';
    }

    public static function rate_limit($bucket, $limit = 20, $window = 60)
    {
        $key = 'jps_agent_rl_' . md5($bucket . '|' . self::client_ip());
        $count = (int) get_transient($key);
        if ($count >= $limit) {
            return false;
        }
        set_transient($key, $count + 1, $window);
        return true;
    }

    public static function clean_text($value, $max = 500)
    {
        $text = sanitize_textarea_field((string) $value);
        if (function_exists('mb_substr')) {
            return mb_substr($text, 0, $max);
        }
        return substr($text, 0, $max);
    }

    public static function clean_phone($value)
    {
        $digits = preg_replace('/\D+/', '', (string) $value);
        if (!is_string($digits) || $digits === '') {
            return '';
        }
        if (strlen($digits) === 12 && strpos($digits, '91') === 0) {
            $digits = substr($digits, 2);
        } elseif (strlen($digits) === 11 && strpos($digits, '0') === 0) {
            $digits = substr($digits, 1);
        }
        return $digits;
    }

    public static function is_valid_mobile($value)
    {
        return (bool) preg_match('/^[6-9][0-9]{9}$/', $value);
    }
}
