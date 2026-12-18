import { useState } from 'react';
import { Pressable, RefreshControl, ScrollView, StyleSheet, Text, View } from 'react-native';
import { useAuth } from '../auth';
import { ESTADOS_VENTA } from '../constants';
import { money } from '../format';
import { useDebounced, usePaginated, useReloadOnFocus } from '../hooks';
import { useNav } from '../navigation';
import { colors } from '../theme';
import { Badge, Button, Card, Chips, Empty, Input, Loader, Muted } from '../ui';

export default function VentasScreen() {
  const { can } = useAuth();
  const { push } = useNav();
  const [search, setSearch] = useState('');
  const [estado, setEstado] = useState('');
  const [refreshing, setRefreshing] = useState(false);
  const debounced = useDebounced(search);

  const { items, meta, extra, loading, loadingMore, error, loadMore, reload } = usePaginated('/ventas', {
    search: debounced,
    estado,
  });

  useReloadOnFocus(reload);

  const onRefresh = async () => {
    setRefreshing(true);
    reload();
    setRefreshing(false);
  };

  const chips = [{ value: '', label: 'Todas' }, ...ESTADOS_VENTA];
  const stats = extra?.stats;

  return (
    <ScrollView
      contentContainerStyle={styles.content}
      refreshControl={<RefreshControl refreshing={refreshing} onRefresh={onRefresh} tintColor={colors.primary} />}
    >
      <View style={styles.header}>
        <View style={{ flex: 1 }}>
          <Text style={styles.title}>Ventas</Text>
          <Muted>{meta ? `${meta.total} comprobante(s)` : 'Cargando...'}</Muted>
        </View>
        {can('manageSales') ? (
          <Button title="+ Venta" small onPress={() => push('ventaCrear')} />
        ) : null}
      </View>

      {stats ? (
        <Card style={styles.summary}>
          <View style={styles.summaryItem}>
            <Text style={styles.summaryLabel}>Por cobrar</Text>
            <Text style={[styles.summaryValue, { color: colors.warning }]}>{money(stats.por_cobrar)}</Text>
          </View>
          <View style={styles.summaryDivider} />
          <View style={styles.summaryItem}>
            <Text style={styles.summaryLabel}>Pendientes</Text>
            <Text style={styles.summaryValue}>{stats.pendientes}</Text>
          </View>
          <View style={styles.summaryDivider} />
          <View style={styles.summaryItem}>
            <Text style={styles.summaryLabel}>Pagadas</Text>
            <Text style={[styles.summaryValue, { color: colors.success }]}>{stats.pagadas}</Text>
          </View>
        </Card>
      ) : null}

      <Input
        placeholder="Buscar por comprobante, cliente o documento"
        value={search}
        onChangeText={setSearch}
        autoCapitalize="none"
      />

      <Chips options={chips} value={estado} onChange={setEstado} />

      <View style={{ height: 14 }} />

      {loading ? <Loader /> : null}

      {error ? (
        <Card>
          <Text style={styles.error}>{error}</Text>
          <Button title="Reintentar" small variant="soft" onPress={reload} />
        </Card>
      ) : null}

      {!loading && !error && items.length === 0 ? (
        <Empty icon="🧾" title="Sin ventas" subtitle="Registra una venta desde el botón + Venta." />
      ) : null}

      {items.map((venta) => (
        <Pressable key={venta.id} onPress={() => push('venta', { id: venta.id })}>
          <Card style={styles.card}>
            <View style={styles.row}>
              <View style={{ flex: 1 }}>
                <Text style={styles.code}>{venta.numero_comprobante}</Text>
                <Text style={styles.client}>{venta.cliente_nombre}</Text>
                <Text style={styles.date}>{venta.fecha_label} · {venta.tipo_comprobante_label}</Text>
              </View>
              <View style={{ alignItems: 'flex-end', gap: 6 }}>
                <Text style={styles.total}>{money(venta.total)}</Text>
                <Badge label={venta.estado_label} tone={venta.estado_color} />
                {venta.saldo > 0 ? (
                  <Text style={styles.saldo}>Saldo: {money(venta.saldo)}</Text>
                ) : null}
              </View>
            </View>
          </Card>
        </Pressable>
      ))}

      {meta && meta.current_page < meta.last_page ? (
        <Button
          title={loadingMore ? 'Cargando...' : 'Cargar más'}
          variant="soft"
          onPress={loadMore}
          loading={loadingMore}
        />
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
    gap: 12,
    marginBottom: 14,
  },
  title: {
    fontSize: 20,
    fontWeight: '800',
    color: colors.text,
    marginBottom: 2,
  },
  summary: {
    flexDirection: 'row',
    alignItems: 'center',
    marginBottom: 14,
    gap: 8,
  },
  summaryItem: {
    flex: 1,
    alignItems: 'center',
    gap: 4,
  },
  summaryDivider: {
    width: 1,
    height: 30,
    backgroundColor: colors.border,
  },
  summaryLabel: {
    fontSize: 11,
    color: colors.muted,
  },
  summaryValue: {
    fontSize: 15,
    fontWeight: '800',
    color: colors.text,
  },
  card: {
    marginBottom: 10,
  },
  row: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 12,
  },
  code: {
    fontSize: 14,
    fontWeight: '800',
    color: colors.primaryDark,
  },
  client: {
    fontSize: 13,
    fontWeight: '600',
    color: colors.text,
    marginTop: 2,
  },
  date: {
    fontSize: 11,
    color: colors.muted,
    marginTop: 2,
  },
  total: {
    fontSize: 15,
    fontWeight: '800',
    color: colors.text,
  },
  saldo: {
    fontSize: 10,
    color: colors.warning,
    fontWeight: '700',
  },
  error: {
    color: colors.danger,
    fontSize: 13,
    marginBottom: 10,
  },
});
