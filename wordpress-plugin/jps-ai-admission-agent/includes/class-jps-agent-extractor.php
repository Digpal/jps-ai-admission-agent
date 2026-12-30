<?php
if (!defined('ABSPATH')) {
    exit;
}

class JPS_Agent_Extractor
{
    public static function extract($path, $type)
    {
        $type = strtolower((string) $type);
        if ($type === 'txt') {
            return self::extract_txt($path);
        }
        if ($type === 'docx') {
            return self::extract_docx($path);
        }
        if ($type === 'pdf') {
            return self::extract_pdf($path);
        }
        return new WP_Error('unsupported', 'Only PDF, DOCX and TXT files are supported.');
    }

    public static function clean($text)
    {
        $text = wp_check_invalid_utf8((string) $text);
        $text = html_entity_decode($text, ENT_QUOTES, 'UTF-8');
        $text = preg_replace("/\r\n?/", "\n", $text);
        $text = preg_replace("/[ \t]+/", ' ', $text);
        $text = preg_replace("/\n{3,}/", "\n\n", $text);
        return trim((string) $text);
    }

    private static function extract_txt($path)
    {
        $raw = file_get_contents($path);
        if ($raw === false) {
            return new WP_Error('read', 'Could not read the text file.');
        }
        return self::clean($raw);
    }

    private static function extract_docx($path)
    {
        if (!class_exists('ZipArchive')) {
            return new WP_Error('zip', 'ZipArchive is required to read DOCX files.');
        }
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            return new WP_Error('docx', 'Could not open the DOCX file.');
        }
        $xml = $zip->getFromName('word/document.xml');
        $zip->close();
        if ($xml === false) {
            return new WP_Error('docx', 'The DOCX file has no readable document body.');
        }
        $xml = str_replace(array('</w:p>', '</w:tr>'), "\n", $xml);
        $text = wp_strip_all_tags($xml);
        return self::clean($text);
    }

    private static function extract_pdf($path)
    {
        $raw = file_get_contents($path);
        if ($raw === false) {
            return new WP_Error('read', 'Could not read the PDF file.');
        }

        $chunks = array();
        if (preg_match_all('/stream\s*(.*?)\s*endstream/s', $raw, $matches)) {
            foreach ($matches[1] as $stream) {
                $decoded = self::decode_pdf_stream($stream);
                $chunks[] = self::extract_pdf_text_operators($decoded);
            }
        }

        $text = self::clean(implode("\n", $chunks));
        if ($text === '') {
            return new WP_Error('pdf', 'No extractable text was found. Scanned PDFs need OCR before upload.');
        }
        return $text;
    }

    private static function decode_pdf_stream($stream)
    {
        $stream = ltrim($stream, "\r\n");
        $decoded = @gzuncompress($stream);
        if ($decoded !== false) {
            return $decoded;
        }
        $decoded = @gzinflate($stream);
        return $decoded !== false ? $decoded : $stream;
    }

    private static function extract_pdf_text_operators($content)
    {
        $out = array();
        if (preg_match_all('/\((\\\\.|[^\\\\)])*\)\s*Tj/s', $content, $matches)) {
            foreach ($matches[0] as $item) {
                if (preg_match('/\((.*)\)\s*Tj/s', $item, $inner)) {
                    $out[] = self::unescape_pdf($inner[1]);
                }
            }
        }
        if (preg_match_all('/\[(.*?)\]\s*TJ/s', $content, $matches)) {
            foreach ($matches[1] as $item) {
                if (preg_match_all('/\((\\\\.|[^\\\\)])*\)/s', $item, $parts)) {
                    $line = '';
                    foreach ($parts[0] as $part) {
                        $line .= self::unescape_pdf(substr($part, 1, -1));
                    }
                    $out[] = $line;
                }
            }
        }
        return implode(' ', $out);
    }

    private static function unescape_pdf($text)
    {
        $text = str_replace(array('\\n', '\\r', '\\t', '\\(', '\\)', '\\\\'), array("\n", "\r", "\t", '(', ')', '\\'), $text);
        return $text;
    }
}
