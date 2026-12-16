<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Video Clip Search — ChapterQueue</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://vjs.zencdn.net/8.10.0/video-js.css" />
</head>
<body class="bg-slate-950 text-slate-100 min-h-screen">
  <style>
    body { font-family: ui-sans-serif, system-ui, sans-serif; }
    .playlist-container::-webkit-scrollbar { width: 6px; }
    .playlist-container::-webkit-scrollbar-track { background: transparent; }
    .playlist-container::-webkit-scrollbar-thumb {
      background-color: rgba(156, 163, 175, 0.4);
      border-radius: 9999px;
    }
    .playlist-container::-webkit-scrollbar-thumb:hover { background-color: rgba(156, 163, 175, 0.6); }
    #video-wrapper .video-js,
    #video-wrapper .vjs-tech { width: 100% !important; height: 100% !important; }
    #video-wrapper .vjs-tech { object-fit: contain; }
    #video-wrapper .video-js {
      background-color: #0f172a;
      font-family: ui-sans-serif, system-ui, sans-serif;
      --vjs-theme-rose: #e11d48;
    }
    #video-wrapper .video-js .vjs-big-play-button {
      background-color: rgba(225, 29, 72, 0.9);
      border-color: #e11d48;
    }
    #video-wrapper .video-js .vjs-big-play-button:hover,
    #video-wrapper .video-js .vjs-big-play-button:focus {
      background-color: #e11d48;
      border-color: #fb7185;
    }
    #video-wrapper .video-js .vjs-control-bar { background-color: rgba(15, 23, 42, 0.92); }
    #video-wrapper:hover .video-js .vjs-control-bar,
    #video-wrapper:focus-within .video-js .vjs-control-bar,
    #video-wrapper .video-js.vjs-user-active .vjs-control-bar {
      display: flex !important;
      opacity: 1 !important;
      visibility: visible !important;
    }
    #video-wrapper .video-js .vjs-play-progress,
    #video-wrapper .video-js .vjs-volume-level { background-color: #e11d48; }
    #video-wrapper .video-js .vjs-play-progress::before { color: #e11d48; }
    #video-wrapper .video-js .vjs-slider { background-color: rgba(148, 163, 184, 0.3); }
    #video-wrapper .video-js .vjs-menu-button-popup .vjs-menu .vjs-menu-content {
      background-color: rgba(15, 23, 42, 0.95);
    }
  </style>

  @php
    $hasKeyword = $keyword !== '';
    $hasResults = count($params) > 0;
    $hasSelectedCollections = $selectedCollectionIds !== [];
    $collectionPlayerUrlTemplate = route('video-collection-player', [
      'videoCollection' => '__COLLECTION_ID__',
      'video' => '__VIDEO_ID__',
      'segment' => '__SEGMENT_ID__',
    ]);
    $isPlaylistMode = isset($playlist) && $playlist !== null;
    $canSaveActiveSegment = ! $isPlaylistMode && $saveSegmentRoute !== null;
    $iconButtonClass = 'inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border transition-all active:scale-95 disabled:opacity-40 disabled:pointer-events-none';
  @endphp

  <header class="sticky top-0 z-10 border-b border-slate-800/80 bg-slate-900/60 backdrop-blur-md">
    <div class="mx-auto flex h-16 max-w-7xl items-center justify-start px-4 sm:px-6 lg:px-8">
      @if($isPlaylistMode)
        <div class="min-w-0">
          <h1 class="truncate text-base font-semibold text-white">{{ $playlist->title }}</h1>
          @if($playlist->notes)
            <p class="truncate text-xs text-slate-400">{{ $playlist->notes }}</p>
          @endif
        </div>
      @else
      <form method="GET" action="{{ route('video-player') }}" class="relative w-full max-w-2xl">
        <label for="keyword-search" class="sr-only">Search transcripts by keyword</label>
        <div class="relative">
          <svg class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
            <circle cx="11" cy="11" r="8"/><path stroke-linecap="round" d="M21 21l-4.3-4.3"/>
          </svg>
          <input id="keyword-search" type="search" name="keyword" value="{{ $keyword }}"
            placeholder="Search transcripts by keyword..."
            class="w-full rounded-xl border border-slate-700 bg-slate-800/80 py-2 pl-11 pr-32 text-sm text-white placeholder-slate-500 focus:border-rose-500/60 focus:outline-none focus:ring-2 focus:ring-rose-500/60" />
          <details class="absolute right-2 top-1/2 -translate-y-1/2" @if($hasSelectedCollections) open @endif>
            <summary class="cursor-pointer list-none rounded-lg border border-slate-700 bg-slate-800/80 px-3 py-1.5 text-xs font-medium text-slate-300 hover:border-rose-500/50 hover:text-white [&::-webkit-details-marker]:hidden">Advanced</summary>
            <div class="absolute right-0 top-full z-30 mt-2 w-[min(34rem,calc(100vw-2rem))] rounded-2xl border border-slate-700 bg-slate-900 p-4 shadow-2xl shadow-black/60">
              <fieldset>
                <legend class="mb-2 flex w-full items-center justify-between gap-3 text-xs font-semibold uppercase tracking-wider text-slate-400">
                  <span>Collections</span>
                  @if($collections->isNotEmpty())
                    <span class="flex items-center gap-1 normal-case tracking-normal">
                      <button type="button" onclick="setAllCollectionFilters(true)" aria-label="Select all collections" class="rounded-md px-2 py-1 text-[11px] font-medium text-slate-400 hover:bg-slate-800 hover:text-white">Select all</button>
                      <button type="button" onclick="setAllCollectionFilters(false)" aria-label="Clear selected collections" class="rounded-md px-2 py-1 text-[11px] font-medium text-slate-400 hover:bg-slate-800 hover:text-white">Clear</button>
                    </span>
                  @endif
                </legend>
                <div class="grid max-h-80 grid-cols-1 gap-2 overflow-y-auto pr-1 sm:grid-cols-2">
                  @forelse ($collections as $collection)
                    <label class="flex cursor-pointer items-center gap-2 rounded-lg px-2 py-1.5 text-sm text-slate-200 hover:bg-slate-800">
                      <input type="checkbox" name="collections[]" value="{{ $collection->id }}" @checked(in_array($collection->id, $selectedCollectionIds, true)) class="h-4 w-4 shrink-0 rounded border-slate-600 bg-slate-800 text-rose-500 focus:ring-rose-500" />
                      <span class="truncate">{{ $collection->title }}</span>
                    </label>
                  @empty
                    <p class="text-xs text-slate-500">No collections available.</p>
                  @endforelse
                </div>
              </fieldset>
              <p class="mt-3 text-xs text-slate-500">No selection searches all collections.</p>
              <div class="mt-4 flex items-center justify-end gap-2 border-t border-slate-800 pt-3">
                <a href="{{ route('video-player', ['keyword' => $keyword]) }}" class="rounded-lg px-3 py-1.5 text-xs text-slate-400 hover:text-white">Reset</a>
                <button type="submit" class="rounded-lg bg-rose-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-rose-500">Apply</button>
              </div>
            </div>
          </details>
        </div>
      </form>
      @endif
    </div>
  </header>

  <main class="mx-auto w-full max-w-7xl flex-1 px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
    <div id="status-banner" class="mb-4 hidden items-center justify-between rounded-xl border border-amber-500/30 bg-amber-500/10 px-4 py-3 text-sm text-amber-300">
      <span id="status-message"></span>
      <button onclick="hideStatusBanner()" class="ml-4 font-medium text-amber-300 hover:text-white" type="button">Dismiss</button>
    </div>

    @unless($hasResults)
      <div class="mb-6 rounded-2xl border border-slate-800 bg-slate-900/90 px-6 py-12 text-center shadow-lg">
        <div class="mx-auto mb-4 flex h-12 w-12 items-center justify-center rounded-xl bg-rose-500/15 text-rose-400">
          <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
            <circle cx="11" cy="11" r="7"/><path stroke-linecap="round" d="M20 20l-3.5-3.5"/>
          </svg>
        </div>
        <h2 class="text-lg font-semibold text-white">{{ $hasKeyword ? 'No matching clips' : 'Search clips to begin' }}</h2>
        <p class="mt-1 text-sm text-slate-400">
          {{ $hasKeyword ? 'Try a different keyword or check the spelling.' : 'Enter a keyword above to start searching.' }}
        </p>
      </div>
    @endunless

    <div class="{{ $hasResults ? '' : 'hidden' }} grid grid-cols-1 items-start gap-6 lg:grid-cols-12 lg:gap-8">
      <div class="flex flex-col gap-5 lg:sticky lg:top-20 lg:col-span-7 xl:col-span-8">
        <div id="video-wrapper" class="relative aspect-video w-full overflow-hidden rounded-2xl border border-slate-800 bg-slate-900 shadow-2xl shadow-black/60">
          <div id="player-placeholder" class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center gap-3 text-slate-400">
            <svg class="h-10 w-10 animate-spin text-rose-500" fill="none" viewBox="0 0 24 24" aria-hidden="true">
              <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
              <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
            <span class="text-sm font-medium">Loading video player...</span>
          </div>
          <video id="video-player" class="video-js vjs-big-play-centered" controls playsinline crossorigin></video>
          <div id="seek-overlay" class="pointer-events-none absolute inset-0 z-20 flex items-center justify-center opacity-0 transition-opacity duration-150" aria-hidden="true">
            <span id="seek-overlay-label" class="rounded-xl border border-slate-700/70 bg-slate-950/85 px-4 py-2 font-mono text-2xl font-semibold text-white shadow-lg"></span>
          </div>
        </div>

        <div class="rounded-2xl border border-slate-800 bg-slate-900/90 p-4 shadow-lg sm:p-5">
          <div class="flex flex-wrap items-center justify-center gap-3 sm:justify-between">
            <div class="flex flex-wrap items-center justify-center gap-2 sm:gap-2.5">
              <button id="btn-prev" type="button" title="Previous clip (P)" aria-label="Previous clip"
                class="{{ $iconButtonClass }} border-slate-700/70 bg-slate-800 text-slate-200 hover:bg-slate-700">
                <svg class="h-5 w-5 fill-current" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6h2v12H6zm3.5 6l8.5 6V6z"/></svg>
              </button>
              <button id="btn-play-pause" type="button" title="Play (Space)" aria-label="Play"
                class="{{ $iconButtonClass }} min-w-12 bg-rose-600 text-white shadow-lg shadow-rose-600/25 hover:bg-rose-500">
                <svg id="icon-play" class="h-5 w-5 fill-current" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg>
                <svg id="icon-pause" class="hidden h-5 w-5 fill-current" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 19h4V5H6v14zm8-14v14h4V5h-4z"/></svg>
              </button>
              <button id="btn-replay-start" type="button" title="Replay from start (R)" aria-label="Replay from start"
                class="{{ $iconButtonClass }} border-rose-500/30 bg-slate-800 text-rose-300 hover:bg-slate-700 hover:text-rose-200">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                </svg>
              </button>
              <button id="btn-back-5" type="button" title="Back 5 seconds (B)" aria-label="Back 5 seconds"
                class="{{ $iconButtonClass }} border-slate-700/70 bg-slate-800 text-slate-200 hover:bg-slate-700">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M4 12a8 8 0 108-8 8 8 0 00-5.7 2.4M4 4v5h5"/>
                  <text x="12" y="16" text-anchor="middle" font-size="8" fill="currentColor" stroke="none">5</text>
                </svg>
              </button>
              <button id="btn-next" type="button" title="Next clip (N)" aria-label="Next clip"
                class="{{ $iconButtonClass }} border-slate-700/70 bg-slate-800 text-slate-200 hover:bg-slate-700">
                <svg class="h-5 w-5 fill-current" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 18l8.5-6L6 6v12zM16 6v12h2V6h-2z"/></svg>
              </button>

              <span class="mx-1 hidden h-7 w-px bg-slate-700/70 sm:block" aria-hidden="true"></span>

              <button id="auto-advance-toggle" type="button" aria-label="Auto-Next" aria-pressed="true" title="Auto-Next: On"
                class="{{ $iconButtonClass }} relative border-rose-500/50 bg-rose-600/20 text-rose-300">
                <svg class="h-5 w-5 fill-current" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 18l8.5-6L6 6v12zM16 6v12h2V6h-2z"/></svg>
                <span id="auto-advance-indicator" class="absolute right-1.5 top-1.5 h-1.5 w-1.5 rounded-full bg-rose-400"></span>
              </button>
            </div>

            <div class="flex items-center gap-2 rounded-xl border border-slate-800 bg-slate-950/70 px-3 py-2 font-mono text-xs text-slate-400">
              <span id="live-dot" class="h-2 w-2 animate-pulse rounded-full bg-rose-500"></span>
              <span id="current-time-display" class="font-semibold text-slate-200">00:00</span>
              <span class="text-slate-600">/</span>
              <span id="range-display">00:00 - 00:00</span>
            </div>

            @if($canSaveActiveSegment)
              <div class="relative">
                <button id="btn-add-to-playlist" type="button" aria-haspopup="true" aria-expanded="false" aria-controls="add-to-playlist-menu"
                  title="Add active segment to a video segment playlist"
                  class="inline-flex h-10 items-center gap-2 rounded-xl border border-rose-500/40 bg-rose-600/15 px-3 text-xs font-semibold text-rose-200 transition-colors hover:bg-rose-600/25">
                  <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M5 12h14"/>
                  </svg>
                  Add to...
                  <svg class="h-3 w-3 opacity-70" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6"/>
                  </svg>
                </button>

                <div id="add-to-playlist-menu" class="absolute right-0 top-full z-40 mt-2 hidden w-[min(20rem,calc(100vw-2rem))] rounded-2xl border border-slate-700 bg-slate-900 p-2 shadow-2xl shadow-black/70">
                  <p class="px-2 pb-1 pt-1 text-[11px] font-semibold uppercase tracking-wider text-slate-500">Add to playlist</p>
                  <div class="max-h-56 overflow-y-auto">
                    @forelse($playlistsForSave as $playlistOption)
                      <button type="button" data-playlist-id="{{ $playlistOption->id }}"
                        class="add-to-existing-playlist flex w-full items-center gap-2 rounded-lg px-2 py-2 text-left text-sm text-slate-200 transition-colors hover:bg-slate-800">
                        <svg class="h-4 w-4 shrink-0 text-slate-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                          <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h10"/>
                        </svg>
                        <span class="truncate">{{ $playlistOption->title }}</span>
                      </button>
                    @empty
                      <p class="px-2 py-2 text-xs text-slate-500">No playlists yet.</p>
                    @endforelse
                  </div>

                  <div class="mt-2 border-t border-slate-800 px-2 pb-1 pt-3">
                    <label for="new-playlist-name" class="mb-1.5 block text-[11px] font-semibold uppercase tracking-wider text-slate-500">New playlist name</label>
                    <div class="flex gap-2">
                      <input id="new-playlist-name" type="text" maxlength="255" placeholder="Create a new playlist"
                        class="min-w-0 flex-1 rounded-lg border border-slate-700 bg-slate-800 px-2.5 py-2 text-sm text-white placeholder-slate-500 focus:border-rose-500 focus:outline-none" />
                      <button id="btn-add-to-new-playlist" type="button" class="rounded-lg bg-rose-600 px-3 text-xs font-semibold text-white hover:bg-rose-500">Add</button>
                    </div>
                  </div>
                </div>
              </div>
            @endif
          </div>

          <div class="mt-4 border-t border-slate-800/80 pt-4">
            <p id="active-video-desc" class="text-base leading-relaxed text-slate-300">Enter a keyword above to find matching transcript segments.</p>
          </div>
        </div>
      </div>

      <aside class="flex flex-col overflow-hidden rounded-2xl border border-slate-800 bg-slate-900/90 shadow-xl lg:sticky lg:top-20 lg:col-span-5 xl:col-span-4">
        <div class="flex items-center justify-between gap-4 border-b border-slate-800 bg-slate-900 px-5 py-4">
          @if($hasKeyword)
            <p class="min-w-0 truncate text-right text-xs text-slate-400">
              @if($hasResults)
                <span class="font-mono">{{ count($params) }}</span> clip(s) for <span class="font-semibold text-rose-400">"{{ $keyword }}"</span>
              @endif
            </p>
          @endif
        </div>
        <div id="playlist-container" class="playlist-container max-h-[min(540px,calc(100vh-13rem))] divide-y divide-slate-800/70 overflow-y-auto"></div>
      </aside>
    </div>
  </main>

  <script src="https://vjs.zencdn.net/8.10.0/video.min.js"></script>
  <script>
    const params = @json($params);
    const keyword = @json($keyword);
    const collectionPlayerUrlTemplate = @json($collectionPlayerUrlTemplate);
    const saveSegmentUrl = @json($saveSegmentRoute ?? null);
    const csrfToken = @json(csrf_token());

    let player = null;
    let isPlayerReady = false;
    let currentIndex = 0;
    let progressTimer = null;
    let hasTriggeredEnd = false;
    let hasExitedClipRange = false;
    let isTransitioning = false;
    let transitionReleaseTimer = null;
    let seekOverlayTimer = null;

    const videoWrapper = document.getElementById("video-wrapper");
    const seekOverlay = document.getElementById("seek-overlay");
    const seekOverlayLabel = document.getElementById("seek-overlay-label");
    const btnPrev = document.getElementById("btn-prev");
    const btnPlayPause = document.getElementById("btn-play-pause");
    const btnReplayStart = document.getElementById("btn-replay-start");
    const btnBackFive = document.getElementById("btn-back-5");
    const btnNext = document.getElementById("btn-next");
    const iconPlay = document.getElementById("icon-play");
    const iconPause = document.getElementById("icon-pause");
    const autoAdvanceToggle = document.getElementById("auto-advance-toggle");
    const autoAdvanceIndicator = document.getElementById("auto-advance-indicator");
    const currentTimeDisplay = document.getElementById("current-time-display");
    const rangeDisplay = document.getElementById("range-display");
    const liveDot = document.getElementById("live-dot");
    const activeVideoDesc = document.getElementById("active-video-desc");
    const playlistContainer = document.getElementById("playlist-container");
    const playerPlaceholder = document.getElementById("player-placeholder");
    const statusBanner = document.getElementById("status-banner");
    const statusMessage = document.getElementById("status-message");
    const addToButton = document.getElementById("btn-add-to-playlist");
    const addToMenu = document.getElementById("add-to-playlist-menu");
    const newPlaylistNameInput = document.getElementById("new-playlist-name");

    function getClipRange(item) {
      if (!item) return { startSec: 0, endSec: null, hasValidEnd: false };
      const parsedStart = Number(item.start ?? 0);
      const startSec = Number.isFinite(parsedStart) && parsedStart >= 0 ? parsedStart : 0;
      const parsedEnd = item.end === undefined || item.end === null || item.end === "" ? NaN : Number(item.end);
      const hasValidEnd = Number.isFinite(parsedEnd) && parsedEnd > startSec;
      return { startSec, endSec: hasValidEnd ? parsedEnd : null, hasValidEnd };
    }

    function formatSeconds(sec) {
      if (typeof sec !== "number" || !Number.isFinite(sec) || sec < 0) return "00:00";
      const totalSeconds = Math.floor(sec);
      const hours = Math.floor(totalSeconds / 3600);
      const minutes = Math.floor((totalSeconds % 3600) / 60);
      const seconds = totalSeconds % 60;
      const pad = (num) => String(num).padStart(2, "0");
      return hours > 0 ? `${hours}:${pad(minutes)}:${pad(seconds)}` : `${pad(minutes)}:${pad(seconds)}`;
    }

    function escapeHtml(value) {
      return String(value ?? "").replace(/[&<>"']/g, (char) => ({
        "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;",
      })[char]);
    }

    function setAllCollectionFilters(checked) {
      document.querySelectorAll('input[name="collections[]"]').forEach((checkbox) => {
        checkbox.checked = checked;
      });
    }

    function highlightKeyword(text) {
      const value = String(text ?? "");
      const query = keyword.trim();
      if (query === "") return escapeHtml(value);

      const lowerValue = value.toLowerCase();
      const lowerQuery = query.toLowerCase();
      let html = "";
      let cursor = 0;
      let matchIndex = lowerValue.indexOf(lowerQuery);

      while (matchIndex !== -1) {
        html += escapeHtml(value.slice(cursor, matchIndex));
        html += `<mark class="rounded bg-rose-500/30 px-0.5 text-rose-200">${escapeHtml(value.slice(matchIndex, matchIndex + query.length))}</mark>`;
        cursor = matchIndex + query.length;
        matchIndex = lowerValue.indexOf(lowerQuery, cursor);
      }

      return html + escapeHtml(value.slice(cursor));
    }

    function getMimeType(item) {
      if (item.type) return item.type;
      const clean = String(item.url || "").split("?")[0].split("#")[0].toLowerCase();
      if (clean.endsWith(".webm")) return "video/webm";
      if (clean.endsWith(".ogv") || clean.endsWith(".ogg")) return "video/ogg";
      if (clean.endsWith(".mov")) return "video/quicktime";
      return "video/mp4";
    }

    function showStatusBanner(message) {
      statusMessage.textContent = message;
      statusBanner.classList.remove("hidden");
      statusBanner.classList.add("flex");
    }

    function hideStatusBanner() {
      statusBanner.classList.add("hidden");
      statusBanner.classList.remove("flex");
    }

    function showAddToMenu() {
      if (!addToMenu || !addToButton) return;
      addToMenu.classList.remove("hidden");
      addToButton.setAttribute("aria-expanded", "true");
      newPlaylistNameInput?.focus();
    }

    function hideAddToMenu() {
      if (!addToMenu || !addToButton) return;
      addToMenu.classList.add("hidden");
      addToButton.setAttribute("aria-expanded", "false");
    }

    function toggleAddToMenu() {
      if (!addToMenu) return;
      if (addToMenu.classList.contains("hidden")) showAddToMenu();
      else hideAddToMenu();
    }

    async function saveSegmentToPlaylist(playlistId = null, newPlaylistTitle = "") {
      const item = params[currentIndex];
      if (!item) {
        showStatusBanner("No active segment is selected.");
        return;
      }

      const hasPlaylist = playlistId !== null && Number.isFinite(playlistId);
      const hasNewPlaylistName = newPlaylistTitle.trim() !== "";
      if (!hasPlaylist && !hasNewPlaylistName) {
        showStatusBanner("Choose a playlist or enter a new playlist name.");
        return;
      }

      const { startSec, endSec, hasValidEnd } = getClipRange(item);
      const payload = {
        playlist_id: hasPlaylist ? playlistId : null,
        new_playlist_title: hasNewPlaylistName ? newPlaylistTitle.trim() : null,
        url: item.url,
        video_id: item.videoId,
        segment_id: item.segmentId ?? null,
        video_collection_id: item.collectionId ?? null,
        start: startSec,
        end: hasValidEnd ? endSec : null,
        title: item.title ?? null,
        description: item.description ?? null,
      };

      try {
        hideStatusBanner();
        const response = await fetch(saveSegmentUrl, {
          method: "POST",
          headers: {
            "Content-Type": "application/json",
            "Accept": "application/json",
            "X-CSRF-TOKEN": csrfToken,
          },
          body: JSON.stringify(payload),
        });

        const data = await response.json().catch(() => ({}));
        if (!response.ok) {
          const errors = data.errors ? Object.values(data.errors).flat() : [];
          showStatusBanner(errors[0] ?? data.message ?? "Unable to save this segment.");
          return;
        }

        hideAddToMenu();
        if (newPlaylistNameInput) newPlaylistNameInput.value = "";
        showStatusBanner(`${data.message} Open playlist: ${data.playlist_url}`);
      } catch (error) {
        console.error("Unable to save active segment", error);
        showStatusBanner("Unable to save this segment. Please try again.");
      }
    }

    function showSeekOverlay(seconds) {
      seekOverlayLabel.textContent = `${seconds > 0 ? "+" : ""}${seconds}s`;
      seekOverlay.classList.remove("opacity-0");
      seekOverlay.classList.add("opacity-100");
      if (seekOverlayTimer) clearTimeout(seekOverlayTimer);
      seekOverlayTimer = setTimeout(() => {
        seekOverlay.classList.remove("opacity-100");
        seekOverlay.classList.add("opacity-0");
      }, 600);
    }

    function updatePlayPauseButton(isPlaying) {
      iconPlay.classList.toggle("hidden", isPlaying);
      iconPause.classList.toggle("hidden", !isPlaying);
      btnPlayPause.title = `${isPlaying ? "Pause" : "Play"} (Space)`;
      btnPlayPause.setAttribute("aria-label", isPlaying ? "Pause" : "Play");
    }

    function resetMetadataUI() {
      btnReplayStart.title = "Replay from start (R)";
      activeVideoDesc.textContent = "Enter a keyword above to find matching transcript segments.";
      currentTimeDisplay.textContent = "00:00";
      rangeDisplay.textContent = "00:00 - 00:00";
      btnPrev.disabled = true;
      btnNext.disabled = true;
    }

    function updateActiveMetadataUI() {
      const item = params[currentIndex];
      if (!item) {
        resetMetadataUI();
        return;
      }

      const { startSec, endSec } = getClipRange(item);
      btnReplayStart.title = `Replay from ${formatSeconds(startSec)} (R)`;
      activeVideoDesc.innerHTML = highlightKeyword(item.description || "No description provided.");
      currentTimeDisplay.textContent = formatSeconds(startSec);
      rangeDisplay.textContent = endSec !== null
        ? `${formatSeconds(startSec)} - ${formatSeconds(endSec)}`
        : `${formatSeconds(startSec)} - Full`;
      btnPrev.disabled = currentIndex === 0;
      btnNext.disabled = currentIndex === params.length - 1;
    }

    function scrollActiveClipIntoView(row) {
      if (!row) return;
      const containerRect = playlistContainer.getBoundingClientRect();
      const rowRect = row.getBoundingClientRect();
      if (rowRect.top < containerRect.top) {
        playlistContainer.scrollBy({ top: rowRect.top - containerRect.top, behavior: "smooth" });
      } else if (rowRect.bottom > containerRect.bottom) {
        playlistContainer.scrollBy({ top: rowRect.bottom - containerRect.bottom, behavior: "smooth" });
      }
    }

    function buildCollectionPlayerUrl(item) {
      if (!item || !item.collectionId || !item.videoId) return null;

      return collectionPlayerUrlTemplate
        .replace("__COLLECTION_ID__", encodeURIComponent(item.collectionId))
        .replace("__VIDEO_ID__", encodeURIComponent(item.videoId))
        .replace("__SEGMENT_ID__", encodeURIComponent(item.segmentId ?? ""));
    }

    function renderPlaylist() {
      playlistContainer.innerHTML = "";

      if (params.length === 0) {
        playlistContainer.innerHTML = '<div class="px-4 py-10 text-center text-sm text-slate-500">No clips found. Search by keyword above.</div>';
        return;
      }

      let activeRow = null;

      params.forEach((item, index) => {
        const isActive = index === currentIndex;
        const { startSec, endSec, hasValidEnd } = getClipRange(item);
        const durationSec = hasValidEnd ? endSec - startSec : null;
        const timeRangeLabel = hasValidEnd
          ? `${formatSeconds(startSec)} – ${formatSeconds(endSec)} (${Math.round(durationSec)}s)`
          : startSec > 0 ? `Start ${formatSeconds(startSec)} – Full` : "Full video";
        const transcriptText = item.description || "";

        const row = document.createElement("div");
        row.className = `w-full flex items-stretch border-l-4 transition-colors ${
          isActive ? "bg-rose-500/10 border-rose-500" : "hover:bg-slate-800/60 border-transparent"
        }`;

        const selectButton = document.createElement("button");
        selectButton.type = "button";
        selectButton.className = "flex min-w-0 flex-1 items-start gap-3.5 px-4 py-3.5 text-left focus:outline-none";
        selectButton.innerHTML = `
          <div class="relative flex w-24 flex-shrink-0 items-center justify-center overflow-hidden rounded-lg border border-slate-700/60 bg-slate-800 aspect-video sm:w-28">
            <svg class="h-6 w-6 fill-current text-slate-500" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg>
            <span class="absolute bottom-1 right-1 rounded bg-black/85 px-1.5 py-0.5 font-mono text-[10px] font-semibold text-white">
              ${formatSeconds(startSec)}${hasValidEnd ? `-${formatSeconds(endSec)}` : ""}
            </span>
          </div>
          <div class="min-w-0 flex-1">
            <div class="mb-0.5 flex items-center gap-2">
              <span class="font-mono text-xs ${isActive ? "font-bold text-rose-400" : "text-slate-500"}">#${index + 1}</span>
              ${isActive ? '<span class="rounded bg-rose-500 px-1.5 py-0.5 text-[10px] font-semibold uppercase tracking-wider text-white">Now Playing</span>' : ""}
            </div>
            <h4 class="line-clamp-2 text-sm font-semibold leading-snug ${isActive ? "text-white" : "text-slate-200"}">${escapeHtml(item.title || `Video ${index + 1}`)}</h4>
            <p class="mt-1 font-mono text-xs text-slate-400">${timeRangeLabel}</p>
            ${transcriptText ? `<p class="mt-1.5 line-clamp-2 text-xs leading-relaxed text-slate-400">${highlightKeyword(transcriptText)}</p>` : ""}
          </div>
        `;

        selectButton.addEventListener("click", () => {
          if (index === currentIndex) replayFromStartTime();
          else loadVideoAtIndex(index, true);
        });
        row.appendChild(selectButton);

        const collectionPlayerUrl = buildCollectionPlayerUrl(item);
        if (collectionPlayerUrl) {
          const collectionLink = document.createElement("a");
          collectionLink.href = collectionPlayerUrl;
          collectionLink.title = "Open this video in its collection player";
          collectionLink.setAttribute("aria-label", "Open this video in its collection player");
          collectionLink.className = "mr-3 mt-4 inline-flex h-8 w-8 shrink-0 items-center justify-center self-start rounded-lg border border-slate-700 bg-slate-800/80 text-slate-400 transition-colors hover:border-rose-500/50 hover:text-rose-300";
          collectionLink.innerHTML = '<svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13 5h6v6m0-6l-8 8M19 14v5H5V5h5"/></svg>';
          row.appendChild(collectionLink);
        }

        playlistContainer.appendChild(row);
        if (isActive) activeRow = row;
      });

      scrollActiveClipIntoView(activeRow);
    }

    function isAutoAdvanceEnabled() {
      return autoAdvanceToggle.getAttribute("aria-pressed") === "true";
    }

    function updateAutoAdvanceButton() {
      const enabled = isAutoAdvanceEnabled();
      autoAdvanceToggle.setAttribute("aria-pressed", String(enabled));
      autoAdvanceToggle.title = `Auto-Next: ${enabled ? "On" : "Off"}`;
      autoAdvanceToggle.classList.toggle("bg-rose-600/20", enabled);
      autoAdvanceToggle.classList.toggle("border-rose-500/50", enabled);
      autoAdvanceToggle.classList.toggle("text-rose-300", enabled);
      autoAdvanceToggle.classList.toggle("bg-slate-800", !enabled);
      autoAdvanceToggle.classList.toggle("border-slate-700/70", !enabled);
      autoAdvanceToggle.classList.toggle("text-slate-400", !enabled);
      autoAdvanceIndicator.classList.toggle("hidden", !enabled);
    }

    function setAutoAdvance(enabled) {
      autoAdvanceToggle.setAttribute("aria-pressed", String(enabled));
      updateAutoAdvanceButton();
    }

    function disableAutoAdvance() {
      if (isAutoAdvanceEnabled()) setAutoAdvance(false);
    }

    function isTimeOutsideClip(time) {
      if (!Number.isFinite(time) || params.length === 0) return false;
      const { startSec, endSec, hasValidEnd } = getClipRange(params[currentIndex]);
      return time < startSec - 0.25 || (hasValidEnd && time > endSec + 0.25);
    }

    function handleRangeBoundaryReached() {
      if (isTransitioning) return;
      if (isAutoAdvanceEnabled() && currentIndex < params.length - 1) {
        loadVideoAtIndex(currentIndex + 1, true);
      } else if (isPlayerReady && player) {
        player.pause();
        updatePlayPauseButton(false);
      }
    }

    function loadVideoAtIndex(index, autoPlay = true) {
      if (index < 0 || index >= params.length) return;
      hideStatusBanner();
      currentIndex = index;
      hasTriggeredEnd = false;
      hasExitedClipRange = false;
      isTransitioning = true;

      if (transitionReleaseTimer) clearTimeout(transitionReleaseTimer);
      transitionReleaseTimer = setTimeout(() => { isTransitioning = false; }, 4000);

      const item = params[currentIndex];
      const { startSec } = getClipRange(item);
      updateActiveMetadataUI();
      renderPlaylist();

      if (!isPlayerReady || !player) {
        isTransitioning = false;
        return;
      }

      const playWhenSeeked = () => {
        isTransitioning = false;
        if (transitionReleaseTimer) clearTimeout(transitionReleaseTimer);
        if (autoPlay) playPlayer();
      };

      const handleLoadedMetadata = () => {
        player.off("loadedmetadata", handleLoadedMetadata);
        let finished = false;
        const onSeeked = () => {
          if (finished) return;
          finished = true;
          player.off("seeked", onSeeked);
          clearTimeout(seekFallback);
          playWhenSeeked();
        };
        const seekFallback = setTimeout(onSeeked, 400);
        player.on("seeked", onSeeked);
        try { player.currentTime(startSec); } catch (error) {}
        if (Math.abs(player.currentTime() - startSec) < 0.1) {
          clearTimeout(seekFallback);
          player.off("seeked", onSeeked);
          finished = true;
          playWhenSeeked();
        }
      };

      player.on("loadedmetadata", handleLoadedMetadata);
      player.src({ src: item.url, type: getMimeType(item) });
    }

    function playPlayer() {
      if (!player) return;
      const promise = player.play();
      if (promise && typeof promise.catch === "function") promise.catch(() => {});
    }

    function replayFromStartTime() {
      if (!isPlayerReady || !player || params.length === 0) return;
      const { startSec } = getClipRange(params[currentIndex]);
      hasTriggeredEnd = false;
      player.currentTime(startSec);
      playPlayer();
    }

    function togglePlayPause() {
      if (!isPlayerReady || !player || params.length === 0) return;
      const { endSec, hasValidEnd } = getClipRange(params[currentIndex]);
      if (!player.paused()) {
        player.pause();
      } else if (isAutoAdvanceEnabled() && hasValidEnd && player.currentTime() >= endSec - 0.15) {
        replayFromStartTime();
      } else {
        playPlayer();
      }
    }

    function seekBySeconds(delta) {
      if (!isPlayerReady || !player || params.length === 0) return;
      disableAutoAdvance();
      showSeekOverlay(delta);
      const duration = player.duration();
      const upperBound = Number.isFinite(duration) ? duration : Infinity;
      player.currentTime(Math.min(Math.max(player.currentTime() + delta, 0), upperBound));
    }

    function goToNextClip() {
      if (currentIndex < params.length - 1) loadVideoAtIndex(currentIndex + 1, true);
    }

    function goToPreviousClip() {
      if (currentIndex > 0) loadVideoAtIndex(currentIndex - 1, true);
    }

    function startProgressMonitor() {
      if (progressTimer) clearInterval(progressTimer);
      progressTimer = setInterval(() => {
        if (!isPlayerReady || !player || isTransitioning || params.length === 0) return;
        const activeItem = params[currentIndex];
        if (!activeItem) return;

        const { startSec, endSec: configuredEndSec, hasValidEnd } = getClipRange(activeItem);
        const duration = player.duration();
        const endSec = hasValidEnd ? configuredEndSec : (Number.isFinite(duration) ? duration : 0);
        const rawTime = player.currentTime();
        const displayTime = hasValidEnd && rawTime > endSec ? endSec : rawTime;

        currentTimeDisplay.textContent = formatSeconds(displayTime);
        if (endSec > 0) {
          rangeDisplay.textContent = `${formatSeconds(startSec)} - ${formatSeconds(endSec)}`;
        }
        if (hasValidEnd && !player.paused() && !hasExitedClipRange && rawTime >= endSec - 0.08 && rawTime <= endSec + 0.5 && !hasTriggeredEnd) {
          hasTriggeredEnd = true;
          handleRangeBoundaryReached();
        }
      }, 150);
    }

    function initializePlayer() {
      player = videojs("video-player", {
        controls: true,
        autoplay: false,
        preload: "metadata",
        fluid: false,
        responsive: false,
        controlBar: { pictureInPictureToggle: true, remainingTimeDisplay: true }
      });

      player.on("play", () => {
        updatePlayPauseButton(true);
        liveDot.classList.add("animate-pulse", "bg-rose-500");
        liveDot.classList.remove("bg-slate-500");
      });
      player.on("pause", () => {
        updatePlayPauseButton(false);
        liveDot.classList.remove("animate-pulse", "bg-rose-500");
        liveDot.classList.add("bg-slate-500");
      });
      player.on("seeked", () => {
        if (isTransitioning) return;
        hasExitedClipRange = isTimeOutsideClip(player.currentTime());
        if (hasExitedClipRange) {
          disableAutoAdvance();
        } else {
          hasTriggeredEnd = false;
        }
      });
      player.on("ended", () => {
        updatePlayPauseButton(false);
        if (!isTransitioning && !hasTriggeredEnd) {
          hasTriggeredEnd = true;
          handleRangeBoundaryReached();
        }
      });
      player.on("error", () => {
        isTransitioning = false;
        if (transitionReleaseTimer) clearTimeout(transitionReleaseTimer);
        const item = params[currentIndex];
        const mediaError = player.error();
        const code = mediaError ? mediaError.code : "unknown";
        const message = mediaError ? mediaError.message : "No MediaError details";
        console.error("Video playback failed", { url: item ? item.url : null, code, message, mediaError });
        showStatusBanner(`Unable to play "${item ? item.title : "this video"}" (MediaError ${code}: ${message}). URL: ${item ? item.url : "none"}`);
        updatePlayPauseButton(false);
      });

      player.ready(() => {
        isPlayerReady = true;
        playerPlaceholder.classList.add("hidden");
        startProgressMonitor();
        if (params.length > 0) loadVideoAtIndex(0, false);
        else resetMetadataUI();
      });
    }

    if (saveSegmentUrl) {
      addToButton?.addEventListener("click", toggleAddToMenu);

      document.querySelectorAll("[data-playlist-id]").forEach((button) => {
        button.addEventListener("click", () => {
          saveSegmentToPlaylist(Number(button.dataset.playlistId));
        });
      });

      document.getElementById("btn-add-to-new-playlist")?.addEventListener("click", () => {
        saveSegmentToPlaylist(null, newPlaylistNameInput?.value ?? "");
      });

      newPlaylistNameInput?.addEventListener("keydown", (event) => {
        if (event.key !== "Enter") return;
        event.preventDefault();
        saveSegmentToPlaylist(null, newPlaylistNameInput.value);
      });

      document.addEventListener("click", (event) => {
        if (!addToButton?.contains(event.target) && !addToMenu?.contains(event.target)) {
          hideAddToMenu();
        }
      });

      document.addEventListener("keydown", (event) => {
        if (event.key === "Escape") hideAddToMenu();
      });
    }

    btnPlayPause.addEventListener("click", togglePlayPause);
    btnReplayStart.addEventListener("click", replayFromStartTime);
    btnBackFive.addEventListener("click", () => seekBySeconds(-5));
    btnPrev.addEventListener("click", goToPreviousClip);
    btnNext.addEventListener("click", goToNextClip);
    autoAdvanceToggle.addEventListener("click", () => setAutoAdvance(!isAutoAdvanceEnabled()));

    videoWrapper.addEventListener("mouseenter", () => {
      if (isPlayerReady && player) player.userActive(true);
    });
    videoWrapper.addEventListener("mousemove", () => {
      if (isPlayerReady && player) player.userActive(true);
    });

    document.addEventListener("keydown", (event) => {
      if (event.metaKey || event.ctrlKey || event.altKey) return;

      const target = event.target instanceof Element ? event.target : null;
      if (target?.closest("input, textarea, select, [contenteditable]")) return;

      const key = event.key.toLowerCase();
      if (target?.closest("#video-wrapper") && [" ", "arrowleft", "arrowright"].includes(key)) {
        return;
      }

      const shortcuts = {
        " ": togglePlayPause,
        arrowup: goToPreviousClip,
        arrowdown: goToNextClip,
        n: goToNextClip,
        p: goToPreviousClip,
        r: replayFromStartTime,
        tab: replayFromStartTime,
        b: () => seekBySeconds(-5),
      };
      const action = shortcuts[key];
      if (!action) return;

      event.preventDefault();
      action();
    });

    renderPlaylist();
    updateActiveMetadataUI();
    initializePlayer();
  </script>
</body>
</html>
