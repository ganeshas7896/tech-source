<?php
// Iniya AI — server-side settings. This file is executed by PHP and never sent to the browser.
// Alternatively set a GROQ_API_KEY environment variable on the server (it takes priority over this file).
return [
    'GROQ_API_KEY' => 'Groq api key need add here ',
    'STT_MODEL'    => 'whisper-large-v3-turbo', // speech-to-text
    'CHAT_MODEL'   => 'openai/gpt-oss-20b',     // answers
];
