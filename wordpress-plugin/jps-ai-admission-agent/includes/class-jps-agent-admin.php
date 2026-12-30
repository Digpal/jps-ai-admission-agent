<?php
if (!defined('ABSPATH')) {
    exit;
}

class JPS_Agent_Admin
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
        add_action('admin_menu', array($this, 'menu'));
        add_action('admin_enqueue_scripts', array($this, 'assets'));
        add_action('admin_post_jps_agent_update_status', array($this, 'update_status'));
        add_action('admin_post_jps_agent_save_settings', array($this, 'save_settings'));
        add_action('admin_post_jps_agent_test_email', array($this, 'test_email'));
        add_action('admin_post_jps_agent_upload_document', array($this, 'upload_document'));
        add_action('admin_post_jps_agent_process_document', array($this, 'process_document'));
        add_action('admin_post_jps_agent_seed_knowledge', array($this, 'seed_knowledge'));
    }

    public function menu()
    {
        add_menu_page(
            'Admission Enquiries',
            'Admission Enquiries',
            'manage_options',
            'jps-admission-enquiries',
            array($this, 'render_enquiries'),
            'dashicons-welcome-learn-more',
            26
        );

        add_submenu_page(
            'jps-admission-enquiries',
            'Knowledge Documents',
            'Knowledge Documents',
            'manage_options',
            'jps-admission-documents',
            array($this, 'render_documents')
        );

        add_submenu_page(
            'jps-admission-enquiries',
            'Assistant Settings',
            'Assistant Settings',
            'manage_options',
            'jps-admission-settings',
            array($this, 'render_settings')
        );
    }

    public function assets($hook)
    {
        if (strpos((string) $hook, 'jps-admission') === false) {
            return;
        }
        wp_enqueue_style('jps-agent-admin', JPS_AGENT_URL . 'admin/css/admin.css', array(), JPS_AGENT_VERSION);
    }

    public function render_enquiries()
    {
        if (!current_user_can('manage_options')) {
            wp_die('You do not have permission to view enquiries.');
        }

        $search = isset($_GET['s']) ? sanitize_text_field(wp_unslash($_GET['s'])) : '';
        $status = isset($_GET['status']) ? sanitize_text_field(wp_unslash($_GET['status'])) : '';
        $class = isset($_GET['admission_class']) ? sanitize_text_field(wp_unslash($_GET['admission_class'])) : '';
        $rows = JPS_Agent_Enquiries::query(
            array(
                'search' => $search,
                'status' => $status,
                'admission_class' => $class,
            )
        );

        include JPS_AGENT_PATH . 'admin/views/enquiries.php';
    }

    public function render_documents()
    {
        if (!current_user_can('manage_options')) {
            wp_die('You do not have permission to manage documents.');
        }
        $documents = JPS_Agent_Ingest::list_documents();
        include JPS_AGENT_PATH . 'admin/views/documents.php';
    }

    public function render_settings()
    {
        if (!current_user_can('manage_options')) {
            wp_die('You do not have permission to view settings.');
        }
        $settings = JPS_Agent_Settings::all();
        include JPS_AGENT_PATH . 'admin/views/settings.php';
    }

    public function update_status()
    {
        if (!current_user_can('manage_options')) {
            wp_die('You do not have permission to update enquiries.');
        }
        check_admin_referer('jps_agent_update_status');

        $id = isset($_POST['enquiry_id']) ? (int) $_POST['enquiry_id'] : 0;
        $status = isset($_POST['status']) ? sanitize_text_field(wp_unslash($_POST['status'])) : '';
        JPS_Agent_Enquiries::update_status($id, $status);

        wp_safe_redirect(admin_url('admin.php?page=jps-admission-enquiries&updated=1'));
        exit;
    }

    public function save_settings()
    {
        if (!current_user_can('manage_options')) {
            wp_die('You do not have permission to save settings.');
        }
        check_admin_referer('jps_agent_save_settings');
        JPS_Agent_Settings::update(wp_unslash($_POST));
        wp_safe_redirect(admin_url('admin.php?page=jps-admission-settings&updated=1'));
        exit;
    }

    public function test_email()
    {
        if (!current_user_can('manage_options')) {
            wp_die('You do not have permission to send a test email.');
        }
        check_admin_referer('jps_agent_test_email');
        $result = JPS_Agent_Mailer::send_test();
        $flag = !empty($result['sent']) ? 'mail_ok' : 'mail_error';
        wp_safe_redirect(admin_url('admin.php?page=jps-admission-settings&' . $flag . '=1'));
        exit;
    }

    public function upload_document()
    {
        if (!current_user_can('manage_options')) {
            wp_die('You do not have permission to upload documents.');
        }
        check_admin_referer('jps_agent_upload_document');

        $title = isset($_POST['title']) ? sanitize_text_field(wp_unslash($_POST['title'])) : '';
        $language = isset($_POST['language']) ? sanitize_text_field(wp_unslash($_POST['language'])) : 'en';
        $file = isset($_FILES['document']) ? $_FILES['document'] : array();
        $result = JPS_Agent_Ingest::handle_upload($file, $title, $language);
        $flag = is_wp_error($result) ? 'error' : 'uploaded';
        wp_safe_redirect(admin_url('admin.php?page=jps-admission-documents&' . $flag . '=1'));
        exit;
    }

    public function process_document()
    {
        if (!current_user_can('manage_options')) {
            wp_die('You do not have permission to process documents.');
        }
        check_admin_referer('jps_agent_process_document');
        $id = isset($_POST['document_id']) ? (int) $_POST['document_id'] : 0;
        JPS_Agent_Ingest::process_batch($id, 12);
        wp_safe_redirect(admin_url('admin.php?page=jps-admission-documents&processed=1'));
        exit;
    }

    public function seed_knowledge()
    {
        if (!current_user_can('manage_options')) {
            wp_die('You do not have permission to seed knowledge.');
        }
        check_admin_referer('jps_agent_seed_knowledge');
        JPS_Agent_Ingest::seed_verified_knowledge();
        wp_safe_redirect(admin_url('admin.php?page=jps-admission-documents&seeded=1'));
        exit;
    }
}
