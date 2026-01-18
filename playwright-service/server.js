/**
 * Playwright Browser Automation Microservice
 *
 * Exposes HTTP endpoints for E2E browser automation.
 * Used by Laravel's BrowserController.php for E2E tests.
 */

const express = require('express');
const { chromium } = require('playwright');
const fs = require('fs');
const path = require('path');

const app = express();
app.use(express.json({ limit: '10mb' }));

// Store active browser sessions
const sessions = new Map();

// Session class to manage browser instances
class BrowserSession {
    constructor(sessionId) {
        this.sessionId = sessionId;
        this.browser = null;
        this.context = null;
        this.page = null;
        this.consoleLogs = [];
        this.networkLogs = [];
        this.createdAt = new Date();
    }

    async initialize() {
        this.browser = await chromium.launch({
            headless: true,
            args: [
                '--no-sandbox',
                '--disable-setuid-sandbox',
                '--disable-dev-shm-usage',
                '--disable-gpu'
            ]
        });

        this.context = await this.browser.newContext({
            viewport: { width: 1920, height: 1080 },
            userAgent: 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36'
        });

        this.page = await this.context.newPage();

        // Capture console logs
        this.page.on('console', msg => {
            this.consoleLogs.push({
                type: msg.type(),
                text: msg.text(),
                timestamp: new Date().toISOString()
            });
        });

        // Capture network requests
        this.page.on('request', request => {
            this.networkLogs.push({
                type: 'request',
                url: request.url(),
                method: request.method(),
                timestamp: new Date().toISOString()
            });
        });

        this.page.on('response', response => {
            this.networkLogs.push({
                type: 'response',
                url: response.url(),
                status: response.status(),
                timestamp: new Date().toISOString()
            });
        });

        console.log(`[Session ${this.sessionId}] Browser initialized`);
    }

    async close() {
        if (this.browser) {
            await this.browser.close();
            console.log(`[Session ${this.sessionId}] Browser closed`);
        }
    }
}

// Health check endpoint
app.get('/health', (req, res) => {
    res.json({ status: 'ok', sessions: sessions.size });
});

// Create a new browser session
app.post('/session/create', async (req, res) => {
    const { sessionId } = req.body;

    if (!sessionId) {
        return res.status(400).json({ error: 'sessionId is required' });
    }

    if (sessions.has(sessionId)) {
        return res.status(400).json({ error: 'Session already exists' });
    }

    try {
        const session = new BrowserSession(sessionId);
        await session.initialize();
        sessions.set(sessionId, session);

        res.json({ success: true, sessionId });
    } catch (error) {
        console.error(`[Session ${sessionId}] Create failed:`, error.message);
        res.status(500).json({ error: error.message });
    }
});

// Close a browser session
app.post('/session/close', async (req, res) => {
    const { sessionId } = req.body;

    if (!sessionId) {
        return res.status(400).json({ error: 'sessionId is required' });
    }

    const session = sessions.get(sessionId);
    if (!session) {
        return res.status(404).json({ error: 'Session not found' });
    }

    try {
        await session.close();
        sessions.delete(sessionId);
        res.json({ success: true });
    } catch (error) {
        console.error(`[Session ${sessionId}] Close failed:`, error.message);
        res.status(500).json({ error: error.message });
    }
});

// Navigate to a URL
app.post('/navigate', async (req, res) => {
    const { sessionId, url, waitUntil = 'networkidle' } = req.body;

    const session = sessions.get(sessionId);
    if (!session) {
        return res.status(404).json({ error: 'Session not found' });
    }

    try {
        console.log(`[Session ${sessionId}] Navigating to: ${url}`);
        await session.page.goto(url, { waitUntil, timeout: 30000 });
        res.json({ success: true, url: session.page.url() });
    } catch (error) {
        console.error(`[Session ${sessionId}] Navigate failed:`, error.message);
        res.status(500).json({ error: error.message });
    }
});

// Click on an element
app.post('/click', async (req, res) => {
    const { sessionId, selector, timeout = 10000 } = req.body;

    const session = sessions.get(sessionId);
    if (!session) {
        return res.status(404).json({ error: 'Session not found' });
    }

    try {
        console.log(`[Session ${sessionId}] Clicking: ${selector}`);
        await session.page.click(selector, { timeout });
        res.json({ success: true });
    } catch (error) {
        console.error(`[Session ${sessionId}] Click failed:`, error.message);
        res.status(500).json({ error: error.message });
    }
});

// Fill a form field
app.post('/fill', async (req, res) => {
    const { sessionId, selector, value, timeout = 10000 } = req.body;

    const session = sessions.get(sessionId);
    if (!session) {
        return res.status(404).json({ error: 'Session not found' });
    }

    try {
        console.log(`[Session ${sessionId}] Filling: ${selector}`);
        await session.page.fill(selector, value, { timeout });
        res.json({ success: true });
    } catch (error) {
        console.error(`[Session ${sessionId}] Fill failed:`, error.message);
        res.status(500).json({ error: error.message });
    }
});

// Wait for a selector
app.post('/wait-for-selector', async (req, res) => {
    const { sessionId, selector, timeout = 30000, state = 'visible' } = req.body;

    const session = sessions.get(sessionId);
    if (!session) {
        return res.status(404).json({ error: 'Session not found' });
    }

    try {
        console.log(`[Session ${sessionId}] Waiting for: ${selector}`);
        await session.page.waitForSelector(selector, { timeout, state });
        res.json({ success: true });
    } catch (error) {
        console.error(`[Session ${sessionId}] Wait failed:`, error.message);
        res.status(500).json({ error: error.message, timeout: true });
    }
});

