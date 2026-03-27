<?php
require_once '../config/database.php';
require_once '../config/auth.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

try {
    // Check if user is authenticated
    if (!isset($_SESSION['user_id'])) {
        throw new Exception('Authentication required');
    }

    // Check if file was uploaded
    if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
        throw new Exception('No file uploaded or upload error');
    }

    $file = $_FILES['file'];
    $processingMethod = $_POST['processing_method'] ?? 'auto';
    $separator = $_POST['separator'] ?? 'tab';
    $fileType = $_POST['file_type'] ?? '';

    // Validate file size (max 10MB)
    if ($file['size'] > 10 * 1024 * 1024) {
        throw new Exception('File too large. Maximum size is 10MB.');
    }

    // Get file extension
    $fileExtension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    
    // Validate file type
    $allowedTypes = ['txt', 'csv', 'tsv', 'pdf', 'doc', 'docx', 'rtf', 'md'];
    if (!in_array($fileExtension, $allowedTypes)) {
        throw new Exception('Unsupported file type. Please use TXT, CSV, TSV, PDF, DOC, DOCX, RTF, or MD files.');
    }

    // Read file content
    $fileContent = file_get_contents($file['tmp_name']);
    if ($fileContent === false) {
        throw new Exception('Failed to read file content');
    }

    $terms = [];

    // Process based on file type
    switch ($fileExtension) {
        case 'txt':
        case 'md':
            $terms = processTextFile($fileContent, $processingMethod, $separator);
            break;
        
        case 'csv':
        case 'tsv':
            $terms = processCsvFile($fileContent, $separator);
            break;
        
        case 'pdf':
            $terms = processPdfFile($file['tmp_name']);
            break;
        
        case 'doc':
        case 'docx':
            $terms = processDocFile($file['tmp_name'], $fileExtension);
            break;
        
        case 'rtf':
            $terms = processRtfFile($fileContent);
            break;
        
        default:
            throw new Exception('Unsupported file type');
    }

    // Filter out empty terms
    $terms = array_filter($terms, function($term) {
        return !empty(trim($term['term'])) && !empty(trim($term['definition']));
    });

    if (empty($terms)) {
        throw new Exception('No valid terms found in the file');
    }

    echo json_encode([
        'success' => true,
        'terms' => array_values($terms),
        'count' => count($terms),
        'file_type' => $fileExtension
    ]);

} catch (Exception $e) {
    error_log("File processing error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}

// Helper functions for different file types
function processTextFile($content, $method, $separator) {
    $terms = [];
    $lines = explode("\n", $content);
    $lines = array_map('trim', $lines);
    $lines = array_filter($lines); // Remove empty lines

    if ($method === 'structured') {
        // Process as structured format with separators
        foreach ($lines as $line) {
            $parts = explode(getSeparatorChar($separator), $line, 2);
            if (count($parts) >= 2) {
                $terms[] = [
                    'term' => trim($parts[0]),
                    'definition' => trim($parts[1])
                ];
            }
        }
    } else {
        // Auto-detect method - look for patterns
        if (count($lines) % 2 === 0) {
            // Try alternating lines (term, definition, term, definition...)
            for ($i = 0; $i < count($lines); $i += 2) {
                if (isset($lines[$i + 1])) {
                    $terms[] = [
                        'term' => trim($lines[$i]),
                        'definition' => trim($lines[$i + 1])
                    ];
                }
            }
        } else {
            // Try to find separator patterns
            foreach ($lines as $line) {
                // Try common separators
                $separators = ['\t', ':', '-', '|', ';', ','];
                foreach ($separators as $sep) {
                    $parts = explode($sep, $line, 2);
                    if (count($parts) >= 2 && strlen(trim($parts[0])) > 0 && strlen(trim($parts[1])) > 0) {
                        $terms[] = [
                            'term' => trim($parts[0]),
                            'definition' => trim($parts[1])
                        ];
                        break;
                    }
                }
            }
        }
    }

    return $terms;
}

function processCsvFile($content, $separator) {
    $terms = [];
    $separatorChar = getSeparatorChar($separator);
    
    $lines = explode("\n", $content);
    foreach ($lines as $line) {
        $line = trim($line);
        if (empty($line)) continue;
        
        $parts = str_getcsv($line, $separatorChar);
        if (count($parts) >= 2) {
            $terms[] = [
                'term' => trim($parts[0]),
                'definition' => trim($parts[1])
            ];
        }
    }
    
    return $terms;
}

function processPdfFile($filePath) {
    // For PDF processing, we'll use a simple text extraction
    // In a production environment, you might want to use libraries like:
    // - Smalot\PdfParser\Parser
    // - setasign/Fpdi
    
    $terms = [];
    
    // Try to extract text using pdftotext if available
    if (function_exists('shell_exec')) {
        $output = shell_exec("pdftotext '$filePath' -");
        if ($output) {
            return processTextFile($output, 'auto', 'tab');
        }
    }
    
    // Fallback: return empty array with message
    throw new Exception('PDF processing requires additional libraries. Please convert to TXT format.');
}

function processDocFile($filePath, $extension) {
    // For DOC/DOCX processing, you would typically use libraries like:
    // - PhpOffice\PhpWord
    // - DOMDocument for basic XML parsing of DOCX
    
    if ($extension === 'docx') {
        // Basic DOCX processing (DOCX is a ZIP file with XML)
        $zip = new ZipArchive();
        if ($zip->open($filePath) === TRUE) {
            $content = $zip->getFromName('word/document.xml');
            $zip->close();
            
            if ($content) {
                // Strip XML tags and extract text
                $text = strip_tags($content);
                $text = html_entity_decode($text);
                return processTextFile($text, 'auto', 'tab');
            }
        }
    }
    
    throw new Exception('DOC/DOCX processing requires additional libraries. Please convert to TXT format.');
}

function processRtfFile($content) {
    // Basic RTF processing - strip RTF codes
    $text = preg_replace('/\{[^}]*\}/', '', $content);
    $text = preg_replace('/\\\\[a-z]+[0-9]*\s?/', '', $text);
    $text = trim($text);
    
    return processTextFile($text, 'auto', 'tab');
}

function getSeparatorChar($separator) {
    switch ($separator) {
        case 'tab': return "\t";
        case 'comma': return ",";
        case 'semicolon': return ";";
        case 'pipe': return "|";
        default: return "\t";
    }
}
?>
