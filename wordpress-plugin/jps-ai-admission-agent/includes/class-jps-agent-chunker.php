<?php
if (!defined('ABSPATH')) {
    exit;
}

class JPS_Agent_Chunker
{
    public static function chunk($text, $size = 800, $overlap = 120)
    {
        $text = trim((string) $text);
        if ($text === '') {
            return array();
        }

        $paragraphs = preg_split("/\n{2,}/", $text);
        $chunks = array();
        $buffer = '';

        foreach ($paragraphs as $paragraph) {
            $paragraph = trim($paragraph);
            if ($paragraph === '') {
                continue;
            }
            $candidate = $buffer === '' ? $paragraph : $buffer . "\n\n" . $paragraph;
            if (self::length($candidate) <= $size) {
                $buffer = $candidate;
                continue;
            }
            if ($buffer !== '') {
                $chunks[] = $buffer;
                $buffer = self::tail($buffer, $overlap);
                $buffer = $buffer === '' ? $paragraph : $buffer . "\n\n" . $paragraph;
            } else {
                foreach (self::split_long($paragraph, $size, $overlap) as $piece) {
                    $chunks[] = $piece;
                }
                $buffer = '';
            }
        }

        if ($buffer !== '') {
            $chunks[] = $buffer;
        }

        return $chunks;
    }

    public static function estimate_tokens($text)
    {
        return (int) ceil(self::length($text) / 4);
    }

    private static function split_long($text, $size, $overlap)
    {
        $pieces = array();
        $length = self::length($text);
        $start = 0;
        while ($start < $length) {
            $pieces[] = self::substr($text, $start, $size);
            $start += max(1, $size - $overlap);
        }
        return $pieces;
    }

    private static function tail($text, $overlap)
    {
        $length = self::length($text);
        if ($length <= $overlap) {
            return $text;
        }
        return self::substr($text, $length - $overlap, $overlap);
    }

    private static function length($text)
    {
        return function_exists('mb_strlen') ? mb_strlen($text, 'UTF-8') : strlen($text);
    }

    private static function substr($text, $start, $length)
    {
        return function_exists('mb_substr') ? mb_substr($text, $start, $length, 'UTF-8') : substr($text, $start, $length);
    }
}
