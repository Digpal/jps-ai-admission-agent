<?php
/**
 * Plugin Name: JPS AI Admission Agent
 * Description: Independent bilingual admission chatbot and enquiry manager for Jaintpur Public School. Runs on WordPress shared hosting with PHP RAG and optional external LLM APIs. Does not use Ollama, FastAPI, or the np-lead-chatbot plugin.
 * Version: 0.2.8
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Author: Jaintpur Public School
 * Text Domain: jps-ai-admission-agent
 * License: GPL-2.0-or-later
 */

if (!defined('ABSPATH')) {
    exit;
}

define('JPS_AGENT_VERSION', '0.2.8');
define('JPS_AGENT_FILE', __FILE__);
define('JPS_AGENT_PATH', plugin_dir_path(__FILE__));
define('JPS_AGENT_URL', plugin_dir_url(__FILE__));

require_once JPS_AGENT_PATH . 'includes/class-jps-agent-security.php';
require_once JPS_AGENT_PATH . 'includes/class-jps-agent-knowledge.php';
require_once JPS_AGENT_PATH . 'includes/class-jps-agent-settings.php';
require_once JPS_AGENT_PATH . 'includes/class-jps-agent-chat.php';
require_once JPS_AGENT_PATH . 'includes/class-jps-agent-enquiries.php';
require_once JPS_AGENT_PATH . 'includes/class-jps-agent-mailer.php';
require_once JPS_AGENT_PATH . 'includes/class-jps-agent-extractor.php';
require_once JPS_AGENT_PATH . 'includes/class-jps-agent-chunker.php';
require_once JPS_AGENT_PATH . 'includes/class-jps-agent-embeddings.php';
require_once JPS_AGENT_PATH . 'includes/class-jps-agent-db.php';
require_once JPS_AGENT_PATH . 'includes/class-jps-agent-ingest.php';
require_once JPS_AGENT_PATH . 'includes/class-jps-agent-retriever.php';
require_once JPS_AGENT_PATH . 'includes/class-jps-agent-llm.php';
require_once JPS_AGENT_PATH . 'includes/class-jps-agent-tools.php';
require_once JPS_AGENT_PATH . 'includes/class-jps-agent-conversation.php';
require_once JPS_AGENT_PATH . 'includes/class-jps-agent-rag.php';
require_once JPS_AGENT_PATH . 'includes/class-jps-agent-rest.php';
require_once JPS_AGENT_PATH . 'includes/class-jps-agent-admin.php';
require_once JPS_AGENT_PATH . 'includes/class-jps-agent-plugin.php';

register_activation_hook(__FILE__, array('JPS_Agent_DB', 'activate'));
register_deactivation_hook(__FILE__, array('JPS_Agent_Plugin', 'deactivate'));

JPS_Agent_Plugin::instance()->boot();
