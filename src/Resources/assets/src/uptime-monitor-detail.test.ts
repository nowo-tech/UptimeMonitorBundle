import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

const chartMock = vi.hoisted(() => vi.fn());
vi.mock('chart.js/auto', () => ({ Chart: chartMock }));

import { applyHistoryPayload, bootstrap, parseJson, pollHistory, statusSinceText, type HistoryPayload } from './uptime-monitor-detail';

const PAYLOAD: HistoryPayload = {
  last_status: 'down',
  last_checked_at: '2026-01-01T10:00:00+00:00',
  uptime_24h: 97.254,
  uptime_30d: 99.1,
  history: [{ status: 'down', checked_at: '2026-01-01T10:00:00+00:00' }],
  latency_series: { labels: [], latency_ms: [] },
};

function mount(attrs: Record<string, string> = {}): HTMLElement {
  document.documentElement.replaceChild(document.createElement('body'), document.body);
  document.body.innerHTML = `
    <div id="uptime-monitor-detail-root">
      <span data-detail-status></span><span data-detail-checked>—</span>
      <span data-uptime-24h></span><span data-uptime-30d></span>
      <div data-history-bar></div>
      <canvas id="uptime-chart-response"></canvas><canvas id="uptime-chart-uptime"></canvas><canvas id="uptime-chart-latency"></canvas>
    </div>`;
  const root = document.getElementById('uptime-monitor-detail-root') as HTMLElement;
  Object.assign(root.dataset, attrs);
  return root;
}

