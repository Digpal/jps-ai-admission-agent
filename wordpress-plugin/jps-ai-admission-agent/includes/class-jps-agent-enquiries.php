<?php
if (!defined('ABSPATH')) {
    exit;
}

class JPS_Agent_Enquiries
{
    public static function table_name()
    {
        global $wpdb;
        return $wpdb->prefix . 'jps_admission_enquiries';
    }

    public static function activate()
    {
        global $wpdb;
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        $table = self::table_name();
        $charset = $wpdb->get_charset_collate();
        $sql = "CREATE TABLE {$table} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            parent_name varchar(120) NOT NULL,
            student_name varchar(120) NOT NULL,
            mobile varchar(15) NOT NULL,
            admission_class varchar(40) NOT NULL,
            preferred_language varchar(5) NOT NULL DEFAULT 'en',
            message text NULL,
            consent tinyint(1) NOT NULL DEFAULT 0,
            status varchar(20) NOT NULL DEFAULT 'new',
            mail_status varchar(20) NOT NULL DEFAULT 'pending',
            mail_error varchar(255) NULL,
            created_at datetime NOT NULL,
            updated_at datetime NOT NULL,
            PRIMARY KEY  (id),
            KEY status (status),
            KEY mobile (mobile),
            KEY admission_class (admission_class),
            KEY mail_status (mail_status)
        ) {$charset};";

        dbDelta($sql);
        update_option('jps_agent_db_version', JPS_AGENT_VERSION);
    }

    public static function create($input)
    {
        global $wpdb;

        $parent = JPS_Agent_Security::clean_text(isset($input['parent_name']) ? $input['parent_name'] : '', 120);
        $student = JPS_Agent_Security::clean_text(isset($input['student_name']) ? $input['student_name'] : '', 120);
        $mobile = JPS_Agent_Security::clean_phone(isset($input['mobile']) ? $input['mobile'] : '');
        $class = JPS_Agent_Security::clean_text(isset($input['admission_class']) ? $input['admission_class'] : '', 40);
        $language = isset($input['preferred_language']) && $input['preferred_language'] === 'hi' ? 'hi' : 'en';
        $message = JPS_Agent_Security::clean_text(isset($input['message']) ? $input['message'] : '', 1000);
        $consent = !empty($input['consent']);
        $honeypot = isset($input['website']) ? trim((string) $input['website']) : '';

        if ($honeypot !== '') {
            return new WP_Error('spam', 'Unable to save enquiry.', array('status' => 400));
        }
        if ($parent === '' || $student === '' || $class === '') {
            return new WP_Error('invalid', 'Parent name, student name and admission class are required.', array('status' => 400));
        }
        if (!JPS_Agent_Security::is_valid_mobile($mobile)) {
            return new WP_Error('invalid_mobile', 'Enter a valid 10-digit Indian mobile number.', array('status' => 400));
        }
        if (!$consent) {
            return new WP_Error('consent', 'Consent is required to store this enquiry.', array('status' => 400));
        }

        $now = current_time('mysql');
        $inserted = $wpdb->insert(
            self::table_name(),
            array(
                'parent_name' => $parent,
                'student_name' => $student,
                'mobile' => $mobile,
                'admission_class' => $class,
                'preferred_language' => $language,
                'message' => $message,
                'consent' => 1,
                'status' => 'new',
                'mail_status' => 'pending',
                'mail_error' => '',
                'created_at' => $now,
                'updated_at' => $now,
            ),
            array('%s', '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%s', '%s', '%s', '%s')
        );

        if (!$inserted) {
            return new WP_Error('db', 'Could not save the enquiry.', array('status' => 500));
        }

        return array(
            'id' => (int) $wpdb->insert_id,
            'status' => 'new',
            'parent_name' => $parent,
            'student_name' => $student,
            'mobile' => $mobile,
            'admission_class' => $class,
            'preferred_language' => $language,
            'message' => $message,
            'created_at' => $now,
        );
    }

    public static function update_mail_status($id, $status, $error = '')
    {
        global $wpdb;
        $allowed = array('pending', 'sent', 'failed', 'disabled');
        if (!in_array($status, $allowed, true)) {
            return false;
        }
        return false !== $wpdb->update(
            self::table_name(),
            array(
                'mail_status' => $status,
                'mail_error' => JPS_Agent_Security::clean_text($error, 255),
                'updated_at' => current_time('mysql'),
            ),
            array('id' => (int) $id),
            array('%s', '%s', '%s'),
            array('%d')
        );
    }

    public static function query($args)
    {
        global $wpdb;
        $table = self::table_name();
        $where = array('1=1');
        $params = array();

        if (!empty($args['status'])) {
            $where[] = 'status = %s';
            $params[] = sanitize_text_field($args['status']);
        }
        if (!empty($args['admission_class'])) {
            $where[] = 'admission_class = %s';
            $params[] = sanitize_text_field($args['admission_class']);
        }
        if (!empty($args['search'])) {
            $like = '%' . $wpdb->esc_like(sanitize_text_field($args['search'])) . '%';
            $where[] = '(parent_name LIKE %s OR student_name LIKE %s OR mobile LIKE %s OR message LIKE %s)';
            array_push($params, $like, $like, $like, $like);
        }

        $sql = "SELECT * FROM {$table} WHERE " . implode(' AND ', $where) . ' ORDER BY created_at DESC LIMIT 200';
        if ($params) {
            $sql = $wpdb->prepare($sql, $params);
        }
        return $wpdb->get_results($sql, ARRAY_A);
    }

    public static function update_status($id, $status)
    {
        global $wpdb;
        $allowed = array('new', 'contacted', 'closed');
        if (!in_array($status, $allowed, true)) {
            return false;
        }
        return false !== $wpdb->update(
            self::table_name(),
            array(
                'status' => $status,
                'updated_at' => current_time('mysql'),
            ),
            array('id' => (int) $id),
            array('%s', '%s'),
            array('%d')
        );
    }
}
