"""Clientes: listado con búsqueda y ficha completa."""

from __future__ import annotations

from PySide6.QtWidgets import QHBoxLayout, QLabel, QLineEdit, QPushButton, QVBoxLayout

from ..base_page import BasePage
from ..details import ClienteDetalle
from ..forms import ClienteDialog
from ..theme import MUTED
from ..widgets import Card, Paginator, Table, show_info


class ClientesPage(BasePage):
    page_title = "Clientes"
    page_subtitle = "Registro e historial de cada cliente."

    def __init__(self, window):
        super().__init__(window)

        layout = QVBoxLayout(self)
        layout.setContentsMargins(0, 0, 0, 0)
        layout.setSpacing(14)

        filters = QHBoxLayout()
        filters.setSpacing(8)

        self.search_input = QLineEdit()
        self.search_input.setPlaceholderText("Buscar por nombres, apellidos, CI o teléfono…")
        self.search_input.setClearButtonEnabled(True)
        self.search_input.returnPressed.connect(lambda: self._load(1))

        search_button = QPushButton("Buscar")
        search_button.clicked.connect(lambda: self._load(1))

        hint = QLabel("Doble clic para abrir la ficha")
        hint.setObjectName("Muted")

        self.detail_button = QPushButton("Ver ficha")
        self.detail_button.setObjectName("GhostButton")
        self.detail_button.clicked.connect(self._open_detail)

        filters.addWidget(self.search_input, 1)
        filters.addWidget(search_button)
        filters.addWidget(hint)

        if self.can("createClients"):
            new_button = QPushButton("+ Nuevo cliente")
            new_button.setObjectName("PrimaryButton")
            new_button.clicked.connect(self._create)
            filters.addWidget(self.detail_button)
            filters.addWidget(new_button)
        else:
            filters.addWidget(self.detail_button)

        layout.addLayout(filters)

        card = Card(margins=0, spacing=0)
        self.table = Table(["Cliente", "Documento", "Teléfono", "Correo", "Equipos", "Órdenes"])
        self.table.setMinimumHeight(380)
        self.table.itemDoubleClicked.connect(lambda _: self._open_detail())
        card.layout_box.addWidget(self.table)
        layout.addWidget(card, 1)

        self.paginator = Paginator()
        self.paginator.changed.connect(self._load)
        layout.addWidget(self.paginator)

    # ---------------------------------------------------------------- datos

    def refresh(self) -> None:
        self._load(1)

    def _load(self, page: int = 1) -> None:
        data = self.guard(self.api.clientes, self.search_input.text().strip(), page)

        if not data:
            return

        self.table.clear_rows()

        for cliente in data.get("data") or []:
            self.table.add_row(
                [
                    str(cliente.get("nombre_completo") or "—"),
                    f"{cliente.get('tipo_documento') or ''} {cliente.get('numero_documento') or ''}".strip() or "—",
                    str(cliente.get("telefono") or "—"),
                    str(cliente.get("email") or "—"),
                    (str(cliente.get("equipos_count") or 0), "right"),
                    (str(cliente.get("ordenes_count") or 0), "right"),
                ],
                data=cliente.get("id"),
            )

        self.table.set_empty_message("No se encontraron clientes.")
        self.paginator.set_meta(data.get("meta") or {})

    # -------------------------------------------------------------- acciones

    def _open_detail(self) -> None:
        cliente_id = self.table.selected_data()

        if cliente_id is None:
            return

        dialog = ClienteDetalle(self, int(cliente_id))
        dialog.exec()

    def _create(self) -> None:
        dialog = ClienteDialog(self.api, self)

        if dialog.exec() == dialog.DialogCode.Accepted:
            show_info(self, "Cliente registrado correctamente.")
            self._load(1)
