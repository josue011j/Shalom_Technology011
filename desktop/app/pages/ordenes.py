"""Órdenes de servicio: filtros, indicadores y detalle técnico."""

from __future__ import annotations

from typing import Any

from PySide6.QtWidgets import (
    QCheckBox,
    QComboBox,
    QDialog,
    QHBoxLayout,
    QLineEdit,
    QPushButton,
    QVBoxLayout,
)

from ..base_page import BasePage
from ..config import format_date, format_money
from ..details import OrdenDetalle
from ..forms import OrdenDialog
from ..widgets import Badge, Card, MiniStats, Paginator, Table, show_info


class OrdenesPage(BasePage):
    page_title = "Órdenes de servicio"
    page_subtitle = "Recepción, diagnóstico, reparación y entrega."

    def __init__(self, window):
        super().__init__(window)
        self._estados_loaded = False

        layout = QVBoxLayout(self)
        layout.setContentsMargins(0, 0, 0, 0)
        layout.setSpacing(14)

        filters = QHBoxLayout()
        filters.setSpacing(8)

        self.search_input = QLineEdit()
        self.search_input.setPlaceholderText("Buscar por código, cliente, equipo o serie…")
        self.search_input.setClearButtonEnabled(True)
        self.search_input.returnPressed.connect(lambda: self._load(1))

        search_button = QPushButton("Buscar")
        search_button.clicked.connect(lambda: self._load(1))

        self.estado_combo = QComboBox()
        self.estado_combo.setMinimumWidth(170)
        self.estado_combo.currentIndexChanged.connect(lambda _: self._load(1))

        self.mine_check = QCheckBox("Solo mis órdenes")
        self.mine_check.stateChanged.connect(lambda _: self._load(1))

        filters.addWidget(self.search_input, 1)
        filters.addWidget(search_button)
        filters.addWidget(self.estado_combo)
        filters.addWidget(self.mine_check)

        if self.can("manageOrders"):
            new_button = QPushButton("+ Nueva orden")
            new_button.setObjectName("PrimaryButton")
            new_button.clicked.connect(self._create)
            filters.addWidget(new_button)

        layout.addLayout(filters)

        self.stats = MiniStats()
        layout.addWidget(self.stats)

        card = Card(margins=0, spacing=0)
        self.table = Table(["Código", "Cliente", "Equipo", "Técnico", "Estado", "Ingreso", "Costo"])
        self.table.setMinimumHeight(330)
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
        data = self.guard(
            self.api.ordenes,
            self.search_input.text().strip(),
            self.estado_combo.currentData() or "",
            self.mine_check.isChecked(),
            page,
        )

        if not data:
            return

        self._fill_states(data.get("estados") or [])

        stats = data.get("stats") or {}
        self.stats.set_values(
            [
                ("Total", str(stats.get("total", 0)), "sky"),
                ("Abiertas", str(stats.get("abiertas", 0)), "amber"),
                ("En diagnóstico", str(stats.get("en_diagnostico", 0)), "violet"),
                ("Listas para entregar", str(stats.get("listas", 0)), "emerald"),
            ]
        )

        self.table.clear_rows()

        for orden in data.get("data") or []:
            tecnico = orden.get("tecnico") or {}
            equipo = orden.get("equipo") or {}

            self.table.add_row(
                [
                    str(orden.get("codigo") or "—"),
                    str((orden.get("cliente") or {}).get("nombre_completo") or "—"),
                    str(equipo.get("descripcion") or "—"),
                    str(tecnico.get("name") or "Sin asignar"),
                    Badge(str(orden.get("estado_label") or ""), str(orden.get("estado_color") or "slate")),
                    format_date(orden.get("fecha_ingreso")),
                    (format_money(orden.get("costo_final") or orden.get("costo_estimado") or 0), "right"),
                ],
                data=orden.get("id"),
            )

        self.table.set_empty_message("No hay órdenes con esos filtros.")
        self.paginator.set_meta(data.get("meta") or {})

    def _fill_states(self, estados: list[dict[str, Any]]) -> None:
        if self._estados_loaded or not estados:
            return

        self.estado_combo.blockSignals(True)
        self.estado_combo.clear()
        self.estado_combo.addItem("Todos los estados", "")

        for estado in estados:
            self.estado_combo.addItem(str(estado.get("label") or ""), str(estado.get("value") or ""))

        self.estado_combo.blockSignals(False)
        self._estados_loaded = True

    # -------------------------------------------------------------- acciones

    def _open_detail(self) -> None:
        orden_id = self.table.selected_data()

        if orden_id is None:
            return

        dialog = OrdenDetalle(self, int(orden_id))

        if dialog.exec() == QDialog.DialogCode.Accepted:
            self._load(self.paginator.page)

    def _create(self) -> None:
        dialog = OrdenDialog(self.api, self.user, self)

        if dialog.exec() == QDialog.DialogCode.Accepted:
            show_info(self, "Orden registrada correctamente.")
            self._load(1)
