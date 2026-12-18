import { useState } from 'react';
import { Alert, ScrollView, StyleSheet, View } from 'react-native';
import { api } from '../api';
import { TIPOS_EQUIPO } from '../constants';
import { useNav } from '../navigation';
import { Button, Card, Chips, Input, Muted, Section } from '../ui';

export default function EquipoCrearScreen({ params }) {
  const { pop } = useNav();
  const [tipo, setTipo] = useState('celular');
  const [marca, setMarca] = useState('');
  const [modelo, setModelo] = useState('');
  const [numeroSerie, setNumeroSerie] = useState('');
  const [color, setColor] = useState('');
  const [accesorios, setAccesorios] = useState('');
  const [observaciones, setObservaciones] = useState('');
  const [saving, setSaving] = useState(false);

  const submit = async () => {
    if (!marca.trim() || !modelo.trim()) {
      Alert.alert('Datos incompletos', 'Ingresa la marca y el modelo del equipo.');
      return;
    }

    setSaving(true);

    try {
      await api('/equipos', {
        method: 'POST',
        body: {
          cliente_id: params.clienteId,
          tipo,
          marca: marca.trim(),
          modelo: modelo.trim(),
          numero_serie: numeroSerie.trim() || null,
          color: color.trim() || null,
          accesorios: accesorios.trim() || null,
          observaciones: observaciones.trim() || null,
          activo: true,
        },
      });

      pop();
    } catch (exception) {
      Alert.alert('No se pudo registrar', exception.message);
    } finally {
      setSaving(false);
    }
  };

  return (
    <ScrollView contentContainerStyle={styles.content} keyboardShouldPersistTaps="handled">
      <Section title="Datos del equipo">
        <Card>
          <Muted style={{ marginBottom: 6 }}>Tipo de equipo</Muted>
          <View style={{ marginBottom: 14 }}>
            <Chips options={TIPOS_EQUIPO} value={tipo} onChange={setTipo} />
          </View>

          <Input label="Marca" value={marca} onChangeText={setMarca} placeholder="Samsung, HP, Lenovo..." />
          <Input label="Modelo" value={modelo} onChangeText={setModelo} placeholder="Galaxy A54, Pavilion 15..." />
          <Input
            label="Número de serie (opcional)"
            value={numeroSerie}
            onChangeText={setNumeroSerie}
            placeholder="SN-00000000"
            autoCapitalize="characters"
          />
          <Input label="Color (opcional)" value={color} onChangeText={setColor} placeholder="Negro" />
          <Input
            label="Accesorios entregados (opcional)"
            value={accesorios}
            onChangeText={setAccesorios}
            placeholder="Cargador, funda, cable USB"
          />
          <Input
            label="Observaciones (opcional)"
            value={observaciones}
            onChangeText={setObservaciones}
            placeholder="Golpes, rayones, humedad..."
            multiline
          />

          <Button title="Guardar equipo" onPress={submit} loading={saving} />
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
