import { Page } from '../../navigation';
import OrdenCrearScreen from '../../screens/OrdenCrearScreen';

export default function OrdenCrearRoute() {
  return (
    <Page title="Nueva orden" subtitle="Registro de ingreso al taller" back>
      <OrdenCrearScreen />
    </Page>
  );
}
