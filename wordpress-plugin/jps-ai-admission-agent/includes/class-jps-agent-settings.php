<?php
if (!defined('ABSPATH')) {
    exit;
}

class JPS_Agent_Settings
{
    const OPTION = 'jps_agent_settings';

    public static function defaults()
    {
        return array(
            'llm_provider' => 'mock',
            'llm_model' => '',
            'anthropic_api_key' => '',
            'gemini_api_key' => '',
            'embedding_provider' => 'local_hash',
            'openai_api_key' => '',
            'retrieval_top_k' => 4,
            'retrieval_min_score' => 0.18,
            'max_history' => 8,
            'store_conversations' => 1,
            'enquiry_email_enabled' => 1,
            'enquiry_notify_emails' => 'jaintpurpublicschool@gmail.com',
            'enquiry_from_email' => '',
            'enquiry_from_name' => 'Jaintpur Public School',
            'enquiry_smtp_enabled' => 0,
            'enquiry_smtp_host' => 'localhost',
            'enquiry_smtp_port' => 465,
            'enquiry_smtp_secure' => 'ssl',
            'enquiry_smtp_user' => '',
            'enquiry_smtp_pass' => '',
        );
    }

    public static function all()
    {
        $saved = get_option(self::OPTION, array());
        if (!is_array($saved)) {
            $saved = array();
        }
        return array_merge(self::defaults(), $saved);
    }

    public static function get($key, $default = null)
    {
        $all = self::all();
        return array_key_exists($key, $all) ? $all[$key] : $default;
    }

    public static function update($input)
    {
        $current = self::all();
        $provider = isset($input['llm_provider']) ? sanitize_text_field($input['llm_provider']) : 'mock';
        if (!in_array($provider, array('mock', 'claude', 'gemini'), true)) {
            $provider = 'mock';
        }

        $embedding = isset($input['embedding_provider']) ? sanitize_text_field($input['embedding_provider']) : 'local_hash';
        if (!in_array($embedding, array('none', 'local_hash', 'gemini', 'openai'), true)) {
            $embedding = 'local_hash';
        }

        $next = array(
            'llm_provider' => $provider,
            'llm_model' => isset($input['llm_model']) ? sanitize_text_field($input['llm_model']) : '',
            'anthropic_api_key' => self::keep_secret($input, 'anthropic_api_key', $current['anthropic_api_key']),
            'gemini_api_key' => self::keep_secret($input, 'gemini_api_key', $current['gemini_api_key']),
            'embedding_provider' => $embedding,
            'openai_api_key' => self::keep_secret($input, 'openai_api_key', $current['openai_api_key']),
            'retrieval_top_k' => max(1, min(8, (int) (isset($input['retrieval_top_k']) ? $input['retrieval_top_k'] : 4))),
            'retrieval_min_score' => max(0.05, min(0.80, (float) (isset($input['retrieval_min_score']) ? $input['retrieval_min_score'] : 0.18))),
            'max_history' => max(2, min(12, (int) (isset($input['max_history']) ? $input['max_history'] : 8))),
            'store_conversations' => empty($input['store_conversations']) ? 0 : 1,
            'enquiry_email_enabled' => empty($input['enquiry_email_enabled']) ? 0 : 1,
            'enquiry_notify_emails' => implode(', ', JPS_Agent_Mailer::parse_emails(isset($input['enquiry_notify_emails']) ? $input['enquiry_notify_emails'] : '')),
            'enquiry_from_email' => isset($input['enquiry_from_email']) ? sanitize_email($input['enquiry_from_email']) : '',
            'enquiry_from_name' => isset($input['enquiry_from_name']) ? sanitize_text_field($input['enquiry_from_name']) : 'Jaintpur Public School',
            'enquiry_smtp_enabled' => empty($input['enquiry_smtp_enabled']) ? 0 : 1,
            'enquiry_smtp_host' => isset($input['enquiry_smtp_host']) ? sanitize_text_field($input['enquiry_smtp_host']) : 'localhost',
            'enquiry_smtp_port' => max(1, min(65535, (int) (isset($input['enquiry_smtp_port']) ? $input['enquiry_smtp_port'] : 465))),
            'enquiry_smtp_secure' => isset($input['enquiry_smtp_secure']) ? sanitize_text_field($input['enquiry_smtp_secure']) : 'ssl',
            'enquiry_smtp_user' => isset($input['enquiry_smtp_user']) ? sanitize_text_field($input['enquiry_smtp_user']) : '',
            'enquiry_smtp_pass' => self::keep_password($input, 'enquiry_smtp_pass', isset($current['enquiry_smtp_pass']) ? $current['enquiry_smtp_pass'] : ''),
        );

        if ($next['enquiry_from_email'] !== '' && !is_email($next['enquiry_from_email'])) {
            $next['enquiry_from_email'] = '';
        }
        if ($next['enquiry_from_email'] !== '') {
            $from_domain = strtolower((string) substr(strrchr($next['enquiry_from_email'], '@'), 1));
            if (in_array($from_domain, array('gmail.com', 'googlemail.com', 'yahoo.com', 'yahoo.co.in', 'outlook.com', 'hotmail.com', 'live.com', 'icloud.com', 'aol.com', 'rediffmail.com'), true)) {
                $next['enquiry_from_email'] = '';
            }
        }
        if (!in_array($next['enquiry_smtp_secure'], array('ssl', 'tls', 'none'), true)) {
            $next['enquiry_smtp_secure'] = 'ssl';
        }
        if ($next['enquiry_smtp_host'] === '') {
            $next['enquiry_smtp_host'] = 'localhost';
        }
        if ($next['enquiry_from_name'] === '') {
            $next['enquiry_from_name'] = 'Jaintpur Public School';
        }
        if ($next['enquiry_notify_emails'] === '') {
            $next['enquiry_notify_emails'] = 'jaintpurpublicschool@gmail.com';
        }

        update_option(self::OPTION, $next, false);
        return $next;
    }

    public static function masked($key)
    {
        $value = (string) self::get($key, '');
        if ($value === '') {
            return '';
        }
        $length = strlen($value);
        if ($length <= 8) {
            return str_repeat('*', $length);
        }
        return substr($value, 0, 3) . str_repeat('*', max(4, $length - 6)) . substr($value, -3);
    }

    public static function llm_model()
    {
        $configured = trim((string) self::get('llm_model', ''));
        if ($configured !== '') {
            return $configured;
        }
        $provider = self::get('llm_provider', 'mock');
        if ($provider === 'claude') {
            return 'claude-3-5-haiku-latest';
        }
        if ($provider === 'gemini') {
            return 'gemini-2.0-flash';
        }
        return 'mock-grounded';
    }

    private static function keep_secret($input, $key, $current)
    {
        if (!isset($input[$key])) {
            return $current;
        }
        $value = trim((string) $input[$key]);
        if ($value === '' || strpos($value, '*') !== false) {
            return $current;
        }
        return sanitize_text_field($value);
    }

    private static function keep_password($input, $key, $current)
    {
        if (!isset($input[$key])) {
            return $current;
        }
        $value = (string) $input[$key];
        if ($value === '' || strpos($value, '*') !== false) {
            return $current;
        }
        return $value;
    }
}
