import { useMemo, useState } from 'react';
import { Alert, Pressable, ScrollView, StyleSheet, Text, View } from 'react-native';
import { api } from '../api';
import { METODOS_PAGO, TIPOS_COMPROBANTE } from '../constants';
import { money, today } from '../format';
import { useDebounced, usePaginated } from '../hooks';
import { useNav } from '../navigation';
import { colors } from '../theme';
import { Badge, Button, Card, Chips, Empty, Input, Loader, Muted, Section } from '../ui';

export default function VentaCrearScreen() {
  const { replace } = useNav();
  const [searchCliente, setSearchCliente] = useState('');
  const [cliente, setCliente] = useState(null);
  const [searchProducto, setSearchProducto] = useState('');
  const [cart, setCart] = useState([]);
  const [tipoComprobante, setTipoComprobante] = useState('boleta');
  const [clienteDocumento, setClienteDocumento] = useState('');
  const [descuento, setDescuento] = useState('');
  const [montoPagado, setMontoPagado] = useState('');
  const [metodoPago, setMetodoPago] = useState('efectivo');
  const [saving, setSaving] = useState(false);

  const clientes = usePaginated('/clientes', { search: useDebounced(searchCliente) });
  const productos = usePaginated('/productos', { search: useDebounced(searchProducto), con_stock: 1 });

  const totals = useMemo(() => {
    const bruto = cart.reduce((sum, item) => sum + item.cantidad * item.precio_unitario, 0);
    const desc = Math.min(Number(descuento) || 0, bruto);
    const total = Math.round((bruto - desc) * 100) / 100;
    const subtotal = Math.round((total / 1.15) * 100) / 100;
    const iva = Math.round((total - subtotal) * 100) / 100;

    return { bruto, descuento: desc, total, subtotal, iva };
  }, [cart, descuento]);

  const addProducto = (producto) => {
    setCart((current) => {
      const existing = current.find((item) => item.producto_id === producto.id);

      if (existing) {
        return current.map((item) =>
          item.producto_id === producto.id
            ? { ...item, cantidad: Math.min(item.cantidad + 1, producto.stock) }
            : item,
        );
      }

      return [
        ...current,
        {
          producto_id: producto.id,
          descripcion: producto.nombre_completo,
          cantidad: 1,
          precio_unitario: producto.precio,
          stock: producto.stock,
        },
      ];
    });
  };

  const changeCantidad = (productoId, delta) => {
    setCart((current) =>
      current
        .map((item) => {
          if (item.producto_id !== productoId) {
            return item;
          }

          const cantidad = Math.max(0, Math.min(item.cantidad + delta, item.stock));

          return { ...item, cantidad };
        })
        .filter((item) => item.cantidad > 0),
    );
  };

  const submit = async () => {
    if (!cliente) {
      Alert.alert('Falta el cliente', 'Selecciona el cliente de la venta.');
      return;
    }

    if (cart.length === 0) {
      Alert.alert('Venta vacía', 'Agrega al menos un producto.');
      return;
    }

    if (tipoComprobante === 'factura' && !clienteDocumento.trim()) {
      Alert.alert('Factura', 'Para emitir factura ingresa el NIT o CI del cliente.');
      return;
    }

    setSaving(true);

    try {
      const response = await api('/ventas', {
        method: 'POST',
        body: {
          cliente_id: cliente.id,
          tipo_comprobante: tipoComprobante,
          cliente_documento: clienteDocumento.trim() || null,
          items: cart.map((item) => ({
            producto_id: item.producto_id,
            descripcion: item.descripcion,
            cantidad: item.cantidad,
            precio_unitario: item.precio_unitario,
          })),
          descuento: Number(descuento) || 0,
          monto_pagado: Number(montoPagado) || 0,
          metodo_pago: metodoPago,
          fecha: today(),
        },
      });

      const ventaId = response.data.id;

      replace('venta', { id: ventaId });
    } catch (exception) {
      Alert.alert('No se pudo registrar', exception.message);
    } finally {
      setSaving(false);
    }
  };

  return (
    <ScrollView contentContainerStyle={styles.content} keyboardShouldPersistTaps="handled">
      <Section title="1. Cliente">
        <Card>
          {cliente ? (
            <View style={styles.selected}>
              <View style={{ flex: 1 }}>
                <Text style={styles.selectedTitle}>{cliente.nombre_completo}</Text>
                <Muted>{cliente.numero_documento}</Muted>
              </View>
              <Button
                title="Cambiar"
                small
                variant="ghost"
                onPress={() => {
                  setCliente(null);
                  setClienteDocumento('');
                }}
              />
            </View>
          ) : (
            <>
              <Input
                placeholder="Buscar cliente"
                value={searchCliente}
                onChangeText={setSearchCliente}
                autoCapitalize="none"
              />
              {clientes.loading ? <Loader text="Buscando..." /> : null}
              {clientes.items.map((item) => (
                <Pressable
                  key={item.id}
                  onPress={() => {
                    setCliente(item);
                    setClienteDocumento(item.numero_documento || '');
                  }}
                  style={styles.pickRow}
                >
                  <Text style={styles.pickTitle}>{item.nombre_completo}</Text>
                  <Text style={styles.pickSubtitle}>{item.numero_documento}</Text>
                </Pressable>
              ))}
            </>
          )}
        </Card>
      </Section>

      <Section title={`2. Productos (${cart.length})`}>
        <Card>
          <Input
            placeholder="Buscar producto para agregar"
            value={searchProducto}
            onChangeText={setSearchProducto}
            autoCapitalize="none"
          />
          {productos.loading ? <Loader text="Buscando productos..." /> : null}
          {productos.items.slice(0, 6).map((producto) => (
            <Pressable key={producto.id} onPress={() => addProducto(producto)} style={styles.pickRow}>
              <View style={{ flex: 1 }}>
                <Text style={styles.pickTitle}>{producto.nombre_completo}</Text>
                <Text style={styles.pickSubtitle}>
                  {money(producto.precio)} · stock {producto.stock}
                </Text>
              </View>
              <Text style={styles.addIcon}>＋</Text>
            </Pressable>
          ))}
        </Card>

        {cart.length > 0 ? (
          <Card style={{ marginTop: 10 }}>
            {cart.map((item) => (
              <View key={item.producto_id} style={styles.cartRow}>
                <View style={{ flex: 1 }}>
                  <Text style={styles.pickTitle}>{item.descripcion}</Text>
                  <Text style={styles.pickSubtitle}>
                    {money(item.precio_unitario)} × {item.cantidad} = {money(item.precio_unitario * item.cantidad)}
                  </Text>
                </View>
                <View style={styles.stepper}>
                  <Pressable onPress={() => changeCantidad(item.producto_id, -1)} style={styles.stepButton}>
                    <Text style={styles.stepText}>−</Text>
                  </Pressable>
                  <Text style={styles.stepValue}>{item.cantidad}</Text>
                  <Pressable onPress={() => changeCantidad(item.producto_id, 1)} style={styles.stepButton}>
                    <Text style={styles.stepText}>+</Text>
                  </Pressable>
                </View>
              </View>
            ))}
          </Card>
        ) : (
          <Empty icon="🛒" title="Sin productos" subtitle="Busca y agrega productos a la venta." />
        )}
      </Section>

      <Section title="3. Comprobante y pago">
        <Card>
          <Muted style={{ marginBottom: 6 }}>Tipo de comprobante</Muted>
          <View style={{ marginBottom: 14 }}>
            <Chips options={TIPOS_COMPROBANTE} value={tipoComprobante} onChange={setTipoComprobante} />
          </View>

          {tipoComprobante === 'factura' ? (
            <Input
              label="NIT / CI del cliente"
              value={clienteDocumento}
              onChangeText={setClienteDocumento}
              placeholder="12345678"
            />
          ) : null}

          <Input
            label="Descuento (Bs)"
            value={descuento}
            onChangeText={setDescuento}
            keyboardType="decimal-pad"
            placeholder="0"
          />

          <Muted style={{ marginBottom: 6 }}>Método de pago</Muted>
          <View style={{ marginBottom: 14 }}>
            <Chips options={METODOS_PAGO} value={metodoPago} onChange={setMetodoPago} />
          </View>

          <Input
            label="Monto pagado (Bs)"
            value={montoPagado}
            onChangeText={setMontoPagado}
            keyboardType="decimal-pad"
            placeholder="0"
          />

          <View style={styles.totals}>
            <View style={styles.totalRow}>
              <Text style={styles.totalLabel}>Subtotal</Text>
              <Text style={styles.totalValue}>{money(totals.subtotal)}</Text>
            </View>
            <View style={styles.totalRow}>
              <Text style={styles.totalLabel}>IVA 15%</Text>
              <Text style={styles.totalValue}>{money(totals.iva)}</Text>
            </View>
            <View style={styles.totalRow}>
              <Text style={styles.totalLabel}>Descuento</Text>
              <Text style={styles.totalValue}>− {money(totals.descuento)}</Text>
            </View>
            <View style={[styles.totalRow, styles.grandTotalRow]}>
              <Text style={styles.grandTotalLabel}>Total</Text>
              <Text style={styles.grandTotalValue}>{money(totals.total)}</Text>
            </View>
            <View style={styles.totalRow}>
              <Text style={styles.totalLabel}>Saldo</Text>
              <Text style={styles.totalValue}>
                {money(Math.max(0, totals.total - (Number(montoPagado) || 0)))}
              </Text>
            </View>
          </View>

          <Button title="Registrar venta" onPress={submit} loading={saving} />
        </Card>
      </Section>
    </ScrollView>
  );
}

