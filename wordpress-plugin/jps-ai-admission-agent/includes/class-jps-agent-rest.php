<?php
if (!defined('ABSPATH')) {
    exit;
}

class JPS_Agent_REST
{
    /** @var self|null */
    private static $instance = null;

    public static function instance()
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function register()
    {
        add_action('rest_api_init', array($this, 'routes'));
    }

    public function routes()
    {
        register_rest_route(
            'jps-admission/v1',
            '/bootstrap',
            array(
                'methods' => 'GET',
                'callback' => array($this, 'bootstrap'),
                'permission_callback' => '__return_true',
            )
        );

        register_rest_route(
            'jps-admission/v1',
            '/chat',
            array(
                'methods' => 'POST',
                'callback' => array($this, 'chat'),
                'permission_callback' => array($this, 'public_permission'),
            )
        );

        register_rest_route(
            'jps-admission/v1',
            '/enquiry',
            array(
                'methods' => 'POST',
                'callback' => array($this, 'enquiry'),
                'permission_callback' => array($this, 'public_permission'),
            )
        );
    }

    public function public_permission($request)
    {
        $nonce = $request->get_header('X-WP-Nonce');
        if (!$nonce || !wp_verify_nonce($nonce, 'wp_rest')) {
            return new WP_Error('forbidden', 'Invalid security token.', array('status' => 403));
        }
        return true;
    }

    public function bootstrap()
    {
        $knowledge = JPS_Agent_Knowledge::all();
        return rest_ensure_response(
            array(
                'welcome' => isset($knowledge['welcome']) ? $knowledge['welcome'] : array(),
                'quick_questions' => array(
                    array('id' => 'admission_process', 'en' => 'Admission Process', 'hi' => 'प्रवेश प्रक्रिया'),
                    array('id' => 'classes', 'en' => 'Classes Available', 'hi' => 'उपलब्ध कक्षाएँ'),
                    array('id' => 'documents', 'en' => 'Required Documents', 'hi' => 'आवश्यक दस्तावेज़'),
                    array('id' => 'facilities', 'en' => 'School Facilities', 'hi' => 'स्कूल सुविधाएँ'),
                    array('id' => 'contact', 'en' => 'Contact School', 'hi' => 'स्कूल संपर्क'),
                    array('id' => 'enquiry', 'en' => 'Submit Admission Enquiry', 'hi' => 'प्रवेश पूछताछ जमा करें'),
                ),
            )
        );
    }

    public function chat($request)
    {
        if (!JPS_Agent_Security::rate_limit('chat', 30, 60)) {
            return new WP_Error('rate_limited', 'Too many requests. Please wait a minute.', array('status' => 429));
        }

        $message = JPS_Agent_Security::clean_text($request->get_param('message'), 1000);
        $language = sanitize_text_field((string) $request->get_param('language'));
        $session_id = JPS_Agent_Conversation::clean_session((string) $request->get_param('session_id'));
        if ($message === '') {
            return new WP_Error('empty', 'Please type a question.', array('status' => 400));
        }

        return rest_ensure_response(JPS_Agent_RAG::answer($message, $language, $session_id));
    }

    public function enquiry($request)
    {
        if (!JPS_Agent_Security::rate_limit('enquiry', 8, 60)) {
            return new WP_Error('rate_limited', 'Too many enquiry submissions. Please wait a minute.', array('status' => 429));
        }

        $result = JPS_Agent_Enquiries::create($request->get_params());
        if (is_wp_error($result)) {
            return $result;
        }

        $mail = JPS_Agent_Mailer::notify_enquiry($result);
        JPS_Agent_Enquiries::update_mail_status(
            $result['id'],
            isset($mail['status']) ? $mail['status'] : 'failed',
            isset($mail['error']) ? $mail['error'] : ''
        );

        $language = $request->get_param('preferred_language') === 'hi' ? 'hi' : 'en';
        return rest_ensure_response(
            array(
                'id' => $result['id'],
                'status' => $result['status'],
                'message' => $language === 'hi'
                    ? 'आपकी प्रवेश पूछताछ सुरक्षित रूप से जमा हो गई है। स्कूल कार्यालय आपसे संपर्क कर सकता है।'
                    : 'Your admission enquiry has been saved. The school office may contact you.',
            )
        );
    }
}
