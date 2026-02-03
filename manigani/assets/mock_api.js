class MockAPI {
    static init() {
        if (!localStorage.getItem('polls')) {
            localStorage.setItem('polls', JSON.stringify([]));
            // Seed a sample poll
            MockAPI.createPoll("What is your favorite programming language?", ["Python", "JavaScript", "C++", "Java"]);
        }
        if (!localStorage.getItem('votes')) {
            localStorage.setItem('votes', JSON.stringify([]));
        }
    }

    static async createPoll(question, options) {
        MockAPI.init();
        const polls = JSON.parse(localStorage.getItem('polls'));
        const newPoll = {
            id: Date.now().toString(),
            question: question,
            options: options.map((opt, index) => ({
                id: (index + 1).toString(),
                option_text: opt,
                votes: 0
            })),
            created_at: new Date().toISOString()
        };
        polls.push(newPoll);
        localStorage.setItem('polls', JSON.stringify(polls));
        return { success: true, poll_id: newPoll.id };
    }

    static async getPolls() {
        MockAPI.init();
        const polls = JSON.parse(localStorage.getItem('polls'));
        // Return simplified list for index
        return {
            success: true,
            polls: polls.map(p => ({ id: p.id, question: p.question }))
        };
    }

    static async getResult(pollId) {
        MockAPI.init();
        const polls = JSON.parse(localStorage.getItem('polls'));
        const poll = polls.find(p => p.id === pollId);
        
        if (!poll) return { error: "Poll not found" };

        return {
            question: poll.question,
            options: poll.options
        };
    }

    static async vote(pollId, optionId) {
        MockAPI.init();
        // Simulate network delay
        await new Promise(r => setTimeout(r, 500));

        const polls = JSON.parse(localStorage.getItem('polls'));
        const pollIndex = polls.findIndex(p => p.id === pollId);
        
        if (pollIndex === -1) return { error: "Poll not found" };

        // IP Check Simulation (using random user ID if not present in session)
        // For GitHub Pages demo, we use a simple "client_id" in sessionStorage
        if (!sessionStorage.getItem('client_id')) {
            sessionStorage.setItem('client_id', 'user_' + Math.random().toString(36).substr(2, 9));
        }
        const clientId = sessionStorage.getItem('client_id');

        const allVotes = JSON.parse(localStorage.getItem('votes'));
        const existingVote = allVotes.find(v => v.poll_id === pollId && v.ip_address === clientId && v.status === 'active');

        if (existingVote) {
             return { error: "You have already voted in this poll." };
        }

        // Register Vote
        const poll = polls[pollIndex];
        const option = poll.options.find(o => o.id == optionId); // loose equality for string/int IDs
        
        if (!option) return { error: "Invalid option" };

        option.votes = (parseInt(option.votes) || 0) + 1;
        
        // Save Poll
        polls[pollIndex] = poll;
        localStorage.setItem('polls', JSON.stringify(polls));

        // Save Vote Record
        allVotes.push({
            id: Date.now().toString(),
            poll_id: pollId,
            ip_address: clientId,
            option_id: optionId,
            option_text: option.option_text,
            created_at: new Date().toLocaleString(),
            status: 'active'
        });
        localStorage.setItem('votes', JSON.stringify(allVotes));

        return { success: true, message: "Vote recorded successfully" };
    }

    static async getAdminStats(pollId) {
        MockAPI.init();
        const polls = JSON.parse(localStorage.getItem('polls'));
        const poll = polls.find(p => p.id === pollId);
        if (!poll) return { error: "Poll not found" };

        const allVotes = JSON.parse(localStorage.getItem('votes'));
        const pollVotes = allVotes.filter(v => v.poll_id === pollId);

        return {
            question: poll.question,
            votes: pollVotes
        };
    }

    static async releaseIP(pollId, ipAddress) {
        MockAPI.init();
        const allVotes = JSON.parse(localStorage.getItem('votes'));
        const voteIndex = allVotes.findIndex(v => v.poll_id === pollId && v.ip_address === ipAddress && v.status === 'active');

        if (voteIndex === -1) return { error: "Vote not found" };

        // Mark as released/revoked
        allVotes[voteIndex].status = 'released';
        localStorage.setItem('votes', JSON.stringify(allVotes));
        
        // Decrement poll count
        const polls = JSON.parse(localStorage.getItem('polls'));
        const poll = polls.find(p => p.id === pollId);
        if (poll) {
            const option = poll.options.find(o => o.id == allVotes[voteIndex].option_id);
            if (option && option.votes > 0) {
                option.votes--;
                localStorage.setItem('polls', JSON.stringify(polls));
            }
        }

        return { success: true };
    }
}
