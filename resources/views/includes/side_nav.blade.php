@php
  // The menu lives in App\Support\PortalMenu: one entry per area, with its sub-pages shown as tabs.
  $menuUser = auth()->user();
  $menu = \App\Support\PortalMenu::sidebar($menuUser);
  $hub = \App\Support\PortalMenu::activeHub($menuUser);
  $jump = \App\Support\PortalMenu::searchIndex($menuUser);
@endphp
<div class="main-sidebar sidebar-style-2 mb-5" style="padding-bottom: 7rem;">
  <aside id="sidebar-wrapper">
    <div class="sidebar-brand">
      <a href="{{ route('dynamic.dashboard') }}">
        @if(school_settings()?->logo)
        <img alt="{{ school_name() }}" src="{{ school_logo() }}" class="header-logo"
          style="max-height: 50px; object-fit: contain;" />
        @else
        <span class="brand-mono">SM</span><span class="brand-name">{{ school_name() }}</span>
        @endif
      </a>
    </div>

    <div class="sidebar-search">
      <input type="search" id="jump-search" class="form-control form-control-sm" placeholder="Jump to a page..." autocomplete="off">
      <div id="jump-results" class="jump-results" style="display:none"></div>
    </div>

    <ul class="sidebar-menu">
      @foreach($menu as $header => $items)
        @foreach($items as $item)
        <li class="{{ $item['active'] ? 'active' : '' }}">
          <a href="{{ $item['url'] }}" class="nav-link">
            {!! \App\Support\Icons::svg($item['icon']) !!}<span>{{ $item['label'] }}</span>
          </a>
        </li>
        @endforeach
      @endforeach
    </ul>
  </aside>
</div>

@include('includes.confirm_modal')

@if($hub && $hub['show'])
<div id="hub-tabs" class="hub-tabs" style="display:none">
  <div class="hub-tabs-list">
    @foreach($hub['tabs'] as $tab)
      <a href="{{ $tab['url'] }}" class="{{ $tab['active'] ? 'on' : '' }}">{{ $tab['label'] }}</a>
    @endforeach
  </div>
  @if($hub['action'])
    <a href="{{ $hub['action']['url'] }}" class="btn btn-primary btn-sm hub-action" @if($hub['action']['new_tab']) target="_blank" rel="noopener" @endif>{{ $hub['action']['label'] }}</a>
  @endif
</div>
@endif

<script>
  $(function () {
    // Move the tab bar to the top of the page content.
    var bar = document.getElementById('hub-tabs');
    var target = document.querySelector('.main-content section.section') || document.querySelector('.main-content');
    if (bar && target) {
      target.insertBefore(bar, target.firstChild);
      bar.style.display = 'flex';

      // Make the tab bar exactly as wide as the first card on the page, whatever the page's layout.
      var alignBar = function () {
        var card = document.querySelector('.main-content .card');
        if (!card) { return; }
        var s = target.getBoundingClientRect(), c = card.getBoundingClientRect();
        var right = c.right;
        // A page that starts with a row of small cards (a dashboard): span the whole row, not just the first card.
        var row = card.closest('.row');
        if (row) {
          row.querySelectorAll('.card').forEach(function (k) { right = Math.max(right, k.getBoundingClientRect().right); });
        }
        bar.style.setProperty('margin-left', (c.left - s.left) + 'px', 'important');
        bar.style.setProperty('margin-right', (s.right - right) + 'px', 'important');
      };
      alignBar();
      $(window).on('resize load', alignBar);
      setTimeout(alignBar, 400);
    }

    // Safe re-submits: give every form a one-off token (the server ignores a repeat of the same token) and lock
    // the submit buttons after the first click, so a double click or a slow page cannot send an action twice.
    var makeToken = function () {
      if (window.crypto && crypto.randomUUID) { return crypto.randomUUID(); }
      return 'i' + Date.now().toString(36) + Math.random().toString(36).slice(2);
    };
    $('form').each(function () {
      var method = (this.getAttribute('method') || 'get').toLowerCase();
      if (method !== 'post' || this.querySelector('input[name="_idem"]')) { return; }
      var input = document.createElement('input');
      input.type = 'hidden'; input.name = '_idem'; input.value = makeToken();
      this.appendChild(input);
    });
    $(document).on('submit', 'form', function (e) {
      var form = this;
      if (e.isDefaultPrevented()) { return; }                 // validation stopped it: nothing was sent
      if (form.dataset.sending === '1') { e.preventDefault(); return; }
      if ((form.getAttribute('method') || 'get').toLowerCase() !== 'post') { return; }
      form.dataset.sending = '1';
      setTimeout(function () {                                // after the browser has read the form values
        $(form).find('button[type=submit], input[type=submit]').prop('disabled', true).addClass('is-sending');
      }, 0);
      setTimeout(function () {                                // a download or a failed request: allow another go
        form.dataset.sending = '0';
        $(form).find('.is-sending').prop('disabled', false).removeClass('is-sending');
      }, 15000);
    });
    // coming back with the browser's back button must not show locked buttons
    window.addEventListener('pageshow', function (ev) {
      if (ev.persisted) { $('form').each(function () { this.dataset.sending = '0'; $(this).find('.is-sending').prop('disabled', false).removeClass('is-sending'); }); }
    });

    // Menu icons: the template turns <i data-feather> into SVG once its script bundle has loaded. If that bundle
    // is late or fails, retry for a few seconds and, as a last resort, load the icon library on its own.
    function drawIcons() {
      if (!document.querySelector('.main-sidebar i[data-feather]')) { return true; }
      if (window.feather) { window.feather.replace(); return true; }
      return false;
    }
    if (!drawIcons()) {
      var tries = 0;
      var retry = setInterval(function () { if (drawIcons() || ++tries > 24) { clearInterval(retry); } }, 250);
      setTimeout(function () {
        if (!window.feather && !document.getElementById('feather-fallback')) {
          var s = document.createElement('script');
          s.id = 'feather-fallback';
          s.src = 'https://cdn.jsdelivr.net/npm/feather-icons@4.29.0/dist/feather.min.js';
          s.onload = drawIcons;
          document.head.appendChild(s);
        }
      }, 3000);
    }
    $(window).on('load', drawIcons);

    // Bring the active entry into view in a long sidebar.
    var active = document.querySelector('.main-sidebar .sidebar-menu li.active');
    if (active && active.scrollIntoView) {
      setTimeout(function () { active.scrollIntoView({ block: 'center' }); }, 300);
    }

    // "Jump to a page" search over every page this user can open.
    var pages = @json($jump);
    var input = document.getElementById('jump-search');
    var box = document.getElementById('jump-results');
    function render(q) {
      q = q.trim().toLowerCase();
      if (!q) { box.style.display = 'none'; return; }
      var hits = pages.filter(function (p) { return p.label.toLowerCase().indexOf(q) !== -1; }).slice(0, 8);
      box.innerHTML = '';
      if (!hits.length) {
        box.innerHTML = '<span class="none">No matching page</span>';
      }
      hits.forEach(function (p) {
        var a = document.createElement('a');
        a.href = p.url; a.textContent = p.label;
        box.appendChild(a);
      });
      box.style.display = 'block';
    }
    input.addEventListener('input', function () { render(this.value); });
    input.addEventListener('keydown', function (e) {
      if (e.key === 'Enter') { var first = box.querySelector('a'); if (first) { window.location = first.href; } e.preventDefault(); }
      if (e.key === 'Escape') { this.value = ''; box.style.display = 'none'; }
    });
    document.addEventListener('click', function (e) { if (!e.target.closest('.sidebar-search')) { box.style.display = 'none'; } });
  });
</script>
