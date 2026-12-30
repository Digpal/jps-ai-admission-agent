<?php
if (!defined('ABSPATH')) {
    exit;
}
?>
<div class="wrap jps-agent-admin">
    <h1>Knowledge Documents</h1>
    <p>Upload approved PDF, DOCX or TXT files. The plugin extracts text, splits it into chunks, and stores the chunks in MySQL. Large files are processed in small batches.</p>
    <p>Current upload limit: <strong><?php echo esc_html(size_format(JPS_Agent_Ingest::max_upload_bytes())); ?></strong>. This is the smaller of the plugin limit and the PHP <code>upload_max_filesize</code> / <code>post_max_size</code> values.</p>

    <?php if (!empty($_GET['uploaded'])) : ?><div class="notice notice-success"><p>Document uploaded and ingestion started.</p></div><?php endif; ?>
    <?php if (!empty($_GET['processed'])) : ?><div class="notice notice-success"><p>Next ingestion batch processed.</p></div><?php endif; ?>
    <?php if (!empty($_GET['seeded'])) : ?><div class="notice notice-success"><p>Verified knowledge seed is ready.</p></div><?php endif; ?>
    <?php if (!empty($_GET['error'])) : ?><div class="notice notice-error"><p>The document could not be processed. Use a text-based PDF, DOCX or TXT under <?php echo esc_html(size_format(JPS_Agent_Ingest::max_upload_bytes())); ?>.</p></div><?php endif; ?>

    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
        <?php wp_nonce_field('jps_agent_seed_knowledge'); ?>
        <input type="hidden" name="action" value="jps_agent_seed_knowledge">
        <?php submit_button('Seed verified school knowledge', 'secondary'); ?>
    </form>

    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" enctype="multipart/form-data">
        <?php wp_nonce_field('jps_agent_upload_document'); ?>
        <input type="hidden" name="action" value="jps_agent_upload_document">
        <table class="form-table">
            <tr>
                <th>Title</th>
                <td><input type="text" class="regular-text" name="title" placeholder="Admission FAQ 2027"></td>
            </tr>
            <tr>
                <th>Language</th>
                <td>
                    <select name="language">
                        <option value="en">English</option>
                        <option value="hi">Hindi</option>
                    </select>
                </td>
            </tr>
            <tr>
                <th>File</th>
                <td><input type="file" name="document" accept=".pdf,.docx,.txt" required></td>
            </tr>
        </table>
        <?php submit_button('Upload and ingest'); ?>
    </form>

    <table class="widefat striped">
        <thead>
            <tr>
                <th>ID</th>
                <th>Title</th>
                <th>File</th>
                <th>Source</th>
                <th>Language</th>
                <th>Status</th>
                <th>Chunks</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($documents)) : ?>
            <tr><td colspan="8">No documents yet. Seed the verified knowledge or upload a file.</td></tr>
        <?php else : ?>
            <?php foreach ($documents as $document) : ?>
                <tr>
                    <td><?php echo esc_html($document['id']); ?></td>
                    <td><?php echo esc_html($document['title']); ?></td>
                    <td><?php echo esc_html($document['source_name']); ?></td>
                    <td>
                        <?php if (!empty($document['source_url']) && preg_match('#^https?://#i', $document['source_url'])) : ?>
                            <a href="<?php echo esc_url($document['source_url']); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html($document['source_url']); ?></a>
                        <?php else : ?>
                            <?php echo esc_html(!empty($document['source_url']) ? $document['source_url'] : 'No source reference'); ?>
                        <?php endif; ?>
                    </td>
                    <td><?php echo esc_html($document['language']); ?></td>
                    <td><?php echo esc_html($document['status']); ?></td>
                    <td><?php echo esc_html($document['chunk_count']); ?></td>
                    <td>
                        <?php if ($document['status'] !== 'ready') : ?>
                            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                                <?php wp_nonce_field('jps_agent_process_document'); ?>
                                <input type="hidden" name="action" value="jps_agent_process_document">
                                <input type="hidden" name="document_id" value="<?php echo esc_attr($document['id']); ?>">
                                <button class="button button-small">Process next batch</button>
                            </form>
                        <?php else : ?>
                            Ready
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
</div>
