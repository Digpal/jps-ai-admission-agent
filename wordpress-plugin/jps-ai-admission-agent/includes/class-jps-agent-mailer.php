<?php
if (!defined('ABSPATH')) {
    exit;
}

class JPS_Agent_Mailer
{
    private static $sending = false;

    public static function recipients()
    {
        return self::parse_emails((string) JPS_Agent_Settings::get('enquiry_notify_emails', ''));
    }

    public static function parse_emails($raw)
    {
        $parts = preg_split('/[\s,;]+/', (string) $raw);
        $emails = array();
        foreach ((array) $parts as $part) {
            $email = sanitize_email($part);
            if ($email !== '' && is_email($email)) {
                $emails[] = strtolower($email);
            }
        }
        return array_values(array_unique($emails));
    }

    public static function from_email()
    {
        $from_email = sanitize_email((string) JPS_Agent_Settings::get('enquiry_from_email', ''));
        if ($from_email !== '' && is_email($from_email) && !self::is_free_mailbox($from_email)) {
            return $from_email;
        }

        $host = wp_parse_url(home_url('/'), PHP_URL_HOST);
        $host = strtolower((string) $host);
        if (strpos($host, 'www.') === 0) {
            $host = substr($host, 4);
        }
        if ($host !== '' && strpos($host, '.') !== false && !filter_var($host, FILTER_VALIDATE_IP)) {
            return 'noreply@' . $host;
        }

        return '';
    }

    public static function from_name()
    {
        $from_name = sanitize_text_field((string) JPS_Agent_Settings::get('enquiry_from_name', 'Jaintpur Public School'));
        return $from_name !== '' ? $from_name : 'Jaintpur Public School';
    }

    public static function notify_enquiry($enquiry)
    {
        if (!(int) JPS_Agent_Settings::get('enquiry_email_enabled', 1)) {
            return array(
                'sent' => false,
                'status' => 'disabled',
                'error' => 'Email notifications are disabled.',
            );
        }

        $recipients = self::recipients();
        if (!$recipients) {
            return array(
                'sent' => false,
                'status' => 'failed',
                'error' => 'No notification email is configured.',
            );
        }

        $id = isset($enquiry['id']) ? (int) $enquiry['id'] : 0;
        $subject = sprintf(
            '[JPS Admission] New enquiry #%d - %s - %s',
            $id,
            isset($enquiry['student_name']) ? $enquiry['student_name'] : '',
            isset($enquiry['admission_class']) ? $enquiry['admission_class'] : ''
        );

        $sent = self::send($recipients, $subject, self::enquiry_body($enquiry));
        return array(
            'sent' => (bool) $sent,
            'status' => $sent ? 'sent' : 'failed',
            'error' => $sent ? '' : 'WordPress could not send the enquiry email.',
        );
    }

    public static function send_test()
    {
        $recipients = self::recipients();
        if (!$recipients) {
            return array(
                'sent' => false,
                'status' => 'failed',
                'error' => 'Add at least one valid notification email first.',
            );
        }

        $subject = '[JPS Admission] Test email from WordPress admin';
        $body = "This is a test email from the JPS AI Admission Agent.\n\n"
            . "If you received this, enquiry notifications can be delivered to:\n"
            . implode(', ', $recipients) . "\n\n"
            . 'Site: ' . home_url('/') . "\n"
            . 'Time: ' . current_time('mysql') . "\n";

        $sent = self::send($recipients, $subject, $body);
        return array(
            'sent' => (bool) $sent,
            'status' => $sent ? 'sent' : 'failed',
            'error' => $sent ? '' : 'WordPress could not send the test email.',
        );
    }

