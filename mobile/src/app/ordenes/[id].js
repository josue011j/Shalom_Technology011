import { useLocalSearchParams } from 'expo-router';
import { Page } from '../../navigation';
import OrdenDetalleScreen from '../../screens/OrdenDetalleScreen';

export default function OrdenDetalleRoute() {
  const { id } = useLocalSearchParams();

  return (
    <Page title="Orden de servicio" back>
      <OrdenDetalleScreen params={{ id }} />
    </Page>
  );
}
