"""Formularios de alta: cliente, equipo, orden de servicio y cobro."""

from __future__ import annotations

from typing import Any, Callable

from PySide6.QtCore import QDate, QLocale, Qt, Signal
from PySide6.QtWidgets import (
    QCheckBox,
    QComboBox,
    QDateEdit,
    QDialog,
    QDoubleSpinBox,
    QFormLayout,
    QHBoxLayout,
    QLabel,
    QLineEdit,
    QPlainTextEdit,
    QPushButton,
    QVBoxLayout,
    QWidget,
)

from .api import Api, ApiError
from .config import today_iso
from .theme import MUTED
from .widgets import SearchCombo, busy, format_money

BOLIVIA = QLocale(QLocale.Language.Spanish, QLocale.Country.Bolivia)


def money_spin(value: float = 0.0, maximum: float = 999999.0) -> QDoubleSpinBox:
    spin = QDoubleSpinBox()
    spin.setLocale(BOLIVIA)
    spin.setDecimals(2)
    spin.setMinimum(0.0)
    spin.setMaximum(maximum)
    spin.setSingleStep(10.0)
    spin.setPrefix("Bs ")
    spin.setGroupSeparatorShown(True)
    spin.setValue(float(value or 0))
    spin.setMinimumWidth(150)

    return spin


def date_edit(iso: str | None = None, maximum_today: bool = True) -> QDateEdit:
    edit = QDateEdit()
    edit.setCalendarPopup(True)
    edit.setDisplayFormat("dd/MM/yyyy")
    edit.setLocale(BOLIVIA)
    edit.setDate(QDate.fromString(iso or today_iso(), "yyyy-MM-dd") if iso else QDate.currentDate())

    if maximum_today:
        edit.setMaximumDate(QDate.currentDate())

    return edit


def iso_of(edit: QDateEdit) -> str:
    return edit.date().toString("yyyy-MM-dd")


class FormDialog(QDialog):
    saved = Signal(dict)

    def __init__(self, api: Api, title: str, parent: QWidget | None = None):
        super().__init__(parent)
        self.api = api
        self.setWindowTitle(title)
        self.setMinimumWidth(560)
        self.setModal(True)

        self.root = QVBoxLayout(self)
        self.root.setContentsMargins(24, 22, 24, 20)
        self.root.setSpacing(14)

        heading = QLabel(title)
        heading.setStyleSheet("font-size: 17px; font-weight: 700;")
        self.root.addWidget(heading)

        self.form = QFormLayout()
        self.form.setLabelAlignment(Qt.AlignmentFlag.AlignLeft | Qt.AlignmentFlag.AlignVCenter)
        self.form.setFormAlignment(Qt.AlignmentFlag.AlignTop)
        self.form.setHorizontalSpacing(16)
        self.form.setVerticalSpacing(10)
        self.root.addLayout(self.form)

        self.error_label = QLabel("")
        self.error_label.setStyleSheet("color: #be123c; font-size: 12px;")
        self.error_label.setWordWrap(True)
        self.error_label.hide()
        self.root.addWidget(self.error_label)

        self.root.addStretch(1)

        buttons = QHBoxLayout()
        buttons.addStretch(1)

        cancel = QPushButton("Cancelar")
        cancel.setObjectName("GhostButton")
        cancel.clicked.connect(self.reject)

        self.save_button = QPushButton("Guardar")
        self.save_button.setObjectName("PrimaryButton")
        self.save_button.setMinimumWidth(130)
        self.save_button.clicked.connect(self.save)

        buttons.addWidget(cancel)
        buttons.addWidget(self.save_button)
        self.root.addLayout(buttons)

    # ------------------------------------------------------------- helpers

    def add(self, label: str, widget: QWidget, required: bool = False) -> QWidget:
        caption = label + (" *" if required else "")
        self.form.addRow(caption, widget)

        return widget

    def add_text(self, label: str, placeholder: str = "", height: int = 70, required: bool = False) -> QPlainTextEdit:
        edit = QPlainTextEdit()
        edit.setPlaceholderText(placeholder)
        edit.setFixedHeight(height)
        self.add(label, edit, required)

        return edit

    def add_divider(self, title: str) -> None:
        divider = QLabel(title.upper())
        divider.setStyleSheet(f"color: {MUTED}; font-size: 11px; font-weight: 700; letter-spacing: 1px;")
        self.form.addRow(divider)

    def fail(self, message: str) -> None:
        self.error_label.setText(message)
        self.error_label.show()

    def clear_error(self) -> None:
        self.error_label.hide()
        self.error_label.setText("")

    def submit(self, action: Callable[[], Any]) -> None:
        self.clear_error()
        self.save_button.setEnabled(False)
        self.save_button.setText("Guardando…")

        try:
            with busy():
                data = action()
        except ApiError as error:
            details = [
                str(values[0])
                for values in (error.errors or {}).values()
                if isinstance(values, list) and values
            ]
            message = error.message

            if details:
                message = "\n".join(dict.fromkeys([message, *details]))

            self.fail(message)
            self.save_button.setEnabled(True)
            self.save_button.setText("Guardar")
            return

        self.saved.emit(data or {})
        self.accept()

    def save(self) -> None:
        raise NotImplementedError


