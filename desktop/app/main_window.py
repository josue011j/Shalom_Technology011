"""Ventana principal con barra lateral y pantallas del sistema."""

from __future__ import annotations

from typing import Any

from PySide6.QtCore import Qt, Signal
from PySide6.QtGui import QKeySequence, QShortcut
from PySide6.QtWidgets import (
    QFrame,
    QHBoxLayout,
    QLabel,
    QMainWindow,
    QPushButton,
    QStackedWidget,
    QVBoxLayout,
    QWidget,
)

from .api import Api, ApiError
from .base_page import BasePage
from .pages.catalogo import CatalogoPage
from .pages.clientes import ClientesPage
from .pages.dashboard import DashboardPage
from .pages.equipos import EquiposPage
from .pages.ordenes import OrdenesPage
from .pages.ventas import VentasPage
from .theme import MUTED
from .widgets import show_error


class MainWindow(QMainWindow):
    session_expired = Signal()
    logged_out = Signal()

    NAVIGATION = [
        ("dashboard", "Dashboard", None, DashboardPage, "Panel general", "Resumen del taller y de tu trabajo."),
        ("catalogo", "Catálogo", "viewCatalog", CatalogoPage, "Catálogo", "Repuestos y accesorios con stock actualizado."),
        ("clientes", "Clientes", None, ClientesPage, "Clientes", "Registro e historial de cada cliente."),
        ("equipos", "Equipos", None, EquiposPage, "Equipos", "Equipos registrados por cliente."),
        ("ordenes", "Órdenes", None, OrdenesPage, "Órdenes de servicio", "Recepción, diagnóstico, reparación y entrega."),
        ("ventas", "Ventas", "viewSales", VentasPage, "Ventas y cobros", "Boletas, facturas, IVA incluido y cuentas por cobrar."),
    ]

    def __init__(self, api: Api, session: dict[str, Any]):
        super().__init__()
        self.api = api
        self.session = session
        self.user = session.get("user", {})
        self.permissions = self.user.get("permissions", {}) or {}
        self.pages: dict[str, BasePage] = {}
        self.buttons: dict[str, QPushButton] = {}
        self.meta: dict[str, dict[str, str]] = {}
        self.current_key = ""

        self.setWindowTitle("Shalom Technology · Sistema del taller")
        self.setMinimumSize(1120, 700)
        self.resize(1320, 820)

        central = QWidget()
        layout = QHBoxLayout(central)
        layout.setContentsMargins(0, 0, 0, 0)
        layout.setSpacing(0)

        layout.addWidget(self._build_sidebar())

        content = QWidget()
        content.setObjectName("Content")
        content_layout = QVBoxLayout(content)
        content_layout.setContentsMargins(28, 22, 28, 22)
        content_layout.setSpacing(16)

        content_layout.addLayout(self._build_header())

        self.stack = QStackedWidget()
        content_layout.addWidget(self.stack, 1)

        layout.addWidget(content, 1)
        self.setCentralWidget(central)

        shortcut = QShortcut(QKeySequence("F5"), self)
        shortcut.activated.connect(self.refresh_current)

        available = self._available_entries()
        self.show_page(available[0][0] if available else "")

    # ------------------------------------------------------------------ UI

    def _build_sidebar(self) -> QWidget:
        sidebar = QFrame()
        sidebar.setObjectName("Sidebar")
        sidebar.setFixedWidth(224)

        layout = QVBoxLayout(sidebar)
        layout.setContentsMargins(16, 20, 16, 18)
        layout.setSpacing(6)

        brand = QLabel("Shalom Technology")
        brand.setObjectName("Brand")

        brand_sub = QLabel("Panel del taller")
        brand_sub.setObjectName("BrandSub")

        layout.addWidget(brand)
        layout.addWidget(brand_sub)
        layout.addSpacing(20)

        for key, label, permission, _, _, _ in self.NAVIGATION:
            self.meta[key] = {}

            if permission and not self.permissions.get(permission):
                continue

            button = QPushButton(label)
            button.setObjectName("NavButton")
            button.setCheckable(True)
            button.setCursor(Qt.CursorShape.PointingHandCursor)
            button.clicked.connect(lambda _=False, target=key: self.show_page(target))
            self.buttons[key] = button
            layout.addWidget(button)

        layout.addStretch(1)

        user_card = QFrame()
        user_card.setObjectName("UserCard")
        user_layout = QVBoxLayout(user_card)
        user_layout.setContentsMargins(12, 10, 12, 10)
        user_layout.setSpacing(2)

        name = QLabel(str(self.user.get("name") or "Usuario"))
        name.setObjectName("UserName")

        role = QLabel(str(self.user.get("role_label") or ""))
        role.setObjectName("UserRole")

        user_layout.addWidget(name)
        user_layout.addWidget(role)
        layout.addWidget(user_card)
        layout.addSpacing(8)

        logout = QPushButton("Cerrar sesión")
        logout.setObjectName("SidebarButton")
        logout.setCursor(Qt.CursorShape.PointingHandCursor)
        logout.clicked.connect(self._logout)
        layout.addWidget(logout)

        return sidebar

    def _build_header(self) -> QHBoxLayout:
        header = QHBoxLayout()
        header.setSpacing(12)

        titles = QVBoxLayout()
        titles.setSpacing(2)

        self.title_label = QLabel("")
        self.title_label.setObjectName("PageTitle")

        self.subtitle_label = QLabel("")
        self.subtitle_label.setObjectName("PageSubtitle")

        titles.addWidget(self.title_label)
        titles.addWidget(self.subtitle_label)

        header.addLayout(titles)
        header.addStretch(1)

        server = QLabel(self.api.base_url.replace("http://", "").replace("https://", ""))
        server.setStyleSheet(f"color: {MUTED}; font-size: 11px;")

        refresh = QPushButton("Actualizar (F5)")
        refresh.setObjectName("GhostButton")
        refresh.setCursor(Qt.CursorShape.PointingHandCursor)
        refresh.clicked.connect(self.refresh_current)

        header.addWidget(server)
        header.addWidget(refresh)

        return header

    # ------------------------------------------------------------- navegación

    def _available_entries(self) -> list[tuple[str, str, str | None, type[BasePage], str, str]]:
        return [
            entry
            for entry in self.NAVIGATION
            if not entry[2] or self.permissions.get(entry[2])
        ]

    def show_page(self, key: str) -> None:
        if not key:
            return

        entry = next((item for item in self.NAVIGATION if item[0] == key), None)

        if entry is None:
            return

        self.current_key = key

        page = self.pages.get(key)

        if page is None:
            page = entry[3](self)
            self.pages[key] = page
            self.stack.addWidget(page)

        for button_key, button in self.buttons.items():
            button.setChecked(button_key == key)

        self.title_label.setText(entry[4])
        self.subtitle_label.setText(entry[5])
        self.stack.setCurrentWidget(page)
        page.refresh()

    def refresh_current(self) -> None:
        page = self.pages.get(self.current_key)

        if page is not None:
            page.refresh()

    # ----------------------------------------------------------------- errores

    def handle_api_error(self, error: ApiError) -> None:
        if error.is_unauthorized:
            show_error(
                self,
                "Tu sesión expiró o se inició en otro lugar.\nVuelve a ingresar.",
                "Sesión finalizada",
            )
            self.session_expired.emit()
            return

        message = error.message

        if error.errors:
            details = [
                str(values[0])
                for values in error.errors.values()
                if isinstance(values, list) and values
            ]
            extra = "\n".join(dict.fromkeys(details))

            if extra and extra not in message:
                message = f"{message}\n\n{extra}"

        show_error(self, message)

    def _logout(self) -> None:
        self.api.logout()
        self.logged_out.emit()
