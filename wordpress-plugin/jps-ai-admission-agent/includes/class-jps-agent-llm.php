<?php
if (!defined('ABSPATH')) {
    exit;
}

class JPS_Agent_LLM
{
    public static function generate($messages, $language, $context_chunks)
    {
        $provider = (string) JPS_Agent_Settings::get('llm_provider', 'mock');
        if ($provider === 'claude') {
            $result = self::claude($messages);
        } elseif ($provider === 'gemini') {
            $result = self::gemini($messages);
        } else {
            $result = self::mock($language, $context_chunks);
        }

        if (is_wp_error($result) || !is_array($result) || empty($result['answer'])) {
            return self::mock($language, $context_chunks);
        }
        return $result;
    }

    public static function system_prompt($language)
    {
        $lang_name = $language === 'hi' ? 'Hindi' : 'English';
        return "You are the admission assistant for Jaintpur Public School. Answer only from the provided school context. "
            . "If the context does not contain the fact, say you do not have verified information and suggest contacting the school. "
            . "Never invent fees, admission dates, eligibility, seat availability, or facilities. "
            . "Reply in {$lang_name}. Keep the answer short and polite. Mention source titles when useful.";
    }

    private static function mock($language, $context_chunks)
    {
        if (!$context_chunks) {
            return array(
                'answer' => JPS_Agent_Knowledge::text('fallback', $language),
                'provider' => 'mock',
                'grounded' => false,
            );
        }

        $parts = array();
        foreach ($context_chunks as $chunk) {
            $parts[] = trim((string) $chunk['content']);
        }
        $joined = implode("\n\n", $parts);
        if (function_exists('mb_substr')) {
            $joined = mb_substr($joined, 0, 900);
        } else {
            $joined = substr($joined, 0, 900);
        }

        $prefix = $language === 'hi'
            ? "पुष्ट स्कूल जानकारी के आधार पर:\n"
            : "Based on verified school information:\n";

        return array(
            'answer' => $prefix . $joined,
            'provider' => 'mock',
            'grounded' => true,
        );
    }

    private static function claude($messages)
    {
        $key = (string) JPS_Agent_Settings::get('anthropic_api_key', '');
        if ($key === '') {
            return new WP_Error('missing_key', 'Claude API key is not configured.');
        }

        $system = '';
        $chat = array();
        foreach ($messages as $message) {
            if ($message['role'] === 'system') {
                $system .= $message['content'] . "\n";
                continue;
            }
            $chat[] = array(
                'role' => $message['role'] === 'assistant' ? 'assistant' : 'user',
                'content' => $message['content'],
            );
        }

        $response = wp_remote_post(
            'https://api.anthropic.com/v1/messages',
            array(
                'timeout' => 20,
                'headers' => array(
                    'Content-Type' => 'application/json',
                    'x-api-key' => $key,
                    'anthropic-version' => '2023-06-01',
                ),
                'body' => wp_json_encode(
                    array(
                        'model' => JPS_Agent_Settings::llm_model(),
                        'max_tokens' => 500,
                        'system' => trim($system),
                        'messages' => $chat,
                    )
                ),
            )
        );

        return self::parse_claude($response);
    }

    private static function gemini($messages)
    {
        $key = (string) JPS_Agent_Settings::get('gemini_api_key', '');
        if ($key === '') {
            return new WP_Error('missing_key', 'Gemini API key is not configured.');
        }

        $system = '';
        $contents = array();
        foreach ($messages as $message) {
            if ($message['role'] === 'system') {
                $system .= $message['content'] . "\n";
                continue;
            }
            $contents[] = array(
                'role' => $message['role'] === 'assistant' ? 'model' : 'user',
                'parts' => array(array('text' => $message['content'])),
            );
        }

        $model = rawurlencode(JPS_Agent_Settings::llm_model());
        $response = wp_remote_post(
            'https://generativelanguage.googleapis.com/v1beta/models/' . $model . ':generateContent',
            array(
                'timeout' => 20,
                'headers' => array(
                    'Content-Type' => 'application/json',
                    'x-goog-api-key' => $key,
                ),
                'body' => wp_json_encode(
                    array(
                        'systemInstruction' => array(
                            'parts' => array(array('text' => trim($system))),
                        ),
                        'contents' => $contents,
                        'generationConfig' => array(
                            'maxOutputTokens' => 500,
                            'temperature' => 0.2,
                        ),
                    )
                ),
            )
        );

        return self::parse_gemini($response);
    }

    private static function parse_claude($response)
    {
        if (is_wp_error($response)) {
            return $response;
        }
        $body = json_decode((string) wp_remote_retrieve_body($response), true);
        if (!is_array($body) || empty($body['content'][0]['text'])) {
            return new WP_Error('claude', 'Claude did not return an answer.');
        }
        return array(
            'answer' => sanitize_textarea_field($body['content'][0]['text']),
            'provider' => 'claude',
            'grounded' => true,
        );
    }

    private static function parse_gemini($response)
    {
        if (is_wp_error($response)) {
            return $response;
        }
        $body = json_decode((string) wp_remote_retrieve_body($response), true);
        $text = '';
        if (isset($body['candidates'][0]['content']['parts'][0]['text'])) {
            $text = (string) $body['candidates'][0]['content']['parts'][0]['text'];
        }
        if ($text === '') {
            return new WP_Error('gemini', 'Gemini did not return an answer.');
        }
        return array(
            'answer' => sanitize_textarea_field($text),
            'provider' => 'gemini',
            'grounded' => true,
        );
    }
}
