import http from 'node:http'; import fs from 'node:fs'; import path from 'node:path';
const root = import.meta.dirname, T = {'.html':'text/html','.js':'text/javascript','.mjs':'text/javascript','.json':'application/json','.png':'image/png','.webp':'image/webp','.css':'text/css','.woff2':'font/woff2','.bin':'application/octet-stream'};
http.createServer((q, r) => {
  const u = new URL(q.url, 'http://x');
  if (q.method === 'POST' && /^\/save\/[\w-]+\.(png|webp)$/.test(u.pathname)) {
    const b = []; q.on('data', c => b.push(c)); q.on('end', () => { fs.writeFileSync(path.join(root, 'out', path.basename(u.pathname)), Buffer.concat(b)); r.end('ok'); }); return;
  }
  const f = path.join(root, decodeURIComponent(u.pathname));
  if (!f.startsWith(root) || !fs.existsSync(f) || fs.statSync(f).isDirectory()) { r.writeHead(404); return r.end(); }
  r.writeHead(200, {'content-type': T[path.extname(f)] || 'application/octet-stream', 'cache-control': 'no-store'}); fs.createReadStream(f).pipe(r);
}).listen(8092, '127.0.0.1', () => console.log('aset di http://localhost:8092'));
