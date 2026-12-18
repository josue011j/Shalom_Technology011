import { useLocalSearchParams } from 'expo-router';
import { Page } from '../../navigation';
import ClienteDetalleScreen from '../../screens/ClienteDetalleScreen';

export default function ClienteDetalleRoute() {
  const { id } = useLocalSearchParams();

  return (
    <Page title="Cliente" back>
      <ClienteDetalleScreen params={{ id }} />
    </Page>
  );
}
