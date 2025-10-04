<?php
// Handle POST request for Gemini API
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['message'])) {
    $apiKey = 'AIzaSyAXExuN0KQI1Ll4zk6wAeLzsaNJ0MOG_ak'; // Your API key
    $model = 'gemini-2.5-flash'; // Updated to current model (2025)
    $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key=" . $apiKey;
    
    $data = [
        'contents' => [
            [
                'parts' => [
                    ['text' => $_POST['message']]
                ]
            ]
        ]
    ];
    
    // Use cURL for better error handling
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_TIMEOUT, 15); // Increased timeout for API
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true); // Enable SSL verification
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);
    
    if ($response === false || $httpCode !== 200) {
        // Detailed logging for debugging
        $logMessage = "Gemini API Error: HTTP $httpCode | cURL Error: $error | URL: $url | Response: $response";
        error_log($logMessage);
        $errorMsg = "API failed (HTTP $httpCode). Check logs or API key. Details: " . ($error ?: 'Invalid endpoint/model.');
        echo json_encode(['error' => $errorMsg]);
    } else {
        $result = json_decode($response, true);
        if (isset($result['candidates'][0]['content']['parts'][0]['text'])) {
            $text = $result['candidates'][0]['content']['parts'][0]['text'];
            echo json_encode(['response' => $text]);
        } else {
            error_log("Gemini API Invalid Response: " . json_encode($result));
            echo json_encode(['error' => 'Invalid API response format. Model may be unavailable.']);
        }
    }
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Call Annie Clone</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background: linear-gradient(135deg, #ff6f61, #6b7280, #4c1d95);
            background-size: 400% 400%;
            animation: gradient 15s ease infinite;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }

        @keyframes gradient {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }

        .chat-container {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            width: 100%;
            max-width: 600px;
            height: 80vh;
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        .chat-header {
            background: linear-gradient(90deg, #ff6f61, #4c1d95);
            color: white;
            padding: 15px;
            text-align: center;
            font-size: 1.5em;
            font-weight: bold;
            border-radius: 20px 20px 0 0;
        }

        .chat-body {
            flex: 1;
            padding: 20px;
            overflow-y: auto;
            background: #f9fafb;
        }

        .chat-body::-webkit-scrollbar {
            width: 8px;
        }

        .chat-body::-webkit-scrollbar-thumb {
            background: #ff6f61;
            border-radius: 4px;
        }

        .message {
            margin-bottom: 15px;
            padding: 10px 15px;
            border-radius: 15px;
            max-width: 80%;
            animation: slideIn 0.3s ease;
            word-wrap: break-word;
        }

        .user-message {
            background: #ff6f61;
            color: white;
            margin-left: auto;
            border-bottom-right-radius: 5px;
        }

        .bot-message {
            background: #4c1d95;
            color: white;
            margin-right: auto;
            border-bottom-left-radius: 5px;
        }

        .error-message {
            background: #dc2626;
            color: white;
            margin-right: auto;
            border-bottom-left-radius: 5px;
        }

        @keyframes slideIn {
            from { transform: translateY(20px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }

        .chat-footer {
            padding: 15px;
            background: #ffffff;
            border-top: 1px solid #e5e7eb;
            display: flex;
            gap: 10px;
        }

        .chat-footer input {
            flex: 1;
            padding: 12px;
            border: 2px solid #ff6f61;
            border-radius: 25px;
            outline: none;
            font-size: 1em;
            transition: border-color 0.3s;
        }

        .chat-footer input:focus {
            border-color: #4c1d95;
        }

        .chat-footer button {
            padding: 12px 20px;
            background: #ff6f61;
            color: white;
            border: none;
            border-radius: 25px;
            cursor: pointer;
            font-size: 1em;
            transition: background 0.3s, transform 0.2s;
        }

        .chat-footer button:hover {
            background: #4c1d95;
            transform: scale(1.05);
        }

        .typing {
            display: none;
            color: #4c1d95;
            font-style: italic;
            padding: 10px 20px;
        }

        @media (max-width: 500px) {
            .chat-container {
                height: 90vh;
                margin: 10px;
            }
        }
    </style>
</head>
<body>
    <div class="chat-container">
        <div class="chat-header">Call Annie Clone</div>
        <div class="chat-body" id="chatBody">
            <div class="message bot-message">Hi! I'm your AI assistant. Ask me anything, and I'll respond with a robotic voice! (Fixed: Using Gemini 2.5 Flash)</div>
        </div>
        <div class="chat-footer">
            <input type="text" id="userInput" placeholder="Type your message...">
            <button onclick="sendMessage()">Send</button>
        </div>
        <div class="typing" id="typingIndicator">Typing...</div>
    </div>

    <script>
        const chatBody = document.getElementById('chatBody');
        const userInput = document.getElementById('userInput');
        const typingIndicator = document.getElementById('typingIndicator');

        function sendMessage() {
            const message = userInput.value.trim();
            if (!message) return;

            // Add user message
            const userMessage = document.createElement('div');
            userMessage.className = 'message user-message';
            userMessage.textContent = message;
            chatBody.appendChild(userMessage);
            chatBody.scrollTop = chatBody.scrollHeight;

            // Clear input and show typing indicator
            userInput.value = '';
            typingIndicator.style.display = 'block';

            // Send message to server
            fetch('', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'message=' + encodeURIComponent(message)
            })
            .then(response => response.json())
            .then(data => {
                typingIndicator.style.display = 'none';
                const botMessage = document.createElement('div');
                botMessage.className = data.error ? 'message error-message' : 'message bot-message';
                botMessage.textContent = data.error || data.response || 'No response from API.';
                chatBody.appendChild(botMessage);
                chatBody.scrollTop = chatBody.scrollHeight;

                // Speak the response with a robotic voice
                if (!data.error && data.response) {
                    const utterance = new SpeechSynthesisUtterance(data.response);
                    utterance.pitch = 0.8; // Lower pitch for robotic effect
                    utterance.rate = 0.9; // Slightly slower for clarity
                    utterance.volume = 1.0;
                    speechSynthesis.speak(utterance);
                }
            })
            .catch(error => {
                typingIndicator.style.display = 'none';
                const botMessage = document.createElement('div');
                botMessage.className = 'message error-message';
                botMessage.textContent = 'Network error: Could not connect to server. Check console (F12) or try refreshing.';
                chatBody.appendChild(botMessage);
                chatBody.scrollTop = chatBody.scrollHeight;
                console.error('Fetch error:', error); // Log to browser console
            });
        }

        // Allow sending message with Enter key
        userInput.addEventListener('keypress', (e) => {
            if (e.key === 'Enter') sendMessage();
        });
    </script>
</body>
</html>
