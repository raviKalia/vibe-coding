<?php
header('Content-Type: application/json');

require_once 'config.php';

function send_json($success, $message_key, $message_value) {
    echo json_encode([
        'success' => $success,
        $message_key => $message_value
    ]);
    exit;
}

function find_output_text($response_data) {
    // Main change: Responses API text can be read from output_text when present.
    if (!empty($response_data['output_text'])) {
        return trim($response_data['output_text']);
    }

    // Main change: decode JSON correctly and read output text from the Responses API structure.
    if (!empty($response_data['output']) && is_array($response_data['output'])) {
        foreach ($response_data['output'] as $output_item) {
            if (!empty($output_item['content']) && is_array($output_item['content'])) {
                foreach ($output_item['content'] as $content_item) {
                    if (
                        isset($content_item['type']) &&
                        $content_item['type'] === 'output_text' &&
                        !empty($content_item['text'])
                    ) {
                        return trim($content_item['text']);
                    }
                }
            }
        }
    }

    return '';
}

$raw_input = file_get_contents('php://input');
$request_data = json_decode($raw_input, true);
$topic = isset($request_data['topic']) ? trim($request_data['topic']) : '';

// Main change: handle empty input on the server too.
if ($topic === '') {
    send_json(false, 'error', 'Please type a question or topic first.');
}

if (!defined('OPENAI_API_KEY') || OPENAI_API_KEY === 'PASTE_YOUR_OPENAI_API_KEY_HERE') {
    send_json(false, 'error', 'OpenAI API key is missing in config.php.');
}

if (!function_exists('curl_init')) {
    send_json(false, 'error', 'PHP cURL is not enabled on this server.');
}

// Main change: prompt now asks for context-matching emojis in every joke.
$prompt = "User asked: {$topic}\n\n"
    . "Generate ONE funny joke related to the topic.\n"
    . "Requirements:\n"
    . "- 10-25 words.\n"
    . "- Include 1-3 suitable emojis.\n"
    . "- Emojis should match the joke context when possible, such as technology 🤖💻😂, food 🍕🤣, school 📚😂, work 💼😆, or random 😂🤣😜.\n"
    . "- Do not explain the joke.\n"
    . "- Do not repeat the user's question.\n"
    . "- Output only the joke.\n"
    . "- Make it playful and family-friendly.\n"
    . "- End naturally with an emoji when appropriate.";

$post_data = [
    'model' => OPENAI_MODEL,
    'input' => $prompt,
    'temperature' => 0.9,
    'max_output_tokens' => 80
];

// Main change: PHP cURL calls OpenAI, keeping the API key away from the browser.
$curl = curl_init('https://api.openai.com/v1/responses');
curl_setopt_array($curl, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_HTTPHEADER => [
        'Content-Type: application/json',
        'Authorization: Bearer ' . OPENAI_API_KEY
    ],
    CURLOPT_POSTFIELDS => json_encode($post_data),
    CURLOPT_TIMEOUT => 30
]);

curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false);
curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, false);

$api_response = curl_exec($curl);

if ($api_response === false) {
    $curl_error = curl_error($curl);
    curl_close($curl);
    send_json(false, 'error', 'cURL error: ' . $curl_error);
}

$http_code = curl_getinfo($curl, CURLINFO_HTTP_CODE);
curl_close($curl);

$response_data = json_decode($api_response, true);

if ($http_code < 200 || $http_code >= 300) {
    $api_error = isset($response_data['error']['message'])
        ? $response_data['error']['message']
        : 'OpenAI request failed.';
    send_json(false, 'error', $api_error);
}

if (!is_array($response_data)) {
    send_json(false, 'error', 'Missing API response.');
}

$joke = find_output_text($response_data);

if ($joke === '') {
    send_json(false, 'error', 'Missing joke in API response.');
}

send_json(true, 'joke', $joke);

?>
