<?php
if (!defined('ABSPATH')) {
    exit;
}
?>
<div class="wrap jps-agent-admin">
    <h1>Admission Enquiries</h1>
    <p>These records stay in a separate plugin table. They are not stored by <code>np-lead-chatbot</code>.</p>

    <?php if (!empty($_GET['updated'])) : ?>
        <div class="notice notice-success"><p>Enquiry status updated.</p></div>
    <?php endif; ?>

    <form method="get" class="jps-agent-filters">
        <input type="hidden" name="page" value="jps-admission-enquiries">
        <input type="search" name="s" value="<?php echo esc_attr($search); ?>" placeholder="Search name, mobile or message">
        <select name="status">
            <option value="">All statuses</option>
            <?php foreach (array('new', 'contacted', 'closed') as $option) : ?>
                <option value="<?php echo esc_attr($option); ?>" <?php selected($status, $option); ?>><?php echo esc_html(ucfirst($option)); ?></option>
            <?php endforeach; ?>
        </select>
        <input type="text" name="admission_class" value="<?php echo esc_attr($class); ?>" placeholder="Class">
        <button class="button">Filter</button>
    </form>

    <table class="widefat striped">
        <thead>
            <tr>
                <th>ID</th>
                <th>Parent</th>
                <th>Student</th>
                <th>Mobile</th>
                <th>Class</th>
                <th>Language</th>
                <th>Message</th>
                <th>Status</th>
                <th>Email</th>
                <th>Received</th>
                <th>Update</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($rows)) : ?>
            <tr><td colspan="11">No enquiries found.</td></tr>
        <?php else : ?>
            <?php foreach ($rows as $row) : ?>
                <tr>
                    <td><?php echo esc_html($row['id']); ?></td>
                    <td><?php echo esc_html($row['parent_name']); ?></td>
                    <td><?php echo esc_html($row['student_name']); ?></td>
                    <td><?php echo esc_html($row['mobile']); ?></td>
                    <td><?php echo esc_html($row['admission_class']); ?></td>
                    <td><?php echo esc_html($row['preferred_language']); ?></td>
                    <td><?php echo esc_html($row['message']); ?></td>
                    <td><?php echo esc_html($row['status']); ?></td>
                    <td>
                        <?php echo esc_html(isset($row['mail_status']) ? $row['mail_status'] : 'pending'); ?>
                        <?php if (!empty($row['mail_error'])) : ?>
                            <br><span class="description"><?php echo esc_html($row['mail_error']); ?></span>
                        <?php endif; ?>
                    </td>
                    <td><?php echo esc_html($row['created_at']); ?></td>
                    <td>
                        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                            <?php wp_nonce_field('jps_agent_update_status'); ?>
                            <input type="hidden" name="action" value="jps_agent_update_status">
                            <input type="hidden" name="enquiry_id" value="<?php echo esc_attr($row['id']); ?>">
                            <select name="status">
                                <?php foreach (array('new', 'contacted', 'closed') as $option) : ?>
                                    <option value="<?php echo esc_attr($option); ?>" <?php selected($row['status'], $option); ?>><?php echo esc_html(ucfirst($option)); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button class="button button-small">Save</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
</div>
