import { useState } from 'react';
import { RefreshControl, ScrollView, StyleSheet, Text, View } from 'react-native';
import { CATEGORIAS_PRODUCTO } from '../constants';
import { money } from '../format';
import { useDebounced, usePaginated, useReloadOnFocus } from '../hooks';
import { colors } from '../theme';
import { Badge, Button, Card, Chips, Empty, Input, Loader, Muted } from '../ui';

export default function ProductosScreen() {
  const [search, setSearch] = useState('');
  const [categoria, setCategoria] = useState('');
  const [refreshing, setRefreshing] = useState(false);
  const debounced = useDebounced(search);

  const { items, meta, loading, loadingMore, error, loadMore, reload } = usePaginated('/productos', {
    search: debounced,
    categoria,
  });

  useReloadOnFocus(reload);

  const onRefresh = async () => {
    setRefreshing(true);
    reload();
    setRefreshing(false);
  };

  const chips = [{ value: '', label: 'Todas' }, ...CATEGORIAS_PRODUCTO];

  return (
    <ScrollView
      contentContainerStyle={styles.content}
      refreshControl={<RefreshControl refreshing={refreshing} onRefresh={onRefresh} tintColor={colors.primary} />}
    >
      <View style={styles.header}>
        <View style={{ flex: 1 }}>
          <Text style={styles.title}>Catálogo</Text>
          <Muted>{meta ? `${meta.total} producto(s)` : 'Cargando...'}</Muted>
        </View>
      </View>

      <Input
        placeholder="Buscar por nombre, marca o código"
        value={search}
        onChangeText={setSearch}
        autoCapitalize="none"
      />

      <Chips options={chips} value={categoria} onChange={setCategoria} />

      <View style={{ height: 14 }} />

      {loading ? <Loader /> : null}

      {error ? (
        <Card>
          <Text style={styles.error}>{error}</Text>
          <Button title="Reintentar" small variant="soft" onPress={reload} />
        </Card>
      ) : null}

      {!loading && !error && items.length === 0 ? (
        <Empty icon="📦" title="Sin productos" subtitle="No hay productos con ese filtro." />
      ) : null}

      {items.map((producto) => (
        <Card key={producto.id} style={styles.card}>
          <View style={styles.row}>
            <View style={{ flex: 1 }}>
              <Text style={styles.name}>{producto.nombre_completo}</Text>
              <Text style={styles.meta}>
                {producto.codigo} · {producto.categoria_label}
              </Text>
            </View>
            <View style={{ alignItems: 'flex-end', gap: 6 }}>
              <Text style={styles.price}>{money(producto.precio)}</Text>
              <Badge
                label={`${producto.stock} u.`}
                tone={producto.stock_bajo ? 'rose' : 'emerald'}
              />
            </View>
          </View>
          {producto.stock_bajo ? (
            <Text style={styles.warning}>Stock bajo (mínimo {producto.stock_minimo})</Text>
          ) : null}
        </Card>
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
  card: {
    marginBottom: 10,
  },
  row: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 12,
  },
  name: {
    fontSize: 14,
    fontWeight: '700',
    color: colors.text,
  },
  meta: {
    fontSize: 12,
    color: colors.muted,
    marginTop: 2,
  },
  price: {
    fontSize: 15,
    fontWeight: '800',
    color: colors.primaryDark,
  },
  warning: {
    marginTop: 8,
    fontSize: 11,
    color: colors.danger,
    fontWeight: '600',
  },
  error: {
    color: colors.danger,
    fontSize: 13,
    marginBottom: 10,
  },
});
