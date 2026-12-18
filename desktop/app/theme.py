"""Paleta y hoja de estilos de la aplicación."""

from __future__ import annotations

BG = "#f1f5f9"
CARD = "#ffffff"
TEXT = "#0f172a"
MUTED = "#64748b"
BORDER = "#e2e8f0"
SIDEBAR = "#0f172a"
SIDEBAR_HOVER = "#1e293b"
ACCENT = "#059669"
ACCENT_DARK = "#047857"
ACCENT_SOFT = "#ecfdf5"
DANGER = "#e11d48"
WARN = "#d97706"
INFO = "#0284c7"

TONES: dict[str, tuple[str, str]] = {
    "emerald": ("#d1fae5", "#047857"),
    "amber": ("#fef3c7", "#b45309"),
    "rose": ("#ffe4e6", "#be123c"),
    "violet": ("#ede9fe", "#6d28d9"),
    "sky": ("#e0f2fe", "#0369a1"),
    "slate": ("#e2e8f0", "#334155"),
}

FONT_FAMILY = "Segoe UI"

STYLESHEET = f"""
* {{
    font-family: "{FONT_FAMILY}";
    font-size: 13px;
    color: {TEXT};
}}

QMainWindow, QDialog, #Content, #Page {{
    background: {BG};
}}

#Sidebar {{
    background: {SIDEBAR};
    border: none;
}}

#Brand {{
    color: #ffffff;
    font-size: 17px;
    font-weight: 700;
}}

#BrandSub {{
    color: #94a3b8;
    font-size: 11px;
}}

#NavButton {{
    background: transparent;
    border: none;
    border-radius: 8px;
    color: #cbd5e1;
    font-size: 13px;
    font-weight: 500;
    padding: 10px 14px;
    text-align: left;
}}

#NavButton:hover {{
    background: {SIDEBAR_HOVER};
    color: #ffffff;
}}

#NavButton:checked {{
    background: {ACCENT_DARK};
    color: #ffffff;
    font-weight: 600;
}}

#UserCard {{
    background: {SIDEBAR_HOVER};
    border-radius: 10px;
}}

#UserName {{
    color: #ffffff;
    font-weight: 600;
    font-size: 13px;
}}

#UserRole {{
    color: #94a3b8;
    font-size: 11px;
}}

#SidebarButton {{
    background: transparent;
    border: 1px solid #334155;
    border-radius: 8px;
    color: #cbd5e1;
    padding: 7px 12px;
}}

#SidebarButton:hover {{
    background: {SIDEBAR_HOVER};
    color: #ffffff;
}}

#PageTitle {{
    font-size: 21px;
    font-weight: 700;
}}

#PageSubtitle {{
    color: {MUTED};
    font-size: 12px;
}}

#Muted {{
    color: {MUTED};
}}

#Card {{
    background: {CARD};
    border: 1px solid {BORDER};
    border-radius: 12px;
}}

#CardTitle {{
    color: {MUTED};
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 1px;
}}

#StatValue {{
    font-size: 25px;
    font-weight: 700;
}}

#StatHint {{
    color: {MUTED};
    font-size: 11px;
}}

QLineEdit, QComboBox, QDateEdit, QSpinBox, QDoubleSpinBox, QTextEdit, QPlainTextEdit {{
    background: #ffffff;
    border: 1px solid {BORDER};
    border-radius: 8px;
    padding: 7px 10px;
    selection-background-color: #a7f3d0;
    selection-color: {TEXT};
}}

QLineEdit:focus, QComboBox:focus, QDateEdit:focus, QSpinBox:focus,
QDoubleSpinBox:focus, QTextEdit:focus, QPlainTextEdit:focus {{
    border: 1px solid #10b981;
}}

QLineEdit:disabled, QComboBox:disabled, QSpinBox:disabled, QDoubleSpinBox:disabled {{
    background: #f8fafc;
    color: {MUTED};
}}

QComboBox::drop-down {{
    border: none;
    width: 22px;
}}

QComboBox QAbstractItemView {{
    background: #ffffff;
    border: 1px solid {BORDER};
    selection-background-color: {ACCENT_SOFT};
    selection-color: {ACCENT_DARK};
    outline: none;
}}

QPushButton {{
    background: #e2e8f0;
    border: none;
    border-radius: 8px;
    color: {TEXT};
    font-weight: 600;
    padding: 8px 16px;
}}

QPushButton:hover {{
    background: #cbd5e1;
}}

QPushButton:disabled {{
    background: #e2e8f0;
    color: #94a3b8;
}}

#PrimaryButton {{
    background: {ACCENT};
    color: #ffffff;
}}

#PrimaryButton:hover {{
    background: {ACCENT_DARK};
}}

#PrimaryButton:disabled {{
    background: #a7f3d0;
    color: #f0fdf4;
}}

#GhostButton {{
    background: transparent;
    color: {MUTED};
    font-weight: 500;
}}

#GhostButton:hover {{
    background: {BORDER};
    color: {TEXT};
}}

#DangerButton {{
    background: #ffe4e6;
    color: #be123c;
}}

#DangerButton:hover {{
    background: #fecdd3;
}}

QTableWidget {{
    background: #ffffff;
    border: none;
    gridline-color: #f1f5f9;
    selection-background-color: {ACCENT_SOFT};
    selection-color: {ACCENT_DARK};
}}

QTableWidget::item {{
    padding: 6px;
    border-bottom: 1px solid #f1f5f9;
}}

QHeaderView::section {{
    background: #f8fafc;
    border: none;
    border-bottom: 1px solid {BORDER};
    color: {MUTED};
    font-size: 11px;
    font-weight: 700;
    padding: 8px;
    text-align: left;
}}

QTableCornerButton::section {{
    background: #f8fafc;
    border: none;
}}

QScrollArea {{
    background: transparent;
    border: none;
}}

QScrollBar:vertical {{
    background: transparent;
    width: 10px;
    margin: 2px;
}}

QScrollBar::handle:vertical {{
    background: #cbd5e1;
    border-radius: 5px;
    min-height: 30px;
}}

QScrollBar::handle:vertical:hover {{
    background: #94a3b8;
}}

QScrollBar::add-line:vertical, QScrollBar::sub-line:vertical,
QScrollBar::add-page:vertical, QScrollBar::sub-page:vertical {{
    background: none;
    border: none;
    height: 0px;
}}

QScrollBar:horizontal {{
    background: transparent;
    height: 10px;
    margin: 2px;
}}

QScrollBar::handle:horizontal {{
    background: #cbd5e1;
    border-radius: 5px;
    min-width: 30px;
}}

QTabWidget::pane {{
    border: 1px solid {BORDER};
    border-radius: 10px;
    background: #ffffff;
    top: -1px;
}}

QTabBar::tab {{
    background: transparent;
    border: none;
    color: {MUTED};
    font-weight: 600;
    padding: 8px 16px;
}}

QTabBar::tab:selected {{
    color: {ACCENT_DARK};
    border-bottom: 2px solid {ACCENT};
}}

QMessageBox {{
    background: {CARD};
}}

QToolTip {{
    background: {SIDEBAR};
    color: #ffffff;
    border: none;
    padding: 5px;
}}
"""
