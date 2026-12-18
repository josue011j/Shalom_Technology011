"""Configuración local: URL del servidor, sesión y formato de números."""

from __future__ import annotations

import json
import os
from datetime import datetime
from pathlib import Path
from typing import Any

APP_NAME = "ShalomTec"
APP_TITLE = "Shalom Technology"
DEFAULT_BASE_URL = "http://127.0.0.1:8001"
API_PREFIX = "/api/v1"

IVA = 0.15


def app_data_dir() -> Path:
    base = os.environ.get("APPDATA") or str(Path.home())
    path = Path(base) / APP_NAME
    path.mkdir(parents=True, exist_ok=True)
    return path


def session_path() -> Path:
    return app_data_dir() / "session.json"


def load_session() -> dict[str, Any]:
    path = session_path()

    if not path.exists():
        return {}

    try:
        return json.loads(path.read_text(encoding="utf-8"))
    except (OSError, ValueError):
        return {}


def save_session(data: dict[str, Any]) -> None:
    try:
        session_path().write_text(
            json.dumps(data, ensure_ascii=False, indent=2),
            encoding="utf-8",
        )
    except OSError:
        pass


def clear_session() -> None:
    try:
        session_path().unlink(missing_ok=True)
    except OSError:
        pass


def normalize_url(url: str | None) -> str:
    value = (url or "").strip()

    if not value:
        return DEFAULT_BASE_URL

    if not value.lower().startswith(("http://", "https://")):
        value = "http://" + value

    return value.rstrip("/")


def format_money(value: Any) -> str:
    try:
        number = float(value or 0)
    except (TypeError, ValueError):
        number = 0.0

    text = f"{number:,.2f}"
    text = text.replace(",", "\x00").replace(".", ",").replace("\x00", ".")

    return f"Bs {text}"


def format_number(value: Any) -> str:
    try:
        number = int(float(value or 0))
    except (TypeError, ValueError):
        number = 0

    return f"{number:,}".replace(",", ".")


def format_date(iso_date: str | None) -> str:
    if not iso_date:
        return "—"

    text = str(iso_date)[:10]

    try:
        return datetime.strptime(text, "%Y-%m-%d").strftime("%d/%m/%Y")
    except ValueError:
        return text


def today_iso() -> str:
    return datetime.now().strftime("%Y-%m-%d")
