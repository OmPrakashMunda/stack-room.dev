require('dotenv').config();
const express    = require('express');
const path       = require('path');
const fs         = require('fs');
const multer     = require('multer');
const { randomUUID } = require('crypto');
const { GoogleGenerativeAI } = require('@google/generative-ai');

const app  = express();
const PORT = process.env.PORT || 6969;

// ── Gemini client ───────────────────────────────────────────────
if (!process.env.GEMINI_API_KEY) {
  console.error('[FATAL] GEMINI_API_KEY is not set in .env');
  process.exit(1);
}
const genAI = new GoogleGenerativeAI(process.env.GEMINI_API_KEY);

// ── Uploads dir ────────────────────────────────────────────────
const UPLOAD_ROOT = path.join(__dirname, 'uploads');
if (!fs.existsSync(UPLOAD_ROOT)) fs.mkdirSync(UPLOAD_ROOT, { recursive: true });

// ═══════════════════════════════════════════════════════════════
// CORS — everything handled here, Apache only proxies
// ═══════════════════════════════════════════════════════════════
const ALLOWED_ORIGINS = [
  'https://stack-room.dev',
  'https://www.stack-room.dev',
  'http://localhost',
  'http://localhost:3000',
  'http://127.0.0.1'
];

app.use((req, res, next) => {
  const origin    = req.headers.origin || '';
  const isAllowed = !origin || ALLOWED_ORIGINS.some(o => origin.startsWith(o));

  if (isAllowed) {
    res.setHeader('Access-Control-Allow-Origin',      origin || '*');
    res.setHeader('Access-Control-Allow-Credentials', 'true');
    res.setHeader('Access-Control-Allow-Methods',     'GET, POST, OPTIONS');
    res.setHeader('Access-Control-Allow-Headers',     'Content-Type, Authorization, Cookie, X-Requested-With');
    res.setHeader('Access-Control-Max-Age',           '86400');
  }

  if (req.method === 'OPTIONS') {
    return res.sendStatus(204);
  }

  next();
});

// ── Body parsing ───────────────────────────────────────────────
app.use(express.json({ limit: '2mb' }));

// ── Static uploads ─────────────────────────────────────────────
app.use('/uploads', express.static(UPLOAD_ROOT));

// ── Multer ─────────────────────────────────────────────────────
const storage = multer.diskStorage({
  destination: (req, file, cb) => cb(null, UPLOAD_ROOT),
  filename:    (req, file, cb) => {
    const ext  = path.extname(file.originalname);
    const name = path.basename(file.originalname, ext);
    cb(null, randomUUID() + '-' + name.replace(/[^a-zA-Z0-9._-]/g, '_') + ext);
  }
});

const upload = multer({
  storage,
  limits: { fileSize: 20 * 1024 * 1024 }, // 20 MB
  fileFilter: (req, file, cb) => {
    const blocked = [
      'application/x-msdownload',
      'application/x-sh',
      'application/x-bat'
    ];
    if (blocked.includes(file.mimetype)) {
      return cb(new Error(`File type not allowed: ${file.mimetype}`));
    }
    cb(null, true);
  }
});

// ═══════════════════════════════════════════════════════════════
// SSE helpers
// ═══════════════════════════════════════════════════════════════
const sseHeaders = (res) => {
  res.setHeader('Content-Type',      'text/event-stream');
  res.setHeader('Cache-Control',     'no-cache');
  res.setHeader('Connection',        'keep-alive');
  res.setHeader('X-Accel-Buffering', 'no');
  res.flushHeaders();
};
const sendChunk = (res, text) =>
  res.write(`data: ${JSON.stringify({ text })}\n\n`);
const sendDone = (res, full) => {
  res.write(`data: ${JSON.stringify({ done: true, full })}\n\n`);
  res.end();
};
const sendError = (res, msg) => {
  res.write(`data: ${JSON.stringify({ error: msg })}\n\n`);
  res.end();
};

// ═══════════════════════════════════════════════════════════════
// Gemini streaming wrapper
// ═══════════════════════════════════════════════════════════════
const streamGemini = async ({
  res,
  modelName = 'gemini-2.5-pro',
  systemInstruction = null,
  contents = []
}) => {
  let full = '';
  try {
    const modelConfig = { model: modelName };
    if (systemInstruction) {
      modelConfig.systemInstruction = systemInstruction;
    }

    const model  = genAI.getGenerativeModel(modelConfig);
    const result = await model.generateContentStream({ contents });

    for await (const chunk of result.stream) {
      const text = chunk.text();
      if (text) {
        full += text;
        sendChunk(res, text);
      }
    }

    sendDone(res, full);
  } catch (e) {
    const msg = e?.message || 'Unknown AI error';
    console.error('[streamGemini]', msg);

    if (msg.includes('429')) {
      sendError(res, 'Rate limit reached. Please wait and try again.');
    } else if (msg.includes('400')) {
      sendError(res, 'Invalid request sent to AI.');
    } else if (msg.includes('503')) {
      sendError(res, 'AI service is temporarily unavailable.');
    } else {
      sendError(res, 'AI failed. Please try again.');
    }
  }
  return full;
};

// ═══════════════════════════════════════════════════════════════
// Fire-and-forget save (optional; backend may reject unauth)
// ═══════════════════════════════════════════════════════════════
const saveToBackend = (url, cookie, body) => {
  fetch(url, {
    method:  'POST',
    headers: {
      'Content-Type': 'application/json',
      Cookie:         cookie || ''
    },
    body: JSON.stringify(body)
  }).catch(e => console.error(`[saveToBackend] ${url}`, e.message));
};

// ═══════════════════════════════════════════════════════════════
// Routes
// ═══════════════════════════════════════════════════════════════

