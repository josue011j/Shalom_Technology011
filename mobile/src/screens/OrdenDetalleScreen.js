import { useEffect, useState } from 'react';
import { Alert, RefreshControl, ScrollView, StyleSheet, Text, View } from 'react-native';
import { api } from '../api';
import { ESTADOS_ORDEN } from '../constants';
import { money } from '../format';
import { useFetch } from '../hooks';
import { useNav } from '../navigation';
import { colors } from '../theme';
import {
  Badge,
  Button,
  Card,
  Chips,
  Input,
  KeyValue,
  Loader,
  Muted,
  Section,
} from '../ui';

export default function OrdenDetalleScreen({ params }) {
  const { push } = useNav();
  const { loading, data, error, reload } = useFetch(`/ordenes/${params.id}`);
  const [savingEstado, setSavingEstado] = useState(false);
  const [savingDiagnostico, setSavingDiagnostico] = useState(false);
  const [diagnostico, setDiagnostico] = useState('');
  const [solucion, setSolucion] = useState('');
  const [costoEstimado, setCostoEstimado] = useState('');
  const [costoFinal, setCostoFinal] = useState('');
  const [refreshing, setRefreshing] = useState(false);

  useEffect(() => {
    if (data?.data) {
      setDiagnostico(data.data.diagnostico || '');
      setSolucion(data.data.solucion || '');
      setCostoEstimado(data.data.costo_estimado !== null ? String(data.data.costo_estimado) : '');
      setCostoFinal(data.data.costo_final !== null ? String(data.data.costo_final) : '');
    }
  }, [data]);

  const onRefresh = async () => {
    setRefreshing(true);
    await reload(true);
    setRefreshing(false);
  };

  const changeEstado = async (estado) => {
    setSavingEstado(true);

    try {
      await api(`/ordenes/${params.id}/estado`, { method: 'PATCH', body: { estado } });
      await reload(true);
    } catch (exception) {
      Alert.alert('No se pudo actualizar', exception.message);
    } finally {
      setSavingEstado(false);
    }
  };

  const saveDiagnostico = async () => {
    setSavingDiagnostico(true);

    try {
      await api(`/ordenes/${params.id}/diagnostico`, {
        method: 'PATCH',
        body: {
          diagnostico: diagnostico.trim() || null,
          solucion: solucion.trim() || null,
          costo_estimado: costoEstimado === '' ? null : Number(costoEstimado),
          costo_final: costoFinal === '' ? null : Number(costoFinal),
        },
      });

      await reload(true);
      Alert.alert('Guardado', 'El diagnóstico y los costos fueron actualizados.');
    } catch (exception) {
      Alert.alert('No se pudo guardar', exception.message);
    } finally {
      setSavingDiagnostico(false);
    }
  };

  if (loading && !data) {
    return <Loader text="Cargando orden..." />;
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

  const orden = data.data;
  const gestionable = data.puede_gestionar;

  return (
    <ScrollView
      contentContainerStyle={styles.content}
      refreshControl={<RefreshControl refreshing={refreshing} onRefresh={onRefresh} tintColor={colors.primary} />}
    >
      <Card>
        <View style={styles.head}>
          <View style={{ flex: 1 }}>
            <Text style={styles.code}>{orden.codigo}</Text>
            <Muted>Ingreso: {orden.fecha_ingreso_label}</Muted>
          </View>
          <Badge label={orden.estado_label} tone={orden.estado_color} />
        </View>

        <View style={styles.divider} />

        <KeyValue label="Cliente" value={orden.cliente?.nombre_completo || '—'} />
        <KeyValue label="Documento" value={orden.cliente?.numero_documento || '—'} />
        <KeyValue label="Teléfono" value={orden.cliente?.telefono || '—'} />
        <KeyValue label="Equipo" value={orden.equipo?.descripcion || '—'} />
        <KeyValue label="Serie" value={orden.equipo?.numero_serie || '—'} />
        <KeyValue label="Técnico" value={orden.tecnico?.name || 'Sin asignar'} />
        <KeyValue label="Costo final" value={orden.costo_final !== null ? money(orden.costo_final) : 'Sin definir'} />
      </Card>

      <Section title="Falla reportada">
        <Card>
          <Text style={styles.text}>{orden.falla_reportada}</Text>
        </Card>
      </Section>

      {orden.diagnostico ? (
        <Section title="Diagnóstico">
          <Card>
            <Text style={styles.text}>{orden.diagnostico}</Text>
            {orden.solucion ? (
              <>
                <View style={styles.divider} />
                <Muted>Solución aplicada</Muted>
                <Text style={styles.text}>{orden.solucion}</Text>
              </>
            ) : null}
          </Card>
        </Section>
      ) : null}

      {gestionable ? (
        <Section title="Cambiar estado">
          <Card>
            <Chips
              options={ESTADOS_ORDEN}
              value={orden.estado}
              onChange={(value) => {
                if (value !== orden.estado) {
                  changeEstado(value);
                }
              }}
            />
            {savingEstado ? <Muted style={{ marginTop: 10 }}>Guardando...</Muted> : null}
          </Card>
        </Section>
      ) : null}

      {gestionable ? (
        <Section title="Diagnóstico y costos">
          <Card>
            <Input
              label="Diagnóstico"
              value={diagnostico}
              onChangeText={setDiagnostico}
              placeholder="Describe el problema encontrado"
              multiline
            />
            <Input
              label="Solución"
              value={solucion}
              onChangeText={setSolucion}
              placeholder="Repuesto o trabajo realizado"
              multiline
            />
            <View style={styles.twoColumns}>
              <View style={{ flex: 1 }}>
                <Input
                  label="Costo estimado (Bs)"
                  value={costoEstimado}
                  onChangeText={setCostoEstimado}
                  keyboardType="decimal-pad"
                  placeholder="0.00"
                />
              </View>
              <View style={{ flex: 1 }}>
                <Input
                  label="Costo final (Bs)"
                  value={costoFinal}
                  onChangeText={setCostoFinal}
                  keyboardType="decimal-pad"
                  placeholder="0.00"
                />
              </View>
            </View>
            <Button
              title="Guardar cambios"
              onPress={saveDiagnostico}
              loading={savingDiagnostico}
            />
          </Card>
        </Section>
      ) : null}

      {orden.ventas && orden.ventas.length > 0 ? (
        <Section title="Ventas asociadas">
          <Card>
            {orden.ventas.map((venta) => (
              <View key={venta.id} style={styles.saleRow}>
                <View style={{ flex: 1 }}>
                  <Text style={styles.saleTitle}>{venta.numero_comprobante}</Text>
                  <Muted>{money(venta.total)}</Muted>
                </View>
                <Button title="Ver" small variant="ghost" onPress={() => push('venta', { id: venta.id })} />
              </View>
            ))}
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
  head: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 12,
  },
  code: {
    fontSize: 20,
    fontWeight: '800',
    color: colors.primaryDark,
    marginBottom: 2,
  },
  divider: {
    height: 1,
    backgroundColor: '#f1f5f9',
    marginVertical: 10,
  },
  text: {
    fontSize: 14,
    color: colors.text,
    lineHeight: 20,
  },
  twoColumns: {
    flexDirection: 'row',
    gap: 10,
  },
  saleRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 10,
    paddingVertical: 6,
  },
  saleTitle: {
    fontSize: 14,
    fontWeight: '700',
    color: colors.text,
  },
  error: {
    color: colors.danger,
    fontSize: 13,
    marginBottom: 10,
  },
});
