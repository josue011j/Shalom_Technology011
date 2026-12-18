import { useState } from 'react';
import { Alert, RefreshControl, ScrollView, StyleSheet, Text, View } from 'react-native';
import { api } from '../api';
import { useAuth } from '../auth';
import { METODOS_PAGO } from '../constants';
import { money, today } from '../format';
import { useFetch } from '../hooks';
import { colors } from '../theme';
import { Badge, Button, Card, Chips, Empty, Input, KeyValue, Loader, Muted, Section } from '../ui';

export default function VentaDetalleScreen({ params }) {
  const { can } = useAuth();
  const { loading, data, error, reload } = useFetch(`/ventas/${params.id}`);
  const [monto, setMonto] = useState('');
  const [metodo, setMetodo] = useState('efectivo');
  const [referencia, setReferencia] = useState('');
  const [saving, setSaving] = useState(false);
  const [refreshing, setRefreshing] = useState(false);

  const onRefresh = async () => {
    setRefreshing(true);
    await reload(true);
    setRefreshing(false);
  };

  const registrarPago = async () => {
    const value = Number(monto);

    if (!value || value <= 0) {
      Alert.alert('Monto inválido', 'Ingresa el monto del cobro.');
      return;
    }

    setSaving(true);

    try {
      await api(`/ventas/${params.id}/pagos`, {
        method: 'POST',
        body: {
          monto: value,
          metodo_pago: metodo,
          fecha: today(),
          referencia: referencia.trim() || null,
        },
      });

      setMonto('');
      setReferencia('');
      await reload(true);
      Alert.alert('Cobro registrado', 'El pago fue registrado correctamente.');
    } catch (exception) {
      Alert.alert('No se pudo cobrar', exception.message);
    } finally {
      setSaving(false);
    }
  };

  const anular = () => {
    Alert.alert(
      'Anular venta',
      'La venta quedará anulada y el stock será restaurado. ¿Continuar?',
      [
        { text: 'Cancelar', style: 'cancel' },
        {
          text: 'Anular',
          style: 'destructive',
          onPress: async () => {
            try {
              await api(`/ventas/${params.id}/anular`, { method: 'PATCH' });
              await reload(true);
            } catch (exception) {
              Alert.alert('No se pudo anular', exception.message);
            }
          },
        },
      ],
    );
  };

  if (loading && !data) {
    return <Loader text="Cargando venta..." />;
  }

  if (error) {
    return (
      <View style={styles.padded}>
        <Card>
          <Text style={styles.error}>{error}</Text>
          <Button title="Reintentar" small variant="soft" onPress={() => reload()} />
        </Card>
      </View>
    );
  }

  const venta = data.data;
  const pendiente = venta.saldo > 0 && venta.estado !== 'anulada';

  return (
    <ScrollView
      contentContainerStyle={styles.content}
      refreshControl={<RefreshControl refreshing={refreshing} onRefresh={onRefresh} tintColor={colors.primary} />}
    >
      <Card>
        <View style={styles.head}>
          <View style={{ flex: 1 }}>
            <Text style={styles.code}>{venta.numero_comprobante}</Text>
            <Muted>{venta.tipo_comprobante_label} · {venta.fecha_label}</Muted>
          </View>
          <Badge label={venta.estado_label} tone={venta.estado_color} />
        </View>

        <View style={styles.divider} />

        <KeyValue label="Cliente" value={venta.cliente_nombre} />
        <KeyValue label="Documento" value={venta.cliente_documento || '—'} />
        <KeyValue label="Vendedor" value={venta.vendedor?.name || '—'} />
        <KeyValue label="Código" value={venta.codigo} />
      </Card>

      <Section title="Detalle">
        <Card>
          {(venta.items || []).map((item) => (
            <View key={item.id} style={styles.itemRow}>
              <View style={{ flex: 1 }}>
                <Text style={styles.itemTitle}>{item.descripcion}</Text>
                <Text style={styles.itemSub}>
                  {item.cantidad} × {money(item.precio_unitario)}
                </Text>
              </View>
              <Text style={styles.itemTotal}>{money(item.subtotal)}</Text>
            </View>
          ))}

          <View style={styles.divider} />

          <KeyValue label="Subtotal" value={money(venta.subtotal)} />
          <KeyValue label="IVA 15%" value={money(venta.iva)} />
          <KeyValue label="Descuento" value={`− ${money(venta.descuento)}`} />

          <View style={styles.divider} />

          <View style={styles.totalRow}>
            <Text style={styles.totalLabel}>Total</Text>
            <Text style={styles.totalValue}>{money(venta.total)}</Text>
          </View>
          <View style={styles.totalRow}>
            <Text style={styles.totalLabel}>Pagado</Text>
            <Text style={[styles.totalValue, { color: colors.success }]}>{money(venta.pagado)}</Text>
          </View>
          <View style={styles.totalRow}>
            <Text style={styles.totalLabel}>Saldo</Text>
            <Text style={[styles.totalValue, { color: pendiente ? colors.warning : colors.success }]}>
              {money(venta.saldo)}
            </Text>
          </View>
        </Card>
      </Section>

      <Section title={`Pagos (${(venta.pagos || []).length})`}>
        <Card>
          {venta.pagos && venta.pagos.length > 0 ? (
            venta.pagos.map((pago) => (
              <View key={pago.id} style={styles.itemRow}>
                <View style={{ flex: 1 }}>
                  <Text style={styles.itemTitle}>{pago.metodo_pago_label}</Text>
                  <Text style={styles.itemSub}>
                    {pago.fecha} {pago.usuario ? `· ${pago.usuario}` : ''}
                  </Text>
                </View>
                <Text style={[styles.itemTotal, { color: colors.success }]}>{money(pago.monto)}</Text>
              </View>
            ))
          ) : (
            <Empty icon="💵" title="Sin pagos" subtitle="Aún no se registraron cobros." />
          )}
        </Card>
      </Section>

      {pendiente && can('manageSales') ? (
        <Section title="Registrar cobro">
          <Card>
            <Input
              label="Monto (Bs)"
              value={monto}
              onChangeText={setMonto}
              keyboardType="decimal-pad"
              placeholder={String(venta.saldo)}
            />

            <Muted style={{ marginBottom: 6 }}>Método de pago</Muted>
            <View style={{ marginBottom: 14 }}>
              <Chips options={METODOS_PAGO} value={metodo} onChange={setMetodo} />
            </View>

            <Input
              label="Referencia (opcional)"
              value={referencia}
              onChangeText={setReferencia}
              placeholder="Nro. de transferencia"
            />

            <Button title="Registrar cobro" onPress={registrarPago} loading={saving} />
          </Card>
        </Section>
      ) : null}

      {can('manageSales') && venta.estado !== 'anulada' ? (
        <View style={{ marginTop: 20 }}>
          <Button title="Anular venta" variant="danger" onPress={anular} />
        </View>
      ) : null}
    </ScrollView>
  );
}

const styles = StyleSheet.create({
  content: {
    padding: 16,
    paddingBottom: 32,
  },
  padded: {
    padding: 16,
  },
  head: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 12,
  },
  code: {
    fontSize: 19,
    fontWeight: '800',
    color: colors.primaryDark,
    marginBottom: 2,
  },
  divider: {
    height: 1,
    backgroundColor: '#f1f5f9',
    marginVertical: 10,
  },
  itemRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 10,
    paddingVertical: 8,
  },
  itemTitle: {
    fontSize: 14,
    fontWeight: '600',
    color: colors.text,
  },
  itemSub: {
    fontSize: 12,
    color: colors.muted,
    marginTop: 2,
  },
  itemTotal: {
    fontSize: 14,
    fontWeight: '700',
    color: colors.text,
  },
  totalRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    paddingVertical: 4,
  },
  totalLabel: {
    fontSize: 14,
    color: colors.muted,
  },
  totalValue: {
    fontSize: 15,
    fontWeight: '800',
    color: colors.text,
  },
  error: {
    color: colors.danger,
    fontSize: 13,
    marginBottom: 10,
  },
});
