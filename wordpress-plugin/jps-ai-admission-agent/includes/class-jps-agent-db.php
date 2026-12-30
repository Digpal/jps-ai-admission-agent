<?php
if (!defined('ABSPATH')) {
    exit;
}

class JPS_Agent_DB
{
    public static function table($name)
    {
        global $wpdb;
        return $wpdb->prefix . 'jps_agent_' . $name;
    }

    public static function activate()
    {
        self::create_tables();
        JPS_Agent_Enquiries::activate();
        JPS_Agent_Ingest::seed_verified_knowledge();
        update_option('jps_agent_db_version', JPS_AGENT_VERSION);
    }

    public static function create_tables()
    {
        global $wpdb;
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        $charset = $wpdb->get_charset_collate();

        $documents = self::table('documents');
        $chunks = self::table('chunks');
        $embeddings = self::table('embeddings');
        $conversations = self::table('conversations');
        $messages = self::table('messages');

        dbDelta("CREATE TABLE {$documents} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            title varchar(190) NOT NULL,
            source_name varchar(190) NOT NULL,
            source_url varchar(255) NULL,
            file_type varchar(10) NOT NULL,
            language varchar(5) NOT NULL DEFAULT 'en',
            status varchar(20) NOT NULL DEFAULT 'pending',
            chunk_count int(11) NOT NULL DEFAULT 0,
            error_message text NULL,
            created_at datetime NOT NULL,
            updated_at datetime NOT NULL,
            PRIMARY KEY  (id),
            KEY status (status),
            KEY language (language)
        ) {$charset};");

        dbDelta("CREATE TABLE {$chunks} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            document_id bigint(20) unsigned NOT NULL,
            chunk_index int(11) NOT NULL,
            content longtext NOT NULL,
            language varchar(5) NOT NULL DEFAULT 'en',
            section_name varchar(190) NULL,
            token_estimate int(11) NOT NULL DEFAULT 0,
            created_at datetime NOT NULL,
            PRIMARY KEY  (id),
            KEY document_id (document_id),
            KEY language (language),
            FULLTEXT KEY content_ft (content)
        ) {$charset};");

        dbDelta("CREATE TABLE {$embeddings} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            chunk_id bigint(20) unsigned NOT NULL,
            provider varchar(40) NOT NULL,
            dims int(11) NOT NULL,
            vector_json longtext NOT NULL,
            created_at datetime NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY chunk_provider (chunk_id, provider),
            KEY provider (provider)
        ) {$charset};");

        dbDelta("CREATE TABLE {$conversations} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            session_id varchar(64) NOT NULL,
            language varchar(5) NOT NULL DEFAULT 'en',
            created_at datetime NOT NULL,
            updated_at datetime NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY session_id (session_id),
            KEY updated_at (updated_at)
        ) {$charset};");

        dbDelta("CREATE TABLE {$messages} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            conversation_id bigint(20) unsigned NOT NULL,
            role varchar(20) NOT NULL,
            content text NOT NULL,
            sources text NULL,
            created_at datetime NOT NULL,
            PRIMARY KEY  (id),
            KEY conversation_id (conversation_id)
        ) {$charset};");
    }

    public static function drop_tables()
    {
        global $wpdb;
        $tables = array(
            self::table('messages'),
            self::table('conversations'),
            self::table('embeddings'),
            self::table('chunks'),
            self::table('documents'),
            $wpdb->prefix . 'jps_admission_enquiries',
        );
        foreach ($tables as $table) {
            $wpdb->query("DROP TABLE IF EXISTS {$table}");
        }
    }
}
