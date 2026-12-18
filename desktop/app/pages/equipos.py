"""Equipos registrados por cliente."""

from __future__ import annotations

from PySide6.QtWidgets import QDialog, QHBoxLayout, QLineEdit, QPushButton, QVBoxLayout

from ..base_page import BasePage
from ..forms import EquipoDialog
from ..widgets import Card, Paginator, Table, show_info


class EquiposPage(BasePage):
    page_title = "Equipos"
    page_subtitle = "Equipos registrados por cliente."

    def __init__(self, window):
        super().__init__(window)

        layout = QVBoxLayout(self)
        layout.setContentsMargins(0, 0, 0, 0)
        layout.setSpacing(14)

        filters = QHBoxLayout()
        filters.setSpacing(8)

        self.search_input = QLineEdit()
        self.search_input.setPlaceholderText("Buscar por marca, modelo o número de serie…")
        self.search_input.setClearButtonEnabled(True)
        self.search_input.returnPressed.connect(lambda: self._load(1))

        search_button = QPushButton("Buscar")
        search_button.clicked.connect(lambda: self._load(1))

        filters.addWidget(self.search_input, 1)
        filters.addWidget(search_button)

        if self.can("manageEquipment"):
            new_button = QPushButton("+ Nuevo equipo")
            new_button.setObjectName("PrimaryButton")
            new_button.clicked.connect(self._create)
            filters.addWidget(new_button)

        layout.addLayout(filters)

        card = Card(margins=0, spacing=0)
        self.table = Table(["Equipo", "Cliente", "Serie", "Color", "Accesorios"])
        self.table.setMinimumHeight(380)
        card.layout_box.addWidget(self.table)
        layout.addWidget(card, 1)

        self.paginator = Paginator()
        self.paginator.changed.connect(self._load)
        layout.addWidget(self.paginator)

    def refresh(self) -> None:
        self._load(1)

    def _load(self, page: int = 1) -> None:
        data = self.guard(self.api.equipos, self.search_input.text().strip(), None, page)

        if not data:
            return

        self.table.clear_rows()

        for equipo in data.get("data") or []:
            cliente = equipo.get("cliente") or {}

            self.table.add_row(
                [
                    str(equipo.get("descripcion") or "—"),
                    str(cliente.get("nombre_completo") or "—"),
                    str(equipo.get("numero_serie") or "—"),
                    str(equipo.get("color") or "—"),
                    str(equipo.get("accesorios") or "—"),
                ],
                data=equipo.get("id"),
            )

        self.table.set_empty_message("No se encontraron equipos.")
        self.paginator.set_meta(data.get("meta") or {})

    def _create(self) -> None:
        dialog = EquipoDialog(self.api, self)

        if dialog.exec() == QDialog.DialogCode.Accepted:
            show_info(self, "Equipo registrado correctamente.")
            self._load(1)
