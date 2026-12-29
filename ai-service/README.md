# Optional AI Syllabus Extraction Microservice

This standalone FastAPI service is **completely optional**. Nakum Admin Pro runs full syllabus extraction out-of-the-box using its built-in PHP parser, PDF.js text layer, and Tesseract.js OCR engine with zero Python dependency.

## When to Enable
Enable `ai-service/` only if you deploy Nakum Admin Pro on a VPS/cloud host and want centralized Python PDF extraction (or an optional LangChain/LLM provider).

## Local Run
```bash
python -m venv .venv
.venv/bin/pip install -r requirements.txt
export AI_SERVICE_API_KEY="replace-with-random-secret"
uvicorn main:app --host 0.0.0.0 --port 8090
```

## Connecting to PHP Backend
Configure these variables in the main project `.env`:
```env
AI_SERVICE_URL=https://your-private-ai-service.example.com
AI_SERVICE_API_KEY=replace-with-random-secret
```
When `AI_SERVICE_URL` is unset or unreachable (8s timeout), `api/syllabus-extract.php` automatically falls back to the built-in PHP extractor.
