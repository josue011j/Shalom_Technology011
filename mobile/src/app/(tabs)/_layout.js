import { Tabs } from 'expo-router';
import { Text } from 'react-native';
import { useAuth } from '../../auth';
import { colors } from '../../theme';

function icon(glyph) {
  return ({ color }) => <Text style={{ fontSize: 17, color }}>{glyph}</Text>;
}

export default function TabsLayout() {
  const { can } = useAuth();

  return (
    <Tabs
      screenOptions={{
        headerShown: false,
        tabBarActiveTintColor: colors.primary,
        tabBarInactiveTintColor: colors.muted,
        tabBarLabelStyle: { fontSize: 10, fontWeight: '600' },
        tabBarStyle: {
          backgroundColor: colors.white,
          borderTopColor: colors.border,
          paddingTop: 6,
        },
      }}
    >
      <Tabs.Screen name="inicio" options={{ title: 'Inicio', tabBarIcon: icon('🏠') }} />
      <Tabs.Screen
        name="ordenes"
        options={{
          title: 'Órdenes',
          tabBarIcon: icon('🛠️'),
          href: can('viewOrders') ? undefined : null,
        }}
      />
      <Tabs.Screen
        name="ventas"
        options={{
          title: 'Ventas',
          tabBarIcon: icon('🧾'),
          href: can('viewSales') ? undefined : null,
        }}
      />
      <Tabs.Screen
        name="clientes"
        options={{
          title: 'Clientes',
          tabBarIcon: icon('👥'),
          href: can('viewClients') ? undefined : null,
        }}
      />
      <Tabs.Screen
        name="catalogo"
        options={{
          title: 'Catálogo',
          tabBarIcon: icon('📦'),
          href: can('viewCatalog') ? undefined : null,
        }}
      />
    </Tabs>
  );
}
