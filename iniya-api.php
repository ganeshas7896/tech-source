<?php
/**
 * Iniya AI — voice assistant API for Tech Source.
 *
 * Accepts either:
 *   - multipart/form-data with an "audio" file  -> speech-to-text (Groq Whisper) -> answer
 *   - application/json  {"text": "..."}         -> answer
 * Optional fields: "history" (recent messages) and "lang" (""|en|ta|hi).
 * Returns JSON: {"transcript": "...", "answer": "..."} or {"error": "..."}.
 *
 * The Groq API key stays on the server (env var GROQ_API_KEY or iniya-config.php).
 */
session_start();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

function respond($status, $data)
{
    http_response_code($status);
    echo json_encode($data, JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
    exit;
}

function iniya_len($s)
{
    return function_exists('mb_strlen') ? mb_strlen($s) : strlen($s);
}

function iniya_config()
{
    static $cfg = null;
    if ($cfg === null) {
        $cfg = [];
        $file = __DIR__ . '/iniya-config.php';
        if (is_file($file)) {
            $loaded = include $file;
            if (is_array($loaded)) {
                $cfg = $loaded;
            }
        }
    }
    return $cfg;
}

function iniya_setting($name, $default = '')
{
    $env = getenv($name);
    if ($env !== false && trim($env) !== '') {
        return trim($env);
    }
    $cfg = iniya_config();
    return isset($cfg[$name]) && trim((string)$cfg[$name]) !== '' ? trim((string)$cfg[$name]) : $default;
}

/** Simple per-IP limiter kept in the system temp dir. Fails open if the file can't be used. */
function iniya_ip_limited($max, $window)
{
    $file = sys_get_temp_dir() . '/iniya_' . md5($_SERVER['REMOTE_ADDR'] ?? 'unknown') . '.json';
    $fp = @fopen($file, 'c+');
    if (!$fp) {
        return false;
    }
    flock($fp, LOCK_EX);
    $data = json_decode((string)stream_get_contents($fp), true);
    $now = time();
    $hits = array_values(array_filter(is_array($data) ? $data : [], static fn($t) => is_int($t) && $t > $now - $window));
    $limited = count($hits) >= $max;
    if (!$limited) {
        $hits[] = $now;
        ftruncate($fp, 0);
        rewind($fp);
        fwrite($fp, json_encode($hits));
    }
    fflush($fp);
    flock($fp, LOCK_UN);
    fclose($fp);
    return $limited;
}

/** POST to Groq's OpenAI-compatible API. Returns [rawBody|false, httpStatus, curlError]. */
function groq_post($path, $body, $asJson, $timeout, $apiKey)
{
    $headers = ['Authorization: Bearer ' . $apiKey];
    if ($asJson) {
        $headers[] = 'Content-Type: application/json';
        $body = json_encode($body, JSON_INVALID_UTF8_SUBSTITUTE);
    }
    $curl = curl_init('https://api.groq.com/openai/v1/' . $path);
    curl_setopt_array($curl, [
        CURLOPT_POST           => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT        => $timeout,
        CURLOPT_HTTPHEADER     => $headers,
        CURLOPT_POSTFIELDS     => $body,
    ]);
    $raw = curl_exec($curl);
    $status = (int)curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $error = curl_error($curl);
    curl_close($curl);
    return [$raw, $status, $error];
}

function groq_fail($status, $what)
{
    if ($status === 401 || $status === 403) {
        respond(502, ['error' => 'The AI service rejected its server credentials. Check the Groq API key.']);
    }
    if ($status === 429) {
        respond(503, ['error' => 'The AI service is busy or its usage limit was reached. Please try again shortly.']);
    }
    error_log('Iniya AI: ' . $what . ' returned HTTP ' . $status);
    respond(502, ['error' => 'The AI service could not ' . $what . ' right now. Please try again.']);
}

// ---------- request checks ----------
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    respond(405, ['error' => 'Use POST to talk to Iniya AI.']);
}
if (($_SERVER['HTTP_SEC_FETCH_SITE'] ?? '') === 'cross-site') {
    respond(403, ['error' => 'Cross-site requests are not allowed.']);
}