// Take a screenshot
app.post('/screenshot', async (req, res) => {
    const { sessionId, path: screenshotPath, fullPage = false } = req.body;

    const session = sessions.get(sessionId);
    if (!session) {
        return res.status(404).json({ error: 'Session not found' });
    }

    try {
        console.log(`[Session ${sessionId}] Taking screenshot: ${screenshotPath}`);

        // Ensure directory exists
        const dir = path.dirname(screenshotPath);
        if (!fs.existsSync(dir)) {
            fs.mkdirSync(dir, { recursive: true });
        }

        await session.page.screenshot({ path: screenshotPath, fullPage });
        res.json({ success: true, path: screenshotPath });
    } catch (error) {
        console.error(`[Session ${sessionId}] Screenshot failed:`, error.message);
        res.status(500).json({ error: error.message });
    }
});

// Get text content from an element
app.post('/get-text', async (req, res) => {
    const { sessionId, selector, timeout = 10000 } = req.body;

    const session = sessions.get(sessionId);
    if (!session) {
        return res.status(404).json({ error: 'Session not found' });
    }

    try {
        console.log(`[Session ${sessionId}] Getting text: ${selector}`);
        const element = await session.page.waitForSelector(selector, { timeout });
        const text = await element.textContent();
        res.json({ success: true, text: text || '' });
    } catch (error) {
        console.error(`[Session ${sessionId}] Get text failed:`, error.message);
        res.status(500).json({ error: error.message });
    }
});

// Get console logs
app.post('/get-console-logs', (req, res) => {
    const { sessionId } = req.body;

    const session = sessions.get(sessionId);
    if (!session) {
        return res.status(404).json({ error: 'Session not found' });
    }

    res.json({ success: true, logs: session.consoleLogs });
});

// Get network logs
app.post('/get-network-logs', (req, res) => {
    const { sessionId } = req.body;

    const session = sessions.get(sessionId);
    if (!session) {
        return res.status(404).json({ error: 'Session not found' });
    }

    res.json({ success: true, logs: session.networkLogs });
});

// Select from dropdown
app.post('/select', async (req, res) => {
    const { sessionId, selector, value, timeout = 10000 } = req.body;

    const session = sessions.get(sessionId);
    if (!session) {
        return res.status(404).json({ error: 'Session not found' });
    }

    try {
        console.log(`[Session ${sessionId}] Selecting: ${selector} = ${value}`);
        await session.page.selectOption(selector, value, { timeout });
        res.json({ success: true });
    } catch (error) {
        console.error(`[Session ${sessionId}] Select failed:`, error.message);
        res.status(500).json({ error: error.message });
    }
});

// Check if element exists
app.post('/element-exists', async (req, res) => {
    const { sessionId, selector } = req.body;

    const session = sessions.get(sessionId);
    if (!session) {
        return res.status(404).json({ error: 'Session not found' });
    }

    try {
        const element = await session.page.$(selector);
        res.json({ success: true, exists: element !== null });
    } catch (error) {
        res.json({ success: true, exists: false });
    }
});

// Get current URL
app.post('/get-url', (req, res) => {
    const { sessionId } = req.body;

    const session = sessions.get(sessionId);
    if (!session) {
        return res.status(404).json({ error: 'Session not found' });
    }

    res.json({ success: true, url: session.page.url() });
});

// Press key
app.post('/press', async (req, res) => {
    const { sessionId, key } = req.body;

    const session = sessions.get(sessionId);
    if (!session) {
        return res.status(404).json({ error: 'Session not found' });
    }

    try {
        console.log(`[Session ${sessionId}] Pressing key: ${key}`);
        await session.page.keyboard.press(key);
        res.json({ success: true });
    } catch (error) {
        console.error(`[Session ${sessionId}] Press failed:`, error.message);
        res.status(500).json({ error: error.message });
    }
});

// Wait for navigation
app.post('/wait-for-navigation', async (req, res) => {
    const { sessionId, timeout = 30000 } = req.body;

    const session = sessions.get(sessionId);
    if (!session) {
        return res.status(404).json({ error: 'Session not found' });
    }

    try {
        console.log(`[Session ${sessionId}] Waiting for navigation`);
        await session.page.waitForLoadState('networkidle', { timeout });
        res.json({ success: true, url: session.page.url() });
    } catch (error) {
        console.error(`[Session ${sessionId}] Wait for navigation failed:`, error.message);
        res.status(500).json({ error: error.message });
    }
});

// Cleanup stale sessions (older than 30 minutes)
setInterval(() => {
    const now = new Date();
    const maxAge = 30 * 60 * 1000; // 30 minutes

    for (const [sessionId, session] of sessions) {
        if (now - session.createdAt > maxAge) {
            console.log(`[Session ${sessionId}] Cleaning up stale session`);
            session.close().catch(console.error);
            sessions.delete(sessionId);
        }
    }
}, 60000); // Check every minute

// Graceful shutdown
process.on('SIGTERM', async () => {
    console.log('Received SIGTERM, closing all sessions...');
    for (const [sessionId, session] of sessions) {
        await session.close().catch(console.error);
    }
    process.exit(0);
});

const PORT = process.env.PORT || 3000;

app.listen(PORT, '0.0.0.0', () => {
    console.log(`Playwright microservice running on port ${PORT}`);
    console.log('Available endpoints:');
    console.log('  GET  /health');
    console.log('  POST /session/create');
    console.log('  POST /session/close');
    console.log('  POST /navigate');
    console.log('  POST /click');
    console.log('  POST /fill');
    console.log('  POST /wait-for-selector');
    console.log('  POST /screenshot');
    console.log('  POST /get-text');
    console.log('  POST /get-console-logs');
    console.log('  POST /get-network-logs');
    console.log('  POST /select');
    console.log('  POST /element-exists');
    console.log('  POST /get-url');
    console.log('  POST /press');
    console.log('  POST /wait-for-navigation');
});
