"""Catálogo de productos (solo lectura desde el escritorio)."""

from __future__ import annotations

from typing import Any

from PySide6.QtWidgets import (
    QCheckBox,
    QComboBox,
    QHBoxLayout,
    QLabel,
    QLineEdit,
    QPushButton,
    QVBoxLayout,
    QWidget,
)

from ..base_page import BasePage
from ..config import format_money
from ..theme import MUTED
from ..widgets import Badge, Card, Paginator, Table


class CatalogoPage(BasePage):
    page_title = "Catálogo"
    page_subtitle = "Repuestos y accesorios con stock actualizado."

    def __init__(self, window):
        super().__init__(window)

        layout = QVBoxLayout(self)
        layout.setContentsMargins(0, 0, 0, 0)
        layout.setSpacing(14)

        filters = QHBoxLayout()
        filters.setSpacing(8)

        self.search_input = QLineEdit()
        self.search_input.setPlaceholderText("Buscar por nombre, código, marca o modelo…")
        self.search_input.setClearButtonEnabled(True)
        self.search_input.returnPressed.connect(lambda: self._load(1))

        search_button = QPushButton("Buscar")
        search_button.clicked.connect(lambda: self._load(1))

        self.category_combo = QComboBox()
        self.category_combo.setMinimumWidth(170)
        self.category_combo.currentIndexChanged.connect(lambda _: self._load(1))

        self.stock_check = QCheckBox("Solo con stock")
        self.stock_check.stateChanged.connect(lambda _: self._load(1))

        filters.addWidget(self.search_input, 1)
        filters.addWidget(search_button)
        filters.addWidget(self.category_combo)
        filters.addWidget(self.stock_check)

        layout.addLayout(filters)

        hint = QLabel("Los precios incluyen IVA (15%). El catálogo se edita desde la página web.")
        hint.setObjectName("Muted")
        layout.addWidget(hint)

        card = Card(margins=0, spacing=0)
        self.table = Table(["Código", "Producto", "Categoría", "Marca / modelo", "Precio", "Stock"])
        self.table.setMinimumHeight(360)
        card.layout_box.addWidget(self.table)

        layout.addWidget(card, 1)

        self.paginator = Paginator()
        self.paginator.changed.connect(self._load)
        layout.addWidget(self.paginator)

        self._categories_loaded = False

    # ---------------------------------------------------------------- datos

    def refresh(self) -> None:
        self._load(1)

    def _load(self, page: int = 1) -> None:
        data = self.guard(
            self.api.productos,
            self.search_input.text().strip(),
            self.category_combo.currentData() or "",
            self.stock_check.isChecked(),
            page,
        )

        if not data:
            return

        self._fill_categories(data.get("categorias") or [])

        self.table.clear_rows()

        for producto in data.get("data") or []:
            stock = int(producto.get("stock") or 0)
            minimo = int(producto.get("stock_minimo") or 0)

            if stock == 0:
                tone, label = "rose", "Agotado"
            elif stock <= minimo:
                tone, label = "amber", f"{stock} u."
            else:
                tone, label = "emerald", f"{stock} u."

            marca_modelo = " ".join(
                part for part in [str(producto.get("marca") or ""), str(producto.get("modelo") or "")] if part
            )

            self.table.add_row(
                [
                    str(producto.get("codigo") or "—"),
                    str(producto.get("nombre_completo") or producto.get("nombre") or "—"),
                    str(producto.get("categoria_label") or "—"),
                    marca_modelo or "—",
                    (format_money(producto.get("precio", 0)), "right"),
                    Badge(label, tone),
                ],
                data=producto.get("id"),
            )

        self.table.set_empty_message("No se encontraron productos con esos filtros.")
        self.paginator.set_meta(data.get("meta") or {})

    def _fill_categories(self, categories: list[dict[str, Any]]) -> None:
        if self._categories_loaded or not categories:
            return

        self.category_combo.blockSignals(True)
        self.category_combo.clear()
        self.category_combo.addItem("Todas las categorías", "")

        for category in categories:
            self.category_combo.addItem(str(category.get("label") or ""), str(category.get("value") or ""))

        self.category_combo.blockSignals(False)
        self._categories_loaded = True
