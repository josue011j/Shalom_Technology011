import { useState } from 'react';
import {
  KeyboardAvoidingView,
  Platform,
  Pressable,
  ScrollView,
  StyleSheet,
  Text,
  View,
} from 'react-native';
import { useAuth } from '../auth';
import { colors } from '../theme';
import { Button, Card, Input, Muted } from '../ui';

export default function LoginScreen() {
  const { login, baseUrl } = useAuth();
  const [email, setEmail] = useState('vendedor@shalomtec.com');
  const [password, setPassword] = useState('password');
  const [server, setServer] = useState(baseUrl);
  const [showServer, setShowServer] = useState(false);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState(null);

  const submit = async () => {
    if (!email.trim() || !password) {
      setError('Ingresa tu correo y contraseña.');
      return;
    }

    setLoading(true);
    setError(null);

    try {
      await login(email, password, server);
    } catch (exception) {
      setError(exception.message);
    } finally {
      setLoading(false);
    }
  };

  return (
    <KeyboardAvoidingView
      style={styles.flex}
      behavior={Platform.OS === 'ios' ? 'padding' : undefined}
    >
      <ScrollView contentContainerStyle={styles.content} keyboardShouldPersistTaps="handled">
        <View style={styles.brand}>
          <View style={styles.logo}>
            <Text style={styles.logoText}>ST</Text>
          </View>
          <Text style={styles.brandName}>Shalom Technology</Text>
          <Text style={styles.brandSubtitle}>Taller técnico · Celulares y computadoras</Text>
        </View>

        <Card style={styles.card}>
          <Text style={styles.title}>Iniciar sesión</Text>
          <Muted>Usa la misma cuenta de la web.</Muted>

          <View style={{ height: 16 }} />

          <Input
            label="Correo"
            value={email}
            onChangeText={setEmail}
            autoCapitalize="none"
            keyboardType="email-address"
            placeholder="correo@shalomtec.com"
          />

          <Input
            label="Contraseña"
            value={password}
            onChangeText={setPassword}
            secureTextEntry
            placeholder="••••••••"
          />

          <Pressable onPress={() => setShowServer((value) => !value)}>
            <Text style={styles.serverToggle}>
              {showServer ? 'Ocultar servidor' : 'Configurar servidor'}
            </Text>
          </Pressable>

          {showServer ? (
            <View style={{ marginTop: 12 }}>
              <Input
                label="Dirección del servidor"
                value={server}
                onChangeText={setServer}
                autoCapitalize="none"
                autoCorrect={false}
                placeholder="http://192.168.1.10:8001"
              />
              <Muted>Ejemplo: http://192.168.100.7:8001</Muted>
            </View>
          ) : null}

          {error ? <Text style={styles.error}>{error}</Text> : null}

          <View style={{ height: 8 }} />

          <Button title="Ingresar" onPress={submit} loading={loading} />

          <View style={{ height: 14 }} />

          <Text style={styles.hint}>
            Demo: programador@ / dueno@ / vendedor@ / tecnico@shalomtec.com · contraseña: password
          </Text>
        </Card>

        <Text style={styles.footer}>Shalom Technology · Santa Cruz, Bolivia</Text>
      </ScrollView>
    </KeyboardAvoidingView>
  );
}

const styles = StyleSheet.create({
  flex: {
    flex: 1,
    backgroundColor: colors.primaryDark,
  },
  content: {
    flexGrow: 1,
    justifyContent: 'center',
    padding: 20,
    paddingVertical: 48,
  },
  brand: {
    alignItems: 'center',
    marginBottom: 24,
  },
  logo: {
    width: 74,
    height: 74,
    borderRadius: 22,
    backgroundColor: colors.accent,
    alignItems: 'center',
    justifyContent: 'center',
    marginBottom: 14,
  },
  logoText: {
    fontSize: 28,
    fontWeight: '900',
    color: colors.primaryDark,
  },
  brandName: {
    fontSize: 24,
    fontWeight: '800',
    color: colors.white,
  },
  brandSubtitle: {
    fontSize: 13,
    color: '#99f6e4',
    marginTop: 4,
  },
  card: {
    padding: 20,
  },
  title: {
    fontSize: 20,
    fontWeight: '800',
    color: colors.text,
    marginBottom: 4,
  },
  serverToggle: {
    fontSize: 13,
    fontWeight: '700',
    color: colors.primary,
    marginTop: -4,
  },
  error: {
    marginTop: 12,
    color: colors.danger,
    fontSize: 13,
    fontWeight: '600',
  },
  hint: {
    fontSize: 11,
    color: colors.muted,
    textAlign: 'center',
    lineHeight: 16,
  },
  footer: {
    marginTop: 22,
    textAlign: 'center',
    fontSize: 11,
    color: '#5eead4',
  },
});
