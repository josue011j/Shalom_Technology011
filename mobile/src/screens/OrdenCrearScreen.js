import { useState } from 'react';
import { Alert, Pressable, ScrollView, StyleSheet, Text, View } from 'react-native';
import { api } from '../api';
import { today } from '../format';
import { useDebounced, useFetch, usePaginated } from '../hooks';
import { useNav } from '../navigation';
import { colors } from '../theme';
import { Button, Card, Empty, Input, Loader, Muted, Section } from '../ui';

export default function OrdenCrearScreen() {
  const { push, replace } = useNav();
  const [search, setSearch] = useState('');
  const [cliente, setCliente] = useState(null);
  const [equipo, setEquipo] = useState(null);
  const [falla, setFalla] = useState('');
  const [fecha, setFecha] = useState(today());
  const [saving, setSaving] = useState(false);
  const debounced = useDebounced(search);

  const clientes = usePaginated('/clientes', { search: debounced });
  const equipos = useFetch(
    '/equipos',
    cliente ? { cliente_id: cliente.id } : null,
    { enabled: Boolean(cliente) },
  );

  const submit = async () => {
    if (!cliente) {
      Alert.alert('Falta el cliente', 'Selecciona el cliente del equipo.');
      return;
    }

    if (!equipo) {
      Alert.alert('Falta el equipo', 'Selecciona el equipo a reparar.');
      return;
    }

    if (!falla.trim()) {
      Alert.alert('Falta la falla', 'Describe la falla reportada por el cliente.');
      return;
    }

    setSaving(true);

    try {
      const response = await api('/ordenes', {
        method: 'POST',
        body: {
          cliente_id: cliente.id,
          equipo_id: equipo.id,
          fecha_ingreso: fecha,
          falla_reportada: falla.trim(),
        },
      });

      replace('orden', { id: response.data.id });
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
                <Muted>{cliente.numero_documento} · {cliente.telefono || 'sin teléfono'}</Muted>
              </View>
              <Button
                title="Cambiar"
                small
                variant="ghost"
                onPress={() => {
                  setCliente(null);
                  setEquipo(null);
                }}
              />
            </View>
          ) : (
            <>
              <Input
                placeholder="Buscar cliente por nombre o CI"
                value={search}
                onChangeText={setSearch}
                autoCapitalize="none"
              />
              {clientes.loading ? <Loader text="Buscando clientes..." /> : null}
              {clientes.items.map((item) => (
                <Pressable
                  key={item.id}
                  onPress={() => {
                    setCliente(item);
                    setEquipo(null);
                  }}
                  style={styles.pickRow}
                >
                  <Text style={styles.pickTitle}>{item.nombre_completo}</Text>
                  <Text style={styles.pickSubtitle}>
                    {item.numero_documento} · {item.telefono || 'sin teléfono'}
                  </Text>
                </Pressable>
              ))}
              {!clientes.loading && clientes.items.length === 0 ? (
                <Empty icon="👤" title="Sin resultados" subtitle="Registra al cliente desde la pestaña Clientes." />
              ) : null}
            </>
          )}
        </Card>
      </Section>

      {cliente ? (
        <Section title="2. Equipo">
          <Card>
            {equipos.loading ? <Loader text="Cargando equipos..." /> : null}
            {(equipos.data?.data || []).map((item) => (
              <Pressable
                key={item.id}
                onPress={() => setEquipo(item)}
                style={[styles.pickRow, equipo?.id === item.id && styles.pickRowActive]}
              >
                <Text style={styles.pickTitle}>{item.descripcion}</Text>
                <Text style={styles.pickSubtitle}>Serie: {item.numero_serie || '—'}</Text>
              </Pressable>
            ))}
            {!equipos.loading && (equipos.data?.data || []).length === 0 ? (
              <>
                <Empty icon="📱" title="Este cliente no tiene equipos" />
                <Button
                  title="Registrar equipo"
                  small
                  variant="soft"
                  onPress={() => push('equipoCrear', { clienteId: cliente.id })}
                />
              </>
            ) : null}
          </Card>
        </Section>
      ) : null}

      {equipo ? (
        <Section title="3. Falla y fecha">
          <Card>
            <Input
              label="Falla reportada"
              value={falla}
              onChangeText={setFalla}
              placeholder="Ej: no enciende, pantalla rota, no carga"
              multiline
            />
            <Input
              label="Fecha de ingreso"
              value={fecha}
              onChangeText={setFecha}
              placeholder="AAAA-MM-DD"
            />
            <Muted>Formato: AAAA-MM-DD. Hoy: {today()}</Muted>
            <View style={{ height: 14 }} />
            <Button title="Registrar orden" onPress={submit} loading={saving} />
          </Card>
        </Section>
      ) : null}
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
    paddingVertical: 10,
    paddingHorizontal: 10,
    borderRadius: 10,
    borderBottomWidth: 1,
    borderBottomColor: '#f1f5f9',
  },
  pickRowActive: {
    backgroundColor: colors.primarySoft,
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
});
