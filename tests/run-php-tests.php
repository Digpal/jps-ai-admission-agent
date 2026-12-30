<?php
/**
 * Standalone PHP tests that do not need WordPress or paid APIs.
 */

define('ABSPATH', __DIR__);

$plugin = dirname(__DIR__) . '/wordpress-plugin/jps-ai-admission-agent';
require_once $plugin . '/includes/class-jps-agent-chunker.php';
require_once $plugin . '/includes/class-jps-agent-embeddings.php';
require_once $plugin . '/includes/class-jps-agent-extractor.php';

function wp_check_invalid_utf8($text)
{
    return $text;
}

function wp_strip_all_tags($text)
{
    return strip_tags($text);
}

$failures = 0;

function jps_assert($condition, $message)
{
    global $failures;
    if ($condition) {
        echo "PASS: {$message}\n";
        return;
    }
    $failures++;
    echo "FAIL: {$message}\n";
}

$chunks = JPS_Agent_Chunker::chunk("Admission process paragraph one.\n\nRequired documents paragraph two.", 40, 10);
jps_assert(count($chunks) >= 2, 'Chunker splits long text into more than one chunk');
jps_assert(JPS_Agent_Chunker::estimate_tokens('abcd') === 1, 'Token estimate uses a simple character heuristic');

$vector_a = JPS_Agent_Embeddings::local_hash('required admission documents birth certificate');
$vector_b = JPS_Agent_Embeddings::local_hash('required admission documents birth certificate');
$vector_c = JPS_Agent_Embeddings::local_hash('school playground sports cricket');
jps_assert(count($vector_a) === 256, 'Local hash embeddings use 256 dimensions');
jps_assert(JPS_Agent_Embeddings::cosine($vector_a, $vector_b) > 0.99, 'Identical texts have cosine similarity near 1');
jps_assert(JPS_Agent_Embeddings::cosine($vector_a, $vector_c) < JPS_Agent_Embeddings::cosine($vector_a, $vector_b), 'Unrelated texts score lower than identical texts');

$js = file_get_contents($plugin . '/public/js/chat-widget.js');
jps_assert(strpos($js, 'anthropic') === false && strpos($js, 'api_key') === false, 'Chat widget JavaScript does not contain API keys');

$knowledge = json_decode(file_get_contents($plugin . '/data/knowledge.json'), true);
jps_assert(is_array($knowledge) && isset($knowledge['welcome']['hi']), 'Verified knowledge JSON is readable');
jps_assert(strpos($knowledge['missing']['fees']['answer_en'], 'will not guess fees') !== false, 'Fee answers refuse to invent amounts');

$tmp = tempnam(sys_get_temp_dir(), 'jps');
file_put_contents($tmp, "Birth certificate is required.\n\nBring Aadhaar copies.");
$extracted = JPS_Agent_Extractor::extract($tmp, 'txt');
unlink($tmp);
jps_assert(is_string($extracted) && strpos($extracted, 'Birth certificate') !== false, 'TXT extractor returns cleaned document text');

if ($failures > 0) {
    echo "{$failures} test(s) failed\n";
    exit(1);
}

echo "All standalone PHP tests passed\n";
