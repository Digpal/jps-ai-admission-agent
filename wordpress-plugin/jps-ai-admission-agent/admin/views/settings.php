<?php
if (!defined('ABSPATH')) {
    exit;
}
$notes = JPS_Agent_Knowledge::get('contact.notes_for_admin', array());
?>
<div class="wrap jps-agent-admin">
    <h1>Assistant Settings</h1>
    <?php if (!empty($_GET['updated'])) : ?>
        <div class="notice notice-success"><p>Settings saved. API keys stay on the server and are never sent to the chat widget.</p></div>
    <?php endif; ?>
    <?php if (!empty($_GET['mail_ok'])) : ?>
        <div class="notice notice-success"><p>Test email sent to the notification addresses below.</p></div>
    <?php endif; ?>
    <?php if (!empty($_GET['mail_error'])) : ?>
        <div class="notice notice-error"><p>The test email could not be sent. Check the notification addresses and the hosting mail setup.</p></div>
    <?php endif; ?>

    <p>This plugin runs on WordPress shared hosting. The default provider is <strong>mock</strong>, so development does not make paid API calls.</p>

    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
        <?php wp_nonce_field('jps_agent_save_settings'); ?>
        <input type="hidden" name="action" value="jps_agent_save_settings">
        <table class="form-table">
            <tr>
                <th>LLM provider</th>
                <td>
                    <select name="llm_provider">
                        <?php foreach (array('mock' => 'Mock / offline grounded answers', 'claude' => 'Anthropic Claude', 'gemini' => 'Google Gemini') as $value => $label) : ?>
                            <option value="<?php echo esc_attr($value); ?>" <?php selected($settings['llm_provider'], $value); ?>><?php echo esc_html($label); ?></option>
                        <?php endforeach; ?>
                    </select>
                </td>
            </tr>
            <tr>
                <th>Model name</th>
                <td><input type="text" class="regular-text" name="llm_model" value="<?php echo esc_attr($settings['llm_model']); ?>" placeholder="Leave blank for the provider default"></td>
            </tr>
            <tr>
                <th>Claude API key</th>
                <td>
                    <input type="password" class="regular-text" name="anthropic_api_key" value="" placeholder="<?php echo esc_attr(JPS_Agent_Settings::masked('anthropic_api_key') ?: 'Not configured'); ?>">
                    <p class="description">Leave blank to keep the current key. The key is never shown in full.</p>
                </td>
            </tr>
            <tr>
                <th>Gemini API key</th>
                <td>
                    <input type="password" class="regular-text" name="gemini_api_key" value="" placeholder="<?php echo esc_attr(JPS_Agent_Settings::masked('gemini_api_key') ?: 'Not configured'); ?>">
                </td>
            </tr>
            <tr>
                <th>Embedding provider</th>
                <td>
                    <select name="embedding_provider">
                        <?php foreach (array('local_hash' => 'Local hash vectors (no paid API)', 'none' => 'Keyword search only', 'gemini' => 'Gemini embeddings', 'openai' => 'OpenAI embeddings') as $value => $label) : ?>
                            <option value="<?php echo esc_attr($value); ?>" <?php selected($settings['embedding_provider'], $value); ?>><?php echo esc_html($label); ?></option>
                        <?php endforeach; ?>
                    </select>
                </td>
            </tr>
            <tr>
                <th>OpenAI API key</th>
                <td>
                    <input type="password" class="regular-text" name="openai_api_key" value="" placeholder="<?php echo esc_attr(JPS_Agent_Settings::masked('openai_api_key') ?: 'Not configured'); ?>">
                    <p class="description">Used only if embedding provider is OpenAI.</p>
                </td>
            </tr>
            <tr>
                <th>Retrieved chunks</th>
                <td><input type="number" min="1" max="8" name="retrieval_top_k" value="<?php echo esc_attr($settings['retrieval_top_k']); ?>"></td>
            </tr>
            <tr>
                <th>Minimum hash-vector score</th>
                <td>
                    <input type="number" min="0.05" max="0.80" step="0.01" name="retrieval_min_score" value="<?php echo esc_attr($settings['retrieval_min_score']); ?>">
                    <p class="description">Weak hash-vector matches below this score are ignored and are not used as reliable answers.</p>
                </td>
            </tr>
            <tr>
                <th>Conversation history</th>
                <td>
                    <label><input type="checkbox" name="store_conversations" value="1" <?php checked($settings['store_conversations'], 1); ?>> Store short anonymous conversation history</label>
                </td>
            </tr>
            <tr>
                <th>Enquiry email alerts</th>
                <td>
                    <label><input type="checkbox" name="enquiry_email_enabled" value="1" <?php checked(!empty($settings['enquiry_email_enabled'])); ?>> Email the school when a parent submits an admission enquiry</label>
                </td>
            </tr>
            <tr>
                <th>Notification email IDs</th>
                <td>
                    <textarea class="large-text" rows="3" name="enquiry_notify_emails" placeholder="jaintpurpublicschool@gmail.com"><?php echo esc_textarea($settings['enquiry_notify_emails']); ?></textarea>
                    <p class="description">Add one or more email IDs, separated by commas or new lines. These addresses receive each new admission enquiry.</p>
                </td>
            </tr>
            <tr>
                <th>From name</th>
                <td><input type="text" class="regular-text" name="enquiry_from_name" value="<?php echo esc_attr($settings['enquiry_from_name']); ?>"></td>
            </tr>
            <tr>
                <th>From email</th>
                <td>
                    <input type="email" class="regular-text" name="enquiry_from_email" value="<?php echo esc_attr($settings['enquiry_from_email']); ?>" placeholder="admissions@jaintpurpublicschool.com">
                    <p class="description">Use a mailbox on this domain, such as admissions@jaintpurpublicschool.com. Gmail and other free mailboxes cannot be used as the From address.</p>
                </td>
            </tr>
            <tr>
                <th>Authenticated SMTP</th>
                <td>
                    <label><input type="checkbox" name="enquiry_smtp_enabled" value="1" <?php checked(!empty($settings['enquiry_smtp_enabled'])); ?>> Send enquiry emails through the hosting mailbox login</label>
                    <p class="description">This keeps the From address aligned with the school domain and reduces spam-folder delivery.</p>
                </td>
            </tr>
            <tr>
                <th>SMTP host</th>
                <td><input type="text" class="regular-text" name="enquiry_smtp_host" value="<?php echo esc_attr($settings['enquiry_smtp_host']); ?>" placeholder="localhost"></td>
            </tr>
            <tr>
                <th>SMTP port</th>
                <td><input type="number" min="1" max="65535" name="enquiry_smtp_port" value="<?php echo esc_attr($settings['enquiry_smtp_port']); ?>"></td>
            </tr>
            <tr>
                <th>SMTP encryption</th>
                <td>
                    <select name="enquiry_smtp_secure">
                        <?php foreach (array('ssl' => 'SSL', 'tls' => 'TLS', 'none' => 'None') as $value => $label) : ?>
                            <option value="<?php echo esc_attr($value); ?>" <?php selected($settings['enquiry_smtp_secure'], $value); ?>><?php echo esc_html($label); ?></option>
                        <?php endforeach; ?>
                    </select>
                </td>
            </tr>
            <tr>
                <th>SMTP username</th>
                <td><input type="text" class="regular-text" name="enquiry_smtp_user" value="<?php echo esc_attr($settings['enquiry_smtp_user']); ?>" placeholder="admissions@jaintpurpublicschool.com"></td>
            </tr>
            <tr>
                <th>SMTP password</th>
                <td>
                    <input type="password" class="regular-text" name="enquiry_smtp_pass" value="" placeholder="<?php echo esc_attr(JPS_Agent_Settings::masked('enquiry_smtp_pass') ?: 'Not configured'); ?>">
                    <p class="description">Leave blank to keep the current password. The password is never shown in full.</p>
                </td>
            </tr>
        </table>
        <?php submit_button('Save settings'); ?>
    </form>

    <h2>Send a test email</h2>
    <p>Save the notification email IDs first, then send a test message to confirm delivery.</p>
    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
        <?php wp_nonce_field('jps_agent_test_email'); ?>
        <input type="hidden" name="action" value="jps_agent_test_email">
        <?php submit_button('Send test email', 'secondary'); ?>
    </form>

    <h2>Items that need administrator approval</h2>
    <ul>
        <li>Current fee amounts are not confirmed in the assistant knowledge.</li>
        <li>Current admission start and end dates are not confirmed.</li>
        <li>Age criteria on the website are published for 2025-2026 and may be outdated.</li>
        <li>RTE reservation is described differently on two public pages: Class 1 vs Nursery.</li>
        <?php foreach ((array) $notes as $note) : ?>
            <li><?php echo esc_html($note); ?></li>
        <?php endforeach; ?>
    </ul>
    <p>Do not switch to Claude or Gemini until paid API use is explicitly approved.</p>
</div>
