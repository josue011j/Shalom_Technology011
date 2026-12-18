"""Ventas, comprobantes y cobros."""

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
from ..details import VentaDetalle
from ..venta_form import VentaDialog
from ..widgets import Badge, Card, MiniStats, Paginator, Table, show_info


class VentasPage(BasePage):
    page_title = "Ventas y cobros"
    page_subtitle = "Boletas, facturas, IVA incluido y cuentas por cobrar."

    def __init__(self, window):
        super().__init__(window)
        self._estados_loaded = False

        layout = QVBoxLayout(self)
        layout.setContentsMargins(0, 0, 0, 0)
        layout.setSpacing(14)

        filters = QHBoxLayout()
        filters.setSpacing(8)

        self.search_input = QLineEdit()
        self.search_input.setPlaceholderText("Buscar por código, cliente o documento…")
        self.search_input.setClearButtonEnabled(True)
        self.search_input.returnPressed.connect(lambda: self._load(1))

        search_button = QPushButton("Buscar")
        search_button.clicked.connect(lambda: self._load(1))

        self.estado_combo = QComboBox()
        self.estado_combo.setMinimumWidth(160)
        self.estado_combo.currentIndexChanged.connect(lambda _: self._load(1))

        self.pending_check = QCheckBox("Solo pendientes de cobro")
        self.pending_check.stateChanged.connect(lambda _: self._load(1))

        filters.addWidget(self.search_input, 1)
        filters.addWidget(search_button)
        filters.addWidget(self.estado_combo)
        filters.addWidget(self.pending_check)

        if self.can("manageSales"):
            new_button = QPushButton("+ Nueva venta")
            new_button.setObjectName("PrimaryButton")
            new_button.clicked.connect(self._create)
            filters.addWidget(new_button)

        layout.addLayout(filters)

        self.stats = MiniStats()
        layout.addWidget(self.stats)

        card = Card(margins=0, spacing=0)
        self.table = Table(
            ["Código", "Comprobante", "Cliente", "Total", "Saldo", "Estado", "Fecha", "Vendedor"]
        )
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
            self.api.ventas,
            self.search_input.text().strip(),
            self.estado_combo.currentData() or "",
            self.pending_check.isChecked(),
            page,
        )

        if not data:
            return

        self._fill_states(data.get("estados") or [])

        stats = data.get("stats") or {}
        self.stats.set_values(
            [
                ("Ventas", str(stats.get("total", 0)), "sky"),
                ("Pagadas", str(stats.get("pagadas", 0)), "emerald"),
                ("Pendientes", str(stats.get("pendientes", 0)), "amber"),
                ("Por cobrar", format_money(stats.get("por_cobrar", 0)), "rose"),
            ]
        )

        self.table.clear_rows()

        for venta in data.get("data") or []:
            saldo = float(venta.get("saldo") or 0)
            vendedor = venta.get("vendedor") or {}

            self.table.add_row(
                [
                    str(venta.get("codigo") or "—"),
                    str(venta.get("numero_comprobante") or "—"),
                    str(venta.get("cliente_nombre") or "—"),
                    (format_money(venta.get("total", 0)), "right"),
                    (format_money(saldo) if saldo > 0 else "—", "right"),
                    Badge(str(venta.get("estado_label") or ""), str(venta.get("estado_color") or "slate")),
                    format_date(venta.get("fecha")),
                    str(vendedor.get("name") or "—"),
                ],
                data=venta.get("id"),
            )

        self.table.set_empty_message("No hay ventas con esos filtros.")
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
        venta_id = self.table.selected_data()

        if venta_id is None:
            return

        dialog = VentaDetalle(self, int(venta_id))

        if dialog.exec() == QDialog.DialogCode.Accepted:
            self._load(self.paginator.page)

    def _create(self) -> None:
        dialog = VentaDialog(self.api, self)

        if dialog.exec() == QDialog.DialogCode.Accepted:
            show_info(self, "Venta registrada correctamente.")
            self._load(1)
