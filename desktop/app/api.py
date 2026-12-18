"""Cliente HTTP de la API /api/v1 de la web de Shalom Technology."""

from __future__ import annotations

from typing import Any

import requests

from .config import API_PREFIX, DEFAULT_BASE_URL, normalize_url

DEVICE_NAME = "escritorio-windows"


class ApiError(Exception):
    def __init__(self, message: str, status: int = 0, errors: dict[str, list[str]] | None = None):
        super().__init__(message)
        self.message = message
        self.status = status
        self.errors = errors or {}

    @property
    def is_unauthorized(self) -> bool:
        return self.status == 401


def _first_validation_error(data: Any) -> str | None:
    if not isinstance(data, dict):
        return None

    errors = data.get("errors")

    if not isinstance(errors, dict) or not errors:
        return None

    first = next(iter(errors.values()))

    if isinstance(first, list) and first:
        return str(first[0])

    return str(first) if first else None


class Api:
    def __init__(self, base_url: str = DEFAULT_BASE_URL, timeout: int = 25):
        self.base_url = normalize_url(base_url)
        self.token: str | None = None
        self.timeout = timeout

    # ------------------------------------------------------------------ base

    def _url(self, path: str) -> str:
        return f"{self.base_url}{API_PREFIX}{path}"

    def request(
        self,
        method: str,
        path: str,
        params: dict[str, Any] | None = None,
        payload: dict[str, Any] | None = None,
    ) -> Any:
        headers = {"Accept": "application/json"}

        if payload is not None:
            headers["Content-Type"] = "application/json"

        if self.token:
            headers["Authorization"] = f"Bearer {self.token}"

        clean_params = None

        if params:
            clean_params = {
                key: value
                for key, value in params.items()
                if value is not None and value != "" and value is not False
            }

        try:
            response = requests.request(
                method,
                self._url(path),
                params=clean_params,
                json=payload,
                headers=headers,
                timeout=self.timeout,
            )
        except requests.RequestException as exc:
            raise ApiError(
                "No se pudo conectar con el servidor.\n"
                "Verifica la dirección, que la web esté encendida y que estés en la misma red.",
                0,
            ) from exc

        data: Any = None

        if response.content:
            try:
                data = response.json()
            except ValueError:
                data = None

        if not response.ok:
            message = ""

            if isinstance(data, dict):
                message = str(data.get("message") or "").strip()

            if not message:
                message = _first_validation_error(data) or f"Ocurrió un error ({response.status_code})."

            errors = data.get("errors") if isinstance(data, dict) else None

            raise ApiError(message, response.status_code, errors if isinstance(errors, dict) else None)

        return data

    # ------------------------------------------------------------------ auth

    def login(self, email: str, password: str) -> dict[str, Any]:
        return self.request(
            "POST",
            "/login",
            payload={
                "email": email,
                "password": password,
                "device_name": DEVICE_NAME,
            },
        )

    def me(self) -> dict[str, Any]:
        return self.request("GET", "/me")

    def logout(self) -> None:
        try:
            self.request("POST", "/logout")
        except ApiError:
            pass

    # ------------------------------------------------------------- dashboard

    def dashboard(self) -> dict[str, Any]:
        return self.request("GET", "/dashboard")

    # -------------------------------------------------------------- catálogo

    def productos(
        self,
        search: str = "",
        categoria: str = "",
        con_stock: bool = False,
        page: int = 1,
    ) -> dict[str, Any]:
        return self.request(
            "GET",
            "/productos",
            params={
                "search": search,
                "categoria": categoria,
                "con_stock": "1" if con_stock else "",
                "page": page,
            },
        )

    # --------------------------------------------------------------- clientes

    def clientes(self, search: str = "", page: int = 1) -> dict[str, Any]:
        return self.request("GET", "/clientes", params={"search": search, "page": page})

    def cliente(self, cliente_id: int) -> dict[str, Any]:
        return self.request("GET", f"/clientes/{cliente_id}")

    def crear_cliente(self, payload: dict[str, Any]) -> dict[str, Any]:
        return self.request("POST", "/clientes", payload=payload)

    # ---------------------------------------------------------------- equipos

    def equipos(
        self,
        search: str = "",
        cliente_id: int | None = None,
        page: int = 1,
    ) -> dict[str, Any]:
        return self.request(
            "GET",
            "/equipos",
            params={"search": search, "cliente_id": cliente_id, "page": page},
        )

    def equipo(self, equipo_id: int) -> dict[str, Any]:
        return self.request("GET", f"/equipos/{equipo_id}")

    def crear_equipo(self, payload: dict[str, Any]) -> dict[str, Any]:
        return self.request("POST", "/equipos", payload=payload)

    # ---------------------------------------------------------------- órdenes

    def ordenes(
        self,
        search: str = "",
        estado: str = "",
        mine: bool = False,
        page: int = 1,
    ) -> dict[str, Any]:
        return self.request(
            "GET",
            "/ordenes",
            params={"search": search, "estado": estado, "mine": "1" if mine else "", "page": page},
        )

    def orden(self, orden_id: int) -> dict[str, Any]:
        return self.request("GET", f"/ordenes/{orden_id}")

    def crear_orden(self, payload: dict[str, Any]) -> dict[str, Any]:
        return self.request("POST", "/ordenes", payload=payload)

    def cambiar_estado_orden(self, orden_id: int, estado: str) -> dict[str, Any]:
        return self.request("PATCH", f"/ordenes/{orden_id}/estado", payload={"estado": estado})

    def actualizar_diagnostico(self, orden_id: int, payload: dict[str, Any]) -> dict[str, Any]:
        return self.request("PATCH", f"/ordenes/{orden_id}/diagnostico", payload=payload)

    def tecnicos(self) -> dict[str, Any]:
        return self.request("GET", "/tecnicos")

    # ----------------------------------------------------------------- ventas

    def ventas(
        self,
        search: str = "",
        estado: str = "",
        pendientes: bool = False,
        page: int = 1,
    ) -> dict[str, Any]:
        return self.request(
            "GET",
            "/ventas",
            params={
                "search": search,
                "estado": estado,
                "pendientes": "1" if pendientes else "",
                "page": page,
            },
        )

    def venta(self, venta_id: int) -> dict[str, Any]:
        return self.request("GET", f"/ventas/{venta_id}")

    def crear_venta(self, payload: dict[str, Any]) -> dict[str, Any]:
        return self.request("POST", "/ventas", payload=payload)

    def registrar_pago(self, venta_id: int, payload: dict[str, Any]) -> dict[str, Any]:
        return self.request("POST", f"/ventas/{venta_id}/pagos", payload=payload)

    def anular_venta(self, venta_id: int) -> dict[str, Any]:
        return self.request("PATCH", f"/ventas/{venta_id}/anular")