$apiKey = iniya_setting('GROQ_API_KEY');
if ($apiKey === '') {
    respond(503, ['error' => 'Iniya AI is not configured yet. Add GROQ_API_KEY to iniya-config.php.']);
}
if (!function_exists('curl_init')) {
    respond(503, ['error' => 'Iniya AI needs the PHP cURL extension. Enable it and restart the web server.']);
}

// Browser sent more than post_max_size: PHP drops $_POST and $_FILES entirely.
if (empty($_FILES) && empty($_POST) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0
    && stripos($_SERVER['CONTENT_TYPE'] ?? '', 'multipart/form-data') === 0) {
    respond(413, ['error' => 'That recording is too large. Please ask a shorter question.']);
}

// Rate limits: 12 requests/minute per session, 60 per 10 minutes per IP.
$now = time();
$recent = array_values(array_filter(
    $_SESSION['iniya_requests'] ?? [],
    static fn($t) => is_int($t) && $t > $now - 60
));
if (count($recent) >= 12 || iniya_ip_limited(60, 600)) {
    respond(429, ['error' => 'You have asked quite a lot recently. Please wait a minute and try again.']);
}
$recent[] = $now;
$_SESSION['iniya_requests'] = $recent;
session_write_close(); // don't hold the session lock during slow API calls

// ---------- read input ----------
$isAudio = isset($_FILES['audio']);
if ($isAudio) {
    $historyRaw = json_decode((string)($_POST['history'] ?? '[]'), true);
    $langRaw = (string)($_POST['lang'] ?? '');
    $text = '';
} else {
    $input = json_decode((string)file_get_contents('php://input', false, null, 0, 30000), true);
    if (!is_array($input)) {
        respond(400, ['error' => 'Send a recording or a text message.']);
    }
    $historyRaw = $input['history'] ?? [];
    $langRaw = (string)($input['lang'] ?? '');
    $text = trim((string)($input['text'] ?? ''));
}

$lang = in_array($langRaw, ['en', 'ta', 'hi'], true) ? $langRaw : '';

$history = [];
if (is_array($historyRaw)) {
    foreach (array_slice($historyRaw, -8) as $m) {
        if (is_array($m)
            && in_array($m['role'] ?? '', ['user', 'assistant'], true)
            && is_string($m['content'] ?? null)
            && trim($m['content']) !== '') {
            $history[] = ['role' => $m['role'], 'content' => (function_exists('mb_substr') ? mb_substr($m['content'], 0, 2000) : substr($m['content'], 0, 2000))];
        }
    }
}
// The conversation must start with a user message.
while ($history && $history[0]['role'] !== 'user') {
    array_shift($history);
}

