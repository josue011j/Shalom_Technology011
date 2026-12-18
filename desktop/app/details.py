"""Vistas de detalle: cliente, orden de servicio y venta."""

from __future__ import annotations

from typing import Any

from PySide6.QtCore import Qt, Signal
from PySide6.QtWidgets import (
    QComboBox,
    QDialog,
    QDoubleSpinBox,
    QFrame,
    QHBoxLayout,
    QLabel,
    QPlainTextEdit,
    QPushButton,
    QScrollArea,
    QTabWidget,
    QVBoxLayout,
    QWidget,
)

from .api import Api
from .base_page import BasePage
from .config import format_date, format_money
from .forms import money_spin
from .theme import MUTED
from .widgets import Badge, Card, Table, clear_layout, confirm, show_error, show_info


def _line(label: str, value: str) -> QWidget:
    row = QWidget()
    layout = QHBoxLayout(row)
    layout.setContentsMargins(0, 0, 0, 0)
    layout.setSpacing(8)

    name = QLabel(label)
    name.setStyleSheet(f"color: {MUTED}; font-size: 12px;")
    name.setMinimumWidth(120)

    content = QLabel(value)
    content.setWordWrap(True)
    content.setTextInteractionFlags(Qt.TextInteractionFlag.TextSelectableByMouse)

    layout.addWidget(name)
    layout.addWidget(content, 1)

    return row


class DetailDialog(QDialog):
    changed = Signal()

    def __init__(self, page: BasePage, title: str, size: tuple[int, int] = (920, 720)):
        super().__init__(page)
        self.page = page
        self.api: Api = page.api

        self.setWindowTitle(title)
        self.resize(*size)
        self.setMinimumSize(760, 560)
        self.setModal(True)

        self.root = QVBoxLayout(self)
        self.root.setContentsMargins(24, 20, 24, 18)
        self.root.setSpacing(14)

        self.body = QVBoxLayout()
        self.body.setSpacing(12)
        self.root.addLayout(self.body, 1)

        footer = QHBoxLayout()
        footer.addStretch(1)

        close = QPushButton("Cerrar")
        close.setObjectName("GhostButton")
        close.clicked.connect(self.accept)
        footer.addWidget(close)
        self.root.addLayout(footer)

    def clear_body(self) -> None:
        clear_layout(self.body)

    @staticmethod
    def section(title: str) -> QLabel:
        label = QLabel(title.upper())
        label.setObjectName("CardTitle")

        return label


class ClienteDetalle(DetailDialog):
    def __init__(self, page: BasePage, cliente_id: int):
        super().__init__(page, "Ficha del cliente")
        self.cliente_id = cliente_id
        self.reload()

    def reload(self) -> None:
        payload = self.page.guard(self.api.cliente, self.cliente_id)

        if not payload:
            return

        cliente = payload.get("data") or {}
        self.clear_body()
        self.setWindowTitle(f"Cliente · {cliente.get('nombre_completo') or ''}")

        header = Card()
        header.layout_box.addWidget(self.section("DATOS DEL CLIENTE"))

        name = QLabel(str(cliente.get("nombre_completo") or ""))
        name.setStyleSheet("font-size: 19px; font-weight: 700;")
        header.layout_box.addWidget(name)

        header.layout_box.addWidget(
            _line(
                "Documento",
                f"{cliente.get('tipo_documento') or ''} {cliente.get('numero_documento') or ''}".strip(),
            )
        )
        header.layout_box.addWidget(_line("Teléfono", str(cliente.get("telefono") or "—")))
        header.layout_box.addWidget(_line("Correo", str(cliente.get("email") or "—")))
        header.layout_box.addWidget(_line("Dirección", str(cliente.get("direccion") or "—")))
        header.layout_box.addWidget(_line("Notas", str(cliente.get("notas") or "—")))

        self.body.addWidget(header)

        tabs = QTabWidget()

        equipos = Table(["Equipo", "Serie", "Color", "Accesorios"])
        for equipo in cliente.get("equipos") or []:
            equipos.add_row(
                [
                    str(equipo.get("descripcion") or "—"),
                    str(equipo.get("numero_serie") or "—"),
                    str(equipo.get("color") or "—"),
                    str(equipo.get("accesorios") or "—"),
                ]
            )
        equipos.set_empty_message("Sin equipos registrados.")
        tabs.addTab(equipos, f"Equipos ({len(cliente.get('equipos') or [])})")

        ordenes = Table(["Código", "Equipo", "Estado", "Ingreso", "Costo"])
        for orden in cliente.get("ordenes") or []:
            equipo_desc = (orden.get("equipo") or {}).get("descripcion") or "—"
            ordenes.add_row(
                [
                    str(orden.get("codigo") or "—"),
                    str(equipo_desc),
                    Badge(str(orden.get("estado_label") or ""), str(orden.get("estado_color") or "slate")),
                    format_date(orden.get("fecha_ingreso")),
                    (format_money(orden.get("costo_final") or orden.get("costo_estimado") or 0), "right"),
                ]
            )
        ordenes.set_empty_message("Sin órdenes registradas.")
        tabs.addTab(ordenes, f"Órdenes ({len(cliente.get('ordenes') or [])})")

        ventas = Table(["Código", "Comprobante", "Fecha", "Total", "Estado"])
        for venta in cliente.get("ventas") or []:
            ventas.add_row(
                [
                    str(venta.get("codigo") or "—"),
                    str(venta.get("numero_comprobante") or "—"),
                    format_date(venta.get("fecha")),
                    (format_money(venta.get("total", 0)), "right"),
                    Badge(str(venta.get("estado_label") or ""), str(venta.get("estado_color") or "slate")),
                ]
            )
        ventas.set_empty_message("Sin ventas registradas.")
        tabs.addTab(ventas, f"Ventas ({len(cliente.get('ventas') or [])})")

        self.body.addWidget(tabs, 1)


