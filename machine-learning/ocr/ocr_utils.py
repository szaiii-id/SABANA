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

_SUBDOMAIN_RE = re.compile(r'[a-z0-9](?:[a-z0-9.-]{0,61}[a-z0-9])?')
_URL_PART_RE = re.compile(r"[A-Za-z0-9._~!$&'()*+,;=:@/%?\-]*")


def resolve_image_url(url: str) -> str:
    """Validasi URL gambar dan bangun ulang dengan otoritas yang dipin.

    Skema dan host diambil dari allowlist modul ini, bukan dari pemanggil;
    hanya path dan query yang dipertahankan (setelah lolos allowlist
    karakter). Dengan begitu urlopen() tidak pernah bisa diarahkan ke host
    internal, userinfo, atau port kustom.
    """
    parsed = urlparse(url)
    hostname = (parsed.hostname or '').lower()

    if not hostname:
        raise ValueError('URL tidak valid')

    host = None
    for domain in ALLOWED_DOMAINS:
        if hostname == domain:
            host = domain
            break

        suffix = '.' + domain
        if hostname.endswith(suffix):
            subdomain = hostname[:-len(suffix)]
            if not _SUBDOMAIN_RE.fullmatch(subdomain):
                break
            host = subdomain + suffix
            break

    if host is None:
        raise ValueError(f'Domain {hostname} tidak diizinkan')

    path = parsed.path or '/'
    if not _URL_PART_RE.fullmatch(path) or not _URL_PART_RE.fullmatch(parsed.query):
        raise ValueError('URL mengandung karakter yang tidak diizinkan')

    return 'https://' + host + path + (('?' + parsed.query) if parsed.query else '')


def validate_image_url(url: str) -> str:
    """Validasi URL gambar terhadap whitelist domain (SSRF guard)."""
    return resolve_image_url(url)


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
