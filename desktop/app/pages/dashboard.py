"""Panel general: indicadores, gráfico de 7 días y movimientos recientes."""

from __future__ import annotations

from typing import Any

from PySide6.QtCore import Qt
from PySide6.QtWidgets import (
    QFrame,
    QGridLayout,
    QHBoxLayout,
    QLabel,
    QScrollArea,
    QVBoxLayout,
    QWidget,
)

from ..base_page import BasePage
from ..config import format_money, format_number
from ..theme import MUTED
from ..widgets import Badge, BarChart, Card, StatCard, Table, clear_layout

TONES = ["emerald", "sky", "amber", "violet"]


class DashboardPage(BasePage):
    page_title = "Panel general"
    page_subtitle = "Resumen del taller y de tu trabajo."

    def __init__(self, window):
        super().__init__(window)

        root = QVBoxLayout(self)
        root.setContentsMargins(0, 0, 0, 0)
        root.setSpacing(0)

        scroll = QScrollArea()
        scroll.setWidgetResizable(True)
        scroll.setFrameShape(QFrame.Shape.NoFrame)

        container = QWidget()
        container.setObjectName("Page")

        self.layout_box = QVBoxLayout(container)
        self.layout_box.setContentsMargins(0, 0, 6, 0)
        self.layout_box.setSpacing(16)

        self.stats_grid = QGridLayout()
        self.stats_grid.setSpacing(12)
        self.layout_box.addLayout(self.stats_grid)

        middle = QHBoxLayout()
        middle.setSpacing(16)

        self.chart_card = Card()
        self.chart_title = QLabel("Ingresos de los últimos 7 días")
        self.chart_title.setObjectName("CardTitle")
        self.chart = BarChart()
        self.chart_card.layout_box.addWidget(self.chart_title)
        self.chart_card.layout_box.addWidget(self.chart, 1)

        self.alerts_card = Card()
        self.alerts_title = QLabel("ALERTAS")
        self.alerts_title.setObjectName("CardTitle")
        self.alerts_body = QVBoxLayout()
        self.alerts_body.setSpacing(6)
        self.alerts_card.layout_box.addWidget(self.alerts_title)
        self.alerts_card.layout_box.addLayout(self.alerts_body)
        self.alerts_card.layout_box.addStretch(1)
        self.alerts_card.setMinimumWidth(300)
        self.alerts_card.setMaximumWidth(360)

        middle.addWidget(self.chart_card, 1)
        middle.addWidget(self.alerts_card)
        self.layout_box.addLayout(middle)

        bottom = QHBoxLayout()
        bottom.setSpacing(16)

        self.orders_card = Card()
        orders_title = QLabel("ÚLTIMAS ÓRDENES")
        orders_title.setObjectName("CardTitle")
        self.orders_table = Table(["Código", "Cliente", "Equipo", "Estado", "Fecha", "Costo"])
        self.orders_table.setMinimumHeight(250)
        self.orders_card.layout_box.addWidget(orders_title)
        self.orders_card.layout_box.addWidget(self.orders_table, 1)

        self.sales_card = Card()
        sales_title = QLabel("ÚLTIMAS VENTAS")
        sales_title.setObjectName("CardTitle")
        self.sales_table = Table(["Código", "Cliente", "Total", "Saldo", "Estado"])
        self.sales_table.setMinimumHeight(250)
        self.sales_card.layout_box.addWidget(sales_title)
        self.sales_card.layout_box.addWidget(self.sales_table, 1)

        bottom.addWidget(self.orders_card, 1)
        bottom.addWidget(self.sales_card, 1)
        self.layout_box.addLayout(bottom)
        self.layout_box.addStretch(1)

        scroll.setWidget(container)
        root.addWidget(scroll)

    # ---------------------------------------------------------------- datos

    def refresh(self) -> None:
        data = self.guard(self.api.dashboard)

        if not data:
            return

        self._render_stats(data.get("stats") or [])
        self._render_chart(data.get("chart") or {})
        self._render_alerts(data)
        self._render_orders(data.get("recent_orders") or [])
        self._render_sales(data.get("recent_sales") or [])

        is_technician = data.get("role") == "tecnico"
        self.sales_card.setVisible(not is_technician)
        self.alerts_card.setVisible(not is_technician)

    def _render_stats(self, stats: list[dict[str, Any]]) -> None:
        clear_layout(self.stats_grid)

        for index, stat in enumerate(stats):
            value = stat.get("value", 0)
            text = format_money(value) if stat.get("format") == "money" else format_number(value)
            card = StatCard(str(stat.get("label") or ""), text, tone=TONES[index % len(TONES)])
            self.stats_grid.addWidget(card, 0, index)

        for column in range(len(stats)):
            self.stats_grid.setColumnStretch(column, 1)

    def _render_chart(self, chart: dict[str, Any]) -> None:
        self.chart_title.setText(
            "ÓRDENES RECIBIDAS (7 DÍAS)" if chart.get("format") == "number" else "INGRESOS (7 DÍAS)"
        )
        self.chart.set_data(
            list(chart.get("labels") or []),
            [float(value or 0) for value in (chart.get("values") or [])],
            str(chart.get("format") or "money"),
        )

    def _render_alerts(self, data: dict[str, Any]) -> None:
        clear_layout(self.alerts_body)

        pending = data.get("pending_cobros") or {}
        low_stock = data.get("low_stock") or []

        amount = QLabel(format_money(pending.get("monto", 0)))
        amount.setStyleSheet("font-size: 20px; font-weight: 700; color: #b45309;")

        subtitle = QLabel(f"{format_number(pending.get('cantidad', 0))} venta(s) con saldo pendiente")
        subtitle.setObjectName("Muted")
        subtitle.setWordWrap(True)

        self.alerts_body.addWidget(amount)
        self.alerts_body.addWidget(subtitle)
        self.alerts_body.addSpacing(10)

        divider = QFrame()
        divider.setFrameShape(QFrame.Shape.HLine)
        divider.setStyleSheet("color: #e2e8f0;")
        self.alerts_body.addWidget(divider)
        self.alerts_body.addSpacing(6)

        stock_title = QLabel("STOCK BAJO")
        stock_title.setObjectName("CardTitle")
        self.alerts_body.addWidget(stock_title)

        if not low_stock:
            ok = QLabel("Todo el inventario está por encima del mínimo.")
            ok.setObjectName("Muted")
            ok.setWordWrap(True)
            self.alerts_body.addWidget(ok)
            return

        for producto in low_stock[:5]:
            row = QHBoxLayout()
            row.setSpacing(8)

            name = QLabel(str(producto.get("nombre") or ""))
            name.setWordWrap(True)

            badge = Badge(f"{producto.get('stock')} u.", "rose" if int(producto.get("stock") or 0) == 0 else "amber")

            row.addWidget(name, 1)
            row.addWidget(badge, 0, Qt.AlignmentFlag.AlignRight)

            self.alerts_body.addLayout(row)

    def _render_orders(self, orders: list[dict[str, Any]]) -> None:
        self.orders_table.clear_rows()

        for orden in orders:
            self.orders_table.add_row(
                [
                    str(orden.get("codigo") or "—"),
                    str(orden.get("cliente") or "—"),
                    str(orden.get("equipo") or "—"),
                    Badge(str(orden.get("estado") or ""), str(orden.get("estado_color") or "slate")),
                    str(orden.get("fecha") or "—"),
                    (format_money(orden.get("costo", 0)), "right"),
                ],
                data=orden.get("id"),
            )

        self.orders_table.set_empty_message("Todavía no hay órdenes registradas.")

    def _render_sales(self, sales: list[dict[str, Any]]) -> None:
        self.sales_table.clear_rows()

        for venta in sales:
            saldo = float(venta.get("saldo") or 0)
            self.sales_table.add_row(
                [
                    str(venta.get("codigo") or "—"),
                    str(venta.get("cliente") or "—"),
                    (format_money(venta.get("total", 0)), "right"),
                    (format_money(saldo) if saldo > 0 else "—", "right"),
                    Badge(str(venta.get("estado") or ""), str(venta.get("estado_color") or "slate")),
                ],
                data=venta.get("id"),
            )

        self.sales_table.set_empty_message("Todavía no hay ventas registradas.")
