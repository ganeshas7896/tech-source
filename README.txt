SETUP (XAMPP/WAMP or any PHP 8+ host)
1. Copy this folder to htdocs (or your web root).
2. In phpMyAdmin, import database.sql.
3. Edit config.php: DB_USER, DB_PASS, and ADMIN_PASS (change it!).
4. Open http://localhost/tech_source/ ; add content at /admin.php.
If the database was already imported before adding Feedback, run `CREATE TABLE feedback(id INT AUTO_INCREMENT PRIMARY KEY,name VARCHAR(100) NULL,rating TINYINT UNSIGNED NOT NULL,feedback TEXT NOT NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP);` once in phpMyAdmin.
Contact form submissions are saved to the messages table and can be reviewed in the Admin panel.

AI Learning Agent
- Set OPENAI_API_KEY as an environment variable for the Apache/PHP process. Never put the key in browser code or a public file.
- On Windows, you can run `setx OPENAI_API_KEY "your-openai-api-key"` in PowerShell, then fully restart XAMPP/Apache so it can read the variable. Use your actual key in your own terminal; do not commit it.
- The default model is gpt-4o-mini. Optionally set OPENAI_MODEL to another model available to your API account.
- The chat uses the OpenAI API and requires internet access, an API key with API billing enabled, and the PHP cURL extension.

Iniya AI (voice assistant)
- Open http://localhost/tech_source/iniya.php (menu: "Iniya AI"). Tap the mic, ask a question, and pause; Iniya answers out loud. You can also type or tap a suggestion.
- Pipeline: your browser records audio -> iniya-api.php -> Groq Whisper (speech-to-text) -> Groq gpt-oss-20b (answer) -> the reply is spoken with your browser's built-in voice. The robot face on the left animates for listening, thinking and speaking.
- Setup: put your Groq key in iniya-config.php ('GROQ_API_KEY'), or set a GROQ_API_KEY environment variable (takes priority). The key stays on the server and is never sent to the browser. Get a key at https://console.groq.com/keys. Never commit iniya-config.php.
- The microphone only works on https:// or http://localhost. Requires PHP cURL. Best in Chrome, Edge or Safari. Tamil/Hindi voice replies need a matching voice installed on the device (otherwise the reply is shown as text).
- Files: iniya.php (page), iniya.css, iniya.js, iniya-api.php (server), iniya-config.php (key and models).

