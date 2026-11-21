import { BarChart } from 'echarts/charts';
import {
    AriaComponent,
    GridComponent,
    LegendComponent,
    TooltipComponent,
} from 'echarts/components';
import { use } from 'echarts/core';
import { SVGRenderer } from 'echarts/renderers';

/*
 * Only the parts of ECharts the charts use, so the rest stays out of the bundle. SVG rather than canvas keeps
 * the marks crisp at any size, and lets the theme colours apply as the tokens change.
 */
use([
    BarChart,
    GridComponent,
    LegendComponent,
    TooltipComponent,
    AriaComponent,
    SVGRenderer,
]);
