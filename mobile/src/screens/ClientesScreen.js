import { useState } from 'react';
import { Pressable, RefreshControl, ScrollView, StyleSheet, Text, View } from 'react-native';
import { useAuth } from '../auth';
import { useDebounced, usePaginated, useReloadOnFocus } from '../hooks';
import { useNav } from '../navigation';
import { colors } from '../theme';
import { Button, Card, Empty, Input, Loader, Muted } from '../ui';

export default function ClientesScreen() {
  const { can } = useAuth();
  const { push } = useNav();
  const [search, setSearch] = useState('');
  const [refreshing, setRefreshing] = useState(false);
  const debounced = useDebounced(search);
  const { items, meta, loading, loadingMore, error, loadMore, reload } = usePaginated('/clientes', {
    search: debounced,
  });

  useReloadOnFocus(reload);

  const onRefresh = async () => {
    setRefreshing(true);
    reload();
    setRefreshing(false);
  };

  return (
    <ScrollView
      contentContainerStyle={styles.content}
      refreshControl={<RefreshControl refreshing={refreshing} onRefresh={onRefresh} tintColor={colors.primary} />}
    >
      <View style={styles.header}>
        <View style={{ flex: 1 }}>
          <Text style={styles.title}>Clientes</Text>
          <Muted>{meta ? `${meta.total} registro(s)` : 'Cargando...'}</Muted>
        </View>
        {can('createClients') ? (
          <Button title="+ Nuevo" small onPress={() => push('clienteCrear')} />
        ) : null}
      </View>

      <Input
        placeholder="Buscar por nombre, CI o teléfono"
        value={search}
        onChangeText={setSearch}
        autoCapitalize="none"
      />

      <View style={{ height: 14 }} />

      {loading ? <Loader /> : null}

      {error ? (
        <Card>
          <Text style={styles.error}>{error}</Text>
          <Button title="Reintentar" small variant="soft" onPress={reload} />
        </Card>
      ) : null}

      {!loading && !error && items.length === 0 ? (
        <Empty icon="👥" title="Sin clientes" subtitle="Registra el primer cliente del taller." />
      ) : null}

      {items.map((cliente) => (
        <Pressable key={cliente.id} onPress={() => push('cliente', { id: cliente.id })}>
          <Card style={styles.card}>
            <View style={styles.row}>
              <View style={styles.avatar}>
                <Text style={styles.avatarText}>
                  {(cliente.nombres?.[0] || '') + (cliente.apellidos?.[0] || '')}
                </Text>
              </View>
              <View style={{ flex: 1 }}>
                <Text style={styles.name}>{cliente.nombre_completo}</Text>
                <Text style={styles.meta}>
                  {cliente.numero_documento} · {cliente.telefono || 'sin teléfono'}
                </Text>
                <Text style={styles.counts}>
                  {cliente.equipos_count || 0} equipo(s) · {cliente.ordenes_count || 0} orden(es)
                </Text>
              </View>
              <Text style={styles.chevron}>›</Text>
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
  card: {
    marginBottom: 10,
  },
  row: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 12,
  },
  avatar: {
    width: 42,
    height: 42,
    borderRadius: 21,
    backgroundColor: colors.primarySoft,
    alignItems: 'center',
    justifyContent: 'center',
  },
  avatarText: {
    fontSize: 15,
    fontWeight: '800',
    color: colors.primaryDark,
  },
  name: {
    fontSize: 15,
    fontWeight: '700',
    color: colors.text,
  },
  meta: {
    fontSize: 12,
    color: colors.muted,
    marginTop: 2,
  },
  counts: {
    fontSize: 11,
    color: colors.primary,
    marginTop: 2,
    fontWeight: '600',
  },
  chevron: {
    fontSize: 22,
    color: colors.muted,
  },
  error: {
    color: colors.danger,
    fontSize: 13,
    marginBottom: 10,
  },
});
