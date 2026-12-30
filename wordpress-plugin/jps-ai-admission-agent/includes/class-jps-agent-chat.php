<?php
if (!defined('ABSPATH')) {
    exit;
}

class JPS_Agent_Chat
{
    public static function detect_language($message, $requested = '')
    {
        $requested = strtolower((string) $requested);
        if (in_array($requested, array('hi', 'en'), true)) {
            return $requested;
        }
        return preg_match('/[\x{0900}-\x{097F}]/u', (string) $message) ? 'hi' : 'en';
    }

    public static function reply($message, $language = '')
    {
        $message = trim((string) $message);
        $language = self::detect_language($message, $language);
        $intent = self::detect_intent($message);

        $payload = array(
            'language' => $language,
            'intent' => $intent,
            'answer' => '',
            'sources' => array(),
            'handoff' => false,
            'open_enquiry' => false,
            'grounded' => true,
        );

        switch ($intent) {
            case 'greeting':
                $payload['answer'] = JPS_Agent_Knowledge::text('welcome', $language);
                break;
            case 'admission_process':
                $payload['answer'] = JPS_Agent_Knowledge::text('admission_process.answer_' . $language, $language);
                $payload['sources'][] = JPS_Agent_Knowledge::get('admission_process.source');
                break;
            case 'classes':
                $payload['answer'] = JPS_Agent_Knowledge::text('classes.answer_' . $language, $language);
                $payload['sources'][] = JPS_Agent_Knowledge::get('classes.source');
                break;
            case 'documents':
                $payload['answer'] = JPS_Agent_Knowledge::text('documents.answer_' . $language, $language);
                $payload['sources'][] = JPS_Agent_Knowledge::get('documents.source');
                break;
            case 'facilities':
                $payload['answer'] = JPS_Agent_Knowledge::text('facilities.answer_' . $language, $language);
                $payload['sources'][] = JPS_Agent_Knowledge::get('facilities.source');
                break;
            case 'contact':
                $payload['answer'] = self::contact_answer($language);
                $payload['sources'][] = JPS_Agent_Knowledge::get('contact.source');
                break;
            case 'enquiry':
                $payload['answer'] = $language === 'hi'
                    ? 'आप प्रवेश पूछताछ फॉर्म भर सकते हैं। कृपया अभिभावक का नाम, छात्र का नाम, मोबाइल नंबर और कक्षा दें।'
                    : 'You can submit an admission enquiry. Please share parent name, student name, mobile number and admission class.';
                $payload['open_enquiry'] = true;
                break;
            case 'fees':
                $payload['answer'] = JPS_Agent_Knowledge::text('missing.fees.answer_' . $language, $language);
                $payload['handoff'] = true;
                $payload['grounded'] = false;
                break;
            case 'dates':
                $payload['answer'] = JPS_Agent_Knowledge::text('missing.dates.answer_' . $language, $language);
                $payload['handoff'] = true;
                $payload['grounded'] = false;
                break;
            case 'age':
                $payload['answer'] = JPS_Agent_Knowledge::text('missing.age_criteria.answer_' . $language, $language);
                $payload['sources'][] = JPS_Agent_Knowledge::get('missing.age_criteria.source');
                $payload['handoff'] = true;
                break;
            case 'rte':
                $payload['answer'] = JPS_Agent_Knowledge::text('rte.answer_' . $language, $language);
                $payload['sources'][] = JPS_Agent_Knowledge::get('rte.source');
                $payload['handoff'] = true;
                break;
            default:
                $payload['answer'] = JPS_Agent_Knowledge::text('fallback', $language);
                $payload['handoff'] = true;
                $payload['grounded'] = false;
                break;
        }

        $payload['sources'] = array_values(array_filter($payload['sources']));
        return $payload;
    }

    public static function detect_intent($message)
    {
        $text = function_exists('mb_strtolower') ? mb_strtolower($message) : strtolower($message);

        $map = array(
            'enquiry' => array('enquiry', 'inquiry', 'apply', 'application', 'form', 'पूछताछ', 'आवेदन', 'फॉर्म'),
            'fees' => array('fee', 'fees', 'शुल्क', 'फीस', 'फीस'),
            'dates' => array('last date', 'deadline', 'admission date', 'कब शुरू', 'अंतिम तिथि', 'तारीख'),
            'age' => array('age', 'eligibility', 'date of birth', 'उम्र', 'आयु', 'पात्रता'),
            'rte' => array('rte', 'आरटीई', 'right to education'),
            'documents' => array('document', 'documents', 'certificate', 'aadhaar', 'aadhar', 'दस्तावेज', 'प्रमाण', 'आधार'),
            'classes' => array('class', 'classes', 'balvatika', 'nursery', 'कक्षा', 'बालवाटिका', 'नर्सरी'),
            'facilities' => array('facilit', 'lab', 'library', 'playground', 'सुविधा', 'प्रयोगशाला', 'पुस्तकालय'),
            'contact' => array('contact', 'phone', 'mobile', 'email', 'address', 'संपर्क', 'फोन', 'पता', 'ईमेल'),
            'admission_process' => array('admission', 'process', 'प्रवेश', 'प्रक्रिया', 'दाखिला'),
            'greeting' => array('hello', 'hi', 'namaste', 'नमस्ते', 'welcome'),
        );

        foreach ($map as $intent => $keywords) {
            foreach ($keywords as $keyword) {
                if ($keyword !== '' && strpos($text, $keyword) !== false) {
                    return $intent;
                }
            }
        }

        return 'unknown';
    }

    private static function contact_answer($language)
    {
        $phones = JPS_Agent_Knowledge::get('contact.phones', array());
        $email = JPS_Agent_Knowledge::get('contact.email', '');
        $phone_text = implode(', ', $phones);

        if ($language === 'hi') {
            return 'जैन्तपुर पब्लिक स्कूल से संपर्क: फोन ' . $phone_text . ', ईमेल ' . $email . '. पता: ' .
                JPS_Agent_Knowledge::get('contact.address_hi') . '. ' .
                JPS_Agent_Knowledge::get('contact.admin_hours_hi') . '. ' .
                JPS_Agent_Knowledge::get('contact.principal_hours_hi') . '.';
        }

        return 'Contact Jaintpur Public School: phone ' . $phone_text . ', email ' . $email . '. Address: ' .
            JPS_Agent_Knowledge::get('contact.address_en') . '. ' .
            JPS_Agent_Knowledge::get('contact.admin_hours_en') . '. ' .
            JPS_Agent_Knowledge::get('contact.principal_hours_en') . '.';
    }
}