describe('monitor detail', () => {
  beforeEach(() => chartMock.mockClear());

  afterEach(() => {
    vi.useRealTimers();
    vi.unstubAllGlobals();
  });

  it('parses JSON data attributes defensively', () => {
    expect(parseJson<{ a: number }>('{"a":1}')).toEqual({ a: 1 });
    expect(parseJson(undefined)).toBeNull();
    expect(parseJson('')).toBeNull();
    expect(parseJson('{bad')).toBeNull();
  });

  it('applies the history payload', () => {
    const root = mount();
    applyHistoryPayload(root, PAYLOAD);
    expect(root.querySelector('[data-detail-status]')?.className).toBe('uptime-detail-status uptime-status-down');
    expect(root.querySelector('[data-detail-checked]')?.textContent).toBe('2026-01-01 10:00:00');
    expect(root.querySelector('[data-uptime-24h]')?.textContent).toBe('97.3%');
    expect(root.querySelector('[data-uptime-30d]')?.textContent).toBe('99.1%');
    expect(root.querySelectorAll('[data-history-bar] span')).toHaveLength(50);

    applyHistoryPayload(root, { ...PAYLOAD, last_status: null, last_checked_at: null, uptime_24h: null, uptime_30d: null });
    expect(root.querySelector('[data-detail-status]')?.textContent).toBe('unknown');
    expect(root.querySelector('[data-detail-checked]')?.textContent).toBe('2026-01-01 10:00:00');
    expect(root.querySelector('[data-uptime-24h]')?.textContent).toBe('—');

    const bare = document.createElement('div');
    expect(() => applyHistoryPayload(bare, PAYLOAD)).not.toThrow();
  });

  it('updates the translated status badge of the details header, outside the root', () => {
    const root = mount();
    root.querySelector('[data-detail-status]')?.remove();
    const badges = {
      up: { label: 'Activo', class: 'uptime-status-badge uptime-status-badge--up nowo-ui-badge--success' },
      unknown: { label: 'Desconocido', class: 'uptime-status-badge uptime-status-badge--unknown nowo-ui-badge--neutral' },
    };
    const badge = document.createElement('span');
    badge.dataset.detailStatus = '';
    badge.dataset.statusBadges = JSON.stringify(badges);
    document.body.prepend(badge);

    applyHistoryPayload(root, { ...PAYLOAD, last_status: 'up' });
    expect(badge.textContent).toBe('Activo');
    expect(badge.className).toBe(badges.up.class);

    applyHistoryPayload(root, { ...PAYLOAD, last_status: 'paused' });
    expect(badge.textContent).toBe('Desconocido');
    expect(badge.className).toBe(badges.unknown.class);

    badge.remove();
    expect(() => applyHistoryPayload(root, PAYLOAD)).not.toThrow();
  });

  it('updates the tone of the page header badge (1.30 header.status)', () => {
    const root = mount();
    root.querySelector('[data-detail-status]')?.remove();
    const badges = {
      up: { label: 'Up', class: 'nowo-ui-page-status nowo-ui-badge--success uptime-status-badge uptime-status-badge--up', tone: 'success' },
      down: { label: 'Down', class: 'nowo-ui-page-status nowo-ui-badge--danger uptime-status-badge uptime-status-badge--down', tone: 'danger' },
      unknown: { label: 'Unknown', class: 'nowo-ui-page-status nowo-ui-badge--neutral', tone: 'neutral' },
    };
    const badge = document.createElement('span');
    badge.dataset.detailStatus = '';
    badge.dataset.nowoUiPageStatus = 'neutral';
    badge.dataset.statusBadges = JSON.stringify(badges);
    document.body.prepend(badge);

    applyHistoryPayload(root, { ...PAYLOAD, last_status: 'down' });
    expect(badge.textContent).toBe('Down');
    expect(badge.className).toBe(badges.down.class);
    expect(badge.dataset.nowoUiPageStatus).toBe('danger');

    // A badge without the UiKit attribute keeps none.
    delete badge.dataset.nowoUiPageStatus;
    applyHistoryPayload(root, { ...PAYLOAD, last_status: 'up' });
    expect(badge.dataset.nowoUiPageStatus).toBeUndefined();
    badge.remove();
  });

  it('keeps and rebuilds the status since of the badge (1.47 header.status_since)', () => {
    const root = mount();
    const badge = root.querySelector('[data-detail-status]') as HTMLElement;
    badge.dataset.statusBadges = JSON.stringify({ down: { label: 'Caído', class: 'b-down' }, up: { label: 'Activo', class: 'b-up' }, unknown: { label: '?', class: 'b-unknown' } });
    badge.dataset.statusSince = '2026-12-24T10:42:00+00:00';
    badge.dataset.statusSinceText = 'desde el 2026-12-24 10:42';
    badge.dataset.statusSinceTemplate = 'desde %time%';

    applyHistoryPayload(root, { ...PAYLOAD, status_since: '2026-12-24T10:42:00+00:00' });
    expect(badge.textContent).toBe('Caído desde el 2026-12-24 10:42');

    applyHistoryPayload(root, { ...PAYLOAD, last_status: 'up', status_since: '2026-12-25T08:05:09+00:00' });
    expect(badge.textContent).toBe('Activo desde 08:05');
    expect(badge.title).toBe('2026-12-25 08:05:09');
    expect(badge.dataset.statusSince).toBe('2026-12-25T08:05:09+00:00');

    applyHistoryPayload(root, { ...PAYLOAD, last_status: null, status_since: null });
    expect(badge.textContent).toBe('?');
    expect(badge.hasAttribute('title'), 'a null since clears the title').toBe(false);
    expect(badge.dataset.statusSince).toBeUndefined();
    expect(badge.dataset.statusSinceText).toBeUndefined();
    applyHistoryPayload(root, { ...PAYLOAD, last_status: 'up' });
    expect(badge.textContent, 'a server of 1.46 sends no status_since').toBe('Activo');
  });

  it('has no since text without a template or a valid time', () => {
    const badge = document.createElement('span');
    expect(statusSinceText(badge, '2026-12-25T08:05:09+00:00')).toBeNull();
    badge.dataset.statusSinceTemplate = 'since %time%';
    expect(statusSinceText(badge, 'bad')).toBeNull();
    expect(statusSinceText(badge, '2026-12-25T08:05:09+00:00')).toBe('since 08:05');
    delete badge.dataset.statusSinceText;
    expect(statusSinceText(badge, '2026-12-25T08:05:09+00:00')).toBe('since 08:05');
  });

  it('writes a live since in the page zone, the date template on another day (1.47)', () => {
    // The option is on but the page had no stored change: only the templates, the render date and the zone.
    const badge = document.createElement('span');
    badge.dataset.statusSinceTemplate = 'desde %time%';
    badge.dataset.statusSinceDateTemplate = 'desde el %date%';
    badge.dataset.statusSinceToday = '2026-12-25';
    badge.dataset.statusSinceZone = 'Europe/Madrid';

    expect(statusSinceText(badge, '2026-12-24T22:50:00+00:00'), '23:50 on the 24th in Madrid').toBe('desde el 2026-12-24 23:50');
    expect(badge.title).toBe('2026-12-24 23:50:00');
    expect(statusSinceText(badge, '2026-12-24T23:20:00+00:00'), '00:20 on the 25th in Madrid').toBe('desde 00:20');
    expect(badge.title).toBe('2026-12-25 00:20:00');

    // The same instant in another zone keeps the text; an unknown zone falls back to the value's own fields.
    badge.dataset.statusSinceText = 'kept';
    expect(statusSinceText(badge, '2026-12-25T00:20:00+01:00')).toBe('kept');
    badge.dataset.statusSinceZone = 'Nowhere/Unknown';
    expect(statusSinceText(badge, '2026-12-25T08:05:09+00:00')).toBe('desde 08:05');
    expect(statusSinceText(badge, '2026-12-24T08:05:09+00:00')).toBe('desde el 2026-12-24 08:05');
  });

  it('reveals every pending region once the first check arrives (1.30 region order)', () => {
    const root = mount();
    root.insertAdjacentHTML('beforeend', '<p data-detail-unchecked>Not checked yet</p><div data-detail-pending hidden></div><div data-detail-pending hidden></div>');

    applyHistoryPayload(root, PAYLOAD);
    root.querySelectorAll<HTMLElement>('[data-detail-pending]').forEach((pending) => {
      expect(pending.hidden).toBe(false);
    });
  });

  it('does not poll without data-api-history (1.30 live updates off)', async () => {
    vi.useFakeTimers();
    const fetchMock = vi.fn();
    vi.stubGlobal('fetch', fetchMock);
    mount();
    expect(document.getElementById('uptime-monitor-detail-root')?.hasAttribute('data-api-history')).toBe(false);

    bootstrap();
    await vi.advanceTimersByTimeAsync(30000);
    expect(fetchMock).not.toHaveBeenCalled();
  });

  it('reveals the history, figures and log once the first check arrives', () => {
    const root = mount();
    root.insertAdjacentHTML('beforeend', '<p data-detail-unchecked>Not checked yet</p><div data-detail-pending hidden></div>');

    applyHistoryPayload(root, { ...PAYLOAD, last_checked_at: null });
    expect(root.querySelector('[data-detail-unchecked]')).not.toBeNull();
    expect(root.querySelector<HTMLElement>('[data-detail-pending]')?.hidden).toBe(true);

    applyHistoryPayload(root, PAYLOAD);
    expect(root.querySelector('[data-detail-unchecked]')).toBeNull();
    expect(root.querySelector<HTMLElement>('[data-detail-pending]')?.hidden).toBe(false);
  });

  it('polls the history API and keeps the page on errors', async () => {
    const root = mount();
    vi.stubGlobal('fetch', vi.fn()
      .mockResolvedValueOnce(new Response(JSON.stringify(PAYLOAD)))
      .mockResolvedValueOnce(new Response('', { status: 503 }))
      .mockRejectedValueOnce(new Error('offline')));
    await pollHistory(root, '/api/history');
    expect(root.querySelector('[data-detail-status]')?.textContent).toBe('down');
    root.querySelector('[data-detail-status]')!.textContent = 'kept';
    await pollHistory(root, '/api/history');
    await pollHistory(root, '/api/history');
    expect(root.querySelector('[data-detail-status]')?.textContent).toBe('kept');
  });

  it('renders the three charts, polls every 15 s and binds the monitor dialog', async () => {
    vi.useFakeTimers();
    const fetchMock = vi.fn().mockImplementation(async () => new Response(JSON.stringify(PAYLOAD)));
    vi.stubGlobal('fetch', fetchMock);
    mount({
      series: JSON.stringify({ labels: ['d1'], uptime_percent: [100], latency_avg_ms: [5] }),
      latencySeries: JSON.stringify({ labels: ['t1'], latency_ms: [5] }),
      apiHistory: '/api/history',
    });

    bootstrap();
    expect(chartMock).toHaveBeenCalledTimes(3);
    expect(fetchMock).toHaveBeenCalledTimes(1);
    await vi.advanceTimersByTimeAsync(15000);
    expect(fetchMock).toHaveBeenCalledTimes(2);
  });

  it('skips charts without data and does nothing without its root', () => {
    mount({ series: JSON.stringify({ labels: [], uptime_percent: [], latency_avg_ms: [] }), latencySeries: JSON.stringify({ labels: [], latency_ms: [] }) });
    bootstrap();
    expect(chartMock).not.toHaveBeenCalled();

    mount({ series: '{bad' });
    document.querySelectorAll('canvas').forEach((c) => c.remove());
    bootstrap();
    expect(chartMock).not.toHaveBeenCalled();

    document.body.innerHTML = '';
    expect(() => bootstrap()).not.toThrow();
  });
});
