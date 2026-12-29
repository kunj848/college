# WhatsApp Admission Inquiry Integration & Setup Guide

**N.D. Nakum Nursing & B.C.A. College**  
**WhatsApp Receiving Number:** `+91 9512688910` (`919512688910`)  
**Campus Address:** Nesda Road, Sihor, Bhavnagar, Gujarat

---

## 1. Operational Modes (Zero Database Required)

### Mode B — WhatsApp Click-to-Chat (Active by Default)
When WhatsApp Business Cloud API credentials are not configured:
1. Client-side validation checks Full Name (English/Gujarati), City, normalized 10-digit Indian Mobile (`^[6-9][0-9]{9}$`), Department (`BCA` or `Nursing`), conditional Nursing Course, optional message (`max 240`), and consent.
2. Formats a clean structured message with current Indian Standard Time (`Asia/Kolkata` `DD-MM-YYYY`, `hh:mm A`).
3. Redirects via `https://wa.me/919512688910?text=...` so the applicant taps **Send** inside WhatsApp Web or Mobile App, with a manual fallback button preserved on screen.

### Mode A — Automatic WhatsApp Cloud API (Meta Graph API)
When `WA_TOKEN` and `WA_PHONE_ID` are configured securely on the server:
1. Form submits JSON via `fetch()` with `X-CSRF-Token` to `api/send-admission-inquiry.php`.
2. PHP verifies CSRF, honeypot, rate limit, duplicate guard, and server-side allowlists.
3. PHP executes an HTTPS POST via cURL to `https://graph.facebook.com/{WA_VERSION}/{WA_PHONE_ID}/messages` using an **approved WhatsApp Business template** (`nakum_admission_inquiry`).
4. Only after Graph API returns HTTP 2xx **and** a valid `messages[0].id` does the UI acknowledge acceptance and reset the form.
5. On any API failure or timeout, student inputs stay preserved and the manual Click-to-Chat fallback button appears automatically.

---

## 2. Meta Business Template (`nakum_admission_inquiry`)

Create and approve this **Utility** template inside Meta WhatsApp Manager before enabling Mode A:

- **Template Name:** `nakum_admission_inquiry`
- **Language:** `en_US`
- **Body Text:**
```text
New admission inquiry received from N.D. Nakum College website.

Student Name: {{1}}
City: {{2}}
Contact Number: {{3}}
Department: {{4}}
Selected Course: {{5}}
Inquiry Message: {{6}}
Date: {{7}}
Time: {{8}}

Please contact the student for admission guidance.
```

---

## 3. Secure XAMPP / Production Configuration

1. Do **not** put `WA_TOKEN` inside JS, HTML, or public git commits.
2. Store credentials outside your public document root at:
   - `C:\xampp\htdocs\ndnakum-secrets\.env` (one folder above `ND.NAKUM.clg`), **or**
   - Set environment variables in Apache `httpd-vhosts.conf` (`SetEnv WA_TOKEN "..."`), **or**
   - For local testing only, copy `.env.example` to `.env` inside `ND.NAKUM.clg` (`.htaccess` denies HTTP access to `.env*` on Apache, and `.gitignore` excludes it).
3. Ensure PHP `curl`, `mbstring`, and `session` extensions are enabled in `php.ini` (verified enabled on PHP 8.1.25).
4. Keep `WA_PHONE_ID` registered to a WhatsApp Business Cloud API sender number **different** from receiver `919512688910`.
5. Set `WA_MESSAGE_TYPE=template` (default, business-initiated anytime using `nakum_admission_inquiry`) or `WA_MESSAGE_TYPE=text` (only valid if `+91 9512688910` has messaged the Cloud API test/sender number within the last 24 hours).

---

## 4. Verifying Locally on XAMPP
- Open `http://localhost:8080/ND.NAKUM.clg/index.php#admissions-inquiry`
- Without credentials configured: button reads **Continue to WhatsApp** and opens pre-filled `https://wa.me/919512688910?text=...`.
- With valid `WA_TOKEN` & `WA_PHONE_ID` configured: button reads **Send Admission Inquiry** and posts JSON to `api/send-admission-inquiry.php`.
