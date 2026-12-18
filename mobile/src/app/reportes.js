import { Page } from '../navigation';
import ReportesScreen from '../screens/ReportesScreen';

export default function ReportesRoute() {
  return (
    <Page title="Reportes" back>
      <ReportesScreen />
    </Page>
  );
}