// ---------- 1) speech -> text ----------
$transcript = '';
if ($isAudio) {
    $f = $_FILES['audio'];
    if (($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) {
        $tooBig = in_array($f['error'] ?? 0, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true);
        respond($tooBig ? 413 : 400, ['error' => $tooBig
            ? 'That recording is too large. Please ask a shorter question.'
            : 'The recording did not upload. Please try again.']);
    }
    if ($f['size'] < 1000) {
        respond(422, ['error' => 'No audio was recorded. Please allow microphone access and try again.']);
    }
    if ($f['size'] > 10 * 1024 * 1024) {
        respond(413, ['error' => 'That recording is too large. Please ask a shorter question.']);
    }

    $type = strtolower((string)($f['type'] ?? ''));
    $map = ['webm' => 'webm', 'ogg' => 'ogg', 'mp4' => 'm4a', 'm4a' => 'm4a', 'aac' => 'm4a',
            'mpeg' => 'mp3', 'mp3' => 'mp3', 'wav' => 'wav', 'x-wav' => 'wav'];
    $ext = 'webm';
    foreach ($map as $needle => $e) {
        if (strpos($type, '/' . $needle) !== false) {
            $ext = $e;
            break;
        }
    }

    $fields = [
        'file'            => new CURLFile($f['tmp_name'], $type !== '' ? $type : 'audio/webm', 'recording.' . $ext),
        'model'           => iniya_setting('STT_MODEL', 'whisper-large-v3-turbo'),
        'response_format' => 'json',
        'temperature'     => '0',
    ];
    if ($lang !== '') {
        $fields['language'] = $lang;
    }

    [$raw, $status, $err] = groq_post('audio/transcriptions', $fields, false, 60, $apiKey);
    if ($raw === false) {
        error_log('Iniya AI transcription request failed: ' . $err);
        respond(502, ['error' => 'The speech service could not be reached. Please try again.']);
    }
    if ($status < 200 || $status >= 300) {
        groq_fail($status, 'transcribe your recording');
    }
    $decoded = json_decode($raw, true);
    $transcript = trim((string)($decoded['text'] ?? ''));
    if ($transcript === '') {
        respond(422, ['error' => 'I could not hear any speech. Please record your question again.']);
    }
    $text = $transcript;
}

if ($text === '') {
    respond(400, ['error' => 'Say or type something for Iniya AI to answer.']);
}
if (iniya_len($text) > 1500) {
    respond(400, ['error' => 'That question is too long. Please shorten it.']);
}

// ---------- 2) answer ----------
$langNote = [
    ''   => 'Reply in the same language the user spoke or wrote (English or Tamil are most common).',
    'en' => 'Always reply in English.',
    'ta' => 'Always reply in Tamil (தமிழ்).',
    'hi' => 'Always reply in Hindi (हिन्दी).',
][$lang];

$system = "You are Iniya AI, the friendly voice assistant of Tech Source, a company that builds websites and automates software testing. "
    . "Your answers are read aloud, so write the way people talk: short, clear sentences in simple language, usually two to four sentences. "
    . "Never use markdown, bullet points, headings, tables, emojis or code blocks; if code is needed, describe it in words. "
    . "Be warm and helpful and answer any question. For questions about Tech Source's own offerings, do not invent facts; say if you are not sure. "
    . "You cannot browse the internet or perform actions. " . $langNote;

$messages = array_merge(
    [['role' => 'system', 'content' => $system]],
    $history,
    [['role' => 'user', 'content' => $text]]
);

$payload = [
    'model'                 => iniya_setting('CHAT_MODEL', 'openai/gpt-oss-20b'),
    'messages'              => $messages,
    'temperature'           => 0.3,
    // gpt-oss is a reasoning model: reasoning tokens count toward the limit, so leave headroom.
    'max_completion_tokens' => 1024,
    'reasoning_effort'      => 'low',
];

[$raw, $status, $err] = groq_post('chat/completions', $payload, true, 60, $apiKey);
if ($status === 400) {
    // Some models don't accept reasoning_effort; retry without it.
    unset($payload['reasoning_effort']);
    [$raw, $status, $err] = groq_post('chat/completions', $payload, true, 60, $apiKey);
}
if ($raw === false) {
    error_log('Iniya AI chat request failed: ' . $err);
    respond(502, ['error' => 'The AI service could not be reached. Please try again.']);
}
if ($status < 200 || $status >= 300) {
    groq_fail($status, 'answer');
}

$result = json_decode($raw, true);
$answer = trim((string)($result['choices'][0]['message']['content'] ?? ''));
if ($answer === '') {
    error_log('Iniya AI: model returned no content.');
    respond(502, ['error' => 'The assistant could not generate an answer. Please ask again.']);
}

respond(200, ['transcript' => $transcript, 'answer' => $answer]);
