"""Pure helpers for the OCR service (no EasyOCR/DOM/network dependencies)."""

import re
from typing import Optional
from urllib.parse import urlparse

# Whitelist domain untuk mencegah SSRF. Host internal (localhost, service
# Docker, dsb.) sengaja TIDAK termasuk: URL gambar harus berasal dari
# penyimpanan publik yang memakai signed/secure URL.
ALLOWED_DOMAINS = [
    'res.cloudinary.com',
    'storage.googleapis.com',
    's3.amazonaws.com',
]


def validate_image_url(url: str) -> str:
    """Validasi URL gambar terhadap whitelist domain (SSRF guard)."""
    parsed = urlparse(url)
    hostname = parsed.hostname

    if not hostname:
        raise ValueError('URL tidak valid')

    is_allowed = any(
        hostname == domain or hostname.endswith('.' + domain)
        for domain in ALLOWED_DOMAINS
    )

    if not is_allowed:
        raise ValueError(f'Domain {hostname} tidak diizinkan')

    return url


def match_field(ocr_text: str, field_label: str) -> dict:
    """Cari nilai di teks OCR berdasarkan label field."""
    keywords = field_label.lower().split()

    for keyword in keywords:
        if len(keyword) >= 3 and keyword in ocr_text.lower():
            value = extract_value(ocr_text, keyword)
            return {
                "label": field_label,
                "keyword_found": keyword,
                "value": value,
                "match": True
            }

    return {
        "label": field_label,
        "keyword_found": None,
        "value": None,
        "match": False
    }


def extract_value(text: str, keyword: str) -> Optional[str]:
    """Ambil teks/angka di sekitar keyword."""
    idx = text.lower().find(keyword.lower())
    if idx == -1:
        return None

    # Ambil 50 karakter setelah keyword
    snippet = text[idx:idx + 50]

    # Cari angka (untuk field numerik)
    numbers = re.findall(r'[\d.,]+', snippet)
    if numbers:
        return numbers[0]

    # Cari teks (untuk field nama, alamat)
    words = snippet.split()
    if len(words) > 1:
        return " ".join(words[1:4])

    return snippet.strip()
