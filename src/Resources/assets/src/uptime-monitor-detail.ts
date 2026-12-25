import { Chart } from 'chart.js/auto';
import { axisColors, readChartPalette, type ChartPalette } from './chart-theme';
import { renderHistoryBar } from './history-bar';
import { initMonitorFormModal } from './monitor-form-modal';
import { renderPushCharts } from './push-health';
import { createBundleLogger } from './uptime-logger';

declare const __UPTIME_ASSETS_BUILD_TIME__: string;

createBundleLogger('uptime/monitor-detail', {
  buildTime: typeof __UPTIME_ASSETS_BUILD_TIME__ !== 'undefined' ? __UPTIME_ASSETS_BUILD_TIME__ : undefined,
}).scriptLoaded();

type SeriesData = {
  labels: string[];
  uptime_percent: number[];
  latency_avg_ms: number[];
};

type LatencySeries = {
  labels: string[];
  latency_ms: number[];
};

export type HistoryPayload = {
  last_status: string | null;
  last_checked_at: string | null;
  /** Since 1.47: ATOM time of the last status change (null while unknown); absent from older servers. */
  status_since?: string | null;
  uptime_24h: number | null;
  uptime_30d: number | null;
  history: { status: string; checked_at: string }[];
  latency_series: LatencySeries;
};

/** JSON of a data attribute, null when missing or invalid. Exported for tests. */
export function parseJson<T>(raw: string | undefined): T | null {
  if (raw === undefined || raw === '') {
    return null;
  }
  try {
    return JSON.parse(raw) as T;
  } catch {
    return null;
  }
}

function renderResponseChart(series: LatencySeries, palette: ChartPalette): void {
  const canvas = document.getElementById('uptime-chart-response');
  if (!(canvas instanceof HTMLCanvasElement) || series.labels.length === 0) {
    return;
  }

  new Chart(canvas, {
    type: 'line',
    data: {
      labels: series.labels,
      datasets: [{
        label: 'Response ms',
        data: series.latency_ms,
        borderColor: palette.latency,
        backgroundColor: palette.latencyFill,
        fill: true,
        tension: 0.2,
        pointRadius: 2,
      }],
    },
    options: {
      plugins: { legend: { display: false } },
      scales: {
        x: { ...axisColors(palette), ticks: { maxTicksLimit: 12, color: palette.text } },
        y: { ...axisColors(palette), beginAtZero: true },
      },
    },
  });
}

function renderAggregateCharts(series: SeriesData, palette: ChartPalette): void {
  const uptimeCanvas = document.getElementById('uptime-chart-uptime');
  if (uptimeCanvas instanceof HTMLCanvasElement && series.labels.length > 0) {
    new Chart(uptimeCanvas, {
      type: 'line',
      data: {
        labels: series.labels,
        datasets: [{
          label: 'Uptime %',
          data: series.uptime_percent,
          borderColor: palette.uptime,
          backgroundColor: palette.uptimeFill,
          fill: true,
          tension: 0.2,
        }],
      },
      options: {
        scales: { x: axisColors(palette), y: { ...axisColors(palette), min: 0, max: 100 } },
        plugins: { legend: { display: false } },
      },
    });
  }

  const latencyCanvas = document.getElementById('uptime-chart-latency');
  if (latencyCanvas instanceof HTMLCanvasElement && series.labels.length > 0) {
    new Chart(latencyCanvas, {
      type: 'bar',
      data: {
        labels: series.labels,
        datasets: [{
          label: 'Latency ms',
          data: series.latency_avg_ms,
          backgroundColor: palette.latencyFill,
          borderColor: palette.latency,
          borderWidth: 1,
        }],
      },
      options: {
        scales: { x: axisColors(palette), y: { ...axisColors(palette), beginAtZero: true } },
        plugins: { legend: { display: false } },
      },
    });
  }
}

/**
 * Translated label and classes of each status badge (`data-status-badges`, rendered by the Twig template); since 1.30
 * the header badge (`web_ui.monitor_show.header.status`, UiKit page_status) also carries its tone.
 */
type StatusBadges = Record<string, { label: string; class: string; tone?: string }>;

/**
 * Updates the status badge: the translated label and classes the template rendered for the status (since 1.17 the badge
 * sits in the details card header, outside the root); without `data-status-badges` (a host template of 1.16) the
 * 1.x classes and the status name.
 */
function applyStatus(root: HTMLElement, status: string, since: string | null | undefined): void {
  const statusEl =
    root.querySelector<HTMLElement>('[data-detail-status]') ??
    root.ownerDocument.querySelector<HTMLElement>('[data-detail-status]');
  if (statusEl === null) {
    return;
  }
  const badges = parseJson<StatusBadges>(statusEl.dataset.statusBadges);
  const badge = badges?.[status] ?? badges?.unknown;
  statusEl.className = badge?.class ?? `uptime-detail-status uptime-status-${status}`;
  const label = badge === undefined ? status : badge.label;
  const sinceText = statusSinceText(statusEl, since);
  statusEl.textContent = sinceText === null ? label : `${label} ${sinceText}`;
  if (badge?.tone !== undefined && statusEl.dataset.nowoUiPageStatus !== undefined) {
    statusEl.dataset.nowoUiPageStatus = badge.tone;
  }
}

