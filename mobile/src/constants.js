export const ESTADOS_ORDEN = [
  { value: 'recibido', label: 'Recibido', tone: 'sky' },
  { value: 'en_diagnostico', label: 'En diagnóstico', tone: 'amber' },
  { value: 'presupuestado', label: 'Presupuestado', tone: 'violet' },
  { value: 'aprobado', label: 'Aprobado', tone: 'sky' },
  { value: 'en_reparacion', label: 'En reparación', tone: 'amber' },
  { value: 'reparado', label: 'Reparado', tone: 'emerald' },
  { value: 'entregado', label: 'Entregado', tone: 'slate' },
  { value: 'cancelado', label: 'Cancelado', tone: 'rose' },
];

export const ESTADOS_VENTA = [
  { value: 'pendiente', label: 'Pendiente', tone: 'amber' },
  { value: 'pagada', label: 'Pagada', tone: 'emerald' },
  { value: 'anulada', label: 'Anulada', tone: 'rose' },
];

export const METODOS_PAGO = [
  { value: 'efectivo', label: 'Efectivo' },
  { value: 'transferencia', label: 'Transferencia' },
  { value: 'tarjeta', label: 'Tarjeta' },
  { value: 'qr', label: 'QR' },
];

export const TIPOS_COMPROBANTE = [
  { value: 'boleta', label: 'Boleta' },
  { value: 'factura', label: 'Factura' },
];

export const TIPOS_EQUIPO = [
  { value: 'celular', label: 'Celular' },
  { value: 'computadora', label: 'Computadora' },
  { value: 'tablet', label: 'Tablet' },
  { value: 'otro', label: 'Otro' },
];

export const CATEGORIAS_PRODUCTO = [
  { value: 'celular', label: 'Celular' },
  { value: 'computadora', label: 'Computadora' },
  { value: 'repuesto', label: 'Repuesto' },
  { value: 'accesorio', label: 'Accesorio' },
  { value: 'otro', label: 'Otro' },
];

export function labelOf(options, value) {
  return options.find((option) => option.value === value)?.label || value || '';
}

export function toneOfState(options, value) {
  return options.find((option) => option.value === value)?.tone || 'slate';
}
