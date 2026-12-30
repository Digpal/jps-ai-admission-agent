<?php
if (!defined('ABSPATH')) {
    exit;
}

class JPS_Agent_Knowledge
{
    /** @var array|null */
    private static $data = null;

    public static function all()
    {
        if (self::$data !== null) {
            return self::$data;
        }

        $path = JPS_AGENT_PATH . 'data/knowledge.json';
        $raw = is_readable($path) ? file_get_contents($path) : '';
        $decoded = json_decode((string) $raw, true);
        self::$data = is_array($decoded) ? $decoded : array();
        return self::$data;
    }

    public static function get($path, $default = null)
    {
        $value = self::all();
        foreach (explode('.', $path) as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return $default;
            }
            $value = $value[$segment];
        }
        return $value;
    }

    public static function text($path, $language, $default = '')
    {
        $value = self::get($path);
        if (is_array($value) && isset($value[$language])) {
            return (string) $value[$language];
        }
        if (is_string($value)) {
            return $value;
        }
        return $default;
    }
}
