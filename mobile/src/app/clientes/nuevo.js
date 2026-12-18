import { Page } from '../../navigation';
import ClienteCrearScreen from '../../screens/ClienteCrearScreen';

export default function ClienteCrearRoute() {
  return (
    <Page title="Nuevo cliente" back>
      <ClienteCrearScreen />
    </Page>
  );
}
