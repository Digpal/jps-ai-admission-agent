<?php
if (!defined('ABSPATH')) {
    exit;
}

class JPS_Agent_RAG
{
    public static function answer($message, $language = '', $session_id = '')
    {
        $message = trim((string) $message);
        $language = JPS_Agent_Chat::detect_language($message, $language);
        $intent = JPS_Agent_Chat::detect_intent($message);

        if (in_array($intent, array('greeting', 'enquiry', 'fees', 'dates', 'age', 'rte', 'contact'), true)) {
            $payload = JPS_Agent_Chat::reply($message, $language);
            $payload['provider'] = 'rules';
            $payload['retrieval'] = array();
            JPS_Agent_Conversation::remember($session_id, $language, $message, $payload['answer'], $payload['sources']);
            return $payload;
        }

        $tool = JPS_Agent_Tools::run($intent, $language, $message);
        if (is_array($tool) && !empty($tool['answer']) && $intent !== 'unknown') {
            $tool['provider'] = 'tool';
            $tool['retrieval'] = array();
            JPS_Agent_Conversation::remember($session_id, $language, $message, $tool['answer'], isset($tool['sources']) ? $tool['sources'] : array());
            return $tool;
        }

        $chunks = JPS_Agent_Retriever::retrieve($message, $language, (int) JPS_Agent_Settings::get('retrieval_top_k', 4));
        if (!$chunks) {
            $fallback = JPS_Agent_Chat::reply($message, $language);
            $fallback['provider'] = 'fallback';
            $fallback['retrieval'] = array();
            JPS_Agent_Conversation::remember($session_id, $language, $message, $fallback['answer'], $fallback['sources']);
            return $fallback;
        }

        $history = JPS_Agent_Conversation::history($session_id, (int) JPS_Agent_Settings::get('max_history', 8));
        $messages = array(
            array('role' => 'system', 'content' => JPS_Agent_LLM::system_prompt($language)),
            array('role' => 'system', 'content' => self::context_block($chunks)),
        );
        foreach ($history as $item) {
            $messages[] = array(
                'role' => $item['role'] === 'assistant' ? 'assistant' : 'user',
                'content' => $item['content'],
            );
        }
        $messages[] = array('role' => 'user', 'content' => $message);

        $generated = JPS_Agent_LLM::generate($messages, $language, $chunks);
        $sources = self::sources($chunks);
        $payload = array(
            'language' => $language,
            'intent' => $intent,
            'answer' => $generated['answer'],
            'sources' => $sources,
            'handoff' => empty($generated['grounded']),
            'open_enquiry' => false,
            'grounded' => !empty($generated['grounded']),
            'provider' => isset($generated['provider']) ? $generated['provider'] : 'mock',
            'retrieval' => $sources,
        );

        JPS_Agent_Conversation::remember($session_id, $language, $message, $payload['answer'], $sources);
        return $payload;
    }

    private static function context_block($chunks)
    {
        $lines = array('School context:');
        foreach ($chunks as $index => $chunk) {
            $title = !empty($chunk['title']) ? $chunk['title'] : 'School document';
            $lines[] = '[' . ($index + 1) . '] ' . $title . ': ' . $chunk['content'];
        }
        return implode("\n", $lines);
    }

    private static function sources($chunks)
    {
        $sources = array();
        foreach ($chunks as $chunk) {
            $label = !empty($chunk['title']) ? $chunk['title'] : $chunk['source_name'];
            if (!empty($chunk['source_url'])) {
                $label .= ' (' . $chunk['source_url'] . ')';
            }
            $sources[] = $label;
        }
        return array_values(array_unique($sources));
    }
}
