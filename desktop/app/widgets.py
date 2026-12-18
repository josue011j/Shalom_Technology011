"""Widgets reutilizables: tarjetas, tablas, badges, paginador, gráfico y buscadores."""

from __future__ import annotations

from contextlib import contextmanager
from typing import Any, Callable, Iterable

from PySide6.QtCore import QRectF, Qt, QTimer, Signal
from PySide6.QtGui import QColor, QFont, QPainter, QPainterPath, QPen
from PySide6.QtWidgets import (
    QAbstractItemView,
    QApplication,
    QComboBox,
    QFrame,
    QHBoxLayout,
    QHeaderView,
    QLabel,
    QMessageBox,
    QPushButton,
    QTableWidget,
    QTableWidgetItem,
    QVBoxLayout,
    QWidget,
)

from .config import format_money, format_number
from .theme import ACCENT, BORDER, MUTED, TONES


@contextmanager
def busy():
    QApplication.setOverrideCursor(Qt.CursorShape.WaitCursor)
    try:
        yield
    finally:
        QApplication.restoreOverrideCursor()


def show_error(parent: QWidget | None, message: str, title: str = "No se pudo completar") -> None:
    QMessageBox.warning(parent, title, message)


def show_info(parent: QWidget | None, message: str, title: str = "Listo") -> None:
    QMessageBox.information(parent, title, message)


def confirm(parent: QWidget | None, message: str, title: str = "Confirmar") -> bool:
    answer = QMessageBox.question(
        parent,
        title,
        message,
        QMessageBox.StandardButton.Yes | QMessageBox.StandardButton.No,
        QMessageBox.StandardButton.No,
    )

    return answer == QMessageBox.StandardButton.Yes


class Card(QFrame):
    def __init__(self, parent: QWidget | None = None, margins: int = 16, spacing: int = 10):
        super().__init__(parent)
        self.setObjectName("Card")
        self.layout_box = QVBoxLayout(self)
        self.layout_box.setContentsMargins(margins, margins, margins, margins)
        self.layout_box.setSpacing(spacing)
        self.body = self.layout_box


class Badge(QLabel):
    def __init__(self, text: str = "", tone: str = "slate", parent: QWidget | None = None):
        super().__init__(text, parent)
        self.setAlignment(Qt.AlignmentFlag.AlignCenter)
        self.set_tone(tone)

    def set_tone(self, tone: str) -> None:
        background, foreground = TONES.get(tone, TONES["slate"])
        self.setStyleSheet(
            f"background: {background}; color: {foreground}; border-radius: 9px;"
            " padding: 2px 9px; font-size: 11px; font-weight: 700;"
        )


class StatCard(Card):
    def __init__(self, title: str, value: str = "—", hint: str = "", tone: str = "emerald"):
        super().__init__(margins=16, spacing=4)

        header = QHBoxLayout()
        header.setSpacing(8)

        dot = QFrame()
        dot.setFixedSize(8, 8)
        background, _ = TONES.get(tone, TONES["slate"])
        dot.setStyleSheet(f"background: {background}; border-radius: 4px;")

        self.title_label = QLabel(title.upper())
        self.title_label.setObjectName("CardTitle")

        header.addWidget(dot)
        header.addWidget(self.title_label)
        header.addStretch(1)

        self.value_label = QLabel(value)
        self.value_label.setObjectName("StatValue")

        self.hint_label = QLabel(hint)
        self.hint_label.setObjectName("StatHint")

        self.layout_box.addLayout(header)
        self.layout_box.addWidget(self.value_label)

        if hint:
            self.layout_box.addWidget(self.hint_label)

    def set_value(self, value: str, hint: str | None = None) -> None:
        self.value_label.setText(value)

        if hint is not None:
            self.hint_label.setText(hint)


