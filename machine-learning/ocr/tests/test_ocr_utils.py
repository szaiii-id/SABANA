import sys
from pathlib import Path

import pytest

sys.path.insert(0, str(Path(__file__).resolve().parents[1]))

from ocr_utils import extract_value, match_field, resolve_image_url, validate_image_url


@pytest.mark.parametrize(
    "url",
    [
        "https://res.cloudinary.com/demo/image.jpg",
        "https://storage.googleapis.com/bucket/ktp.jpg",
        "https://s3.amazonaws.com/bucket/ktp.jpg",
        "https://images.res.cloudinary.com/x.jpg",
    ],
)
def test_validate_image_url_allows_whitelisted_domains(url):
    assert validate_image_url(url) == url


@pytest.mark.parametrize(
    "url",
    [
        "https://example.com/x.jpg",
        "http://localhost/x.jpg",
        "http://127.0.0.1/x.jpg",
        "http://sabana_ocr:5001/health",
        "https://res.cloudinary.com.evil.example/x.jpg",
        "not-a-url",
        "",
    ],
)
def test_validate_image_url_rejects_untrusted_hosts(url):
    with pytest.raises(ValueError):
        validate_image_url(url)


def test_resolve_image_url_pins_scheme_and_drops_userinfo_and_port():
    resolved = resolve_image_url(
        "http://user:pass@res.cloudinary.com:8443/demo/image.jpg?sig=abc"
    )

    assert resolved == "https://res.cloudinary.com/demo/image.jpg?sig=abc"


def test_resolve_image_url_keeps_allowed_subdomains():
    url = "https://images.res.cloudinary.com/x.jpg"

    assert resolve_image_url(url) == url


def test_resolve_image_url_rejects_unsafe_path_characters():
    with pytest.raises(ValueError):
        resolve_image_url("https://res.cloudinary.com/a b.jpg")


def test_match_field_found():
    result = match_field("NIK 6301010101010001 Nama Budi", "NIK")
    assert result["match"] is True
    assert result["keyword_found"] == "nik"
    assert result["value"] == "6301010101010001"


def test_match_field_not_found():
    result = match_field("Dokumen lain sama sekali", "Penghasilan")
    assert result == {
        "label": "Penghasilan",
        "keyword_found": None,
        "value": None,
        "match": False,
    }


def test_match_field_ignores_short_keywords():
    result = match_field("KK 123", "KK")
    assert result["match"] is False


def test_extract_value_missing_keyword_returns_none():
    assert extract_value("teks tanpa kata kunci", "penghasilan") is None


def test_extract_value_returns_following_words_for_text():
    assert extract_value("Nama Lengkap Budi Santoso", "Nama") == "Lengkap Budi Santoso"
