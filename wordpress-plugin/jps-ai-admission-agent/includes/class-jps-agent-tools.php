<?php
if (!defined('ABSPATH')) {
    exit;
}

class JPS_Agent_Tools
{
    public static function run($intent, $language, $question)
    {
        switch ($intent) {
            case 'contact':
                return self::result(JPS_Agent_Chat::reply('contact school', $language));
            case 'documents':
                return self::result(JPS_Agent_Chat::reply('required documents', $language));
            case 'classes':
                return self::result(JPS_Agent_Chat::reply('classes available', $language));
            case 'facilities':
                return self::result(JPS_Agent_Chat::reply('school facilities', $language));
            case 'admission_process':
                return self::result(JPS_Agent_Chat::reply('admission process', $language));
            case 'enquiry':
                $payload = JPS_Agent_Chat::reply('submit admission enquiry', $language);
                $payload['open_enquiry'] = true;
                return self::result($payload);
            case 'search_school_knowledge':
                $chunks = JPS_Agent_Retriever::retrieve($question, $language, (int) JPS_Agent_Settings::get('retrieval_top_k', 4));
                return array(
                    'tool' => 'search_school_knowledge',
                    'chunks' => $chunks,
                );
            default:
                return null;
        }
    }

    private static function result($payload)
    {
        $payload['tool'] = isset($payload['intent']) ? $payload['intent'] : 'tool';
        return $payload;
    }
}
