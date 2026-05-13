import express from 'express';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { buildAutopsy } from './birdeye';
import type { ChainId } from '../src/types';

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const root = path.resolve(__dirname, '..');
const app = express();
const port = Number(process.env.PORT ?? 8787);
const supportedChains: ChainId[] = ['solana', 'bsc', 'monad'];

app.use(express.json());

app.get('/api/health', (_request, response) => {
  response.json({
    ok: true,
    hasBirdeyeKey: Boolean(process.env.BIRDEYE_API_KEY),
    timestamp: new Date().toISOString()
  });
});

app.get('/api/autopsy', async (request, response) => {
  const requestedChain = typeof request.query.chain === 'string' ? request.query.chain : 'solana';
  const chain = supportedChains.includes(requestedChain as ChainId) ? (requestedChain as ChainId) : 'solana';
  const limit = Math.min(Math.max(Number(request.query.limit ?? 6), 3), 10);
  const payload = await buildAutopsy(chain, limit);
  response.json(payload);
});

app.get('/api/radar', async (request, response) => {
  const requestedChain = typeof request.query.chain === 'string' ? request.query.chain : 'solana';
  const chain = supportedChains.includes(requestedChain as ChainId) ? (requestedChain as ChainId) : 'solana';
  const payload = await buildAutopsy(chain, 6);
  response.json(payload);
});

if (process.env.NODE_ENV === 'production') {
  app.use(express.static(path.join(root, 'dist')));
  app.get(/.*/, (_request, response) => {
    response.sendFile(path.join(root, 'dist/index.html'));
  });
}

app.listen(port, () => {
  console.log(`Launch Autopsy API listening on http://localhost:${port}`);
});
