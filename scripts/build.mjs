import { createHash } from 'node:crypto';
import { cp, mkdir, readFile, rm, writeFile } from 'node:fs/promises';
import { dirname, resolve, sep } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = resolve(dirname(fileURLToPath(import.meta.url)), '..');
const output = resolve(root, 'dist');

if (!output.startsWith(`${root}${sep}`)) {
  throw new Error('Build output must remain inside the project directory.');
}

let html = await readFile(resolve(root, 'public', 'index.html'), 'utf8');
if (/^\uFEFF|<\?php|<\?=/.test(html)) {
  throw new Error('The static entry page contains a BOM or PHP template code.');
}

for (const asset of ['assets/css/style.css', 'assets/js/main.js']) {
  const contents = await readFile(resolve(root, asset));
  const version = createHash('sha256').update(contents).digest('hex').slice(0, 12);
  html = html.replace(
    new RegExp(`(${asset.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')}\\?v=)[^"]+`),
    `$1${version}`,
  );
}

await rm(output, { recursive: true, force: true });
await mkdir(output, { recursive: true });
await writeFile(resolve(output, 'index.html'), html);
await cp(resolve(root, 'assets'), resolve(output, 'assets'), { recursive: true });