const styles = StyleSheet.create({
  content: {
    padding: 16,
    paddingBottom: 40,
  },
  selected: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 10,
  },
  selectedTitle: {
    fontSize: 15,
    fontWeight: '700',
    color: colors.text,
  },
  pickRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 10,
    paddingVertical: 10,
    borderBottomWidth: 1,
    borderBottomColor: '#f1f5f9',
  },
  pickTitle: {
    fontSize: 14,
    fontWeight: '700',
    color: colors.text,
  },
  pickSubtitle: {
    fontSize: 12,
    color: colors.muted,
    marginTop: 2,
  },
  addIcon: {
    fontSize: 18,
    fontWeight: '800',
    color: colors.primary,
  },
  cartRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 10,
    paddingVertical: 10,
    borderBottomWidth: 1,
    borderBottomColor: '#f1f5f9',
  },
  stepper: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
  },
  stepButton: {
    width: 28,
    height: 28,
    borderRadius: 14,
    backgroundColor: colors.primarySoft,
    alignItems: 'center',
    justifyContent: 'center',
  },
  stepText: {
    fontSize: 16,
    fontWeight: '800',
    color: colors.primaryDark,
  },
  stepValue: {
    minWidth: 22,
    textAlign: 'center',
    fontSize: 14,
    fontWeight: '700',
    color: colors.text,
  },
  totals: {
    marginTop: 6,
    marginBottom: 14,
    paddingTop: 10,
    borderTopWidth: 1,
    borderTopColor: colors.border,
  },
  totalRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    paddingVertical: 4,
  },
  totalLabel: {
    fontSize: 13,
    color: colors.muted,
  },
  totalValue: {
    fontSize: 13,
    fontWeight: '600',
    color: colors.text,
  },
  grandTotalRow: {
    marginTop: 6,
    paddingTop: 8,
    borderTopWidth: 1,
    borderTopColor: colors.border,
  },
  grandTotalLabel: {
    fontSize: 15,
    fontWeight: '800',
    color: colors.text,
  },
  grandTotalValue: {
    fontSize: 18,
    fontWeight: '900',
    color: colors.primaryDark,
  },
});
