"""Registro de ventas con productos del catálogo, servicios de taller e IVA incluido."""

from __future__ import annotations

from typing import Any

from PySide6.QtCore import Qt, Signal
from PySide6.QtWidgets import (
    QComboBox,
    QDialog,
    QDoubleSpinBox,
    QHBoxLayout,
    QHeaderView,
    QLabel,
    QLineEdit,
    QPushButton,
    QSpinBox,
    QTableWidget,
    QTableWidgetItem,
    QVBoxLayout,
    QWidget,
)

from .api import Api, ApiError
from .config import IVA, format_money
from .forms import FormDialog, date_edit, iso_of, money_spin
from .theme import MUTED
from .widgets import SearchCombo, Table, busy, show_error


class ProductPickerDialog(QDialog):
    """Buscador de productos con stock para agregar a la venta."""

    def __init__(self, api: Api, parent: QWidget | None = None):
        super().__init__(parent)
        self.api = api
        self.selected_product: dict[str, Any] | None = None

        self.setWindowTitle("Agregar producto")
        self.setMinimumSize(760, 520)
        self.setModal(True)

        layout = QVBoxLayout(self)
        layout.setContentsMargins(20, 18, 20, 18)
        layout.setSpacing(12)

        search_row = QHBoxLayout()
        search_row.setSpacing(8)

        self.search_input = QLineEdit()
        self.search_input.setPlaceholderText("Buscar por nombre, código, marca o modelo…")
        self.search_input.setClearButtonEnabled(True)
        self.search_input.returnPressed.connect(lambda: self._load(1))

        search_button = QPushButton("Buscar")
        search_button.clicked.connect(lambda: self._load(1))

        search_row.addWidget(self.search_input, 1)
        search_row.addWidget(search_button)
        layout.addLayout(search_row)

        self.table = Table(["Código", "Producto", "Marca", "Precio", "Stock"])
        self.table.itemDoubleClicked.connect(lambda _: self._accept())
        layout.addWidget(self.table, 1)

        buttons = QHBoxLayout()
        buttons.addStretch(1)

        cancel = QPushButton("Cancelar")
        cancel.setObjectName("GhostButton")
        cancel.clicked.connect(self.reject)

        self.add_button = QPushButton("Agregar")
        self.add_button.setObjectName("PrimaryButton")
        self.add_button.clicked.connect(self._accept)

        buttons.addWidget(cancel)
        buttons.addWidget(self.add_button)
        layout.addLayout(buttons)

        self._load(1)

    def _load(self, page: int) -> None:
        try:
            with busy():
                data = self.api.productos(self.search_input.text().strip(), con_stock=True, page=page)
        except ApiError as error:
            show_error(self, error.message)
            return

        self.table.clear_rows()

        for producto in data.get("data") or []:
            self.table.add_row(
                [
                    str(producto.get("codigo") or "—"),
                    str(producto.get("nombre_completo") or producto.get("nombre") or "—"),
                    str(producto.get("marca") or "—"),
                    (format_money(producto.get("precio", 0)), "right"),
                    (f"{producto.get('stock', 0)} u.", "right"),
                ],
                data=producto,
            )

        self.table.set_empty_message("No hay productos con stock para esos filtros.")

    def _accept(self) -> None:
        product = self.table.selected_data()

        if product is None:
            show_error(self, "Selecciona un producto de la lista.")
            return

        self.selected_product = product
        self.accept()