class OrdenDetalle(DetailDialog):
    def __init__(self, page: BasePage, orden_id: int):
        super().__init__(page, "Orden de servicio", size=(940, 780))
        self.orden_id = orden_id
        self.reload()

    def reload(self) -> None:
        payload = self.page.guard(self.api.orden, self.orden_id)

        if not payload:
            return

        orden = payload.get("data") or {}
        estados = payload.get("estados") or []
        puede_gestionar = bool(payload.get("puede_gestionar"))

        self.clear_body()
        self.setWindowTitle(f"Orden {orden.get('codigo') or ''}")

        header = Card()
        header.layout_box.addWidget(self.section("ORDEN DE SERVICIO"))

        title_row = QHBoxLayout()
        code = QLabel(str(orden.get("codigo") or ""))
        code.setStyleSheet("font-size: 19px; font-weight: 700;")
        title_row.addWidget(code)
        title_row.addStretch(1)
        title_row.addWidget(Badge(str(orden.get("estado_label") or ""), str(orden.get("estado_color") or "slate")))
        header.layout_box.addLayout(title_row)

        cliente = orden.get("cliente") or {}
        equipo = orden.get("equipo") or {}
        tecnico = orden.get("tecnico") or {}

        header.layout_box.addWidget(_line("Cliente", str(cliente.get("nombre_completo") or "—")))
        header.layout_box.addWidget(_line("Teléfono", str(cliente.get("telefono") or "—")))
        header.layout_box.addWidget(_line("Equipo", str(equipo.get("descripcion") or "—")))
        header.layout_box.addWidget(_line("Serie", str(equipo.get("numero_serie") or "—")))
        header.layout_box.addWidget(_line("Técnico", str(tecnico.get("name") or "Sin asignar")))
        header.layout_box.addWidget(_line("Ingreso", format_date(orden.get("fecha_ingreso"))))
        header.layout_box.addWidget(_line("Entrega estimada", format_date(orden.get("fecha_estimada"))))
        header.layout_box.addWidget(_line("Falla reportada", str(orden.get("falla_reportada") or "—")))

        self.body.addWidget(header)

        if puede_gestionar:
            editor = Card()
            editor.layout_box.addWidget(self.section("GESTIÓN TÉCNICA"))

            estado_row = QHBoxLayout()
            estado_row.setSpacing(8)

            self.estado_combo = QComboBox()
            for estado in estados:
                self.estado_combo.addItem(str(estado.get("label") or ""), str(estado.get("value") or ""))

            index = self.estado_combo.findData(str(orden.get("estado") or ""))

            if index >= 0:
                self.estado_combo.setCurrentIndex(index)

            change = QPushButton("Cambiar estado")
            change.setObjectName("PrimaryButton")
            change.clicked.connect(self._change_status)

            estado_row.addWidget(QLabel("Estado"))
            estado_row.addWidget(self.estado_combo, 1)
            estado_row.addWidget(change)
            editor.layout_box.addLayout(estado_row)

            self.diagnostico = QPlainTextEdit(str(orden.get("diagnostico") or ""))
            self.diagnostico.setFixedHeight(62)

            self.solucion = QPlainTextEdit(str(orden.get("solucion") or ""))
            self.solucion.setFixedHeight(62)

            self.observaciones = QPlainTextEdit(str(orden.get("observaciones") or ""))
            self.observaciones.setFixedHeight(56)

            editor.layout_box.addWidget(QLabel("Diagnóstico"))
            editor.layout_box.addWidget(self.diagnostico)
            editor.layout_box.addWidget(QLabel("Solución"))
            editor.layout_box.addWidget(self.solucion)
            editor.layout_box.addWidget(QLabel("Observaciones"))
            editor.layout_box.addWidget(self.observaciones)

            costos = QHBoxLayout()
            costos.setSpacing(8)

            self.costo_estimado = money_spin(float(orden.get("costo_estimado") or 0))
            self.costo_final = money_spin(float(orden.get("costo_final") or 0))

            costos.addWidget(QLabel("Costo estimado"))
            costos.addWidget(self.costo_estimado, 1)
            costos.addWidget(QLabel("Costo final"))
            costos.addWidget(self.costo_final, 1)

            editor.layout_box.addLayout(costos)

            save = QPushButton("Guardar diagnóstico y costos")
            save.setObjectName("PrimaryButton")
            save.clicked.connect(self._save_technical)
            editor.layout_box.addWidget(save, 0, Qt.AlignmentFlag.AlignRight)

            self.body.addWidget(editor)

        ventas = orden.get("ventas") or []

        if ventas:
            ventas_card = Card()
            ventas_card.layout_box.addWidget(self.section("VENTAS DE ESTA ORDEN"))
            table = Table(["Código", "Comprobante", "Fecha", "Total", "Estado"])

            for venta in ventas:
                table.add_row(
                    [
                        str(venta.get("codigo") or "—"),
                        str(venta.get("numero_comprobante") or "—"),
                        format_date(venta.get("fecha")),
                        (format_money(venta.get("total", 0)), "right"),
                        Badge(str(venta.get("estado_label") or ""), str(venta.get("estado_color") or "slate")),
                    ]
                )

            ventas_card.layout_box.addWidget(table)
            self.body.addWidget(ventas_card)

        self.body.addStretch(1)

    def _change_status(self) -> None:
        estado = self.estado_combo.currentData()

        if not estado:
            return

        response = self.page.guard(self.api.cambiar_estado_orden, self.orden_id, estado)

        if not response:
            return

        show_info(self, str(response.get("message") or "Estado actualizado."))
        self.changed.emit()
        self.reload()

    def _save_technical(self) -> None:
        payload = {
            "diagnostico": self.diagnostico.toPlainText().strip() or None,
            "solucion": self.solucion.toPlainText().strip() or None,
            "observaciones": self.observaciones.toPlainText().strip() or None,
            "costo_estimado": self.costo_estimado.value() or None,
            "costo_final": self.costo_final.value() or None,
        }

        response = self.page.guard(self.api.actualizar_diagnostico, self.orden_id, payload)

        if not response:
            return

        show_info(self, "Diagnóstico y costos actualizados.")
        self.changed.emit()
        self.reload()


