<?php
/**
 * Pure PHP Word (.docx) Exam Question Importer & Sample Generator
 * Supports MCQ, LOGICAL, LONG, and IMAGE-based questions (including embedded Word images!).
 */

function parse_docx_questions(string $docxPath, string $imageOutputDir): array
{
    if (!class_exists('ZipArchive')) {
        throw new RuntimeException('PHP ZipArchive extension is required to read .docx files.');
    }

    $zip = new ZipArchive();
    if ($zip->open($docxPath) !== true) {
        throw new RuntimeException('Unable to open uploaded .docx file. Make sure it is a valid Word (.docx) document.');
    }

    $documentXml = $zip->getFromName('word/document.xml');
    if ($documentXml === false) {
        $zip->close();
        throw new RuntimeException('Invalid .docx structure: word/document.xml not found.');
    }

    // Map relationship IDs (rId*) to embedded media paths
    $relsMap = [];
    $relsXml = $zip->getFromName('word/_rels/document.xml.rels');
    if ($relsXml !== false) {
        $relsDom = new DOMDocument();
        @$relsDom->loadXML($relsXml);
        foreach ($relsDom->getElementsByTagName('Relationship') as $rel) {
            $id = $rel->getAttribute('Id');
            $target = $rel->getAttribute('Target');
            if ($id && $target && stripos($target, 'media/') !== false) {
                $relsMap[$id] = 'word/' . ltrim($target, '/');
            }
        }
    }

    $dom = new DOMDocument();
    @$dom->loadXML($documentXml);
    $xpath = new DOMXPath($dom);
    $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');
    $xpath->registerNamespace('a', 'http://schemas.openxmlformats.org/drawingml/2006/main');
    $xpath->registerNamespace('r', 'http://schemas.openxmlformats.org/officeDocument/2006/relationships');

    if (!is_dir($imageOutputDir)) {
        mkdir($imageOutputDir, 0755, true);
    }

    // Extract ordered lines + any embedded image inside each paragraph
    $lines = [];
    $paragraphs = $xpath->query('//w:body/w:p');
    foreach ($paragraphs as $p) {
        $text = '';
        foreach ($xpath->query('.//w:t', $p) as $t) {
            $text .= $t->nodeValue;
        }
        $text = trim(str_replace(["\r", "\n"], ' ', $text));
        // Normalize smart quotes
        $text = str_replace(["\u{201C}", "\u{201D}", "\u{2018}", "\u{2019}"], ['"', '"', "'", "'"], $text);

        $embeddedImage = null;
        foreach ($xpath->query('.//a:blip', $p) as $blip) {
            $rId = $blip->getAttributeNS('http://schemas.openxmlformats.org/officeDocument/2006/relationships', 'embed');
            if ($rId && isset($relsMap[$rId])) {
                $mediaPath = $relsMap[$rId];
                $imgBytes = $zip->getFromName($mediaPath);
                if ($imgBytes !== false) {
                    $ext = strtolower(pathinfo($mediaPath, PATHINFO_EXTENSION) ?: 'png');
                    if (in_array($ext, ['png', 'jpg', 'jpeg', 'gif', 'webp'], true)) {
                        $savedName = 'q_' . bin2hex(random_bytes(6)) . '.' . $ext;
                        file_put_contents(rtrim($imageOutputDir, '/\\') . '/' . $savedName, $imgBytes);
                        $embeddedImage = $savedName;
                    }
                }
            }
        }

        if ($text !== '' || $embeddedImage !== null) {
            $lines[] = ['text' => $text, 'image' => $embeddedImage];
        }
    }
    $zip->close();

    // Parse blocks into structured questions
    $questions = [];
    $current = null;
    $lastField = null;

    $flushQuestion = function () use (&$current, &$questions) {
        if ($current && trim($current['question_text']) !== '') {
            if ($current['image_path'] && $current['question_type'] === 'mcq' && !$current['option_a']) {
                $current['question_type'] = 'image';
            }
            $questions[] = $current;
        }
        $current = null;
    };

    $newQuestion = function (string $type = 'mcq'): array {
        return [
            'question_type' => $type,
            'question_text' => '',
            'image_path' => null,
            'option_a' => '',
            'option_b' => '',
            'option_c' => '',
            'option_d' => '',
            'correct_answer' => '',
            'keywords' => '',
            'model_answer' => '',
            'explanation' => '',
            'marks' => 1,
        ];
    };

    foreach ($lines as $line) {
        $txt = $line['text'];
        $img = $line['image'];

        if (preg_match('/^\[TYPE:\s*(MCQ|LOGICAL|LONG|IMAGE)\s*\]$/i', $txt, $m)) {
            $flushQuestion();
            $current = $newQuestion(strtolower($m[1]));
            $lastField = null;
            continue;
        }

        if ($current === null) {
            if ($txt !== '' && preg_match('/^(?:Q\s*\d*[:.]|1\.)\s*(.+)$/i', $txt)) {
                $current = $newQuestion('mcq');
            } else {
                continue;
            }
        }

        if ($img !== null && $current['image_path'] === null) {
            $current['image_path'] = $img;
        }

        if ($txt === '') {
            continue;
        }

        if (preg_match('/^Q\s*\d*\s*[:.]\s*(.+)$/i', $txt, $m)) {
            if ($current['question_text'] !== '') {
                // Implicit start of next question if [TYPE:] tag was omitted
                $flushQuestion();
                $current = $newQuestion('mcq');
            }
            $current['question_text'] = trim($m[1]);
            $lastField = 'question_text';
        } elseif (preg_match('/^A\s*[:.)]\s*(.+)$/i', $txt, $m)) {
            $current['option_a'] = trim($m[1]);
            $lastField = 'option_a';
        } elseif (preg_match('/^B\s*[:.)]\s*(.+)$/i', $txt, $m)) {
            $current['option_b'] = trim($m[1]);
            $lastField = 'option_b';
        } elseif (preg_match('/^C\s*[:.)]\s*(.+)$/i', $txt, $m)) {
            $current['option_c'] = trim($m[1]);
            $lastField = 'option_c';
        } elseif (preg_match('/^D\s*[:.)]\s*(.+)$/i', $txt, $m)) {
            $current['option_d'] = trim($m[1]);
            $lastField = 'option_d';
        } elseif (preg_match('/^(?:ANS|ANSWER)\s*[:.]\s*(.+)$/i', $txt, $m)) {
            $current['correct_answer'] = trim($m[1]);
            $lastField = 'correct_answer';
        } elseif (preg_match('/^KEYWORDS?\s*[:.]\s*(.+)$/i', $txt, $m)) {
            $current['keywords'] = trim($m[1]);
            $lastField = 'keywords';
        } elseif (preg_match('/^MODEL[_\s]?ANSWER\s*[:.]\s*(.+)$/i', $txt, $m)) {
            $current['model_answer'] = trim($m[1]);
            $lastField = 'model_answer';
        } elseif (preg_match('/^EXPLANATION\s*[:.]\s*(.+)$/i', $txt, $m)) {
            $current['explanation'] = trim($m[1]);
            $lastField = 'explanation';
        } elseif (preg_match('/^MARKS?\s*[:.]\s*(\d+)/i', $txt, $m)) {
            $current['marks'] = max(1, (int)$m[1]);
            $lastField = null;
        } elseif ($lastField !== null && isset($current[$lastField])) {
            $current[$lastField] .= "\n" . $txt;
        }
    }

    $flushQuestion();
    return $questions;
}

