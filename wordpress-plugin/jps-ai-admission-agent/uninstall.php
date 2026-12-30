<?php
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

require_once plugin_dir_path(__FILE__) . 'includes/class-jps-agent-db.php';
JPS_Agent_DB::drop_tables();
delete_option('jps_agent_settings');
delete_option('jps_agent_db_version');