class ClienteDialog(FormDialog):
    def __init__(self, api: Api, parent: QWidget | None = None):
        super().__init__(api, "Nuevo cliente", parent)

        self.nombres = self.add("Nombres", QLineEdit(), True)
        self.apellidos = self.add("Apellidos", QLineEdit(), True)

        self.tipo_documento = QComboBox()
        self.tipo_documento.addItems(["CI", "NIT", "Pasaporte"])
        self.add("Tipo de documento", self.tipo_documento)

        self.numero_documento = self.add("Número de documento", QLineEdit(), True)
        self.telefono = self.add("Teléfono", QLineEdit())
        self.email = self.add("Correo electrónico", QLineEdit())
        self.direccion = self.add("Dirección", QLineEdit())
        self.notas = self.add_text("Notas", "Referencias, horarios de contacto, etc.", 60)

        self.nombres.setFocus()

    def save(self) -> None:
        nombres = self.nombres.text().strip()
        apellidos = self.apellidos.text().strip()
        documento = self.numero_documento.text().strip()

        if not nombres or not apellidos:
            self.fail("Ingresa los nombres y apellidos del cliente.")
            return

        if not documento:
            self.fail("Ingresa el CI, NIT o pasaporte del cliente.")
            return

        payload = {
            "nombres": nombres,
            "apellidos": apellidos,
            "tipo_documento": self.tipo_documento.currentText(),
            "numero_documento": documento,
            "telefono": self.telefono.text().strip() or None,
            "email": self.email.text().strip() or None,
            "direccion": self.direccion.text().strip() or None,
            "notas": self.notas.toPlainText().strip() or None,
        }

        self.submit(lambda: self.api.crear_cliente(payload))


class EquipoDialog(FormDialog):
    def __init__(self, api: Api, parent: QWidget | None = None):
        super().__init__(api, "Nuevo equipo", parent)

        self.client_combo = SearchCombo(self._search_clients, "Buscar cliente por nombre o CI…")
        self.add("Cliente", self.client_combo, True)

        self.tipo = QComboBox()
        self.tipo.addItem("Celular", "celular")
        self.tipo.addItem("Computadora", "computadora")
        self.tipo.addItem("Tablet", "tablet")
        self.tipo.addItem("Otro", "otro")
        self.add("Tipo de equipo", self.tipo)

        self.marca = self.add("Marca", QLineEdit(), True)
        self.modelo = self.add("Modelo", QLineEdit(), True)
        self.numero_serie = self.add("Número de serie", QLineEdit())
        self.color = self.add("Color", QLineEdit())

        self.accesorios = self.add_text("Accesorios entregados", "Cargador, funda, cable…", 56)
        self.observaciones = self.add_text("Observaciones", "Detalles visibles del equipo al recibirlo.", 56)

    def _search_clients(self, search: str) -> list[tuple[str, Any]]:
        try:
            data = self.api.clientes(search=search)
        except ApiError:
            return []

        return [
            (f"{cliente.get('nombre_completo')} · {cliente.get('numero_documento')}", cliente.get("id"))
            for cliente in data.get("data", [])
        ]

    def save(self) -> None:
        cliente_id = self.client_combo.current_id()

        if not cliente_id:
            self.fail("Selecciona el cliente dueño del equipo.")
            return

        if not self.marca.text().strip() or not self.modelo.text().strip():
            self.fail("Ingresa la marca y el modelo del equipo.")
            return

        payload = {
            "cliente_id": cliente_id,
            "tipo": self.tipo.currentData(),
            "marca": self.marca.text().strip(),
            "modelo": self.modelo.text().strip(),
            "numero_serie": self.numero_serie.text().strip() or None,
            "color": self.color.text().strip() or None,
            "accesorios": self.accesorios.toPlainText().strip() or None,
            "observaciones": self.observaciones.toPlainText().strip() or None,
        }

        self.submit(lambda: self.api.crear_equipo(payload))