/**
 * Generates a valid downloadable .docx template with all 4 question types.
 */
function output_sample_questions_docx(): void
{
    if (!class_exists('ZipArchive')) {
        header('Content-Type: text/plain; charset=utf-8');
        echo "ZipArchive extension not enabled.";
        exit;
    }

    $sampleLines = [
        'Eruditioner Academy Exam Question Upload Template (.docx)',
        'Keep the tags like [TYPE: MCQ], Q:, A:, B:, C:, D:, ANS:, KEYWORDS:, MODEL_ANSWER:, EXPLANATION:, MARKS:.',
        'For [TYPE: IMAGE], paste your image directly inside Word right below Q: (or upload image in Admin Panel after import).',
        '',
        '[TYPE: MCQ]',
        'Q: Which collection class in Java maintains insertion order and allows duplicate elements?',
        'A: HashSet',
        'B: ArrayList',
        'C: TreeSet',
        'D: HashMap',
        'ANS: B',
        'MARKS: 2',
        'EXPLANATION: ArrayList implements List and preserves insertion order while allowing duplicates.',
        '',
        '[TYPE: LOGICAL]',
        'Q: Find the next number in the logical series: 3, 9, 27, 81, ?',
        'ANS: 243',
        'MARKS: 3',
        'EXPLANATION: Each term is multiplied by 3 (81 * 3 = 243).',
        '',
        '[TYPE: LONG]',
        'Q: Explain Gradient Descent in Machine Learning and the role of Learning Rate.',
        'KEYWORDS: optimization,derivative,gradient,learning rate,minimum,loss',
        'MODEL_ANSWER: Gradient Descent is an iterative optimization algorithm that updates model weights in the opposite direction of the gradient of the loss function. The learning rate controls the step size toward the minimum.',
        'MARKS: 5',
        'EXPLANATION: Auto-graded via key concept coverage plus instant model answer comparison.',
        '',
        '[TYPE: IMAGE]',
        'Q: Observe the attached diagram/chart and identify which activation function outputs values between 0 and 1.',
        'A: ReLU',
        'B: Sigmoid',
        'C: Tanh',
        'D: Linear',
        'ANS: B',
        'MARKS: 2',
        'EXPLANATION: Sigmoid maps any real number into the range (0, 1).',
    ];

    $paragraphsXml = '';
    foreach ($sampleLines as $line) {
        $escaped = htmlspecialchars($line, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $paragraphsXml .= '<w:p><w:r><w:t xml:space="preserve">' . $escaped . '</w:t></w:r></w:p>';
    }

    $documentXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
        . '<w:body>' . $paragraphsXml . '<w:sectPr/></w:body></w:document>';

    $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
        . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
        . '<Default Extension="xml" ContentType="application/xml"/>'
        . '<Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>'
        . '</Types>';

    $rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>'
        . '</Relationships>';

    $tmp = tempnam(sys_get_temp_dir(), 'docx_');
    $zip = new ZipArchive();
    $zip->open($tmp, ZipArchive::CREATE | ZipArchive::OVERWRITE);
    $zip->addFromString('[Content_Types].xml', $contentTypes);
    $zip->addFromString('_rels/.rels', $rels);
    $zip->addFromString('word/document.xml', $documentXml);
    $zip->close();

    header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
    header('Content-Disposition: attachment; filename="Eruditioner Academy-exam-questions-template.docx"');
    header('Content-Length: ' . filesize($tmp));
    readfile($tmp);
    @unlink($tmp);
    exit;
}