// Health
app.get('/health', (req, res) => {
  res.json({ status:'ok', port:PORT, ts:new Date().toISOString() });
});

// File upload — NO AUTH (hackathon)
app.post('/files/upload', async (req, res) => {
  await new Promise((resolve) => {
    upload.array('files', 5)(req, res, (err) => {
      if (err instanceof multer.MulterError) {
        if (err.code === 'LIMIT_FILE_SIZE') {
          res.status(413).json({ error: 'File too large. Max 20MB per file.' });
        } else if (err.code === 'LIMIT_FILE_COUNT') {
          res.status(422).json({ error: 'Too many files. Max 5 at once.' });
        } else {
          res.status(422).json({ error: `Upload error: ${err.message}` });
        }
        return resolve();
      }
      if (err) {
        res.status(422).json({ error: err.message });
        return resolve();
      }
      resolve();
    });
  });

  if (res.headersSent) return;

  if (!req.files || !req.files.length) {
    return res.status(422).json({ error: 'No files received.' });
  }

  const files = req.files.map(f => ({
    name: f.originalname,
    url:  `https://backend.stack-room.dev/uploads/${encodeURIComponent(path.basename(f.path))}`,
    type: f.mimetype,
    size: f.size
  }));

  res.json({ files });
});

// Group @ai — NO AUTH
app.post('/ai/group', async (req, res) => {
  const { query } = req.body;
  if (!query?.trim())       return res.status(422).json({ error: 'query is required' });
  if (query.length > 4000)  return res.status(422).json({ error: 'query too long (max 4000 chars)' });

  sseHeaders(res);

  await streamGemini({
    res,
    contents: [{
      role:  'user',
      parts: [{ text:
        `You are Stack AI, a coding assistant embedded in a developer chat room.\n` +
        `Developer asks: ${query}\n\n` +
        `Be concise. Use markdown. Wrap ALL code in fenced code blocks with language tags (e.g. \`\`\`javascript).`
      }]
    }]
  });
});

// Private AI chat — NO AUTH
app.post('/ai/private', async (req, res) => {
  const { message, history = [], room_id } = req.body;
  if (!message?.trim())       return res.status(422).json({ error: 'message is required' });
  if (message.length > 8000)  return res.status(422).json({ error: 'message too long (max 8000 chars)' });
  if (!Array.isArray(history)) return res.status(422).json({ error: 'history must be an array' });

  const contents = [
    ...history.slice(-10).map(h => ({
      role:  h.role === 'model' ? 'model' : 'user',
      parts: [{ text: String(h.content || '') }]
    })),
    { role: 'user', parts: [{ text: message }] }
  ];

  sseHeaders(res);

  const full = await streamGemini({
    res,
    systemInstruction:
      'You are Stack AI, a private coding assistant for developers. ' +
      'Be concise. Use markdown and fenced code blocks with language tags.',
    contents
  });

  if (full && room_id) {
    saveToBackend(
      'https://stack-room.dev/api/ai/private/save/',
      req.headers.cookie,
      { room_id, message, reply: full }
    );
  }
});

// Code verdict — NO AUTH
app.post('/ai/verdict', async (req, res) => {
  const { code, language = 'plaintext', message_id } = req.body;
  if (!code?.trim())       return res.status(422).json({ error: 'code is required' });
  if (code.length > 20000) return res.status(422).json({ error: 'code too long (max 20000 chars)' });

  sseHeaders(res);

  const full = await streamGemini({
    res,
    contents: [{
      role: 'user',
      parts: [{ text:
        `You are an expert code reviewer. Review the following ${language} code:\n\n` +
        `\`\`\`${language}\n${code}\n\`\`\`\n\n` +
        `Provide:\n` +
        `1. **Summary** — what the code does\n` +
        `2. **Issues** — bugs, bad practices, security problems\n` +
        `3. **Suggestions** — improvements with corrected code snippets\n` +
        `4. **Rating** — score out of 10 with brief reason\n\n` +
        `Be concise. Use markdown.`
      }]
    }]
  });

  if (full && message_id) {
    saveToBackend(
      'https://stack-room.dev/api/ai/verdict/save/',
      req.headers.cookie,
      { message_id, verdict: full }
    );
  }
});

// Verdict follow-up — NO AUTH
app.post('/ai/verdict/reply', async (req, res) => {
  const { content, verdict_context = '', thread_history = [] } = req.body;
  if (!content?.trim())          return res.status(422).json({ error: 'content is required' });
  if (content.length > 4000)     return res.status(422).json({ error: 'content too long (max 4000 chars)' });
  if (!Array.isArray(thread_history)) return res.status(422).json({ error: 'thread_history must be an array' });

  const contents = [
    {
      role:  'user',
      parts: [{ text:
        `You previously reviewed code. Here is your verdict:\n\n${verdict_context}\n\n` +
        `Answer follow-up questions about this code concisely using markdown.`
      }]
    },
    {
      role:  'model',
      parts: [{ text: "Understood. I'll answer follow-ups about this code review." }]
    },
    ...thread_history.slice(-8).map(h => ({
      role:  h.role === 'ai' ? 'model' : 'user',
      parts: [{ text: String(h.content || '') }]
    })),
    { role: 'user', parts: [{ text: content }] }
  ];

  sseHeaders(res);
  await streamGemini({ res, contents });
});

// 404
app.use((req, res) => {
  res.status(404).json({ error: `Route not found: ${req.method} ${req.path}` });
});

// Error handler
app.use((err, req, res, next) => {
  console.error('[Unhandled]', err.message);
  if (!res.headersSent) {
    res.status(500).json({ error: 'Internal server error' });
  }
});

// Start
app.listen(PORT, () => {
  console.log(`✅ Stack AI backend (no-auth hackathon mode) running on port ${PORT}`);
});
