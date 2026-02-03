<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Vote Now</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body {
            font-family: sans-serif;
            max-width: 800px;
            margin: 2rem auto;
            padding: 0 1rem;
        }

        .poll-container {
            display: flex;
            gap: 2rem;
        }

        .vote-section,
        .result-section {
            flex: 1;
        }

        .option-btn {
            display: block;
            width: 100%;
            padding: 1rem;
            margin-bottom: 0.5rem;
            background: #f0f0f0;
            border: 1px solid #ccc;
            cursor: pointer;
            text-align: left;
        }

        .option-btn:hover {
            background: #e0e0e0;
        }

        .error {
            color: red;
        }
    </style>
</head>

<body>
    <h1 id="pollQuestion">Loading...</h1>

    <div class="poll-container">
        <div class="vote-section" id="voteSection">
            <h3>Cast your vote:</h3>
            <div id="optionsList"></div>
            <p id="voteMessage"></p>
        </div>

        <div class="result-section">
            <h3>Live Results:</h3>
            <canvas id="resultsChart"></canvas>
        </div>
    </div>

    <script>
        const urlParams = new URLSearchParams(window.location.search);
        const pollId = urlParams.get('id');
        let myChart = null;

        if (!pollId) {
            document.body.innerHTML = '<h1>Error: No poll ID provided</h1>';
        } else {
            loadPollData();
            // Real-time update every 3 seconds
            setInterval(fetchResults, 3000);
        }

        async function loadPollData() {
            await fetchResults(); // Initial load
        }

        async function fetchResults() {
            try {
                const res = await fetch(`../api/get_results.php?id=${pollId}`);
                const data = await res.json();

                if (data.error) return;

                document.getElementById('pollQuestion').innerText = data.question;

                // Render Voting Options (only if empty to prevent rebuilding dom)
                const optionsList = document.getElementById('optionsList');
                if (optionsList.innerHTML === '') {
                    data.results.forEach(opt => {
                        const btn = document.createElement('button');
                        btn.className = 'option-btn';
                        btn.innerText = opt.option_text;
                        btn.onclick = () => castVote(opt.id);
                        optionsList.appendChild(btn);
                    });
                }

                updateChart(data.results);

            } catch (e) {
                console.error(e);
            }
        }

        async function castVote(optionId) {
            const msg = document.getElementById('voteMessage');
            msg.innerText = 'Voting...';

            try {
                const res = await fetch('../api/vote.php', {
                    method: 'POST',
                    body: JSON.stringify({ poll_id: pollId, option_id: optionId })
                });
                const result = await res.json();

                if (res.ok) {
                    msg.innerText = 'Success: ' + result.message;
                    msg.style.color = 'green';
                    fetchResults(); // Update chart immediately
                } else {
                    msg.innerText = 'Error: ' + result.error;
                    msg.style.color = 'red';
                }
            } catch (e) {
                msg.innerText = 'Network Error';
            }
        }

        function updateChart(results) {
            const labels = results.map(r => r.option_text);
            const votes = results.map(r => r.votes);

            if (myChart) {
                myChart.data.labels = labels;
                myChart.data.datasets[0].data = votes;
                myChart.update();
            } else {
                const ctx = document.getElementById('resultsChart').getContext('2d');
                myChart = new Chart(ctx, {
                    type: 'bar',
                    data: {
                        labels: labels,
                        datasets: [{
                            label: '# of Votes',
                            data: votes,
                            backgroundColor: 'rgba(54, 162, 235, 0.2)',
                            borderColor: 'rgba(54, 162, 235, 1)',
                            borderWidth: 1
                        }]
                    },
                    options: {
                        scales: {
                            y: { beginAtZero: true, ticks: { stepSize: 1 } }
                        }
                    }
                });
            }
        }
    </script>
</body>

</html>