    public static function configure_phpmailer($phpmailer)
    {
        if (!self::$sending) {
            return;
        }

        $from_email = self::from_email();
        $from_name = self::from_name();
        if ($from_email !== '') {
            $phpmailer->setFrom($from_email, $from_name, false);
            $phpmailer->Sender = $from_email;
            $phpmailer->clearReplyTos();
            $phpmailer->addReplyTo($from_email, $from_name);
        }

        if (!(int) JPS_Agent_Settings::get('enquiry_smtp_enabled', 0)) {
            return;
        }

        $host = trim((string) JPS_Agent_Settings::get('enquiry_smtp_host', ''));
        $user = trim((string) JPS_Agent_Settings::get('enquiry_smtp_user', ''));
        $pass = (string) JPS_Agent_Settings::get('enquiry_smtp_pass', '');
        $port = (int) JPS_Agent_Settings::get('enquiry_smtp_port', 465);
        $secure = strtolower((string) JPS_Agent_Settings::get('enquiry_smtp_secure', 'ssl'));
        if ($host === '' || $user === '' || $pass === '') {
            return;
        }

        $phpmailer->isSMTP();
        $phpmailer->Host = $host;
        $phpmailer->Port = $port > 0 ? $port : 465;
        $phpmailer->SMTPAuth = true;
        $phpmailer->Username = $user;
        $phpmailer->Password = $pass;
        $phpmailer->SMTPSecure = in_array($secure, array('ssl', 'tls'), true) ? $secure : '';
        $phpmailer->SMTPAutoTLS = true;
        if (in_array(strtolower($host), array('localhost', '127.0.0.1'), true)) {
            $phpmailer->SMTPOptions = array(
                'ssl' => array(
                    'verify_peer' => false,
                    'verify_peer_name' => false,
                    'allow_self_signed' => true,
                ),
            );
        }
    }

    private static function send($recipients, $subject, $body)
    {
        self::$sending = true;
        add_action('phpmailer_init', array(__CLASS__, 'configure_phpmailer'));
        $sent = wp_mail($recipients, $subject, $body, self::headers());
        remove_action('phpmailer_init', array(__CLASS__, 'configure_phpmailer'));
        self::$sending = false;
        return $sent;
    }

    private static function enquiry_body($enquiry)
    {
        $lines = array(
            'A new admission enquiry was submitted on the school website.',
            '',
            'Enquiry ID: ' . (isset($enquiry['id']) ? $enquiry['id'] : ''),
            'Parent name: ' . (isset($enquiry['parent_name']) ? $enquiry['parent_name'] : ''),
            'Student name: ' . (isset($enquiry['student_name']) ? $enquiry['student_name'] : ''),
            'Mobile: ' . (isset($enquiry['mobile']) ? $enquiry['mobile'] : ''),
            'Admission class: ' . (isset($enquiry['admission_class']) ? $enquiry['admission_class'] : ''),
            'Preferred language: ' . (isset($enquiry['preferred_language']) ? $enquiry['preferred_language'] : ''),
            'Message: ' . (isset($enquiry['message']) && $enquiry['message'] !== '' ? $enquiry['message'] : '(none)'),
            'Received: ' . (isset($enquiry['created_at']) ? $enquiry['created_at'] : current_time('mysql')),
            '',
            'Open WordPress admin > Admission Enquiries to update the status.',
            'Site: ' . home_url('/'),
        );
        return implode("\n", $lines);
    }

    private static function headers()
    {
        $headers = array('Content-Type: text/plain; charset=UTF-8');
        $from_email = self::from_email();
        $from_name = self::from_name();
        if ($from_email !== '') {
            $headers[] = 'From: ' . $from_name . ' <' . $from_email . '>';
            $headers[] = 'Reply-To: ' . $from_name . ' <' . $from_email . '>';
        }
        return $headers;
    }

    private static function is_free_mailbox($email)
    {
        $domain = strtolower((string) substr(strrchr($email, '@'), 1));
        return in_array($domain, array(
            'gmail.com',
            'googlemail.com',
            'yahoo.com',
            'yahoo.co.in',
            'outlook.com',
            'hotmail.com',
            'live.com',
            'icloud.com',
            'aol.com',
            'rediffmail.com',
        ), true);
    }
}
