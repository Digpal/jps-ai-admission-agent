<?php
if (!defined('ABSPATH')) {
    exit;
}

class JPS_Agent_Retriever
{
    public static function retrieve($question, $language, $top_k = 4)
    {
        $top_k = max(1, min(8, (int) $top_k));
        $vector_hits = self::vector_search($question, $language, $top_k);
        $keyword_hits = self::keyword_search($question, $language, $top_k);
        return self::merge($vector_hits, $keyword_hits, $top_k);
    }

    public static function keyword_search($question, $language, $top_k)
    {
        global $wpdb;
        $chunks = JPS_Agent_DB::table('chunks');
        $documents = JPS_Agent_DB::table('documents');
        $terms = self::terms($question);
        if (!$terms) {
            return array();
        }

        $likes = array();
        $params = array();
        foreach ($terms as $term) {
            $likes[] = 'c.content LIKE %s';
            $params[] = '%' . $wpdb->esc_like($term) . '%';
        }

        $sql = "SELECT c.id, c.content, c.language, c.section_name, d.title, d.source_name, d.source_url
                FROM {$chunks} c
                INNER JOIN {$documents} d ON d.id = c.document_id
                WHERE d.status = 'ready' AND (" . implode(' OR ', $likes) . ")
                ORDER BY CASE WHEN c.language = %s THEN 0 ELSE 1 END, c.id ASC
                LIMIT 40";
        $params[] = $language;
        $rows = $wpdb->get_results($wpdb->prepare($sql, $params), ARRAY_A);
        $scored = array();
        foreach ((array) $rows as $row) {
            $row['score'] = self::keyword_score($question, $row['content']);
            $row['method'] = 'keyword';
            $needed = count($terms) >= 2 ? 2 : 1;
            if ($row['score'] < $needed) {
                continue;
            }
            $scored[] = $row;
        }
        usort($scored, array(__CLASS__, 'sort_score'));
        return array_slice($scored, 0, $top_k);
    }

    private static function vector_search($question, $language, $top_k)
    {
        global $wpdb;
        $provider = JPS_Agent_Embeddings::provider();
        if ($provider === 'none') {
            return array();
        }
        $query_vector = JPS_Agent_Embeddings::embed($question);
        if (!is_array($query_vector)) {
            return array();
        }

        $embeddings = JPS_Agent_DB::table('embeddings');
        $chunks = JPS_Agent_DB::table('chunks');
        $documents = JPS_Agent_DB::table('documents');
        $offset = 0;
        $batch = 50;
        $scored = array();

        do {
            $sql = $wpdb->prepare(
                "SELECT e.chunk_id, e.vector_json, c.content, c.language, c.section_name, d.title, d.source_name, d.source_url
                 FROM {$embeddings} e
                 INNER JOIN {$chunks} c ON c.id = e.chunk_id
                 INNER JOIN {$documents} d ON d.id = c.document_id
                 WHERE e.provider = %s AND d.status = 'ready'
                 ORDER BY e.id ASC
                 LIMIT %d OFFSET %d",
                $provider,
                $batch,
                $offset
            );
            $rows = $wpdb->get_results($sql, ARRAY_A);
            foreach ((array) $rows as $row) {
                $vector = json_decode((string) $row['vector_json'], true);
                $score = JPS_Agent_Embeddings::cosine($query_vector, is_array($vector) ? $vector : array());
                if ($row['language'] === $language) {
                    $score += 0.03;
                }
                $min_score = (float) JPS_Agent_Settings::get('retrieval_min_score', 0.18);
                if ($score < $min_score) {
                    continue;
                }
                $scored[] = array(
                    'id' => $row['chunk_id'],
                    'content' => $row['content'],
                    'language' => $row['language'],
                    'section_name' => $row['section_name'],
                    'title' => $row['title'],
                    'source_name' => $row['source_name'],
                    'source_url' => $row['source_url'],
                    'score' => $score,
                    'method' => 'vector',
                );
            }
            $offset += $batch;
        } while (count((array) $rows) === $batch && $offset < 500);

        usort($scored, array(__CLASS__, 'sort_score'));
        return array_slice($scored, 0, $top_k);
    }

    private static function merge($vector_hits, $keyword_hits, $top_k)
    {
        $merged = array();
        foreach (array_merge($vector_hits, $keyword_hits) as $hit) {
            $id = (int) $hit['id'];
            if (!isset($merged[$id]) || $hit['score'] > $merged[$id]['score']) {
                $merged[$id] = $hit;
            }
        }
        $list = array_values($merged);
        usort($list, array(__CLASS__, 'sort_score'));
        return array_slice($list, 0, $top_k);
    }

    public static function sort_score($a, $b)
    {
        if ($a['score'] === $b['score']) {
            return 0;
        }
        return ($a['score'] > $b['score']) ? -1 : 1;
    }

    private static function terms($question)
    {
        $normalized = function_exists('mb_strtolower') ? mb_strtolower($question, 'UTF-8') : strtolower($question);
        $parts = preg_split('/[^\p{L}\p{N}]+/u', $normalized, -1, PREG_SPLIT_NO_EMPTY);
        $terms = array();
        $stopwords = array(
            'the', 'and', 'you', 'for', 'are', 'was', 'with', 'this', 'that', 'from',
            'have', 'has', 'what', 'when', 'your', 'our', 'can', 'how', 'does', 'did',
            'will', 'not', 'any', 'all', 'please', 'offer', 'about', 'into', 'than',
        );
        foreach ((array) $parts as $part) {
            if (in_array($part, $stopwords, true)) {
                continue;
            }
            if (strlen($part) >= 3 || preg_match('/[\x{0900}-\x{097F}]/u', $part)) {
                $terms[] = $part;
            }
        }
        return array_slice(array_unique($terms), 0, 8);
    }

    private static function keyword_score($question, $content)
    {
        $score = 0.0;
        foreach (self::terms($question) as $term) {
            if (stripos($content, $term) !== false) {
                $score += 1.0;
            }
        }
        return $score;
    }
}
