<?php
if (!defined('ABSPATH')) {
    exit;
}

class JPS_Agent_Ingest
{
    public static function seed_verified_knowledge()
    {
        $existing = self::find_document_by_source('verified-knowledge-seed');
        if ($existing) {
            return (int) $existing['id'];
        }

        $knowledge = JPS_Agent_Knowledge::all();
        $english = self::knowledge_to_text($knowledge, 'en');
        $hindi = self::knowledge_to_text($knowledge, 'hi');
        $text = "English verified knowledge\n\n" . $english . "\n\nHindi verified knowledge\n\n" . $hindi;

        return self::store_text_document(
            'Verified school knowledge seed',
            'verified-knowledge-seed',
            'txt',
            'en',
            $text,
            'https://jaintpurpublicschool.com'
        );
    }

    public static function handle_upload($file, $title, $language)
    {
        if (empty($file['tmp_name']) || !empty($file['error'])) {
            return new WP_Error('upload', 'Please choose a PDF, DOCX or TXT file.');
        }
        if (!is_uploaded_file($file['tmp_name']) && empty($file['local_test_file'])) {
            return new WP_Error('upload', 'The uploaded file could not be verified.');
        }

        $name = isset($file['name']) ? sanitize_file_name($file['name']) : '';
        $type = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        if (!in_array($type, array('pdf', 'docx', 'txt'), true)) {
            return new WP_Error('type', 'Only PDF, DOCX and TXT files are allowed.');
        }
        if (!self::is_allowed_upload_type($file['tmp_name'], $name, $type)) {
            return new WP_Error('type', 'The uploaded file type could not be verified.');
        }

        $max_bytes = self::max_upload_bytes();
        if (!empty($file['size']) && (int) $file['size'] > $max_bytes) {
            return new WP_Error('size', 'Please upload a file smaller than ' . size_format($max_bytes) . '.');
        }

        $extracted = JPS_Agent_Extractor::extract($file['tmp_name'], $type);
        if (is_wp_error($extracted)) {
            return $extracted;
        }

        $language = $language === 'hi' ? 'hi' : 'en';
        $title = $title !== '' ? $title : $name;
        $source_url = self::store_uploaded_source($file, $name);
        return self::store_text_document($title, $name, $type, $language, $extracted, $source_url);
    }

    public static function max_upload_bytes()
    {
        $plugin_limit = 2 * 1024 * 1024;
        $php_upload = wp_convert_hr_to_bytes((string) ini_get('upload_max_filesize'));
        $php_post = wp_convert_hr_to_bytes((string) ini_get('post_max_size'));
        $limits = array($plugin_limit);
        if ($php_upload > 0) {
            $limits[] = $php_upload;
        }
        if ($php_post > 0) {
            $limits[] = $php_post;
        }
        return (int) min($limits);
    }

    public static function store_text_document($title, $source_name, $type, $language, $text, $source_url = '')
    {
        global $wpdb;
        $now = current_time('mysql');
        $wpdb->insert(
            JPS_Agent_DB::table('documents'),
            array(
                'title' => sanitize_text_field($title),
                'source_name' => sanitize_text_field($source_name),
                'source_url' => self::sanitize_source_url($source_url),
                'file_type' => sanitize_text_field($type),
                'language' => $language === 'hi' ? 'hi' : 'en',
                'status' => 'processing',
                'chunk_count' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ),
            array('%s', '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%s')
        );
        $document_id = (int) $wpdb->insert_id;
        set_transient('jps_agent_doc_text_' . $document_id, $text, HOUR_IN_SECONDS);
        self::process_until_ready($document_id);
        return $document_id;
    }

    public static function process_until_ready($document_id, $batch_size = 12, $max_batches = 50)
    {
        $result = null;
        for ($i = 0; $i < $max_batches; $i++) {
            $result = self::process_batch($document_id, $batch_size);
            if (is_wp_error($result) || (isset($result['status']) && $result['status'] === 'ready')) {
                return $result;
            }
        }
        return $result;
    }

    public static function sanitize_source_url($source_url)
    {
        $source_url = trim((string) $source_url);
        if ($source_url === '') {
            return '';
        }
        if (preg_match('#^https?://#i', $source_url)) {
            return esc_url_raw($source_url);
        }
        return sanitize_text_field($source_url);
    }

