import { useState } from 'react';
import { Alert, ScrollView, StyleSheet, View } from 'react-native';
import { api } from '../api';
import { useNav } from '../navigation';
import { Button, Card, Chips, Input, Muted, Section } from '../ui';

const TIPOS_DOCUMENTO = [
  { value: 'CI', label: 'CI' },
  { value: 'NIT', label: 'NIT' },
  { value: 'Pasaporte', label: 'Pasaporte' },
];

export default function ClienteCrearScreen() {
  const { replace } = useNav();
  const [nombres, setNombres] = useState('');
  const [apellidos, setApellidos] = useState('');
  const [tipoDocumento, setTipoDocumento] = useState('CI');
  const [numeroDocumento, setNumeroDocumento] = useState('');
  const [telefono, setTelefono] = useState('');
  const [email, setEmail] = useState('');
  const [direccion, setDireccion] = useState('');
  const [saving, setSaving] = useState(false);

  const submit = async () => {
    if (!nombres.trim() || !apellidos.trim() || !numeroDocumento.trim()) {
      Alert.alert('Datos incompletos', 'Ingresa nombres, apellidos y número de documento.');
      return;
    }

    setSaving(true);

    try {
      const response = await api('/clientes', {
        method: 'POST',
        body: {
          nombres: nombres.trim(),
          apellidos: apellidos.trim(),
          tipo_documento: tipoDocumento,
          numero_documento: numeroDocumento.trim(),
          telefono: telefono.trim() || null,
          email: email.trim() || null,
          direccion: direccion.trim() || null,
          activo: true,
        },
      });

      const nuevoId = response.data.id;

      replace('cliente', { id: nuevoId });
    } catch (exception) {
      Alert.alert('No se pudo registrar', exception.message);
    } finally {
      setSaving(false);
    }
  };

  return (
    <ScrollView contentContainerStyle={styles.content} keyboardShouldPersistTaps="handled">
      <Section title="Datos del cliente">
        <Card>
          <Input label="Nombres" value={nombres} onChangeText={setNombres} placeholder="Juan Carlos" />
          <Input label="Apellidos" value={apellidos} onChangeText={setApellidos} placeholder="Pérez Rojas" />

          <Muted style={{ marginBottom: 6 }}>Tipo de documento</Muted>
          <View style={{ marginBottom: 14 }}>
            <Chips options={TIPOS_DOCUMENTO} value={tipoDocumento} onChange={setTipoDocumento} />
          </View>

          <Input
            label="Número de documento"
            value={numeroDocumento}
            onChangeText={setNumeroDocumento}
            placeholder="12345678"
            keyboardType="default"
          />

          <Input
            label="Teléfono"
            value={telefono}
            onChangeText={setTelefono}
            placeholder="70000000"
            keyboardType="phone-pad"
          />

          <Input
            label="Correo (opcional)"
            value={email}
            onChangeText={setEmail}
            placeholder="cliente@correo.com"
            autoCapitalize="none"
            keyboardType="email-address"
          />

          <Input
            label="Dirección (opcional)"
            value={direccion}
            onChangeText={setDireccion}
            placeholder="Av. Alemana #123"
          />

          <Button title="Guardar cliente" onPress={submit} loading={saving} />
        </Card>
      </Section>
    </ScrollView>
  );
}

const styles = StyleSheet.create({
  content: {
    padding: 16,
    paddingBottom: 40,
  },
});
