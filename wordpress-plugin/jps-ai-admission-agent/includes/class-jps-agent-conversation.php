<?php
if (!defined('ABSPATH')) {
    exit;
}

class JPS_Agent_Conversation
{
    public static function history($session_id, $limit = 8)
    {
        global $wpdb;
        $session_id = self::clean_session($session_id);
        if ($session_id === '' || !(int) JPS_Agent_Settings::get('store_conversations', 1)) {
            return array();
        }

        $conversations = JPS_Agent_DB::table('conversations');
        $messages = JPS_Agent_DB::table('messages');
        $conversation = $wpdb->get_row($wpdb->prepare("SELECT id FROM {$conversations} WHERE session_id = %s", $session_id), ARRAY_A);
        if (!$conversation) {
            return array();
        }

        $limit = max(2, min(12, (int) $limit));
        $rows = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT role, content FROM {$messages} WHERE conversation_id = %d ORDER BY id DESC LIMIT %d",
                (int) $conversation['id'],
                $limit
            ),
            ARRAY_A
        );
        return array_reverse((array) $rows);
    }

    public static function remember($session_id, $language, $user_message, $answer, $sources)
    {
        global $wpdb;
        if (!(int) JPS_Agent_Settings::get('store_conversations', 1)) {
            return;
        }
        $session_id = self::clean_session($session_id);
        if ($session_id === '') {
            return;
        }

        $conversations = JPS_Agent_DB::table('conversations');
        $messages = JPS_Agent_DB::table('messages');
        $now = current_time('mysql');
        $conversation = $wpdb->get_row($wpdb->prepare("SELECT id FROM {$conversations} WHERE session_id = %s", $session_id), ARRAY_A);

        if (!$conversation) {
            $wpdb->insert(
                $conversations,
                array(
                    'session_id' => $session_id,
                    'language' => $language === 'hi' ? 'hi' : 'en',
                    'created_at' => $now,
                    'updated_at' => $now,
                ),
                array('%s', '%s', '%s', '%s')
            );
            $conversation_id = (int) $wpdb->insert_id;
        } else {
            $conversation_id = (int) $conversation['id'];
            $wpdb->update(
                $conversations,
                array(
                    'language' => $language === 'hi' ? 'hi' : 'en',
                    'updated_at' => $now,
                ),
                array('id' => $conversation_id),
                array('%s', '%s'),
                array('%d')
            );
        }

        $wpdb->insert(
            $messages,
            array(
                'conversation_id' => $conversation_id,
                'role' => 'user',
                'content' => JPS_Agent_Security::clean_text($user_message, 1000),
                'sources' => '',
                'created_at' => $now,
            ),
            array('%d', '%s', '%s', '%s', '%s')
        );
        $wpdb->insert(
            $messages,
            array(
                'conversation_id' => $conversation_id,
                'role' => 'assistant',
                'content' => JPS_Agent_Security::clean_text($answer, 2000),
                'sources' => wp_json_encode(array_values((array) $sources)),
                'created_at' => $now,
            ),
            array('%d', '%s', '%s', '%s', '%s')
        );
    }

    public static function clean_session($session_id)
    {
        $session_id = preg_replace('/[^a-zA-Z0-9\-]/', '', (string) $session_id);
        return substr((string) $session_id, 0, 64);
    }
}