    private static function is_allowed_upload_type($path, $name, $type)
    {
        $checked = wp_check_filetype_and_ext($path, $name);
        if (!empty($checked['ext']) && !in_array($checked['ext'], array('pdf', 'docx', 'txt'), true)) {
            return false;
        }

        if (!function_exists('finfo_open')) {
            return true;
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if (!$finfo) {
            return true;
        }
        $mime = (string) finfo_file($finfo, $path);
        finfo_close($finfo);

        $allowed = array(
            'txt' => array('text/plain', 'text/plain; charset=utf-8', 'application/octet-stream'),
            'pdf' => array('application/pdf', 'application/octet-stream'),
            'docx' => array(
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'application/zip',
                'application/octet-stream',
            ),
        );
        return isset($allowed[$type]) && in_array($mime, $allowed[$type], true);
    }

    private static function store_uploaded_source($file, $name)
    {
        $uploads = wp_upload_dir();
        if (!empty($uploads['error'])) {
            return 'uploaded-document:' . $name;
        }

        $dir = trailingslashit($uploads['basedir']) . 'jps-agent-docs';
        if (!wp_mkdir_p($dir)) {
            return 'uploaded-document:' . $name;
        }

        $dest_name = wp_unique_filename($dir, $name);
        $dest = trailingslashit($dir) . $dest_name;
        $copied = false;
        if (!empty($file['local_test_file'])) {
            $copied = copy($file['tmp_name'], $dest);
        } else {
            $copied = move_uploaded_file($file['tmp_name'], $dest);
            if (!$copied) {
                $copied = copy($file['tmp_name'], $dest);
            }
        }

        if (!$copied) {
            return 'uploaded-document:' . $name;
        }

        return trailingslashit($uploads['baseurl']) . 'jps-agent-docs/' . rawurlencode($dest_name);
    }

    public static function process_batch($document_id, $limit = 12)
    {
        global $wpdb;
        $document_id = (int) $document_id;
        $document = self::get_document($document_id);
        if (!$document) {
            return new WP_Error('missing', 'Document not found.');
        }

        $text = get_transient('jps_agent_doc_text_' . $document_id);
        if (!is_string($text) || $text === '') {
            return new WP_Error('expired', 'The extracted text expired. Please upload the document again.');
        }

        $chunks = JPS_Agent_Chunker::chunk($text);
        $offset = (int) $document['chunk_count'];
        $slice = array_slice($chunks, $offset, $limit);
        $provider = JPS_Agent_Embeddings::provider();

        foreach ($slice as $index => $content) {
            $wpdb->insert(
                JPS_Agent_DB::table('chunks'),
                array(
                    'document_id' => $document_id,
                    'chunk_index' => $offset + $index,
                    'content' => $content,
                    'language' => $document['language'],
                    'section_name' => $document['title'],
                    'token_estimate' => JPS_Agent_Chunker::estimate_tokens($content),
                    'created_at' => current_time('mysql'),
                ),
                array('%d', '%d', '%s', '%s', '%s', '%d', '%s')
            );
            $chunk_id = (int) $wpdb->insert_id;
            if ($provider !== 'none') {
                $vector = JPS_Agent_Embeddings::embed($content);
                if (is_array($vector)) {
                    $wpdb->replace(
                        JPS_Agent_DB::table('embeddings'),
                        array(
                            'chunk_id' => $chunk_id,
                            'provider' => $provider,
                            'dims' => count($vector),
                            'vector_json' => wp_json_encode($vector),
                            'created_at' => current_time('mysql'),
                        ),
                        array('%d', '%s', '%d', '%s', '%s')
                    );
                }
            }
        }

        $done = $offset + count($slice);
        $status = $done >= count($chunks) ? 'ready' : 'processing';
        $wpdb->update(
            JPS_Agent_DB::table('documents'),
            array(
                'chunk_count' => $done,
                'status' => $status,
                'updated_at' => current_time('mysql'),
            ),
            array('id' => $document_id),
            array('%d', '%s', '%s'),
            array('%d')
        );

        if ($status === 'ready') {
            delete_transient('jps_agent_doc_text_' . $document_id);
        }

        return array(
            'document_id' => $document_id,
            'processed' => $done,
            'total' => count($chunks),
            'status' => $status,
        );
    }

    public static function list_documents()
    {
        global $wpdb;
        $table = JPS_Agent_DB::table('documents');
        return $wpdb->get_results("SELECT * FROM {$table} ORDER BY created_at DESC LIMIT 100", ARRAY_A);
    }

    public static function get_document($id)
    {
        global $wpdb;
        $table = JPS_Agent_DB::table('documents');
        return $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table} WHERE id = %d", (int) $id), ARRAY_A);
    }

    private static function find_document_by_source($source_name)
    {
        global $wpdb;
        $table = JPS_Agent_DB::table('documents');
        return $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table} WHERE source_name = %s LIMIT 1", $source_name), ARRAY_A);
    }

    private static function knowledge_to_text($knowledge, $language)
    {
        $lines = array();
        $lines[] = JPS_Agent_Knowledge::text('welcome', $language);
        $lines[] = JPS_Agent_Knowledge::text('admission_process.answer_' . $language, $language);
        $lines[] = JPS_Agent_Knowledge::text('classes.answer_' . $language, $language);
        $lines[] = JPS_Agent_Knowledge::text('documents.answer_' . $language, $language);
        $lines[] = JPS_Agent_Knowledge::text('facilities.answer_' . $language, $language);
        $lines[] = JPS_Agent_Knowledge::text('rte.answer_' . $language, $language);
        $lines[] = JPS_Agent_Knowledge::text('missing.fees.answer_' . $language, $language);
        $lines[] = JPS_Agent_Knowledge::text('missing.dates.answer_' . $language, $language);
        $lines[] = JPS_Agent_Knowledge::text('missing.age_criteria.answer_' . $language, $language);
        if ($language === 'hi') {
            $lines[] = 'संपर्क: ' . implode(', ', (array) JPS_Agent_Knowledge::get('contact.phones', array())) . ', ' . JPS_Agent_Knowledge::get('contact.email');
            $lines[] = (string) JPS_Agent_Knowledge::get('contact.address_hi');
        } else {
            $lines[] = 'Contact: ' . implode(', ', (array) JPS_Agent_Knowledge::get('contact.phones', array())) . ', ' . JPS_Agent_Knowledge::get('contact.email');
            $lines[] = (string) JPS_Agent_Knowledge::get('contact.address_en');
        }
        return implode("\n\n", array_filter($lines));
    }
}
