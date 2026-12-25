#!/usr/bin/env python3
"""Build data/equipment.json from the AssetHub Excel export."""

from __future__ import annotations

import json
import re
import zipfile
import xml.etree.ElementTree as ET
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
XLSX = ROOT / "equipment-RMO (4).xlsx"
OUT = ROOT / "data" / "equipment.json"
NS = {"m": "http://schemas.openxmlformats.org/spreadsheetml/2006/main"}
SKIP_SHEETS = {"Связи", "Жизненный цикл", "Обслуживание", "Облучатели"}
FORM_BRANCHES = [
    "Москва",
    "Санкт-Петербург",
    "Уфа",
    "Усть-Лабинск",
    "Казань",
    "Нижний Новгород",
    "Краснодар",
    "Сочи",
    "Каменск-Уральский",
]


def cell_val(cell: ET.Element) -> str:
    kind = cell.attrib.get("t")
    value = cell.find("m:v", NS)
    inline = cell.find("m:is", NS)
    if kind == "inlineStr" and inline is not None:
        return "".join(node.text or "" for node in inline.findall(".//m:t", NS))
    return value.text if value is not None and value.text else ""


def col_letter(ref: str) -> str:
    return "".join(ch for ch in ref if ch.isalpha())


def clean(value: str) -> str:
    return re.sub(r"\s+", " ", (value or "").replace("\xa0", " ")).strip()


def branch_from_site(site: str) -> str:
    parts = [part.strip() for part in site.split("/") if part.strip()]
    if not parts:
        return ""
    if parts[0] == "Москва":
        return "Москва"
    if parts[0] == "Регионы" and len(parts) > 1:
        return parts[1]
    return parts[0]


def load_assets() -> dict[str, dict[str, str]]:
    assets: dict[str, dict[str, str]] = {}
    with zipfile.ZipFile(XLSX) as archive:
        workbook = ET.fromstring(archive.read("xl/workbook.xml"))
        sheets = [
            (sheet.attrib.get("name") or "", index + 1)
            for index, sheet in enumerate(workbook.findall("m:sheets/m:sheet", NS))
        ]
        for name, index in sheets:
            if name in SKIP_SHEETS:
                continue
            sheet = ET.fromstring(archive.read(f"xl/worksheets/sheet{index}.xml"))
            rows = sheet.findall("m:sheetData/m:row", NS)
            for row in rows[1:]:
                values = {
                    col_letter(cell.attrib.get("r", "")): cell_val(cell)
                    for cell in row.findall("m:c", NS)
                }
                key = clean(values.get("A", "")).upper()
                if not key:
                    continue
                site = clean(values.get("E", ""))
                assets[key] = {
                    "key": key,
                    "name": clean(values.get("B", "")),
                    "type": clean(values.get("C", "")),
                    "status": clean(values.get("D", "")),
                    "site": site,
                    "branch": branch_from_site(site),
                    "mol": clean(values.get("F", "")),
                    "issued": clean(values.get("G", "")),
                    "model": clean(values.get("I", "")),
                    "vendor": clean(values.get("J", "")),
                    "sn": clean(values.get("K", "")),
                    "room": clean(values.get("L", "")),
                    "inv": clean(values.get("M", "")),
                }
    return assets


def main() -> None:
    assets = load_assets()
    branches = []
    seen = set()
    for branch in FORM_BRANCHES:
        if branch not in seen:
            branches.append(branch)
            seen.add(branch)
    for asset in assets.values():
        branch = asset.get("branch") or ""
        if branch and branch not in seen:
            branches.append(branch)
            seen.add(branch)
    payload = {
        "source": XLSX.name,
        "count": len(assets),
        "branches": branches,
        "assets": assets,
    }
    OUT.parent.mkdir(parents=True, exist_ok=True)
    OUT.write_text(json.dumps(payload, ensure_ascii=False, separators=(",", ":")), encoding="utf-8")
    print(f"wrote {OUT} assets={len(assets)} branches={len(branches)} bytes={OUT.stat().st_size}")


if __name__ == "__main__":
    main()
