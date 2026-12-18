import { useState } from 'react';
import { Pressable, RefreshControl, ScrollView, StyleSheet, Text, View } from 'react-native';
import { useAuth } from '../auth';
import { money } from '../format';
import { useFetch, useReloadOnFocus } from '../hooks';
import { useNav } from '../navigation';
import { colors } from '../theme';
import {
  Badge,
  BarChart,
  Button,
  Card,
  Empty,
  Loader,
  Muted,
  Section,
  StatCard,
  styles as ui,
} from '../ui';

export default function DashboardScreen() {
  const { user, can, logout } = useAuth();
  const { push, goTab } = useNav();
  const { loading, data, error, reload } = useFetch('/dashboard');
  const [refreshing, setRefreshing] = useState(false);

  useReloadOnFocus(reload);

  const onRefresh = async () => {
    setRefreshing(true);
    await reload(true);
    setRefreshing(false);
  };

  const firstName = (user?.name || '').split(' ')[0];

  return (
    <ScrollView
      contentContainerStyle={styles.content}
      refreshControl={<RefreshControl refreshing={refreshing} onRefresh={onRefresh} tintColor={colors.primary} />}
    >
      <View style={styles.header}>
        <View style={{ flex: 1 }}>
          <Text style={styles.hello}>Hola, {firstName} 👋</Text>
          <Badge label={user?.role_label || ''} tone="teal" />
        </View>
        <Pressable onPress={logout} style={styles.logout}>
          <Text style={styles.logoutText}>Salir</Text>
        </Pressable>
      </View>

      {loading ? <Loader /> : null}

      {error ? (
        <Card style={{ marginTop: 12 }}>
          <Text style={styles.errorText}>{error}</Text>
          <Button title="Reintentar" onPress={() => reload()} variant="soft" small />
        </Card>
      ) : null}

      {data ? (
        <>
          <View style={styles.stats}>
            {data.stats.map((stat) => (
              <StatCard
                key={stat.label}
                label={stat.label}
                value={stat.value}
                format={stat.format}
                tone={stat.label.toLowerCase().includes('cobrar') ? 'amber' : 'teal'}
              />
            ))}
          </View>

          <Section title={data.chart.title}>
            <Card>
              <BarChart labels={data.chart.labels} values={data.chart.values} format={data.chart.format} />
            </Card>
          </Section>

          {data.pending_cobros && data.pending_cobros.cantidad > 0 ? (
            <Section title="Cobros pendientes">
              <Card style={styles.pending}>
                <View style={{ flex: 1 }}>
                  <Text style={styles.pendingAmount}>{money(data.pending_cobros.monto)}</Text>
                  <Muted>{data.pending_cobros.cantidad} venta(s) por cobrar</Muted>
                </View>
                {can('viewSales') ? (
                  <Button title="Cobrar" small variant="soft" onPress={() => goTab('ventas')} />
                ) : null}
              </Card>
            </Section>
          ) : null}

          <Section title="Órdenes recientes">
            <Card>
              {data.recent_orders.length === 0 ? (
                <Empty icon="🛠️" title="Sin órdenes" subtitle="Aún no hay órdenes registradas." />
              ) : (
                data.recent_orders.map((orden) => (
                  <Pressable key={orden.id} onPress={() => push('orden', { id: orden.id })}>
                    <View style={ui.listRow}>
                      <View style={{ flex: 1 }}>
                        <Text style={ui.listTitle}>
                          {orden.codigo} · {orden.cliente}
                        </Text>
                        <Text style={ui.listSubtitle}>{orden.equipo || orden.fecha}</Text>
                      </View>
                      <Badge label={orden.estado} tone={orden.estado_color} />
                    </View>
                  </Pressable>
                ))
              )}
            </Card>
          </Section>

          {data.recent_sales.length > 0 ? (
            <Section title="Ventas recientes">
              <Card>
                {data.recent_sales.map((venta) => (
                  <Pressable key={venta.id} onPress={() => push('venta', { id: venta.id })}>
                    <View style={ui.listRow}>
                      <View style={{ flex: 1 }}>
                        <Text style={ui.listTitle}>{venta.comprobante}</Text>
                        <Text style={ui.listSubtitle}>{venta.cliente}</Text>
                      </View>
                      <View style={{ alignItems: 'flex-end', gap: 4 }}>
                        <Text style={styles.saleAmount}>{money(venta.total)}</Text>
                        <Badge label={venta.estado} tone={venta.estado_color} />
                      </View>
                    </View>
                  </Pressable>
                ))}
              </Card>
            </Section>
          ) : null}

          {data.low_stock.length > 0 ? (
            <Section title="Stock bajo">
              <Card>
                {data.low_stock.map((producto) => (
                  <View key={producto.id} style={ui.listRow}>
                    <View style={{ flex: 1 }}>
                      <Text style={ui.listTitle}>{producto.nombre}</Text>
                      <Text style={ui.listSubtitle}>{producto.codigo}</Text>
                    </View>
                    <Badge label={`${producto.stock} u.`} tone="rose" />
                  </View>
                ))}
              </Card>
            </Section>
          ) : null}

          {can('viewReports') ? (
            <View style={{ marginTop: 20 }}>
              <Button title="Ver reportes" variant="soft" onPress={() => push('reportes')} />
            </View>
          ) : null}
        </>
      ) : null}
    </ScrollView>
  );
}

const styles = StyleSheet.create({
  content: {
    padding: 16,
    paddingBottom: 32,
  },
  header: {
    flexDirection: 'row',
    alignItems: 'center',
    marginBottom: 16,
    gap: 12,
  },
  hello: {
    fontSize: 22,
    fontWeight: '800',
    color: colors.text,
    marginBottom: 6,
  },
  logout: {
    paddingHorizontal: 12,
    paddingVertical: 8,
    borderRadius: 999,
    backgroundColor: colors.white,
    borderWidth: 1,
    borderColor: colors.border,
  },
  logoutText: {
    fontSize: 12,
    fontWeight: '700',
    color: colors.muted,
  },
  stats: {
    flexDirection: 'row',
    flexWrap: 'wrap',
    gap: 10,
  },
  pending: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 12,
    borderLeftWidth: 4,
    borderLeftColor: colors.warning,
  },
  pendingAmount: {
    fontSize: 22,
    fontWeight: '800',
    color: colors.text,
  },
  saleAmount: {
    fontSize: 14,
    fontWeight: '800',
    color: colors.text,
  },
  errorText: {
    color: colors.danger,
    fontSize: 13,
    marginBottom: 12,
  },
});
