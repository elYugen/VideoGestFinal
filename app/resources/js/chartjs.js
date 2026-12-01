/** Chart.js réduit aux éléments utilisés (courbes), chargé à la demande. */
import { CategoryScale, Chart, Filler, Legend, LinearScale, LineController, LineElement, PointElement, Tooltip } from 'chart.js';

Chart.register(LineController, LineElement, PointElement, LinearScale, CategoryScale, Filler, Tooltip, Legend);

Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;

export { Chart };