class OrdenDialog(FormDialog):
    def __init__(self, api: Api, user: dict[str, Any], parent: QWidget | None = None):
        super().__init__(api, "Nueva orden de servicio", parent)
        self.user = user
        self.is_admin = str(user.get("role") or "") in {"programador", "dueno"}

        self.client_combo = SearchCombo(self._search_clients, "Buscar cliente por nombre o CI…")
        self.client_combo.selected.connect(self._load_equipment)
        self.add("Cliente", self.client_combo, True)

        self.equipo = QComboBox()
        self.equipo.setMinimumWidth(280)
        self.equipo.addItem("Selecciona primero un cliente", None)
        self.add("Equipo", self.equipo, True)

        self.fecha_ingreso = date_edit()
        self.add("Fecha de ingreso", self.fecha_ingreso, True)

        estimated_row = QWidget()
        estimated_layout = QHBoxLayout(estimated_row)
        estimated_layout.setContentsMargins(0, 0, 0, 0)
        estimated_layout.setSpacing(8)

        self.schedule_delivery = QCheckBox("Programar")
        self.fecha_estimada = date_edit(maximum_today=False)
        self.fecha_estimada.setEnabled(False)
        self.fecha_estimada.setMinimumDate(QDate.currentDate())
        self.schedule_delivery.toggled.connect(self.fecha_estimada.setEnabled)

        estimated_layout.addWidget(self.schedule_delivery)
        estimated_layout.addWidget(self.fecha_estimada, 1)
        self.add("Fecha estimada", estimated_row)

        self.falla = self.add_text("Falla reportada", "Describe lo que reporta el cliente.", 70, True)
        self.diagnostico = self.add_text("Diagnóstico", "Opcional: hallazgo técnico inicial.", 56)

        costs = QWidget()
        costs_layout = QHBoxLayout(costs)
        costs_layout.setContentsMargins(0, 0, 0, 0)
        costs_layout.setSpacing(8)

        self.costo_estimado = money_spin()
        self.costo_final = money_spin()

        costs_layout.addWidget(QLabel("Estimado"))
        costs_layout.addWidget(self.costo_estimado, 1)
        costs_layout.addSpacing(8)
        costs_layout.addWidget(QLabel("Final"))
        costs_layout.addWidget(self.costo_final, 1)

        self.add("Costos", costs)

        self.tecnico = QComboBox()
        self.tecnico.addItem("Sin asignar", None)
        self.add("Técnico responsable", self.tecnico)

        if not self.is_admin:
            self.tecnico.setEnabled(False)
            self.tecnico.setToolTip("Las órdenes que registres quedan asignadas a tu usuario.")

        self.observaciones = self.add_text("Observaciones", "Estado del equipo, golpes, humedad…", 56)

        self._load_technicians()

    # ------------------------------------------------------------- cargas

    def _search_clients(self, search: str) -> list[tuple[str, Any]]:
        try:
            data = self.api.clientes(search=search)
        except ApiError:
            return []

        return [
            (f"{cliente.get('nombre_completo')} · {cliente.get('numero_documento')}", cliente.get("id"))
            for cliente in data.get("data", [])
        ]

    def _load_equipment(self, cliente_id: Any) -> None:
        self.equipo.clear()
        self.equipo.addItem("Cargando equipos…", None)

        try:
            data = self.api.equipos(cliente_id=cliente_id)
        except ApiError:
            self.equipo.clear()
            self.equipo.addItem("No se pudieron cargar los equipos", None)
            return

        equipos = data.get("data") or []

        self.equipo.clear()

        if not equipos:
            self.equipo.addItem("Este cliente no tiene equipos registrados", None)
            return

        for equipo in equipos:
            label = str(equipo.get("descripcion") or f"{equipo.get('marca')} {equipo.get('modelo')}")
            serie = equipo.get("numero_serie")

            if serie:
                label = f"{label} · {serie}"

            self.equipo.addItem(label, equipo.get("id"))

    def _load_technicians(self) -> None:
        if not self.is_admin:
            return

        try:
            data = self.api.tecnicos()
        except ApiError:
            return

        for tecnico in data.get("data") or []:
            self.tecnico.addItem(str(tecnico.get("name") or ""), tecnico.get("id"))

    # -------------------------------------------------------------- guardar

    def save(self) -> None:
        cliente_id = self.client_combo.current_id()
        equipo_id = self.equipo.currentData()

        if not cliente_id:
            self.fail("Selecciona el cliente.")
            return

        if not equipo_id:
            self.fail("Selecciona el equipo que se va a reparar.")
            return

        if not self.falla.toPlainText().strip():
            self.fail("Describe la falla reportada por el cliente.")
            return

        if self.schedule_delivery.isChecked() and self.fecha_estimada.date() < self.fecha_ingreso.date():
            self.fail("La fecha estimada no puede ser anterior a la fecha de ingreso.")
            return

        payload = {
            "cliente_id": cliente_id,
            "equipo_id": equipo_id,
            "tecnico_id": self.tecnico.currentData(),
            "fecha_ingreso": iso_of(self.fecha_ingreso),
            "fecha_estimada": iso_of(self.fecha_estimada) if self.schedule_delivery.isChecked() else None,
            "falla_reportada": self.falla.toPlainText().strip(),
            "diagnostico": self.diagnostico.toPlainText().strip() or None,
            "costo_estimado": self.costo_estimado.value() or None,
            "costo_final": self.costo_final.value() or None,
            "observaciones": self.observaciones.toPlainText().strip() or None,
        }

        self.submit(lambda: self.api.crear_orden(payload))


