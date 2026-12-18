import { useState } from 'react';
import { RefreshControl, ScrollView, StyleSheet, Text, View } from 'react-native';
import { money, monthStart, today } from '../format';
import { useFetch } from '../hooks';
import { colors } from '../theme';
import { BarChart, Button, Card, Empty, Input, Loader, Muted, Section, StatCard } from '../ui';

export default function ReportesScreen() {
  const [desde, setDesde] = useState(monthStart());
  const [hasta, setHasta] = useState(today());
  const [filtros, setFiltros] = useState({ desde: monthStart(), hasta: today() });
  const [refreshing, setRefreshing] = useState(false);

  const { loading, data, error, reload } = useFetch('/reportes', filtros);

  const onRefresh = async () => {
    setRefreshing(true);
    await reload(true);
    setRefreshing(false);
  };

  const aplicar = () => setFiltros({ desde, hasta });

  return (
    <ScrollView
      contentContainerStyle={styles.content}
      refreshControl={<RefreshControl refreshing={refreshing} onRefresh={onRefresh} tintColor={colors.primary} />}
    >
      <Card>
        <View style={styles.filters}>
          <View style={{ flex: 1 }}>
            <Input label="Desde" value={desde} onChangeText={setDesde} placeholder="AAAA-MM-DD" />
          </View>
          <View style={{ flex: 1 }}>
            <Input label="Hasta" value={hasta} onChangeText={setHasta} placeholder="AAAA-MM-DD" />
          </View>
        </View>
        <Button title="Aplicar filtro" variant="soft" onPress={aplicar} />
      </Card>

      {loading ? <Loader text="Calculando reportes..." /> : null}

      {error ? (
        <Card style={{ marginTop: 12 }}>
          <Text style={styles.error}>{error}</Text>
          <Button title="Reintentar" small variant="soft" onPress={() => reload()} />
        </Card>
      ) : null}

      {data ? (
        <>
          <View style={styles.stats}>
            <StatCard label="Ingresos" value={data.summary.ingresos} format="money" />
            <StatCard label="Ventas" value={data.summary.ventas} />
            <StatCard label="Ticket promedio" value={data.summary.ticket_promedio} format="money" />
            <StatCard label="IVA recaudado" value={data.summary.iva} format="money" tone="violet" />
            <StatCard label="Por cobrar" value={data.summary.por_cobrar} format="money" tone="amber" />
            <StatCard label="Órdenes abiertas" value={data.summary.ordenes_abiertas} tone="sky" />
            <StatCard label="Órdenes entregadas" value={data.summary.ordenes_entregadas} tone="emerald" />
            <StatCard label="Ventas anuladas" value={data.summary.anuladas} tone="rose" />
          </View>

          <Section title={data.chart.title}>
            <Card>
              <BarChart labels={data.chart.labels} values={data.chart.values} />
            </Card>
          </Section>

          <Section title="Top productos">
            <Card>
              {data.top_productos.length === 0 ? (
                <Empty icon="📦" title="Sin ventas en el periodo" />
              ) : (
                data.top_productos.map((producto, index) => (
                  <View key={`${producto.nombre}-${index}`} style={styles.line}>
                    <View style={styles.rank}>
                      <Text style={styles.rankText}>{index + 1}</Text>
                    </View>
                    <View style={{ flex: 1 }}>
                      <Text style={styles.lineTitle}>{producto.nombre}</Text>
                      <Muted>{producto.cantidad} unidad(es)</Muted>
                    </View>
                    <Text style={styles.lineValue}>{money(producto.ingresos)}</Text>
                  </View>
                ))
              )}
            </Card>
          </Section>

          <Section title="Ventas por vendedor">
            <Card>
              {data.vendedores.length === 0 ? (
                <Empty icon="👤" title="Sin datos" />
              ) : (
                data.vendedores.map((vendedor, index) => (
                  <View key={`${vendedor.nombre}-${index}`} style={styles.line}>
                    <View style={{ flex: 1 }}>
                      <Text style={styles.lineTitle}>{vendedor.nombre}</Text>
                      <Muted>{vendedor.ventas} venta(s)</Muted>
                    </View>
                    <Text style={styles.lineValue}>{money(vendedor.ingresos)}</Text>
                  </View>
                ))
              )}
            </Card>
          </Section>

          <Section title="Órdenes por estado">
            <Card>
              {data.ordenes_por_estado.map((item) => (
                <View key={item.estado} style={styles.line}>
                  <View style={[styles.dot, { backgroundColor: colors.primary }]} />
                  <Text style={[styles.lineTitle, { flex: 1 }]}>{item.label}</Text>
                  <Text style={styles.lineValue}>{item.total}</Text>
                </View>
              ))}
            </Card>
          </Section>

          {data.low_stock.length > 0 ? (
            <Section title="Stock bajo">
              <Card>
                {data.low_stock.map((producto) => (
                  <View key={producto.id} style={styles.line}>
                    <View style={{ flex: 1 }}>
                      <Text style={styles.lineTitle}>{producto.nombre}</Text>
                      <Muted>{producto.codigo}</Muted>
                    </View>
                    <Text style={[styles.lineValue, { color: colors.danger }]}>
                      {producto.stock} / {producto.stock_minimo}
                    </Text>
                  </View>
                ))}
              </Card>
            </Section>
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
  filters: {
    flexDirection: 'row',
    gap: 10,
  },
  stats: {
    flexDirection: 'row',
    flexWrap: 'wrap',
    gap: 10,
    marginTop: 14,
  },
  line: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 10,
    paddingVertical: 9,
    borderBottomWidth: 1,
    borderBottomColor: '#f8fafc',
  },
  lineTitle: {
    fontSize: 13,
    fontWeight: '600',
    color: colors.text,
  },
  lineValue: {
    fontSize: 13,
    fontWeight: '800',
    color: colors.text,
  },
  rank: {
    width: 24,
    height: 24,
    borderRadius: 12,
    backgroundColor: colors.primarySoft,
    alignItems: 'center',
    justifyContent: 'center',
  },
  rankText: {
    fontSize: 11,
    fontWeight: '800',
    color: colors.primaryDark,
  },
  dot: {
    width: 8,
    height: 8,
    borderRadius: 4,
  },
  error: {
    color: colors.danger,
    fontSize: 13,
    marginBottom: 10,
  },
});
