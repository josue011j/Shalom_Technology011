import { useState } from 'react';
import { Pressable, RefreshControl, ScrollView, StyleSheet, Text, View } from 'react-native';
import { useAuth } from '../auth';
import { ESTADOS_ORDEN } from '../constants';
import { money } from '../format';
import { useDebounced, usePaginated, useReloadOnFocus } from '../hooks';
import { useNav } from '../navigation';
import { colors } from '../theme';
import { Badge, Button, Card, Chips, Empty, Input, Loader, Muted } from '../ui';

export default function OrdenesScreen() {
  const { can } = useAuth();
  const { push } = useNav();
  const [search, setSearch] = useState('');
  const [estado, setEstado] = useState('');
  const debounced = useDebounced(search);
  const [refreshing, setRefreshing] = useState(false);

  const { items, meta, loading, loadingMore, error, loadMore, reload } = usePaginated('/ordenes', {
    search: debounced,
    estado,
  });

  useReloadOnFocus(reload);

  const onRefresh = async () => {
    setRefreshing(true);
    reload();
    setRefreshing(false);
  };

  const chips = [{ value: '', label: 'Todas' }, ...ESTADOS_ORDEN];

  return (
    <ScrollView
      contentContainerStyle={styles.content}
      refreshControl={<RefreshControl refreshing={refreshing} onRefresh={onRefresh} tintColor={colors.primary} />}
    >
      <View style={styles.header}>
        <View style={{ flex: 1 }}>
          <Text style={styles.title}>Órdenes de servicio</Text>
          <Muted>{meta ? `${meta.total} registro(s)` : 'Cargando...'}</Muted>
        </View>
        {can('manageOrders') ? (
          <Button title="+ Nueva" small onPress={() => push('ordenCrear')} />
        ) : null}
      </View>

      <Input
        placeholder="Buscar por código, cliente o equipo"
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
        <Empty icon="🛠️" title="Sin órdenes" subtitle="Prueba con otro filtro o registra una nueva orden." />
      ) : null}

      {items.map((orden) => (
        <Pressable key={orden.id} onPress={() => push('orden', { id: orden.id })}>
          <Card style={styles.orderCard}>
            <View style={styles.orderHead}>
              <Text style={styles.orderCode}>{orden.codigo}</Text>
              <Badge label={orden.estado_label} tone={orden.estado_color} />
            </View>
            <Text style={styles.orderClient}>{orden.cliente?.nombre_completo || 'Sin cliente'}</Text>
            <Text style={styles.orderEquip}>{orden.equipo?.descripcion || 'Sin equipo'}</Text>
            <View style={styles.orderFoot}>
              <Text style={styles.orderDate}>Ingreso: {orden.fecha_ingreso_label}</Text>
              <Text style={styles.orderCost}>
                {orden.costo_final !== null ? money(orden.costo_final) : 'Costo sin definir'}
              </Text>
            </View>
            {orden.tecnico ? <Text style={styles.orderTech}>Técnico: {orden.tecnico.name}</Text> : null}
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
  orderCard: {
    marginBottom: 10,
  },
  orderHead: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    marginBottom: 8,
  },
  orderCode: {
    fontSize: 15,
    fontWeight: '800',
    color: colors.primaryDark,
  },
  orderClient: {
    fontSize: 14,
    fontWeight: '700',
    color: colors.text,
  },
  orderEquip: {
    fontSize: 12,
    color: colors.muted,
    marginTop: 2,
  },
  orderFoot: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    marginTop: 10,
    paddingTop: 8,
    borderTopWidth: 1,
    borderTopColor: '#f1f5f9',
  },
  orderDate: {
    fontSize: 11,
    color: colors.muted,
  },
  orderCost: {
    fontSize: 13,
    fontWeight: '700',
    color: colors.text,
  },
  orderTech: {
    fontSize: 11,
    color: colors.muted,
    marginTop: 4,
  },
  error: {
    color: colors.danger,
    fontSize: 13,
    marginBottom: 10,
  },
});
