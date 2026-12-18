import { router } from 'expo-router';
import { Pressable, StyleSheet, Text, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { colors, radius } from './theme';
import { Screen } from './ui';

const paths = {
  orden: (params) => `/ordenes/${params.id}`,
  ordenCrear: () => '/ordenes/nueva',
  cliente: (params) => `/clientes/${params.id}`,
  clienteCrear: () => '/clientes/nuevo',
  equipoCrear: (params) => `/equipos/nuevo?clienteId=${params.clienteId}`,
  venta: (params) => `/ventas/${params.id}`,
  ventaCrear: () => '/ventas/nueva',
  reportes: () => '/reportes',
};

const tabPaths = {
  inicio: '/inicio',
  ordenes: '/ordenes',
  ventas: '/ventas',
  clientes: '/clientes',
  catalogo: '/catalogo',
};

export function useNav() {
  return {
    push: (name, params = {}) => router.push(paths[name](params)),
    replace: (name, params = {}) => router.replace(paths[name](params)),
    pop: () => router.back(),
    goTab: (name) => router.navigate(tabPaths[name] || tabPaths.inicio),
  };
}

export function TopBar({ title, subtitle, onBack, right }) {
  return (
    <View style={styles.topBar}>
      {onBack ? (
        <Pressable onPress={onBack} style={styles.backButton} hitSlop={12}>
          <Text style={styles.backText}>‹</Text>
        </Pressable>
      ) : null}
      <View style={{ flex: 1 }}>
        <Text style={styles.topTitle} numberOfLines={1}>
          {title}
        </Text>
        {subtitle ? (
          <Text style={styles.topSubtitle} numberOfLines={1}>
            {subtitle}
          </Text>
        ) : null}
      </View>
      {right}
    </View>
  );
}

export function Page({ title, subtitle, right, back = false, children }) {
  return (
    <Screen>
      <TopBar
        title={title}
        subtitle={subtitle}
        right={right}
        onBack={back ? () => router.back() : undefined}
      />
      {children}
    </Screen>
  );
}

export function TabPage({ children }) {
  return (
    <SafeAreaView style={styles.tabPage} edges={['top']}>
      {children}
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  tabPage: {
    flex: 1,
    backgroundColor: colors.bg,
  },
  topBar: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
    paddingHorizontal: 16,
    paddingVertical: 12,
    backgroundColor: colors.white,
    borderBottomWidth: 1,
    borderBottomColor: colors.border,
  },
  backButton: {
    width: 34,
    height: 34,
    borderRadius: 17,
    alignItems: 'center',
    justifyContent: 'center',
    backgroundColor: colors.bg,
  },
  backText: {
    fontSize: 26,
    lineHeight: 28,
    color: colors.text,
    marginTop: -3,
  },
  topTitle: {
    fontSize: 17,
    fontWeight: '800',
    color: colors.text,
  },
  topSubtitle: {
    fontSize: 12,
    color: colors.muted,
  },
  tabBar: {
    flexDirection: 'row',
    backgroundColor: colors.white,
    borderTopWidth: 1,
    borderTopColor: colors.border,
    paddingVertical: 8,
    paddingHorizontal: 4,
  },
  tabItem: {
    flex: 1,
    alignItems: 'center',
    gap: 2,
    paddingVertical: 4,
    borderRadius: radius.sm,
  },
});
