"""Base común de las pantallas: permisos, llamadas a la API y errores."""

from __future__ import annotations

from typing import TYPE_CHECKING, Any, Callable

from PySide6.QtWidgets import QWidget

from .api import Api, ApiError
from .widgets import busy

if TYPE_CHECKING:
    from .main_window import MainWindow


class BasePage(QWidget):
    page_title = ""
    page_subtitle = ""

    def __init__(self, window: "MainWindow"):
        super().__init__()
        self.window_ref = window
        self.api: Api = window.api
        self.user: dict[str, Any] = window.user
        self.permissions: dict[str, bool] = window.permissions

    def can(self, permission: str) -> bool:
        return bool(self.permissions.get(permission))

    def role(self) -> str:
        return str(self.user.get("role") or "")

    def guard(self, action: Callable[..., Any], *args: Any, **kwargs: Any) -> Any:
        try:
            with busy():
                return action(*args, **kwargs)
        except ApiError as error:
            self.window_ref.handle_api_error(error)
            return None

    def refresh(self) -> None:
        """Cada pantalla recarga sus datos al mostrarse."""
