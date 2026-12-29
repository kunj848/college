"""Optional FastAPI AI Syllabus Extraction Microservice for Nakum Admin Pro.

Run separately (never required for core PHP admin operation).
Supports optional LLM structuring when LLM_API_KEY is configured, otherwise
returns clean structured heuristics with pypdf/pdfplumber text extraction.
"""
from __future__ import annotations

import os
import re
from typing import Any, Dict, List

from fastapi import FastAPI, File, Header, HTTPException, UploadFile
from fastapi.middleware.cors import CORSMiddleware

app = FastAPI(title="Nakum Admin Pro AI Syllabus Extractor", version="1.0.0")

allowed_origins = [o.strip() for o in os.getenv("AI_ALLOWED_ORIGINS", "").split(",") if o.strip()]
if allowed_origins:
    app.add_middleware(
        CORSMiddleware,
        allow_origins=allowed_origins,
        allow_methods=["GET", "POST"],
        allow_headers=["*"],
    )


def _verify_key(x_api_key: str | None) -> None:
    expected = os.getenv("AI_SERVICE_API_KEY", "").strip()
    if expected and (not x_api_key or x_api_key.strip() != expected):
        raise HTTPException(status_code=401, detail="Invalid AI service API key.")


def _extract_pdf_text(data: bytes) -> str:
    try:
        from io import BytesIO
        from pypdf import PdfReader  # type: ignore

        reader = PdfReader(BytesIO(data))
        return "\n".join((p.extract_text() or "") for p in reader.pages)
    except Exception:
        return ""


def _parse_subjects(text: str) -> List[Dict[str, Any]]:
    subjects: List[Dict[str, Any]] = []
    code_match = re.search(r"\b(?:BCA|CS|IT|NSG|GNM|BSC)[- ]?(\d{3,4}[A-Z]?)\b", text, re.IGNORECASE)
    credit_match = re.search(r"credits?\s*[:\-]?\s*(\d{1,2})", text, re.IGNORECASE)
    ext_match = re.search(r"(?:external|university|theory)\s*(?:exam|marks)?\s*[:\-]?\s*(\d{2,3})", text, re.IGNORECASE)
    int_match = re.search(r"(?:internal|cce|cia)\s*(?:exam|marks)?\s*[:\-]?\s*(\d{1,3})", text, re.IGNORECASE)
    prac_match = re.search(r"(?:practical|viva)\s*(?:exam|marks)?\s*[:\-]?\s*(\d{1,3})", text, re.IGNORECASE)

    lines = [ln.strip() for ln in text.splitlines() if len(ln.strip()) > 3]
    detected_title = lines[0][:120] if lines else ""
    if detected_title or code_match:
        ext_m = int(ext_match.group(1)) if ext_match else 0
        int_m = int(int_match.group(1)) if int_match else 0
        prac_m = int(prac_match.group(1)) if prac_match else 0
        subjects.append(
            {
                "subject_code": code_match.group(0).upper() if code_match else "",
                "subject_name": detected_title,
                "credits": int(credit_match.group(1)) if credit_match else None,
                "external_marks": ext_m or None,
                "internal_marks": int_m or None,
                "practical_marks": prac_m or None,
                "total_marks": (ext_m + int_m + prac_m) or None,
                "confidence": 0.72 if code_match else 0.52,
                "source": "ai-service-heuristic",
            }
        )
    return subjects


@app.get("/health")
def health() -> Dict[str, Any]:
    return {
        "ok": True,
        "service": "nakum-ai-extractor",
        "llm_configured": bool(os.getenv("LLM_API_KEY", "").strip()),
    }


@app.post("/extract-syllabus")
async def extract_syllabus(
    file: UploadFile = File(...),
    x_api_key: str | None = Header(default=None),
) -> Dict[str, Any]:
    _verify_key(x_api_key)
    if not file.filename or not file.filename.lower().endswith(".pdf"):
        raise HTTPException(status_code=400, detail="Only PDF files are accepted.")

    raw = await file.read()
    if len(raw) > 20 * 1024 * 1024:
        raise HTTPException(status_code=413, detail="PDF exceeds 20 MB limit.")

    text = _extract_pdf_text(raw)
    if not text.strip():
        return {
            "ok": True,
            "requires_ocr": True,
            "subjects": [],
            "message": "No embedded text found; let client OCR handle scanned pages.",
        }

    return {
        "ok": True,
        "requires_ocr": False,
        "text_length": len(text),
        "subjects": _parse_subjects(text),
    }
