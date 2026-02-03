<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Create Poll</title>
    <link rel="stylesheet" href="../assets/style.css">
    <style>
        body {
            font-family: sans-serif;
            padding: 2rem;
            max-width: 600px;
            margin: 0 auto;
        }

        .form-group {
            margin-bottom: 1rem;
        }

        label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: bold;
        }

        input[type="text"] {
            width: 100%;
            padding: 0.5rem;
            box-sizing: border-box;
        }

        button {
            padding: 0.5rem 1rem;
            cursor: pointer;
        }

        .options-container {
            margin-bottom: 1rem;
        }

        .option-input {
            margin-bottom: 0.5rem;
        }

        #message {
            margin-top: 1rem;
            padding: 1rem;
            display: none;
        }

        .success {
            background-color: #d4edda;
            color: #155724;
        }

        .error {
            background-color: #f8d7da;
            color: #721c24;
        }
    </style>
</head>

<body>
    <h1>Create New Poll</h1>

    <div id="message"></div>

    <form id="createPollForm">
        <div class="form-group">
            <label for="question">Poll Question:</label>
            <input type="text" id="question" name="question" required>
        </div>

        <div class="form-group">
            <label>Options:</label>
            <div id="optionsContainer" class="options-container">
                <div class="option-input"><input type="text" name="options[]" placeholder="Option 1" required></div>
                <div class="option-input"><input type="text" name="options[]" placeholder="Option 2" required></div>
            </div>
            <button type="button" onclick="addOption()">+ Add Another Option</button>
        </div>

        <button type="submit">Create Poll</button>
    </form>

    <script>
        function addOption() {
            const container = document.getElementById('optionsContainer');
            const count = container.children.length + 1;
            const div = document.createElement('div');
            div.className = 'option-input';
            div.innerHTML = `<input type="text" name="options[]" placeholder="Option ${count}" required>`;
            container.appendChild(div);
        }

        document.getElementById('createPollForm').addEventListener('submit', async function (e) {
            e.preventDefault();
            const messageDiv = document.getElementById('message');
            messageDiv.style.display = 'none';

            const question = document.getElementById('question').value;
            const optionsInputs = document.querySelectorAll('input[name="options[]"]');
            const options = Array.from(optionsInputs).map(input => input.value);

            try {
                const response = await fetch('../api/create_poll.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ question, options })
                });

                const result = await response.json();

                if (response.ok) {
                    messageDiv.className = 'success';
                    messageDiv.textContent = 'Poll created successfully! ID: ' + result.poll_id;
                    document.getElementById('createPollForm').reset();
                } else {
                    messageDiv.className = 'error';
                    messageDiv.textContent = result.error || 'Failed to create poll';
                }
            } catch (err) {
                messageDiv.className = 'error';
                messageDiv.textContent = 'Network error: ' + err.message;
            }
            messageDiv.style.display = 'block';
        });
    </script>
</body>

</html>