class VentaDialog(FormDialog):
    """Venta: cliente, comprobante, líneas, descuento y pago inicial."""

    def __init__(self, api: Api, parent: QWidget | None = None):
        super().__init__(api, "Nueva venta", parent)
        self.setMinimumSize(920, 720)
        self._cliente: dict[str, Any] | None = None
        self._syncing_total = False
        self._paid_touched = False

        self.client_combo = SearchCombo(self._search_clients, "Buscar cliente por nombre o CI…")
        self.client_combo.selected.connect(self._load_client)
        self.add("Cliente", self.client_combo, True)

        self.client_hint = QLabel("Selecciona el cliente para la venta.")
        self.client_hint.setStyleSheet(f"color: {MUTED}; font-size: 11px;")
        self.form.addRow("", self.client_hint)

        self.comprobante = QComboBox()
        self.comprobante.addItem("Boleta", "boleta")
        self.comprobante.addItem("Factura", "factura")
        self.add("Comprobante", self.comprobante)

        self.fecha = date_edit()
        self.add("Fecha", self.fecha)

        self.items = QTableWidget(0, 5)
        self.items.setHorizontalHeaderLabels(["Descripción", "Cant.", "Precio", "Subtotal", ""])
        self.items.verticalHeader().setVisible(False)
        self.items.setShowGrid(False)
        self.items.verticalHeader().setDefaultSectionSize(40)
        self.items.setMinimumHeight(220)

        header = self.items.horizontalHeader()
        header.setSectionResizeMode(0, QHeaderView.ResizeMode.Stretch)
        header.setSectionResizeMode(1, QHeaderView.ResizeMode.Fixed)
        header.setSectionResizeMode(2, QHeaderView.ResizeMode.Fixed)
        header.setSectionResizeMode(3, QHeaderView.ResizeMode.Fixed)
        header.setSectionResizeMode(4, QHeaderView.ResizeMode.Fixed)
        self.items.setColumnWidth(1, 70)
        self.items.setColumnWidth(2, 140)
        self.items.setColumnWidth(3, 120)
        self.items.setColumnWidth(4, 54)

        items_block = QWidget()
        items_layout = QVBoxLayout(items_block)
        items_layout.setContentsMargins(0, 0, 0, 0)
        items_layout.setSpacing(8)

        actions = QHBoxLayout()
        actions.setSpacing(8)

        add_product = QPushButton("+ Producto del catálogo")
        add_product.clicked.connect(self._pick_product)

        add_service = QPushButton("+ Servicio de taller")
        add_service.clicked.connect(self._add_service)

        actions.addWidget(add_product)
        actions.addWidget(add_service)
        actions.addStretch(1)

        items_layout.addLayout(actions)
        items_layout.addWidget(self.items)

        self.form.addRow("Detalle", items_block)

        self.totals_label = QLabel("")
        self.totals_label.setAlignment(Qt.AlignmentFlag.AlignRight)
        self.totals_label.setStyleSheet("font-size: 12px;")
        self.form.addRow("", self.totals_label)

        self.descuento = money_spin(0)
        self.descuento.valueChanged.connect(self._recalculate)
        self.add("Descuento", self.descuento)

        self.monto_pagado = money_spin(0)
        self.monto_pagado.valueChanged.connect(self._on_paid_changed)
        self.add("Monto pagado", self.monto_pagado)

        self.metodo = QComboBox()
        self.metodo.addItem("Efectivo", "efectivo")
        self.metodo.addItem("Transferencia", "transferencia")
        self.metodo.addItem("Tarjeta", "tarjeta")
        self.metodo.addItem("QR", "qr")
        self.add("Método de pago", self.metodo)

        self.notas = self.add_text("Notas", "Opcional", 56)

        self._recalculate()

    # ------------------------------------------------------------- clientes

    def _search_clients(self, search: str) -> list[tuple[str, Any]]:
        try:
            data = self.api.clientes(search=search)
        except ApiError:
            return []

        return [
            (f"{cliente.get('nombre_completo')} · {cliente.get('numero_documento')}", cliente.get("id"))
            for cliente in data.get("data", [])
        ]

    def _load_client(self, cliente_id: Any) -> None:
        try:
            with busy():
                payload = self.api.cliente(int(cliente_id))
        except (ApiError, TypeError):
            self._cliente = None
            self.client_hint.setText("No se pudo cargar el cliente.")
            return

        self._cliente = payload.get("data") or {}
        documento = self._cliente.get("numero_documento") or "sin documento"
        self.client_hint.setText(
            f"{self._cliente.get('tipo_documento', 'CI')} {documento} · "
            f"{self._cliente.get('telefono') or 'sin teléfono'}"
        )

    # ---------------------------------------------------------------- líneas

    def _pick_product(self) -> None:
        dialog = ProductPickerDialog(self.api, self)

        if dialog.exec() != QDialog.DialogCode.Accepted or not dialog.selected_product:
            return

        product = dialog.selected_product
        self._add_row(
            str(product.get("nombre_completo") or product.get("nombre") or "Producto"),
            1,
            float(product.get("precio") or 0),
            product.get("id"),
        )

    def _add_service(self) -> None:
        self._add_row("Servicio de taller", 1, 0.0, None)
        row = self.items.rowCount() - 1
        widget = self.items.cellWidget(row, 0)

        if isinstance(widget, QLineEdit):
            widget.setFocus()
            widget.selectAll()

    def _add_row(self, descripcion: str, cantidad: int, precio: float, producto_id: Any) -> None:
        row = self.items.rowCount()
        self.items.insertRow(row)

        description = QLineEdit(descripcion)
        description.setProperty("producto_id", producto_id)

        quantity = QSpinBox()
        quantity.setRange(1, 9999)
        quantity.setValue(cantidad)
        quantity.setAlignment(Qt.AlignmentFlag.AlignRight)

        price = money_spin(precio)
        price.setMinimumWidth(0)

        subtotal = QTableWidgetItem("")
        subtotal.setFlags(Qt.ItemFlag.ItemIsEnabled)
        subtotal.setTextAlignment(Qt.AlignmentFlag.AlignRight | Qt.AlignmentFlag.AlignVCenter)

        remove = QPushButton("✕")
        remove.setObjectName("GhostButton")
        remove.setToolTip("Quitar línea")

        quantity.valueChanged.connect(self._recalculate)
        price.valueChanged.connect(self._recalculate)
        remove.clicked.connect(lambda: self._remove_row(remove))

        self.items.setCellWidget(row, 0, description)
        self.items.setCellWidget(row, 1, quantity)
        self.items.setCellWidget(row, 2, price)
        self.items.setItem(row, 3, subtotal)
        self.items.setCellWidget(row, 4, remove)

        self._recalculate()

    def _remove_row(self, button: QPushButton) -> None:
        for row in range(self.items.rowCount()):
            if self.items.cellWidget(row, 4) is button:
                self.items.removeRow(row)
                break

        self._recalculate()

    def _lines(self) -> list[dict[str, Any]]:
        lines = []

        for row in range(self.items.rowCount()):
            description = self.items.cellWidget(row, 0)
            quantity = self.items.cellWidget(row, 1)
            price = self.items.cellWidget(row, 2)

            if not isinstance(description, QLineEdit) or not isinstance(quantity, QSpinBox):
                continue

            if not isinstance(price, QDoubleSpinBox):
                continue

            lines.append(
                {
                    "producto_id": description.property("producto_id"),
                    "descripcion": description.text().strip(),
                    "cantidad": quantity.value(),
                    "precio_unitario": round(price.value(), 2),
                    "subtotal": round(quantity.value() * price.value(), 2),
                    "widget": description,
                }
            )

        return lines

    # ----------------------------------------------------------------- totales

    def _recalculate(self, *_args: Any) -> None:
        lines = self._lines()
        bruto = round(sum(line["subtotal"] for line in lines), 2)

        for row, line in enumerate(lines):
            item = self.items.item(row, 3)

            if item is not None:
                item.setText(format_money(line["subtotal"]))

        if self.descuento.maximum() != max(bruto, 0.01):
            self.descuento.setMaximum(max(bruto, 0.01))

        if self.descuento.value() > bruto:
            self.descuento.setValue(bruto if bruto > 0 else 0)

        descuento = round(self.descuento.value(), 2)
        total = round(max(0.0, bruto - descuento), 2)
        neto = round(total / (1 + IVA), 2)
        iva = round(total - neto, 2)

        self.totals_label.setText(
            f"Bruto {format_money(bruto)}   ·   Total {format_money(total)}   ·   "
            f"IVA incluido 15% {format_money(iva)}\n"
            f"Subtotal sin IVA {format_money(neto)}"
        )

        if self.monto_pagado.maximum() != max(total, 0.01):
            self.monto_pagado.setMaximum(max(total, 0.01))

        if not self._paid_touched:
            self._syncing_total = True
            self.monto_pagado.setValue(total)
            self._syncing_total = False
        elif self.monto_pagado.value() > total:
            self._syncing_total = True
            self.monto_pagado.setValue(total)
            self._syncing_total = False

        saldo = round(total - self.monto_pagado.value(), 2)
        self.save_button.setToolTip(f"Saldo pendiente: {format_money(max(0, saldo))}")

    def _on_paid_changed(self, *_args: Any) -> None:
        if not self._syncing_total:
            self._paid_touched = True

        self._recalculate()

    # ----------------------------------------------------------------- guardar

    def save(self) -> None:
        cliente_id = self.client_combo.current_id()

        if not cliente_id:
            self.fail("Selecciona el cliente de la venta.")
            return

        lines = self._lines()

        if not lines:
            self.fail("Agrega al menos un producto o servicio a la venta.")
            return

        if any(not line["descripcion"] for line in lines):
            self.fail("Cada línea necesita una descripción.")
            return

        repeated = [
            line["descripcion"]
            for line in lines
            if line["producto_id"] and [other["producto_id"] for other in lines].count(line["producto_id"]) > 1
        ]

        if repeated:
            self.fail("Hay productos repetidos en la venta. Súmalos en la misma línea usando la cantidad.")
            return

        total = round(sum(line["subtotal"] for line in lines) - self.descuento.value(), 2)

        if total < 0:
            self.fail("El descuento no puede superar el subtotal de la venta.")
            return

        cliente = self._cliente or {}

        payload = {
            "cliente_id": cliente_id,
            "tipo_comprobante": self.comprobante.currentData(),
            "cliente_nombre": cliente.get("nombre_completo"),
            "cliente_documento": cliente.get("numero_documento"),
            "items": [
                {
                    "producto_id": line["producto_id"],
                    "descripcion": line["descripcion"],
                    "cantidad": line["cantidad"],
                    "precio_unitario": line["precio_unitario"],
                }
                for line in lines
            ],
            "descuento": round(self.descuento.value(), 2),
            "monto_pagado": round(self.monto_pagado.value(), 2),
            "metodo_pago": self.metodo.currentData(),
            "fecha": iso_of(self.fecha),
            "notas": self.notas.toPlainText().strip() or None,
        }

        self.submit(lambda: self.api.crear_venta(payload))
