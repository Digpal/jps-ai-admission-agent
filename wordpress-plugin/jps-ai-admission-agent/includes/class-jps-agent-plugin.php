<?php
if (!defined('ABSPATH')) {
    exit;
}

class JPS_Agent_Plugin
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

    public function boot()
    {
        add_action('wp_enqueue_scripts', array($this, 'enqueue_public_assets'));
        add_action('wp_footer', array($this, 'render_widget_root'));
        add_shortcode('jps_admission_chat', array($this, 'shortcode'));

        JPS_Agent_REST::instance()->register();
        $this->maybe_upgrade_schema();
        add_action('admin_init', array($this, 'maybe_upgrade_schema'));
        if (is_admin()) {
            JPS_Agent_Admin::instance()->register();
        }
    }

    public static function deactivate()
    {
        // Keep enquiry records on deactivation. Uninstall removes the tables.
    }

    public function maybe_upgrade_schema()
    {
        if (get_option('jps_agent_db_version') !== JPS_AGENT_VERSION) {
            JPS_Agent_DB::activate();
        }
    }

    public function enqueue_public_assets()
    {
        if (is_admin()) {
            return;
        }

        wp_enqueue_style(
            'jps-agent-widget',
            JPS_AGENT_URL . 'public/css/chat-widget.css',
            array(),
            JPS_AGENT_VERSION
        );

        wp_enqueue_script(
            'jps-agent-widget',
            JPS_AGENT_URL . 'public/js/chat-widget.js',
            array(),
            JPS_AGENT_VERSION,
            true
        );

        wp_localize_script(
            'jps-agent-widget',
            'jpsAgentConfig',
            array(
                'restUrl' => esc_url_raw(rest_url('jps-admission/v1')),
                'nonce' => wp_create_nonce('wp_rest'),
                'defaultLanguage' => 'en',
            )
        );
    }

    public function render_widget_root()
    {
        echo '<div id="jps-admission-chat-root" data-jps-chat="1"></div>';
    }

    public function shortcode()
    {
        return '<div class="jps-admission-chat-inline" data-jps-chat="1"></div>';
    }
}
