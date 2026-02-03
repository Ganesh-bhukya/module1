# GitHub Pages Deployment Guide

This project has been configured to run on GitHub Pages, which only supports static content (HTML, CSS, JS). 

## How it works
Since GitHub Pages cannot run PHP, a **Mock API** (`assets/mock_api.js`) has been implemented to simulate the backend.

- **Data Storage**: All data (polls, votes) is stored in your browser's `localStorage`.
- **Persistence**: Data will persist in your browser across refreshes, but it is **NOT** shared with other users.
- **Admin & Public**: You can create polls in the Admin section and vote in the Public section within the same browser session.

## Original Backend
The original PHP backend files (`api/*.php`) are still present in the repository but are currently bypassed by the frontend. 

## How to use
1. Push this repository to GitHub.
2. Enable GitHub Pages in the repository settings.
3. Visit the deployed site.
   - Go to `/admin/index.html` to create a poll.
   - Go to `/public/index.html` to view and vote on polls.
