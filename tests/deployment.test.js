import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
import test from 'node:test';
import bookingHandler from '../api/booking.js';

function mockResponse() {
  return {
    headers: {},
    statusCode: null,
    body: null,
    setHeader(name, value) {
      this.headers[name] = value;
    },
    status(code) {
      this.statusCode = code;
      return this;
    },
    json(body) {
      this.body = body;
      return this;
    },
  };
}

test('static entry page contains no PHP or legacy booking route', async () => {
  const html = await readFile(new URL('../public/index.html', import.meta.url), 'utf8');
  assert.doesNotMatch(html, /<\?php|<\?=/);
  assert.doesNotMatch(html, /booking\.php|index\.php/);
  assert.match(html, /action="\/api\/booking"/);
});

test('booking endpoint rejects methods other than POST', () => {
  const res = mockResponse();
  bookingHandler({ method: 'GET' }, res);

  assert.equal(res.statusCode, 405);
  assert.equal(res.headers.Allow, 'POST');
});

test('booking endpoint reports that integrations are not configured', () => {
  const res = mockResponse();
  bookingHandler({ method: 'POST' }, res);

  assert.equal(res.statusCode, 503);
  assert.equal(res.body.ok, false);
  assert.match(res.body.message, /not configured/i);
});