class Table(QTableWidget):
    """Tabla de solo lectura con datos asociados por fila."""

    def __init__(self, headers: Iterable[str], parent: QWidget | None = None):
        headers = list(headers)
        super().__init__(0, len(headers), parent)

        self.setHorizontalHeaderLabels(headers)
        self.verticalHeader().setVisible(False)
        self.setShowGrid(False)
        self.setSelectionBehavior(QAbstractItemView.SelectionBehavior.SelectRows)
        self.setSelectionMode(QAbstractItemView.SelectionMode.SingleSelection)
        self.setEditTriggers(QAbstractItemView.EditTrigger.NoEditTriggers)
        self.setFocusPolicy(Qt.FocusPolicy.NoFocus)
        self.verticalHeader().setDefaultSectionSize(38)
        self.horizontalHeader().setHighlightSections(False)
        self.horizontalHeader().setSectionResizeMode(QHeaderView.ResizeMode.ResizeToContents)
        self.horizontalHeader().setStretchLastSection(True)

    def clear_rows(self) -> None:
        self.setRowCount(0)

    def add_row(self, values: Iterable[Any], data: Any = None) -> int:
        row = self.rowCount()
        self.insertRow(row)

        for column, value in enumerate(values):
            align = "left"

            if isinstance(value, tuple) and len(value) == 2:
                value, align = value

            if isinstance(value, QWidget):
                holder = QWidget()
                layout = QHBoxLayout(holder)
                layout.setContentsMargins(4, 2, 4, 2)

                if align == "right":
                    layout.addStretch(1)
                    layout.addWidget(value)
                elif align == "center":
                    layout.addStretch(1)
                    layout.addWidget(value)
                    layout.addStretch(1)
                else:
                    layout.addWidget(value)

                self.setCellWidget(row, column, holder)
                continue

            item = QTableWidgetItem("—" if value is None else str(value))
            item.setFlags(Qt.ItemFlag.ItemIsEnabled | Qt.ItemFlag.ItemIsSelectable)

            if align == "right":
                item.setTextAlignment(Qt.AlignmentFlag.AlignRight | Qt.AlignmentFlag.AlignVCenter)
            elif align == "center":
                item.setTextAlignment(Qt.AlignmentFlag.AlignHCenter | Qt.AlignmentFlag.AlignVCenter)

            if data is not None and column == 0:
                item.setData(Qt.ItemDataRole.UserRole, data)

            self.setItem(row, column, item)

        return row

    def selected_data(self) -> Any:
        row = self.currentRow()

        if row < 0:
            return None

        item = self.item(row, 0)

        return item.data(Qt.ItemDataRole.UserRole) if item else None

    def set_empty_message(self, message: str) -> None:
        if self.rowCount() == 0:
            self.setRowCount(1)
            item = QTableWidgetItem(message)
            item.setFlags(Qt.ItemFlag.NoItemFlags)
            item.setForeground(QColor(MUTED))
            item.setTextAlignment(Qt.AlignmentFlag.AlignCenter)
            self.setItem(0, 0, item)
            self.setSpan(0, 0, 1, self.columnCount())


class Paginator(QWidget):
    changed = Signal(int)

    def __init__(self, parent: QWidget | None = None):
        super().__init__(parent)
        self.page = 1
        self.last_page = 1
        self.total = 0

        layout = QHBoxLayout(self)
        layout.setContentsMargins(0, 0, 0, 0)
        layout.setSpacing(10)

        self.info = QLabel("")
        self.info.setObjectName("Muted")

        self.previous = QPushButton("‹ Anterior")
        self.previous.setObjectName("GhostButton")
        self.previous.clicked.connect(lambda: self._go(-1))

        self.next = QPushButton("Siguiente ›")
        self.next.setObjectName("GhostButton")
        self.next.clicked.connect(lambda: self._go(1))

        layout.addWidget(self.info)
        layout.addStretch(1)
        layout.addWidget(self.previous)
        layout.addWidget(self.next)

        self.set_meta({})

    def set_meta(self, meta: dict[str, Any] | None) -> None:
        meta = meta or {}
        self.page = int(meta.get("current_page") or 1)
        self.last_page = int(meta.get("last_page") or 1)
        self.total = int(meta.get("total") or 0)

        if self.total == 0:
            self.info.setText("Sin resultados")
        else:
            self.info.setText(f"{format_number(self.total)} registros · página {self.page} de {self.last_page}")

        self.previous.setEnabled(self.page > 1)
        self.next.setEnabled(self.page < self.last_page)

    def reset(self) -> None:
        self.page = 1

    def _go(self, delta: int) -> None:
        target = self.page + delta

        if target < 1 or target > self.last_page:
            return

        self.page = target
        self.changed.emit(target)


class SearchCombo(QComboBox):
    """Combo editable que consulta al servidor mientras se escribe."""

    selected = Signal(object)

    def __init__(
        self,
        loader: Callable[[str], list[tuple[str, Any]]],
        placeholder: str = "Buscar…",
        parent: QWidget | None = None,
    ):
        super().__init__(parent)
        self._loader = loader
        self._selected_id: Any = None
        self._loading = False

        self.setEditable(True)
        self.setInsertPolicy(QComboBox.InsertPolicy.NoInsert)
        self.setMinimumWidth(240)
        self.setMaxVisibleItems(15)
        self.lineEdit().setPlaceholderText(placeholder)

        self._timer = QTimer(self)
        self._timer.setSingleShot(True)
        self._timer.setInterval(280)
        self._timer.timeout.connect(self._search)

        self.lineEdit().textEdited.connect(self._on_text_edited)
        self.currentIndexChanged.connect(self._on_index_changed)

        QTimer.singleShot(60, lambda: self._search(open_popup=False))

    def _on_text_edited(self, _text: str) -> None:
        self._selected_id = None
        self._timer.start()

    def _on_index_changed(self, index: int) -> None:
        if index < 0 or self._loading:
            return

        identifier = self.itemData(index)

        if identifier is None:
            return

        self._selected_id = identifier
        self.selected.emit(identifier)

    def _search(self, open_popup: bool = True) -> None:
        search = self.lineEdit().text().strip()
        text = self.lineEdit().text()

        try:
            items = self._loader(search)
        except Exception:  # noqa: BLE001 - la página reporta el error real
            items = []

        self._loading = True
        self.clear()

        for label, identifier in items:
            self.addItem(label, identifier)

        self.setCurrentIndex(-1)
        self.lineEdit().setText(text)
        self.lineEdit().setCursorPosition(len(text))
        self._loading = False

        if open_popup and items and self.lineEdit().hasFocus():
            self.showPopup()

    def current_id(self) -> Any:
        return self._selected_id

    def set_selected(self, identifier: Any, label: str) -> None:
        self._selected_id = identifier
        self._loading = True
        self.clear()
        self.addItem(label, identifier)
        self.setCurrentIndex(0)
        self._loading = False


