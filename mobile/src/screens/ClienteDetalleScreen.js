import { RefreshControl, ScrollView, StyleSheet, Text, View } from 'react-native';
import { useState } from 'react';
import { useAuth } from '../auth';
import { money } from '../format';
import { useFetch, useReloadOnFocus } from '../hooks';
import { useNav } from '../navigation';
import { colors } from '../theme';
import { Badge, Button, Card, Empty, KeyValue, Loader, Muted, Section } from '../ui';

export default function ClienteDetalleScreen({ params }) {
  const { can } = useAuth();
  const { push } = useNav();
  const { loading, data, error, reload } = useFetch(`/clientes/${params.id}`);
  const [refreshing, setRefreshing] = useState(false);

  useReloadOnFocus(reload);

  const onRefresh = async () => {
    setRefreshing(true);
    await reload(true);
    setRefreshing(false);
  };

  if (loading && !data) {
    return <Loader text="Cargando cliente..." />;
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

  const cliente = data.data;

  return (
    <ScrollView
      contentContainerStyle={styles.content}
      refreshControl={<RefreshControl refreshing={refreshing} onRefresh={onRefresh} tintColor={colors.primary} />}
    >
      <Card>
        <Text style={styles.name}>{cliente.nombre_completo}</Text>
        <Muted>{cliente.tipo_documento}: {cliente.numero_documento}</Muted>
        <View style={styles.divider} />
        <KeyValue label="Teléfono" value={cliente.telefono || '—'} />
        <KeyValue label="Correo" value={cliente.email || '—'} />
        <KeyValue label="Dirección" value={cliente.direccion || '—'} />
        <KeyValue label="Estado" value={cliente.activo ? 'Activo' : 'Inactivo'} />
      </Card>

      <Section
        title={`Equipos (${cliente.equipos?.length || 0})`}
        action={
          can('manageEquipment') ? (
            <Button
              title="+ Equipo"
              small
              variant="soft"
              onPress={() => push('equipoCrear', { clienteId: cliente.id })}
            />
          ) : null
        }
      >
        <Card>
          {cliente.equipos?.length ? (
            cliente.equipos.map((equipo) => (
              <View key={equipo.id} style={styles.line}>
                <View style={{ flex: 1 }}>
                  <Text style={styles.lineTitle}>{equipo.descripcion}</Text>
                  <Text style={styles.lineSub}>Serie: {equipo.numero_serie || '—'}</Text>
                </View>
                {equipo.accesorios ? <Badge label={equipo.accesorios} tone="slate" /> : null}
              </View>
            ))
          ) : (
            <Empty icon="📱" title="Sin equipos" subtitle="Registra el primer equipo del cliente." />
          )}
        </Card>
      </Section>

      <Section title={`Órdenes (${cliente.ordenes?.length || 0})`}>
        <Card>
          {cliente.ordenes?.length ? (
            cliente.ordenes.map((orden) => (
              <View key={orden.id} style={styles.line}>
                <View style={{ flex: 1 }}>
                  <Text style={styles.lineTitle}>{orden.codigo}</Text>
                  <Text style={styles.lineSub}>{orden.equipo?.descripcion || orden.fecha_ingreso_label}</Text>
                </View>
                <View style={{ alignItems: 'flex-end', gap: 6 }}>
                  <Badge label={orden.estado_label} tone={orden.estado_color} />
                  <Button title="Abrir" small variant="ghost" onPress={() => push('orden', { id: orden.id })} />
                </View>
              </View>
            ))
          ) : (
            <Empty icon="🛠️" title="Sin órdenes" />
          )}
        </Card>
      </Section>

      {can('viewSales') ? (
        <Section title={`Ventas (${cliente.ventas?.length || 0})`}>
          <Card>
            {cliente.ventas?.length ? (
              cliente.ventas.map((venta) => (
                <View key={venta.id} style={styles.line}>
                  <View style={{ flex: 1 }}>
                    <Text style={styles.lineTitle}>{venta.numero_comprobante}</Text>
                    <Text style={styles.lineSub}>{money(venta.total)} · {venta.fecha_label}</Text>
                  </View>
                  <Button title="Abrir" small variant="ghost" onPress={() => push('venta', { id: venta.id })} />
                </View>
              ))
            ) : (
              <Empty icon="🧾" title="Sin ventas" />
            )}
          </Card>
        </Section>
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
  name: {
    fontSize: 20,
    fontWeight: '800',
    color: colors.text,
    marginBottom: 2,
  },
  divider: {
    height: 1,
    backgroundColor: '#f1f5f9',
    marginVertical: 10,
  },
  line: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 10,
    paddingVertical: 8,
    borderBottomWidth: 1,
    borderBottomColor: '#f8fafc',
  },
  lineTitle: {
    fontSize: 14,
    fontWeight: '700',
    color: colors.text,
  },
  lineSub: {
    fontSize: 12,
    color: colors.muted,
    marginTop: 2,
  },
  error: {
    color: colors.danger,
    fontSize: 13,
    marginBottom: 10,
  },
});