class PagoDialog(FormDialog):
    def __init__(self, api: Api, venta: dict[str, Any], parent: QWidget | None = None):
        super().__init__(api, "Registrar cobro", parent)
        self.venta = venta

        saldo = float(venta.get("saldo") or 0)
        total = float(venta.get("total") or 0)

        summary = QLabel(
            f"{venta.get('codigo')} · {venta.get('cliente_nombre')}\n"
            f"Total {format_money(total)} · saldo {format_money(saldo)}"
        )
        summary.setStyleSheet(f"color: {MUTED}; font-size: 12px;")
        summary.setWordWrap(True)
        self.root.insertWidget(1, summary)

        self.monto = money_spin(saldo if saldo > 0 else 0)
        self.monto.setMaximum(max(saldo, 0.01) if saldo > 0 else 999999.0)
        self.add("Monto del cobro", self.monto, True)

        self.metodo = QComboBox()
        self.metodo.addItem("Efectivo", "efectivo")
        self.metodo.addItem("Transferencia", "transferencia")
        self.metodo.addItem("Tarjeta", "tarjeta")
        self.metodo.addItem("QR", "qr")
        self.add("Método de pago", self.metodo)

        self.fecha = date_edit()
        self.add("Fecha", self.fecha)

        self.referencia = self.add("Referencia", QLineEdit())
        self.notas = self.add_text("Notas", "Opcional", 56)

        self.monto.setFocus()
        self.monto.selectAll()

    def save(self) -> None:
        monto = round(self.monto.value(), 2)

        if monto <= 0:
            self.fail("El monto del cobro debe ser mayor a cero.")
            return

        payload = {
            "monto": monto,
            "metodo_pago": self.metodo.currentData(),
            "fecha": iso_of(self.fecha),
            "referencia": self.referencia.text().strip() or None,
            "notas": self.notas.toPlainText().strip() or None,
        }

        self.submit(lambda: self.api.registrar_pago(int(self.venta["id"]), payload))
