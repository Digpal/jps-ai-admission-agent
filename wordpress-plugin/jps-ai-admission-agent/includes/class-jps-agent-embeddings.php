<?php
if (!defined('ABSPATH')) {
    exit;
}

class JPS_Agent_Embeddings
{
    public static function provider()
    {
        return (string) JPS_Agent_Settings::get('embedding_provider', 'local_hash');
    }

    public static function embed($text)
    {
        $provider = self::provider();
        if ($provider === 'none') {
            return null;
        }
        if ($provider === 'local_hash') {
            return self::local_hash($text);
        }
        if ($provider === 'gemini') {
            return self::gemini($text);
        }
        if ($provider === 'openai') {
            return self::openai($text);
        }
        return self::local_hash($text);
    }

    public static function cosine($a, $b)
    {
        if (!is_array($a) || !is_array($b) || count($a) !== count($b) || !$a) {
            return 0.0;
        }
        $dot = 0.0;
        $na = 0.0;
        $nb = 0.0;
        $count = count($a);
        for ($i = 0; $i < $count; $i++) {
            $dot += $a[$i] * $b[$i];
            $na += $a[$i] * $a[$i];
            $nb += $b[$i] * $b[$i];
        }
        if ($na <= 0 || $nb <= 0) {
            return 0.0;
        }
        return $dot / (sqrt($na) * sqrt($nb));
    }

    public static function local_hash($text, $dims = 256)
    {
        $vector = array_fill(0, $dims, 0.0);
        $normalized = function_exists('mb_strtolower') ? mb_strtolower((string) $text, 'UTF-8') : strtolower((string) $text);
        $tokens = preg_split('/[^\p{L}\p{N}]+/u', $normalized, -1, PREG_SPLIT_NO_EMPTY);
        if (!$tokens) {
            return $vector;
        }
        foreach ($tokens as $token) {
            $hash = crc32($token);
            $index = $hash % $dims;
            $sign = ($hash & 1) ? 1.0 : -1.0;
            $vector[$index] += $sign;
        }
        $norm = 0.0;
        foreach ($vector as $value) {
            $norm += $value * $value;
        }
        $norm = sqrt($norm);
        if ($norm > 0) {
            foreach ($vector as $i => $value) {
                $vector[$i] = $value / $norm;
            }
        }
        return $vector;
    }

    private static function gemini($text)
    {
        $key = (string) JPS_Agent_Settings::get('gemini_api_key', '');
        if ($key === '') {
            return self::local_hash($text);
        }
        $response = wp_remote_post(
            'https://generativelanguage.googleapis.com/v1beta/models/text-embedding-004:embedContent',
            array(
                'timeout' => 20,
                'headers' => array(
                    'Content-Type' => 'application/json',
                    'x-goog-api-key' => $key,
                ),
                'body' => wp_json_encode(
                    array(
                        'content' => array(
                            'parts' => array(array('text' => $text)),
                        ),
                    )
                ),
            )
        );
        return self::parse_vector_response($response, 'gemini');
    }

    private static function openai($text)
    {
        $key = (string) JPS_Agent_Settings::get('openai_api_key', '');
        if ($key === '') {
            return self::local_hash($text);
        }
        $response = wp_remote_post(
            'https://api.openai.com/v1/embeddings',
            array(
                'timeout' => 20,
                'headers' => array(
                    'Content-Type' => 'application/json',
                    'Authorization' => 'Bearer ' . $key,
                ),
                'body' => wp_json_encode(
                    array(
                        'model' => 'text-embedding-3-small',
                        'input' => $text,
                    )
                ),
            )
        );
        return self::parse_vector_response($response, 'openai');
    }

    private static function parse_vector_response($response, $provider)
    {
        if (is_wp_error($response)) {
            return null;
        }
        $code = (int) wp_remote_retrieve_response_code($response);
        $body = json_decode((string) wp_remote_retrieve_body($response), true);
        if ($code >= 400 || !is_array($body)) {
            return null;
        }
        if ($provider === 'gemini' && isset($body['embedding']['values']) && is_array($body['embedding']['values'])) {
            return array_map('floatval', $body['embedding']['values']);
        }
        if ($provider === 'openai' && isset($body['data'][0]['embedding']) && is_array($body['data'][0]['embedding'])) {
            return array_map('floatval', $body['data'][0]['embedding']);
        }
        return null;
    }
}