class VentaDetalle(DetailDialog):
    def __init__(self, page: BasePage, venta_id: int):
        super().__init__(page, "Detalle de la venta", size=(940, 780))
        self.venta_id = venta_id
        self.reload()

    def reload(self) -> None:
        payload = self.page.guard(self.api.venta, self.venta_id)

        if not payload:
            return

        venta = payload.get("data") or {}
        self.venta = venta

        self.clear_body()
        self.setWindowTitle(f"Venta {venta.get('codigo') or ''}")

        header = Card()
        header.layout_box.addWidget(self.section("VENTA"))

        title_row = QHBoxLayout()
        code = QLabel(str(venta.get("codigo") or ""))
        code.setStyleSheet("font-size: 19px; font-weight: 700;")
        title_row.addWidget(code)
        title_row.addStretch(1)
        title_row.addWidget(Badge(str(venta.get("estado_label") or ""), str(venta.get("estado_color") or "slate")))
        header.layout_box.addLayout(title_row)

        vendedor = venta.get("vendedor") or {}

        header.layout_box.addWidget(_line("Cliente", str(venta.get("cliente_nombre") or "—")))
        header.layout_box.addWidget(_line("Documento", str(venta.get("cliente_documento") or "—")))
        header.layout_box.addWidget(_line("Comprobante", str(venta.get("numero_comprobante") or "—")))
        header.layout_box.addWidget(_line("Fecha", format_date(venta.get("fecha"))))
        header.layout_box.addWidget(_line("Vendedor", str(vendedor.get("name") or "—")))

        self.body.addWidget(header)

        totals = QHBoxLayout()
        totals.setSpacing(12)

        totals.addWidget(self._total_card("Subtotal sin IVA", format_money(venta.get("subtotal", 0))))
        totals.addWidget(self._total_card("IVA 15% incluido", format_money(venta.get("iva", 0))))
        totals.addWidget(self._total_card("Descuento", format_money(venta.get("descuento", 0))))
        totals.addWidget(self._total_card("Total", format_money(venta.get("total", 0)), accent=True))
        totals.addWidget(self._total_card("Saldo", format_money(venta.get("saldo", 0)), accent=float(venta.get("saldo") or 0) > 0))

        self.body.addLayout(totals)

        items = Table(["Descripción", "Cant.", "Precio", "Subtotal"])

        for item in venta.get("items") or []:
            items.add_row(
                [
                    str(item.get("descripcion") or "—"),
                    (str(item.get("cantidad") or 0), "right"),
                    (format_money(item.get("precio_unitario", 0)), "right"),
                    (format_money(item.get("subtotal", 0)), "right"),
                ]
            )

        items.set_empty_message("La venta no tiene líneas registradas.")
        items.setMaximumHeight(190)

        items_card = Card()
        items_card.layout_box.addWidget(self.section("DETALLE"))
        items_card.layout_box.addWidget(items)
        self.body.addWidget(items_card)

        pagos = Table(["Fecha", "Monto", "Método", "Referencia", "Registrado por"])

        for pago in venta.get("pagos") or []:
            pagos.add_row(
                [
                    format_date(pago.get("fecha")),
                    (format_money(pago.get("monto", 0)), "right"),
                    str(pago.get("metodo_pago_label") or pago.get("metodo_pago") or "—"),
                    str(pago.get("referencia") or "—"),
                    str(pago.get("usuario") or "—"),
                ]
            )

        pagos.set_empty_message("Todavía no se registraron cobros.")
        pagos.setMaximumHeight(170)

        pagos_card = Card()
        pagos_card.layout_box.addWidget(self.section("COBROS"))
        pagos_card.layout_box.addWidget(pagos)

        actions = QHBoxLayout()
        actions.setSpacing(8)

        if float(venta.get("saldo") or 0) > 0 and self.page.can("manageSales"):
            cobrar = QPushButton("Registrar cobro")
            cobrar.setObjectName("PrimaryButton")
            cobrar.clicked.connect(self._register_payment)
            actions.addWidget(cobrar)

        if self.page.can("manageSales") and venta.get("estado") != "anulada":
            anular = QPushButton("Anular venta")
            anular.setObjectName("DangerButton")
            anular.clicked.connect(self._cancel_sale)
            actions.addWidget(anular)

        actions.addStretch(1)
        pagos_card.layout_box.addLayout(actions)

        self.body.addWidget(pagos_card, 1)

    def _total_card(self, label: str, value: str, accent: bool = False) -> QWidget:
        card = Card(margins=12, spacing=2)
        caption = QLabel(label.upper())
        caption.setObjectName("CardTitle")
        amount = QLabel(value)
        color = "#047857" if accent else "#0f172a"
        amount.setStyleSheet(f"font-size: 16px; font-weight: 700; color: {color};")
        card.layout_box.addWidget(caption)
        card.layout_box.addWidget(amount)

        return card

    def _register_payment(self) -> None:
        from .forms import PagoDialog

        dialog = PagoDialog(self.api, self.venta, self)

        if dialog.exec() != QDialog.DialogCode.Accepted:
            return

        show_info(self, "Cobro registrado correctamente.")
        self.changed.emit()
        self.reload()

    def _cancel_sale(self) -> None:
        if not confirm(self, "Se anulará la venta y se devolverá el stock al catálogo.\n¿Continuar?"):
            return

        response = self.page.guard(self.api.anular_venta, self.venta_id)

        if not response:
            return

        show_info(self, str(response.get("message") or "Venta anulada."))
        self.changed.emit()
        self.reload()
