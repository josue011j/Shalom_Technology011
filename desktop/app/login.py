"""Ventana de acceso: servidor, correo y contraseña."""

from __future__ import annotations

from PySide6.QtCore import Qt, QTimer, Signal
from PySide6.QtWidgets import (
    QFrame,
    QHBoxLayout,
    QLabel,
    QLineEdit,
    QPushButton,
    QVBoxLayout,
    QWidget,
)

from .api import Api, ApiError
from .config import DEFAULT_BASE_URL, normalize_url
from .theme import ACCENT, BG, MUTED, SIDEBAR
from .widgets import busy


class LoginWindow(QWidget):
    logged_in = Signal(dict)

    def __init__(self, base_url: str = "", session: dict | None = None):
        super().__init__()
        self._session = session or {}
        self.setWindowTitle("Shalom Technology · Acceso")
        self.setMinimumSize(900, 580)
        self.setStyleSheet(f"background: {BG};")

        root = QHBoxLayout(self)
        root.setContentsMargins(0, 0, 0, 0)
        root.setSpacing(0)

        root.addWidget(self._build_brand_panel(), 4)
        root.addWidget(self._build_form_panel(base_url), 5)

        if self._session.get("token"):
            self.status_label.setText("Restaurando la sesión guardada…")
            self.submit_button.setEnabled(False)
            QTimer.singleShot(120, self._restore_session)

    # ------------------------------------------------------------------ UI

    def _build_brand_panel(self) -> QWidget:
        panel = QFrame()
        panel.setStyleSheet(f"background: {SIDEBAR};")

        layout = QVBoxLayout(panel)
        layout.setContentsMargins(44, 48, 44, 40)
        layout.setSpacing(0)

        logo = QLabel("ST")
        logo.setFixedSize(52, 52)
        logo.setAlignment(Qt.AlignmentFlag.AlignCenter)
        logo.setStyleSheet(
            f"background: {ACCENT}; color: white; border-radius: 14px;"
            " font-size: 20px; font-weight: 800;"
        )

        title = QLabel("Shalom Technology")
        title.setStyleSheet("color: white; font-size: 26px; font-weight: 800;")

        subtitle = QLabel("Sistema de gestión del taller")
        subtitle.setStyleSheet("color: #94a3b8; font-size: 13px;")

        layout.addWidget(logo)
        layout.addSpacing(22)
        layout.addWidget(title)
        layout.addSpacing(6)
        layout.addWidget(subtitle)
        layout.addSpacing(36)

        features = [
            ("Catálogo", "Repuestos y accesorios con stock en tiempo real."),
            ("Ventas y cobros", "Boletas, facturas, IVA incluido y cuentas por cobrar."),
            ("Órdenes de servicio", "Recepción, diagnóstico, reparación y entrega."),
            ("Clientes y equipos", "Historial completo por cada cliente."),
        ]

        for heading, detail in features:
            block = QWidget()
            block_layout = QVBoxLayout(block)
            block_layout.setContentsMargins(0, 0, 0, 0)
            block_layout.setSpacing(2)

            heading_label = QLabel(heading)
            heading_label.setStyleSheet("color: #e2e8f0; font-size: 13px; font-weight: 700;")

            detail_label = QLabel(detail)
            detail_label.setStyleSheet("color: #64748b; font-size: 12px;")
            detail_label.setWordWrap(True)

            block_layout.addWidget(heading_label)
            block_layout.addWidget(detail_label)

            layout.addWidget(block)
            layout.addSpacing(16)

        layout.addStretch(1)

        footer = QLabel("Datos compartidos con la web y la app móvil.")
        footer.setStyleSheet("color: #475569; font-size: 11px;")
        layout.addWidget(footer)

        return panel

    def _build_form_panel(self, base_url: str) -> QWidget:
        panel = QWidget()

        outer = QVBoxLayout(panel)
        outer.setContentsMargins(60, 60, 60, 60)
        outer.addStretch(1)

        card = QFrame()
        card.setObjectName("Card")
        card.setMaximumWidth(460)
        card.setStyleSheet("background: white; border-radius: 14px;")

        layout = QVBoxLayout(card)
        layout.setContentsMargins(32, 32, 32, 28)
        layout.setSpacing(12)

        heading = QLabel("Iniciar sesión")
        heading.setStyleSheet("font-size: 22px; font-weight: 700;")

        hint = QLabel("Usa la misma cuenta de la página web.")
        hint.setStyleSheet(f"color: {MUTED}; font-size: 12px;")

        self.email_input = QLineEdit()
        self.email_input.setPlaceholderText("correo@shalomtec.com")

        self.password_input = QLineEdit()
        self.password_input.setPlaceholderText("Contraseña")
        self.password_input.setEchoMode(QLineEdit.EchoMode.Password)
        self.password_input.returnPressed.connect(self._submit)

        self.server_input = QLineEdit(normalize_url(base_url or DEFAULT_BASE_URL))
        self.server_input.setPlaceholderText(DEFAULT_BASE_URL)

        self.status_label = QLabel("")
        self.status_label.setStyleSheet("color: #be123c; font-size: 12px;")
        self.status_label.setWordWrap(True)

        self.submit_button = QPushButton("Ingresar")
        self.submit_button.setObjectName("PrimaryButton")
        self.submit_button.setMinimumHeight(40)
        self.submit_button.clicked.connect(self._submit)

        layout.addWidget(heading)
        layout.addWidget(hint)
        layout.addSpacing(10)
        layout.addWidget(self._field_label("Servidor"))
        layout.addWidget(self.server_input)
        layout.addWidget(self._field_label("Correo"))
        layout.addWidget(self.email_input)
        layout.addWidget(self._field_label("Contraseña"))
        layout.addWidget(self.password_input)
        layout.addWidget(self.status_label)
        layout.addSpacing(4)
        layout.addWidget(self.submit_button)

        outer.addWidget(card, 0, Qt.AlignmentFlag.AlignHCenter)
        outer.addStretch(1)

        QTimer.singleShot(80, self.email_input.setFocus)

        return panel

    @staticmethod
    def _field_label(text: str) -> QLabel:
        label = QLabel(text)
        label.setStyleSheet(f"color: {MUTED}; font-size: 11px; font-weight: 700;")

        return label

    # -------------------------------------------------------------- acciones

    def _restore_session(self) -> None:
        api = Api(self._session.get("base_url", DEFAULT_BASE_URL))
        api.token = self._session.get("token")

        try:
            payload = api.me()
        except ApiError as error:
            self.status_label.setText(
                "No se pudo restaurar la sesión. Ingresa de nuevo."
                if error.is_unauthorized
                else "El servidor no responde. Revisa que la web esté encendida."
            )
            self.submit_button.setEnabled(True)
            return

        session = {
            "base_url": api.base_url,
            "token": api.token,
            "user": payload.get("user", {}),
        }
        self.logged_in.emit(session)

    def _submit(self) -> None:
        email = self.email_input.text().strip()
        password = self.password_input.text()

        if not email or not password:
            self.status_label.setText("Ingresa tu correo y tu contraseña.")
            return

        base_url = normalize_url(self.server_input.text())
        self.server_input.setText(base_url)

        api = Api(base_url)

        self.status_label.setText("")
        self.submit_button.setEnabled(False)
        self.submit_button.setText("Conectando…")

        try:
            with busy():
                payload = api.login(email, password)
        except ApiError as error:
            self.status_label.setText(error.message)
            self.submit_button.setEnabled(True)
            self.submit_button.setText("Ingresar")
            return

        self.logged_in.emit(
            {
                "base_url": api.base_url,
                "token": payload.get("token"),
                "user": payload.get("user", {}),
            }
        )

        self.submit_button.setText("Ingresar")
        self.submit_button.setEnabled(True)
        self.password_input.clear()
