import { Page } from '../../navigation';
import VentaCrearScreen from '../../screens/VentaCrearScreen';

export default function VentaCrearRoute() {
  return (
    <Page title="Nueva venta" subtitle="Comprobante y cobro" back>
      <VentaCrearScreen />
    </Page>
  );
}
