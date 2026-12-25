(() => {
  const view = document.querySelector('[data-scpc-view]');
  if (!view) return;

  const config = window.scpcEventView;
  if (!config) return;

  const typeLabels = { competition: 'مسابقة', workshop: 'ورشة' };
  const statusLabels = { ongoing: 'جارية', upcoming: 'قادمة', past: 'سابقة' };
  const formatter = new Intl.DateTimeFormat('ar-SY', {
    dateStyle: 'medium',
    timeZone: 'UTC',
  });

  function element(tag, text, className) {
    const item = document.createElement(tag);
    if (text) item.textContent = text;
    if (className) item.className = className;
    return item;
  }

  function plainText(html) {
    const template = element('template');
    template.innerHTML = html || '';
    return template.content.textContent.trim();
  }

  function link(text, href, className) {
    const item = element('a', text, className);
    item.href = href;
    return item;
  }

  function requestUrl(path, params = {}) {
    const url = new URL(config.restBase, window.location.href);
    if (url.searchParams.has('rest_route')) {
      url.searchParams.set('rest_route', url.searchParams.get('rest_route') + path);
    } else {
      url.pathname += path;
    }

    Object.entries(params).forEach(([key, value]) => url.searchParams.set(key, value));
    return url;
  }

  async function request(path, params) {
    const response = await fetch(requestUrl(path, params));
    if (!response.ok) throw new Error('WordPress could not load event data.');
    return { data: await response.json(), headers: response.headers };
  }

  async function fetchEvents() {
    const params = {
      per_page: 100,
      _embed: 'wp:featuredmedia,wp:term',
      _fields: 'title,excerpt,link,meta,scpc_status,_links,_embedded',
    };
    const first = await request('scpc-events', params);
    const pages = Number(first.headers.get('X-WP-TotalPages')) || 1;
    const remaining = Array.from({ length: pages - 1 }, (_, index) =>
      request('scpc-events', { ...params, page: index + 2 }),
    );
    const results = await Promise.all(remaining);
    return first.data.concat(...results.map(({ data }) => data));
  }

  function eventInfo(post) {
    const meta = post.meta;
    const type = post._embedded?.['wp:term']?.flat().find((term) => term.taxonomy === 'scpc_event_type');
    const start = meta._scpc_start_date;
    const end = meta._scpc_end_date || start;

    return {
      title: plainText(post.title.rendered),
      summary: plainText(post.excerpt?.rendered),
      href: post.link,
      image: post._embedded?.['wp:featuredmedia']?.[0],
      type: type?.slug,
      start,
      end,
      status: post.scpc_status,
      location: meta._scpc_location,
      registration: meta._scpc_registration_url,
      results: meta._scpc_results_url,
      recapId: meta._scpc_recap_post_id,
    };
  }

  function dateRange(event) {
    const wrapper = element('span', '', 'scpc-dates');
    const time = (day) => {
      const item = element('time', formatter.format(new Date(day + 'T00:00:00Z')));
      item.dateTime = day;
      return item;
    };

    wrapper.append(time(event.start));
    if (event.end !== event.start) wrapper.append(' إلى ', time(event.end));
    return wrapper;
  }

  function eventMeta(event) {
    const meta = element('div', '', 'scpc-event-meta');
    if (typeLabels[event.type]) meta.append(element('span', typeLabels[event.type], 'scpc-event-type'));
    meta.append(element('span', statusLabels[event.status]), dateRange(event));
    return meta;
  }

  function eventCard(event) {
    const card = element('article', '', 'scpc-event-card');
    const title = element('h3');
    title.append(link(event.title, event.href));
    card.append(title, eventMeta(event));
    if (event.image?.source_url) {
      const image = element('img');
      image.src = event.image.media_details?.sizes?.medium_large?.source_url || event.image.source_url;
      image.alt = event.image.alt_text || '';
      image.loading = 'lazy';
      card.prepend(image);
    }
    if (event.summary) card.append(element('p', event.summary));
    return card;
  }

  function eventSection(title, events, empty) {
    const section = element('section', '', 'scpc-section');
    section.append(element('h2', title));
    if (!events.length) {
      section.append(element('p', empty));
      return section;
    }
    const grid = element('div', '', 'scpc-event-grid');
    grid.append(...events.map(eventCard));
    section.append(grid);
    return section;
  }

  function renderList(events, isHome, selectedType) {
    const filtered = events.filter((event) => selectedType === 'all' || event.type === selectedType);
    const current = filtered
      .filter((event) => event.status !== 'past')
      .sort((left, right) => Number(left.status !== 'ongoing') - Number(right.status !== 'ongoing') ||
        left.start.localeCompare(right.start));
    if (isHome) {
      const cards = element('div', '', 'scpc-event-grid');
      cards.append(...current.slice(0, 3).map(eventCard));
      if (current.length) {
        view.replaceChildren(cards);
      } else {
        const message = element('p', 'ما في فعاليات قادمة حاليا. ');
        message.append(link('تصفح الفعاليات السابقة', config.archive));
        view.replaceChildren(message);
      }
      return;
    }

    const past = filtered.filter((event) => event.status === 'past')
      .sort((left, right) => right.start.localeCompare(left.start));

    view.replaceChildren(
      eventSection('الفعاليات الجارية والقادمة', current, 'ما في فعاليات جارية أو قادمة بهذا التصنيف.'),
      eventSection('الفعاليات السابقة', past, 'ما في فعاليات سابقة بهذا التصنيف.'),
    );
  }

  async function renderDetail() {
    const { data } = await request('scpc-events/' + config.eventId, { _embed: 'wp:term' });
    const event = eventInfo(data);
    const actions = element('div', '', 'scpc-event-actions');
    if (event.registration && event.status !== 'past') {
      actions.append(link('التسجيل', event.registration, 'scpc-action'));
    }
    if (event.results) {
      actions.append(link('النتائج', event.results, 'scpc-action scpc-action-outline'));
    }

    view.replaceChildren(eventMeta(event));
    if (event.location) view.append(element('p', event.location, 'scpc-event-location'));
    view.append(actions);

    if (event.recapId) {
      const recap = await request('posts/' + event.recapId, { _fields: 'link' }).catch(() => null);
      if (recap?.data.link) {
        actions.append(link('اقرأ التغطية', recap.data.link, 'scpc-action scpc-action-outline'));
      }
    }

    if (!actions.childElementCount) actions.remove();
  }

  async function initialize() {
    document.querySelectorAll('[data-scpc-archive-link]').forEach((item) => {
      item.href = config.archive;
    });

    if (view.dataset.scpcView === 'detail') {
      await renderDetail();
      return;
    }

    const requestedType = new URLSearchParams(window.location.search).get('type');
    const selectedType = Object.hasOwn(typeLabels, requestedType) ? requestedType : 'all';
    document.querySelectorAll('[data-scpc-filter]').forEach((item) => {
      if (item.dataset.scpcFilter === selectedType) item.setAttribute('aria-current', 'page');
    });
    const events = (await fetchEvents()).map(eventInfo).filter((event) => event.start);
    renderList(events, view.dataset.scpcView === 'home', selectedType);
  }

  initialize().catch(() => {
    view.replaceChildren(element('p', 'تعذّر تحميل الفعاليات. جرّب تحديث الصفحة.'));
  });
})();
