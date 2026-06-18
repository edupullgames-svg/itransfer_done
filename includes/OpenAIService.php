<?php

class OpenAIService {
    private $apiKey;
    private $model;

    public function __construct() {
        $this->apiKey = defined('OPENAI_API_KEY') ? OPENAI_API_KEY : '';
        $this->model = defined('OPENAI_MODEL') ? OPENAI_MODEL : 'gpt-4o-mini';
    }

    private function callAPI($endpoint, $data) {
        if (empty($this->apiKey)) {
            return ['error' => 'OpenAI API key not configured'];
        }

        $ch = curl_init("https://api.openai.com/v1/" . $endpoint);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $this->apiKey
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode !== 200) {
            error_log("OpenAI API Error ($httpCode): " . $response);
            return ['error' => 'API request failed'];
        }

        return json_decode($response, true);
    }

    public function analyzeMatch($teacherProfile, $targetProfile) {
        $prompt = "Analyze the compatibility between two teacher transfer profiles for a swap in Namibia.
        
        Teacher A (Current):
        - Subjects: {$teacherProfile['subjects']}
        - Grades: {$teacherProfile['grades']}
        - Location: {$teacherProfile['location']}
        
        Teacher B (Target):
        - Subjects: {$targetProfile['subjects']}
        - Grades: {$targetProfile['grades']}
        - Location: {$targetProfile['location']}
        
        Provide a JSON response with:
        1. 'score' (0-100 integer)
        2. 'reason' (1 sentence explaining why they are a good/bad match)
        3. 'tags' (array of strings, e.g. 'Same Subjects', 'Cross-Region')
        ";

        $data = [
            'model' => $this->model,
            'messages' => [
                ['role' => 'system', 'content' => 'You are a helpful assistant for a teacher transfer platform.'],
                ['role' => 'user', 'content' => $prompt]
            ],
            'response_format' => ['type' => 'json_object']
        ];

        $result = $this->callAPI('chat/completions', $data);
        
        if (isset($result['choices'][0]['message']['content'])) {
            return json_decode($result['choices'][0]['message']['content'], true);
        }

        return ['score' => 0, 'reason' => 'AI analysis failed', 'tags' => []];
    }

    public function generateChatSuggestion($conversationHistory) {
        $data = [
            'model' => $this->model,
            'messages' => array_merge(
                [['role' => 'system', 'content' => 'You are a helpful assistant suggesting professional replies for teachers discussing a job swap. Keep it brief and polite.']],
                $conversationHistory
            ),
            'max_tokens' => 100
        ];

        $result = $this->callAPI('chat/completions', $data);
        
        if (isset($result['choices'][0]['message']['content'])) {
            return $result['choices'][0]['message']['content'];
        }

        return '';
    }
}
?>
