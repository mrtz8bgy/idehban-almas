#!/usr/bin/env python3
"""
Mock محلی سازگار با OpenAI — فقط برای «ضبط درخواستی که برنامه به Provider می‌فرستد».
این یک Provider واقعی نیست و موفقیت آن هیچ ادعایی درباره اتصال به OpenAI نیست.
  /v1/models            → فهرست ثابت
  /v1/chat/completions  → درخواست کامل در requests.jsonl ذخیره می‌شود؛ پاسخ: «MOCK-REPLY» + کدهای منبع یافت‌شده در context
  /v1/embeddings        → بردار قطعی (bag-of-words هش‌شده، ۲۵۶ بُعد، نرمال)
"""
import hashlib, json, math, os, re, ssl, sys
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer

LOG = os.environ.get("MOCK_LOG", "/var/tmp/xampp/mock/requests.jsonl")
DIM = 256

def vec(text):
    v = [0.0] * DIM
    for tok in re.findall(r"\w+", text.lower()):
        h = int(hashlib.md5(tok.encode()).hexdigest(), 16)
        v[h % DIM] += 1.0 if (h >> 8) % 2 else -1.0
    n = math.sqrt(sum(x * x for x in v)) or 1.0
    return [x / n for x in v]

class H(BaseHTTPRequestHandler):
    def _send(self, code, obj):
        b = json.dumps(obj, ensure_ascii=False).encode()
        self.send_response(code); self.send_header("Content-Type", "application/json"); self.send_header("Content-Length", str(len(b))); self.end_headers(); self.wfile.write(b)

    def _log(self, body):
        auth = self.headers.get("Authorization", "")
        with open(LOG, "a", encoding="utf-8") as f:
            f.write(json.dumps({"path": self.path, "auth_prefix": auth[:16], "body": body}, ensure_ascii=False) + "\n")

    def do_GET(self):
        if self.path.rstrip("/").endswith("/models"):
            self._log(None)
            return self._send(200, {"object": "list", "data": [{"id": "mock-chat-1", "object": "model", "owned_by": "mock"},
                                                               {"id": "mock-embed-1", "object": "model", "owned_by": "mock"}]})
        self._send(404, {"error": {"message": "not found"}})

    def do_POST(self):
        body = json.loads(self.rfile.read(int(self.headers.get("Content-Length", 0))) or b"{}")
        self._log(body)
        if self.path.endswith("/embeddings"):
            inputs = body.get("input", [])
            inputs = [inputs] if isinstance(inputs, str) else inputs
            return self._send(200, {"object": "list", "model": body.get("model"), "usage": {"prompt_tokens": 10 * len(inputs), "total_tokens": 10 * len(inputs)},
                                    "data": [{"object": "embedding", "index": i, "embedding": vec(t)} for i, t in enumerate(inputs)]})
        if self.path.endswith("/chat/completions"):
            ctx = json.dumps(body.get("messages", []), ensure_ascii=False)
            codes = sorted(set(re.findall(r"[A-Z]{3,}[A-Z]*\d{2}", ctx)))
            return self._send(200, {"id": "mock-1", "object": "chat.completion", "model": body.get("model") or "mock-chat-1",
                                    "choices": [{"index": 0, "finish_reason": "stop", "message": {"role": "assistant", "content": "MOCK-REPLY codes-in-context=" + ",".join(codes)}}],
                                    "usage": {"prompt_tokens": 100, "completion_tokens": 10, "total_tokens": 110}})
        self._send(404, {"error": {"message": "not found"}})

    def log_message(self, *a):
        pass

if __name__ == "__main__":
    port = int(sys.argv[1]) if len(sys.argv) > 1 else 8443
    srv = ThreadingHTTPServer(("127.0.0.1", port), H)
    ctx = ssl.SSLContext(ssl.PROTOCOL_TLS_SERVER); ctx.load_cert_chain(os.environ.get("MOCK_CERT", "/var/tmp/xampp/mock/srv.crt"), os.environ.get("MOCK_KEY", "/var/tmp/xampp/mock/srv.key"))
    srv.socket = ctx.wrap_socket(srv.socket, server_side=True)
    print(f"mock on https://localhost:{port}/v1", flush=True)
    srv.serve_forever()
