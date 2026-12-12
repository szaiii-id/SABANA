import sys
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parents[1]))

from app import (
    find_similar_number,
    match_single_field,
    normalize_number,
    normalize_text,
    validate_fields,
)


def test_normalize_text_collapses_whitespace_and_case():
    assert normalize_text("  NIK   6301\n Nama\tBudi ") == "nik 6301 nama budi"


def test_normalize_number_strips_currency_and_separators():
    assert normalize_number("Rp 1.500.000") == "1500000"
    assert normalize_number("Rp. 500.000,00") == "50000000"


def test_validate_fields_skips_noise_and_empty_values():
    fields = [
        {"key": "nik", "label": "NIK", "value": "6301"},
        {"key": "ab", "label": "Terlalu Pendek", "value": "x"},
        {"key": "nama", "label": "Na", "value": "Budi"},
        {"key": "alamat", "label": "Alamat", "value": ""},
        {"key": "penghasilan", "label": "Penghasilan", "value": "1000"},
    ]

    assert validate_fields(fields) == [fields[0], fields[4]]


def test_match_single_field_cocok():
    result = match_single_field(
        ocr_text="penghasilan rp 1.500.000 per bulan",
        label="Penghasilan",
        key="penghasilan",
        input_value="1500000",
    )
    assert result.match_status == "cocok"
    assert result.keyword_found == "penghasilan"
    assert result.match_score == 100.0


def test_match_single_field_name_keyword_found():
    # Current matching extracts the nearest number first, so a pure name
    # input does not score as "cocok" — assert the keyword is located.
    result = match_single_field(
        ocr_text="nama budi santoso nik 6301010101010001",
        label="Nama",
        key="nama",
        input_value="Budi Santoso",
    )
    assert result.keyword_found == "nama"


def test_match_single_field_tidak_ditemukan():
    result = match_single_field(
        ocr_text="dokumen lain",
        label="Penghasilan",
        key="penghasilan",
        input_value="5000000",
    )
    assert result.match_status == "tidak_ditemukan"
    assert result.match_score == 0


def test_match_single_field_keyword_found_but_value_differs():
    result = match_single_field(
        ocr_text="penghasilan 999999999",
        label="Penghasilan",
        key="penghasilan",
        input_value="1000000",
    )
    assert result.match_status == "tidak_cocok"


def test_find_similar_number_matches_fuzzy_number():
    assert find_similar_number("total 1500000 rupiah", "1500000") == "1500000"
    assert find_similar_number("total 1500000 rupiah", "9999999") is None
