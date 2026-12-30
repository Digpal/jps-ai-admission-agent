<?php
/**
 * Offline tests that do not need WordPress, MySQL, or paid APIs.
 */

define('ABSPATH', __DIR__);

class WP_Error
{
    public $code;
    public $message;
    public function __construct($code = '', $message = '')
    {
        $this->code = $code;
        $this->message = $message;
    }
    public function get_error_message()
    {
        return $this->message;
    }
}

function is_wp_error($thing)
{
    return $thing instanceof WP_Error;
}

function wp_check_invalid_utf8($text)
{
    return $text;
}

function wp_strip_all_tags($text)
{
    return strip_tags($text);
}

$plugin = dirname(__DIR__) . '/wordpress-plugin/jps-ai-admission-agent';
require_once $plugin . '/includes/class-jps-agent-extractor.php';
require_once $plugin . '/includes/class-jps-agent-chunker.php';
require_once $plugin . '/includes/class-jps-agent-embeddings.php';

$failures = 0;
$results = array();

function jps_record($name, $passed, $detail)
{
    global $failures, $results;
    $results[] = array($name, $passed, $detail);
    if ($passed) {
        echo "PASS: {$name} — {$detail}\n";
        return;
    }
    $failures++;
    echo "FAIL: {$name} — {$detail}\n";
}

$fixtures = __DIR__ . '/fixtures';

$txt = JPS_Agent_Extractor::extract($fixtures . '/admission-sample.txt', 'txt');
jps_record(
    'TXT extraction',
    is_string($txt) && strpos($txt, 'library orientation') !== false,
    is_string($txt) ? 'TXT text extracted' : (is_wp_error($txt) ? $txt->get_error_message() : 'unknown error')
);

$pdf = JPS_Agent_Extractor::extract($fixtures . '/admission-sample.pdf', 'pdf');
jps_record(
    'PDF extraction',
    is_string($pdf) && stripos($pdf, 'birth certificate') !== false,
    is_string($pdf) ? 'PDF text extracted' : (is_wp_error($pdf) ? $pdf->get_error_message() : 'unknown error')
);

$docx = JPS_Agent_Extractor::extract($fixtures . '/admission-sample.docx', 'docx');
jps_record(
    'DOCX extraction',
    is_string($docx) && stripos($docx, 'computer lab') !== false,
    is_string($docx) ? 'DOCX text extracted' : (is_wp_error($docx) ? $docx->get_error_message() : 'unknown error')
);

$chunks = JPS_Agent_Chunker::chunk(is_string($txt) ? $txt : 'fallback text', 80, 20);
jps_record('Chunking', count($chunks) >= 1, 'Created ' . count($chunks) . ' chunk(s)');

$docs = array(
    array(
        'id' => 1,
        'content' => 'The school library orientation is mentioned only in this local test file.',
        'language' => 'en',
        'title' => 'TXT fixture',
        'source_url' => '',
    ),
    array(
        'id' => 2,
        'content' => 'Local PDF test: required papers include a birth certificate copy.',
        'language' => 'en',
        'title' => 'PDF fixture',
        'source_url' => 'https://jaintpurpublicschool.com/admissions/admission-requirements/',
    ),
);

function keyword_hits($question, $docs)
{
    $hits = array();
    foreach ($docs as $doc) {
        $score = 0;
        foreach (preg_split('/\W+/', strtolower($question)) as $term) {
            if (strlen($term) >= 3 && stripos($doc['content'], $term) !== false) {
                $score++;
            }
        }
        if ($score > 0) {
            $doc['score'] = $score;
            $doc['method'] = 'keyword';
            $hits[] = $doc;
        }
    }
    usort($hits, function ($a, $b) {
        return $b['score'] <=> $a['score'];
    });
    return $hits;
}

function vector_hits($question, $docs)
{
    $query = JPS_Agent_Embeddings::local_hash($question);
    $hits = array();
    foreach ($docs as $doc) {
        $doc['score'] = JPS_Agent_Embeddings::cosine($query, JPS_Agent_Embeddings::local_hash($doc['content']));
        $doc['method'] = 'vector';
        $hits[] = $doc;
    }
    usort($hits, function ($a, $b) {
        return $b['score'] <=> $a['score'];
    });
    return $hits;
}

$keyword = keyword_hits('library orientation', $docs);
jps_record(
    'Keyword retrieval',
    !empty($keyword) && $keyword[0]['id'] === 1,
    !empty($keyword) ? 'Top keyword hit: ' . $keyword[0]['title'] : 'No keyword hit'
);

$vector = vector_hits('birth certificate papers', $docs);
jps_record(
    'Hash-vector retrieval',
    !empty($vector) && $vector[0]['id'] === 2,
    !empty($vector) ? 'Top vector hit: ' . $vector[0]['title'] . ' score=' . round($vector[0]['score'], 3) : 'No vector hit'
);

jps_record(
    'Source URL available on retrieved PDF fixture',
    !empty($vector) && $vector[0]['source_url'] === 'https://jaintpurpublicschool.com/admissions/admission-requirements/',
    !empty($vector) ? $vector[0]['source_url'] : 'missing'
);

$start = microtime(true);
$mem_before = memory_get_usage(true);
for ($i = 0; $i < 200; $i++) {
    JPS_Agent_Embeddings::cosine(
        JPS_Agent_Embeddings::local_hash('admission documents class one'),
        JPS_Agent_Embeddings::local_hash($docs[$i % 2]['content'])
    );
}
$elapsed = microtime(true) - $start;
$mem_after = memory_get_usage(true);
jps_record(
    'Hash retrieval performance sample',
    $elapsed < 2.0,
    sprintf('200 cosine comparisons in %.3fs, memory delta %d bytes', $elapsed, $mem_after - $mem_before)
);

echo "\nPHP memory_limit=" . ini_get('memory_limit') . " max_execution_time=" . ini_get('max_execution_time') . "\n";
echo 'ZipArchive=' . (class_exists('ZipArchive') ? 'yes' : 'no') . "\n";
echo 'mysqli=' . (extension_loaded('mysqli') ? 'yes' : 'no') . "\n";

if ($failures > 0) {
    echo "{$failures} offline test(s) failed\n";
    exit(1);
}
echo "All offline RAG tests passed\n";