class BarChart(QWidget):
    """Gráfico de barras simple dibujado con QPainter (sin dependencias extra)."""

    def __init__(self, parent: QWidget | None = None):
        super().__init__(parent)
        self.setMinimumHeight(200)
        self._labels: list[str] = []
        self._values: list[float] = []
        self._format = "money"

    def set_data(self, labels: list[str], values: list[float], data_format: str = "money") -> None:
        self._labels = labels
        self._values = values
        self._format = data_format
        self.update()

    def paintEvent(self, event) -> None:  # noqa: N802 - API de Qt
        painter = QPainter(self)
        painter.setRenderHint(QPainter.RenderHint.Antialiasing)
        painter.fillRect(self.rect(), QColor("#ffffff"))

        if not self._values:
            painter.setPen(QColor(MUTED))
            painter.drawText(self.rect(), Qt.AlignmentFlag.AlignCenter, "Sin datos para mostrar")
            return

        font = QFont(self.font())
        font.setPointSize(8)
        painter.setFont(font)

        left, right, top, bottom = 12, 12, 26, 26
        width = max(1, self.width() - left - right)
        height = max(1, self.height() - top - bottom)
        maximum = max(self._values) or 1

        painter.setPen(QPen(QColor(BORDER), 1))

        for step in range(1, 4):
            y = top + height - (height * step / 3)
            painter.drawLine(left, int(y), left + width, int(y))

        count = len(self._values)
        slot = width / count
        bar_width = min(46.0, slot * 0.52)

        for index, value in enumerate(self._values):
            center = left + slot * index + slot / 2
            bar_height = (value / maximum) * (height - 18)
            rect = QRectF(center - bar_width / 2, top + height - bar_height, bar_width, bar_height)

            path = QPainterPath()
            path.addRoundedRect(rect, 6, 6)
            painter.fillPath(path, QColor(ACCENT if value > 0 else "#e2e8f0"))

            painter.setPen(QColor(MUTED))
            label = self._labels[index] if index < len(self._labels) else ""
            painter.drawText(
                QRectF(center - slot / 2, top + height + 4, slot, 18),
                Qt.AlignmentFlag.AlignHCenter | Qt.AlignmentFlag.AlignTop,
                label,
            )

            if value > 0:
                text = format_money(value) if self._format == "money" else format_number(value)
                painter.setPen(QColor("#334155"))
                painter.drawText(
                    QRectF(center - slot / 2, rect.top() - 18, slot, 16),
                    Qt.AlignmentFlag.AlignHCenter | Qt.AlignmentFlag.AlignBottom,
                    text,
                )


class EmptyState(QLabel):
    def __init__(self, message: str, parent: QWidget | None = None):
        super().__init__(message, parent)
        self.setObjectName("Muted")
        self.setAlignment(Qt.AlignmentFlag.AlignCenter)
        self.setWordWrap(True)


class MiniStats(Card):
    """Fila compacta de indicadores: etiqueta + valor."""

    def __init__(self, parent: QWidget | None = None):
        super().__init__(parent, margins=14, spacing=0)
        self.row = QHBoxLayout()
        self.row.setSpacing(18)
        self.layout_box.addLayout(self.row)

    def set_values(self, items: list[tuple[str, str, str]]) -> None:
        clear_layout(self.row)

        for index, (label, value, tone) in enumerate(items):
            if index > 0:
                separator = QFrame()
                separator.setFrameShape(QFrame.Shape.VLine)
                separator.setStyleSheet("color: #e2e8f0;")
                separator.setFixedHeight(30)
                self.row.addWidget(separator)

            block = QWidget()
            layout = QVBoxLayout(block)
            layout.setContentsMargins(0, 0, 0, 0)
            layout.setSpacing(1)

            caption = QLabel(label.upper())
            caption.setObjectName("CardTitle")

            amount = QLabel(value)
            _, foreground = TONES.get(tone, TONES["slate"])
            amount.setStyleSheet(f"font-size: 17px; font-weight: 700; color: {foreground};")

            layout.addWidget(caption)
            layout.addWidget(amount)

            self.row.addWidget(block)

        self.row.addStretch(1)


def clear_layout(layout) -> None:
    """Elimina todos los widgets e hijos de un layout."""

    while layout.count():
        item = layout.takeAt(0)
        widget = item.widget()

        if widget is not None:
            widget.setParent(None)
            widget.deleteLater()
            continue

        child = item.layout()

        if child is not None:
            clear_layout(child)

