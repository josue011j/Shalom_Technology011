import { useLocalSearchParams } from 'expo-router';
import { Page } from '../../navigation';
import VentaDetalleScreen from '../../screens/VentaDetalleScreen';

export default function VentaDetalleRoute() {
  const { id } = useLocalSearchParams();

  return (
    <Page title="Venta" back>
      <VentaDetalleScreen params={{ id }} />
    </Page>
  );
}
