"""Punto de entrada de la aplicación de escritorio de Shalom Technology."""

from __future__ import annotations

import sys

from PySide6.QtWidgets import QApplication

from app.api import Api
from app.config import DEFAULT_BASE_URL, clear_session, load_session, normalize_url, save_session
from app.login import LoginWindow
from app.main_window import MainWindow
from app.theme import STYLESHEET


class AppController:
    def __init__(self) -> None:
        self.login_window: LoginWindow | None = None
        self.main_window: MainWindow | None = None

    def start(self) -> None:
        session = load_session()
        base_url = normalize_url(session.get("base_url") or DEFAULT_BASE_URL)
        self.show_login(base_url, session if session.get("token") else None)

    def show_login(self, base_url: str, session: dict | None = None) -> None:
        self.login_window = LoginWindow(base_url, session)
        self.login_window.logged_in.connect(self.on_logged_in)
        self.login_window.show()

    def on_logged_in(self, session: dict) -> None:
        save_session(session)

        window = build_main_window(session)
        window.session_expired.connect(self.on_session_expired)
        window.logged_out.connect(self.on_logged_out)
        self.main_window = window
        window.show()

        if self.login_window is not None:
            self.login_window.close()
            self.login_window = None

    def on_session_expired(self) -> None:
        base_url = self.main_window.api.base_url if self.main_window else DEFAULT_BASE_URL
        clear_session()
        self.show_login(base_url)

        if self.main_window is not None:
            self.main_window.close()
            self.main_window = None

    def on_logged_out(self) -> None:
        base_url = self.main_window.api.base_url if self.main_window else DEFAULT_BASE_URL
        clear_session()
        self.show_login(base_url)

        if self.main_window is not None:
            self.main_window.close()
            self.main_window = None


def build_main_window(session: dict) -> MainWindow:
    api = Api(session.get("base_url") or DEFAULT_BASE_URL)
    api.token = session.get("token")

    return MainWindow(api, session)


def center_on_screen(window) -> None:
    screen = QApplication.primaryScreen()

    if screen is None:
        return

    geometry = screen.availableGeometry()
    frame = window.frameGeometry()
    frame.moveCenter(geometry.center())
    window.move(frame.topLeft())


def main() -> int:
    app = QApplication(sys.argv)
    app.setApplicationName("ShalomTec")
    app.setApplicationDisplayName("Shalom Technology")
    app.setOrganizationName("Shalom Technology")
    app.setStyle("Fusion")
    app.setStyleSheet(STYLESHEET)

    controller = AppController()
    controller.start()

    if controller.login_window is not None:
        center_on_screen(controller.login_window)

    return app.exec()


if __name__ == "__main__":
    sys.exit(main())