/**
 * Since 1.47 (`web_ui.monitor_show.header.status_since`): the "since" text of the badge. The server-rendered text is
 * kept while the change time is the rendered instant. A new change time is written in the page's zone
 * (`data-status-since-zone`, the Twig date time zone; the stored zone of the ATOM value when the browser cannot use
 * it): `data-status-since-template` with `HH:mm` on the page's render date (`data-status-since-today`),
 * `data-status-since-date-template` with `YYYY-MM-DD HH:mm` on another day, and the title `YYYY-MM-DD HH:mm:ss` (as
 * the server's). A null change time clears the text, the title and the kept values. None without a template (the
 * option off, a host template of 1.46). Exported for tests.
 */
export function statusSinceText(statusEl: HTMLElement, since: string | null | undefined): string | null {
  const data = statusEl.dataset;
  const template = data.statusSinceTemplate;
  if (template === undefined) {
    return null;
  }
  const instant = since === undefined || since === null ? Number.NaN : Date.parse(since);
  if (since === undefined || since === null || since.length < 19 || Number.isNaN(instant)) {
    if (data.statusSince !== undefined || data.statusSinceText !== undefined) {
      delete data.statusSince;
      delete data.statusSinceText;
      statusEl.removeAttribute('title');
    }

    return null;
  }
  if (data.statusSinceText !== undefined && data.statusSince !== undefined && Date.parse(data.statusSince) === instant) {
    return data.statusSinceText;
  }
  const clock = wallClock(since, data.statusSinceZone);
  const dateTemplate = data.statusSinceDateTemplate;
  const otherDay = data.statusSinceToday !== undefined && dateTemplate !== undefined && clock.date !== data.statusSinceToday;
  const text = otherDay ? dateTemplate.replace('%date%', `${clock.date} ${clock.time}`) : template.replace('%time%', clock.time);
  data.statusSince = since;
  data.statusSinceText = text;
  statusEl.title = `${clock.date} ${clock.seconds}`;

  return text;
}

/**
 * The wall clock of an ATOM time in `zone` (an IANA name or an offset); the ATOM value's own fields when the zone is
 * missing or unknown to the browser.
 */
function wallClock(since: string, zone: string | undefined): { date: string; time: string; seconds: string } {
  if (zone !== undefined && zone !== '') {
    try {
      const parts: Record<string, string> = {};
      const format = new Intl.DateTimeFormat('en-CA', {
        timeZone: zone,
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
        hourCycle: 'h23',
      });
      for (const part of format.formatToParts(new Date(since))) {
        parts[part.type] = part.value;
      }

      return {
        date: `${parts.year}-${parts.month}-${parts.day}`,
        time: `${parts.hour}:${parts.minute}`,
        seconds: `${parts.hour}:${parts.minute}:${parts.second}`,
      };
    } catch {
      // An unknown zone: the stored zone of the value below.
    }
  }

  return { date: since.slice(0, 10), time: since.slice(11, 16), seconds: since.slice(11, 19) };
}

/** Applies the history API payload to the detail page. Exported for tests. */
export function applyHistoryPayload(root: HTMLElement, payload: HistoryPayload): void {
  applyStatus(root, payload.last_status ?? 'unknown', payload.status_since);

  const checkedEl = root.querySelector<HTMLElement>('[data-detail-checked]');
  if (checkedEl !== null && payload.last_checked_at !== null) {
    checkedEl.textContent = payload.last_checked_at.replace('T', ' ').slice(0, 19);
  }

  // The first check of a new monitor: the history, figures, charts and log replace the "not checked yet" notice.
  if (payload.last_checked_at !== null) {
    root.querySelector('[data-detail-unchecked]')?.remove();
    root.querySelectorAll<HTMLElement>('[data-detail-pending]').forEach((pending) => {
      pending.hidden = false;
    });
  }

  const uptime24 = root.querySelector<HTMLElement>('[data-uptime-24h]');
  if (uptime24 !== null) {
    uptime24.textContent =
      payload.uptime_24h !== null ? `${payload.uptime_24h.toFixed(1)}%` : '—';
  }

  const uptime30 = root.querySelector<HTMLElement>('[data-uptime-30d]');
  if (uptime30 !== null) {
    uptime30.textContent =
      payload.uptime_30d !== null ? `${payload.uptime_30d.toFixed(1)}%` : '—';
  }

  const historyBar = root.querySelector<HTMLElement>('[data-history-bar]');
  if (historyBar !== null) {
    renderHistoryBar(historyBar, payload.history, { animateLast: true });
  }
}

/** One history API poll; keeps the server-rendered state on errors. Exported for tests. */
export async function pollHistory(root: HTMLElement, apiUrl: string): Promise<void> {
  try {
    const response = await fetch(apiUrl, { headers: { Accept: 'application/json' } });
    if (!response.ok) {
      return;
    }
    const payload = (await response.json()) as HistoryPayload;
    applyHistoryPayload(root, payload);
  } catch {
    // Keep server-rendered state on API errors.
  }
}

/** Charts, history polling and the monitor dialog of the detail page. Exported for tests. */
export function bootstrap(): void {
  const root = document.getElementById('uptime-monitor-detail-root');
  if (root === null) {
    return;
  }

  const palette = readChartPalette(root);
  const series = parseJson<SeriesData>(root.dataset.series);
  if (series !== null) {
    renderAggregateCharts(series, palette);
  }

  const latencySeries = parseJson<LatencySeries>(root.dataset.latencySeries);
  if (latencySeries !== null) {
    renderResponseChart(latencySeries, palette);
  }

  renderPushCharts(root, palette);

  const apiUrl = root.dataset.apiHistory ?? '';
  if (apiUrl !== '') {
    const tick = (): void => {
      void pollHistory(root, apiUrl);
    };
    void tick();
    window.setInterval(tick, 15000);
  }

  initMonitorFormModal(document);
}

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', bootstrap);
} else {
  bootstrap();
}
