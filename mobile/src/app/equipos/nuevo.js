import { useLocalSearchParams } from 'expo-router';
import { Page } from '../../navigation';
import EquipoCrearScreen from '../../screens/EquipoCrearScreen';

export default function EquipoCrearRoute() {
  const { clienteId } = useLocalSearchParams();

  return (
    <Page title="Nuevo equipo" back>
      <EquipoCrearScreen params={{ clienteId: Number(clienteId) }} />
    </Page>
  );
}
