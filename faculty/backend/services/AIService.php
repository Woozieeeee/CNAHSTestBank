<?php
/**
 * AI Service for Question Generation
 * Handles communication with external AI providers (OpenAI, Gemini)
 */

require_once __DIR__ . '/../config/ai_config.php';

class AIService {
    
    /**
     * Generate questions using the configured AI provider
     * 
     * @param string $subject The main subject (e.g., Nursing)
     * @param string $topic The specific topic (e.g., Pediatric Care)
     * @param string $difficulty Difficulty level
     * @param int $count Number of questions
     * @return array|null Returns array of questions or null if failed/disabled
     */
    public static function generateQuestions($subject, $topic, $difficulty, $count) {
        $provider = AI_PROVIDER;
        
        // If local, return null to trigger fallback
        if ($provider === 'local') {
            return null;
        }
        
        // Build the prompt
        $prompt = self::buildPrompt($subject, $topic, $difficulty, $count);
        
        try {
            switch ($provider) {
                case 'openai':
                    return self::callOpenAI($prompt);
                case 'gemini':
                    return self::callGemini($prompt);
                default:
                    error_log("Unknown AI provider: $provider");
                    return null;
            }
        } catch (Exception $e) {
            error_log("AI Generation Error: " . $e->getMessage());
            return null;
        }
    }
    
    private static function buildPrompt($subject, $topic, $difficulty, $count) {
        $topicStr = $topic ? "focusing specifically on '$topic'" : "covering core concepts";
        
        return <<<EOT
You are an expert academic exam question generator.
Generate $count $difficulty level multiple-choice questions for the subject '$subject', $topicStr.

Return the response ONLY as a raw JSON array of objects. Do not include markdown formatting, "```json", or any other text.
Each object must have this exact structure:
{
    "question_text": "The question stem...",
    "options": [
        {"text": "Option A", "is_correct": true},
        {"text": "Option B", "is_correct": false},
        {"text": "Option C", "is_correct": false},
        {"text": "Option D", "is_correct": false}
    ],
    "explanation": "Brief explanation of the correct answer.",
    "difficulty": "$difficulty",
    "points": 1
}
EOT;
    }
    
    private static function callOpenAI($prompt) {
        if (!defined('OPENAI_API_KEY') || empty(OPENAI_API_KEY)) {
            return null;
        }
        
        $url = 'https://api.openai.com/v1/chat/completions';
        $data = [
            'model' => OPENAI_MODEL,
            'messages' => [
                ['role' => 'system', 'content' => 'You are a helpful assistant that generates exam questions in JSON format.'],
                ['role' => 'user', 'content' => $prompt]
            ],
            'temperature' => AI_TEMPERATURE
        ];
        
        $response = self::makeRequest($url, $data, [
            'Authorization: Bearer ' . OPENAI_API_KEY
        ]);
        
        if (isset($response['choices'][0]['message']['content'])) {
            return self::parseResponse($response['choices'][0]['message']['content']);
        }
        
        return null;
    }
    
    private static function callGemini($prompt) {
        if (!defined('GEMINI_API_KEY') || empty(GEMINI_API_KEY)) {
            return null;
        }
        
        $url = 'https://generativelanguage.googleapis.com/v1beta/models/' . GEMINI_MODEL . ':generateContent?key=' . GEMINI_API_KEY;
        $data = [
            'contents' => [
                ['parts' => [['text' => $prompt]]]
            ]
        ];
        
        $response = self::makeRequest($url, $data);
        
        if (isset($response['candidates'][0]['content']['parts'][0]['text'])) {
            return self::parseResponse($response['candidates'][0]['content']['parts'][0]['text']);
        }
        
        return null;
    }
    
    private static function makeRequest($url, $data, $headers = []) {
        $ch = curl_init($url);
        
        $defaultHeaders = ['Content-Type: application/json'];
        $allHeaders = array_merge($defaultHeaders, $headers);
        
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, $allHeaders);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        
        $result = curl_exec($ch);
        
        if (curl_errno($ch)) {
            throw new Exception(curl_error($ch));
        }
        
        curl_close($ch);
        return json_decode($result, true);
    }
    
    private static function parseResponse($content) {
        // Clean up markdown code blocks if present
        $content = preg_replace('/^```json\s*|\s*```$/', '', trim($content));
        
        $json = json_decode($content, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            error_log("AI JSON Parse Error: " . json_last_error_msg());
            error_log("Raw Content: " . $content);
            return null;
        }
        
        return $json;
    }
}
?>