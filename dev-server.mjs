import { createServer } from 'node:http';
import { createReadStream, existsSync, statSync } from 'node:fs';
import { extname, join, normalize, resolve, sep } from 'node:path';
import { fileURLToPath } from 'node:url';

const APP_DIR = resolve(fileURLToPath(new URL('.', import.meta.url)), 'PharmaVerify AI Packaging Verification');
const PORT = Number(process.env.PORT) || 3000;

const MIME = {
  '.html': 'text/html; charset=utf-8',
  '.js': 'text/javascript; charset=utf-8',
  '.css': 'text/css; charset=utf-8',
  '.json': 'application/json; charset=utf-8',
  '.png': 'image/png',
  '.jpg': 'image/jpeg',
  '.jpeg': 'image/jpeg',
  '.svg': 'image/svg+xml',
  '.ico': 'image/x-icon',
  '.woff2': 'font/woff2',
};

// Never expose backend source, SQL dumps, model weights, or credentials.
const BLOCKED_EXTENSIONS = new Set(['.php', '.py', '.pyc', '.sql', '.h5', '.keras', '.traineddata', '.txt']);

function sendJson(res, status, body) {
  res.writeHead(status, { 'Content-Type': 'application/json; charset=utf-8', 'Cache-Control': 'no-store' });
  res.end(JSON.stringify(body));
}

const server = createServer((req, res) => {
  const url = new URL(req.url ?? '/', 'http://localhost');
  const pathname = decodeURIComponent(url.pathname);

  // PHP is not available in this environment; mirror the error shape the PHP APIs use.
  if (pathname.startsWith('/api/')) {
    return sendJson(res, 503, {
      ok: false,
      error: 'PHP/MySQL backend is not available in this preview environment.',
    });
  }

  const relative = pathname === '/' ? 'index.html' : pathname.replace(/^\/+/, '');
  const filePath = normalize(join(APP_DIR, relative));

  if (filePath !== APP_DIR && !filePath.startsWith(APP_DIR + sep)) {
    res.writeHead(403).end('Forbidden');
    return;
  }

  const ext = extname(filePath).toLowerCase();
  if (BLOCKED_EXTENSIONS.has(ext) || !existsSync(filePath) || !statSync(filePath).isFile()) {
    res.writeHead(404, { 'Content-Type': 'text/plain; charset=utf-8' }).end('Not found');
    return;
  }

  res.writeHead(200, {
    'Content-Type': MIME[ext] ?? 'application/octet-stream',
    'Cache-Control': 'no-cache',
    'X-Content-Type-Options': 'nosniff',
  });
  createReadStream(filePath).pipe(res);
});

server.listen(PORT, '0.0.0.0', () => {
  console.log(`PharmaVerify dev server on http://localhost:${PORT} serving ${APP_DIR}`);
});
