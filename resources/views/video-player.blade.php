<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Video Clip Search — ChapterQueue</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://vjs.zencdn.net/8.10.0/video-js.css" />
  <style>
    body { font-family: 'Inter', sans-serif; }
    .playlist-scroll::-webkit-scrollbar { width: 6px; }
    .playlist-scroll::-webkit-scrollbar-track { background: transparent; }
    .playlist-scroll::-webkit-scrollbar-thumb {
      background-color: rgba(156, 163, 175, 0.4);
      border-radius: 9999px;
    }
    .playlist-scroll::-webkit-scrollbar-thumb:hover { background-color: rgba(156, 163, 175, 0.6); }
    #video-wrapper .video-js,
    #video-wrapper .vjs-tech { width: 100% !important; height: 100% !important; }
    #video-wrapper .vjs-tech { object-fit: contain; }
    #video-wrapper .video-js {
      background-color: #0f172a;
      font-family: 'Inter', sans-serif;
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
    #video-wrapper .video-js .vjs-play-progress,
    #video-wrapper .video-js .vjs-volume-level { background-color: #e11d48; }
    #video-wrapper .video-js .vjs-play-progress::before { color: #e11d48; }
    #video-wrapper .video-js .vjs-slider { background-color: rgba(148, 163, 184, 0.3); }
    #video-wrapper .video-js .vjs-menu-button-popup .vjs-menu .vjs-menu-content {
      background-color: rgba(15, 23, 42, 0.95);
    }
  </style>
</head>
<body class="bg-slate-950 text-slate-100 min-h-screen flex flex-col antialiased selection:bg-rose-500 selection:text-white">

  @php
    $hasKeyword = $keyword !== '';
    $hasResults = count($params) > 0;
  @endphp

  <header class="border-b border-slate-800/80 bg-slate-900/60 backdrop-blur-md sticky top-0 z-10">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
      <div class="flex items-center gap-3">
        <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-rose-500 to-red-600 flex items-center justify-center shadow-lg shadow-rose-500/20">
          <svg class="w-5 h-5 text-white fill-current" viewBox="0 0 24 24">
            <path d="M8 5v14l11-7z"/>
          </svg>
        </div>
        <div>
          <h1 class="text-lg font-bold tracking-tight text-white">ChapterQueue</h1>
          <p class="text-xs text-slate-400 hidden sm:block">Timestamped Video Clip Search</p>
        </div>
      </div>

      <form method="GET" action="{{ route('video-player') }}" class="flex items-center gap-2 w-full max-w-md">
        <input type="text" name="keyword" value="{{ $keyword }}"
          placeholder="Search transcripts by keyword..."
          class="flex-1 min-w-0 bg-slate-800/80 border border-slate-700 rounded-xl px-4 py-2 text-sm text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-rose-500/60 focus:border-rose-500/60" />
        <button type="submit"
          class="shrink-0 inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-500 active:scale-95 text-white text-sm font-semibold shadow-lg shadow-rose-600/25 transition-all">
          <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <circle cx="11" cy="11" r="8"/><path stroke-linecap="round" d="M21 21l-4.3-4.3"/>
          </svg>
          <span class="hidden sm:inline">Search</span>
        </button>
      </form>

      <div class="{{ $hasResults ? '' : 'hidden' }}">
        <label class="hidden sm:inline-flex items-center gap-2.5 cursor-pointer select-none bg-slate-800/70 hover:bg-slate-800 px-3.5 py-2 rounded-xl border border-slate-700/60 transition-colors">
          <span class="text-xs sm:text-sm font-medium text-slate-300">Auto-Next</span>
          <div class="relative">
            <input type="checkbox" id="auto-advance-toggle" class="sr-only peer" checked>
            <div class="w-9 h-5 bg-slate-700 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-rose-500"></div>
          </div>
        </label>
      </div>
    </div>
  </header>

  <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6 lg:py-8">

    <div id="status-banner" class="hidden mb-4 px-4 py-3 rounded-xl bg-amber-500/10 border border-amber-500/30 text-amber-300 text-sm flex items-center justify-between">
      <span id="status-message"></span>
      <button onclick="hideStatusBanner()" class="text-amber-300 hover:text-white ml-4 font-medium">Dismiss</button>
    </div>

    @if($hasKeyword)
      <div class="mb-4 text-sm text-slate-400">
        @if($hasResults)
          Results for <span class="text-rose-400 font-semibold">"{{ $keyword }}"</span> —
          <span class="font-mono">{{ count($params) }}</span> clip(s)
        @else
          No clips found for <span class="text-rose-400 font-semibold">"{{ $keyword }}"</span>
        @endif
      </div>
    @endif

    @unless($hasResults)
      <div class="mb-6 rounded-2xl border border-slate-800 bg-slate-900/90 px-6 py-12 text-center shadow-lg">
        <div class="mx-auto mb-4 flex h-12 w-12 items-center justify-center rounded-xl bg-rose-500/15 text-rose-400">
          <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
            <circle cx="11" cy="11" r="7"/><path stroke-linecap="round" d="M20 20l-3.5-3.5"/>
          </svg>
        </div>
        <h2 class="text-lg font-semibold text-white">{{ $hasKeyword ? 'No matching clips' : 'Search clips to begin' }}</h2>
        <p class="mt-1 text-sm text-slate-400">
          {{ $hasKeyword ? 'Try a different keyword or check the spelling.' : 'Enter a keyword above to start searching.' }}
        </p>
      </div>
    @endunless

    <div class="{{ $hasResults ? '' : 'hidden' }} grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-8 items-start">

      <div class="lg:col-span-7 xl:col-span-8 flex flex-col gap-5">

        <div id="video-wrapper" class="relative w-full aspect-video bg-slate-900 rounded-2xl overflow-hidden shadow-2xl shadow-black/60 border border-slate-800">
          <div id="player-placeholder" class="absolute inset-0 flex flex-col items-center justify-center text-slate-400 gap-3 pointer-events-none">
            <svg class="w-10 h-10 animate-spin text-rose-500" fill="none" viewBox="0 0 24 24">
              <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
              <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
            <span class="text-sm font-medium">Loading video player...</span>
          </div>
          <video id="video-player" class="video-js vjs-big-play-centered" controls playsinline crossorigin></video>
        </div>

        <div class="bg-slate-900/90 border border-slate-800 rounded-2xl p-4 sm:p-5 shadow-lg">
          <div class="flex flex-wrap items-center justify-center sm:justify-between gap-3">
            <div class="flex items-center gap-2 sm:gap-3 flex-wrap justify-center">
              <button id="btn-prev" type="button" title="Previous Video"
                class="inline-flex items-center gap-2 px-3.5 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 active:scale-95 text-slate-200 font-medium text-sm transition-all border border-slate-700/70 disabled:opacity-40 disabled:pointer-events-none">
                <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24"><path d="M6 6h2v12H6zm3.5 6l8.5 6V6z"/></svg>
                <span>Prev</span>
              </button>
              <button id="btn-play-pause" type="button" title="Play or Pause"
                class="inline-flex items-center justify-center gap-2 min-w-[120px] px-5 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-500 active:scale-95 text-white font-semibold text-sm shadow-lg shadow-rose-600/25 transition-all">
                <svg id="icon-play" class="w-4 h-4 fill-current" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                <svg id="icon-pause" class="w-4 h-4 fill-current hidden" viewBox="0 0 24 24"><path d="M6 19h4V5H6v14zm8-14v14h4V5h-4z"/></svg>
                <span id="label-play-pause">Play</span>
              </button>
              <button id="btn-replay-start" type="button" title="Replay from configured start timestamp"
                class="inline-flex items-center gap-2 px-3.5 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 active:scale-95 text-rose-300 hover:text-rose-200 font-medium text-sm transition-all border border-rose-500/30">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                </svg>
                <span>Replay from <span id="replay-timestamp-badge" class="font-mono font-semibold">00:00</span></span>
              </button>
              <button id="btn-next" type="button" title="Next Video"
                class="inline-flex items-center gap-2 px-3.5 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 active:scale-95 text-slate-200 font-medium text-sm transition-all border border-slate-700/70 disabled:opacity-40 disabled:pointer-events-none">
                <span>Next</span>
                <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24"><path d="M6 18l8.5-6L6 6v12zM16 6v12h2V6h-2z"/></svg>
              </button>
            </div>

            <div class="flex items-center gap-2 text-xs font-mono text-slate-400 bg-slate-950/70 px-3 py-2 rounded-xl border border-slate-800">
              <span class="w-2 h-2 rounded-full bg-rose-500 animate-pulse" id="live-dot"></span>
              <span id="current-time-display" class="text-slate-200 font-semibold">00:00</span>
              <span class="text-slate-600">/</span>
              <span id="range-display">00:00 - 00:00</span>
            </div>
          </div>

          <div class="mt-4">
            <div class="flex items-center justify-between text-[11px] font-mono text-slate-400 mb-1.5">
              <span id="range-start-label">Start: 00:00</span>
              <span id="range-percent-label">0% of clip</span>
              <span id="range-end-label">End: 00:00</span>
            </div>
            <div class="w-full h-2 bg-slate-950 rounded-full overflow-hidden border border-slate-800">
              <div id="range-progress-bar" class="h-full bg-gradient-to-r from-rose-500 to-red-500 transition-all duration-150 ease-out" style="width: 0%;"></div>
            </div>
          </div>

          <div class="mt-4 pt-4 border-t border-slate-800/80">
            <div class="flex flex-wrap items-center gap-2 mb-1.5">
              <span class="text-xs font-semibold uppercase tracking-wider px-2.5 py-0.5 rounded-md bg-rose-500/15 text-rose-400 border border-rose-500/20" id="active-index-badge">No clips</span>
              <span class="text-xs font-mono px-2.5 py-0.5 rounded-md bg-slate-800 text-slate-300 border border-slate-700/60" id="active-window-badge">Starts at 00:00</span>
            </div>
            <h2 id="active-video-title" class="text-lg sm:text-xl font-bold text-white leading-snug">Search clips to begin</h2>
            <p id="active-video-desc" class="text-sm text-slate-400 mt-1 leading-relaxed">Enter a keyword above to find matching transcript segments.</p>
          </div>
        </div>
      </div>

      <aside class="lg:col-span-5 xl:col-span-4 bg-slate-900/90 border border-slate-800 rounded-2xl overflow-hidden shadow-xl flex flex-col">
        <div class="px-5 py-4 border-b border-slate-800 flex items-center justify-between bg-slate-900">
          <div>
            <h3 class="font-semibold text-white text-base">Playlist Queue</h3>
            <p class="text-xs text-slate-400 mt-0.5">Click any clip to jump to its start point</p>
          </div>
          <span id="playlist-count" class="text-xs font-semibold px-2.5 py-1 rounded-full bg-slate-800 text-slate-300 border border-slate-700">0 videos</span>
        </div>
        <div id="playlist-container" class="divide-y divide-slate-800/70 max-h-[540px] overflow-y-auto playlist-scroll"></div>
      </aside>

    </div>
  </main>

  <script src="https://vjs.zencdn.net/8.10.0/video.min.js"></script>
  <script>
    const params = @json($params);

    let player = null;
    let isPlayerReady = false;
    let currentIndex = 0;
    let progressTimer = null;
    let hasTriggeredEnd = false;
    let isTransitioning = false;
    let transitionReleaseTimer = null;

    const btnPrev = document.getElementById("btn-prev");
    const btnPlayPause = document.getElementById("btn-play-pause");
    const btnReplayStart = document.getElementById("btn-replay-start");
    const btnNext = document.getElementById("btn-next");
    const iconPlay = document.getElementById("icon-play");
    const iconPause = document.getElementById("icon-pause");
    const labelPlayPause = document.getElementById("label-play-pause");
    const replayTimestampBadge = document.getElementById("replay-timestamp-badge");
    const currentTimeDisplay = document.getElementById("current-time-display");
    const rangeDisplay = document.getElementById("range-display");
    const rangeStartLabel = document.getElementById("range-start-label");
    const rangeEndLabel = document.getElementById("range-end-label");
    const rangePercentLabel = document.getElementById("range-percent-label");
    const rangeProgressBar = document.getElementById("range-progress-bar");
    const liveDot = document.getElementById("live-dot");
    const activeIndexBadge = document.getElementById("active-index-badge");
    const activeWindowBadge = document.getElementById("active-window-badge");
    const activeVideoTitle = document.getElementById("active-video-title");
    const activeVideoDesc = document.getElementById("active-video-desc");
    const playlistContainer = document.getElementById("playlist-container");
    const playlistCount = document.getElementById("playlist-count");
    const autoAdvanceToggle = document.getElementById("auto-advance-toggle");
    const playerPlaceholder = document.getElementById("player-placeholder");
    const statusBanner = document.getElementById("status-banner");
    const statusMessage = document.getElementById("status-message");

    function getClipRange(item) {
      if (!item) return { startSec: 0, endSec: null, hasValidEnd: false };
      const parsedStart = item.start !== undefined && item.start !== null && item.start !== "" ? Number(item.start) : 0;
      const startSec = !isNaN(parsedStart) && parsedStart >= 0 ? parsedStart : 0;
      const parsedEnd = item.end !== undefined && item.end !== null && item.end !== "" ? Number(item.end) : NaN;
      const hasValidEnd = !isNaN(parsedEnd) && parsedEnd > startSec;
      return { startSec, endSec: hasValidEnd ? parsedEnd : null, hasValidEnd };
    }

    function formatSeconds(sec) {
      if (typeof sec !== "number" || isNaN(sec) || sec < 0) return "00:00";
      const totalSeconds = Math.floor(sec);
      const hours = Math.floor(totalSeconds / 3600);
      const minutes = Math.floor((totalSeconds % 3600) / 60);
      const seconds = totalSeconds % 60;
      const pad = (num) => String(num).padStart(2, "0");
      if (hours > 0) return `${hours}:${pad(minutes)}:${pad(seconds)}`;
      return `${pad(minutes)}:${pad(seconds)}`;
    }

    function getMimeType(item) {
      if (item.type) return item.type;
      const clean = String(item.url || "").split("?")[0].split("#")[0].toLowerCase();
      if (clean.endsWith(".webm")) return "video/webm";
      if (clean.endsWith(".ogv") || clean.endsWith(".ogg")) return "video/ogg";
      if (clean.endsWith(".mov")) return "video/quicktime";
      return "video/mp4";
    }

    function showStatusBanner(msg) {
      statusMessage.textContent = msg;
      statusBanner.classList.remove("hidden");
      statusBanner.classList.add("flex");
    }

    function hideStatusBanner() {
      statusBanner.classList.add("hidden");
      statusBanner.classList.remove("flex");
    }

    function updatePlayPauseButton(isPlaying) {
      if (isPlaying) {
        iconPlay.classList.add("hidden");
        iconPause.classList.remove("hidden");
        labelPlayPause.textContent = "Pause";
      } else {
        iconPlay.classList.remove("hidden");
        iconPause.classList.add("hidden");
        labelPlayPause.textContent = "Play";
      }
    }

    function resetMetadataUI() {
      activeIndexBadge.textContent = "No clips";
      activeWindowBadge.textContent = "Starts at 00:00";
      replayTimestampBadge.textContent = "00:00";
      activeVideoTitle.textContent = "Search clips to begin";
      activeVideoDesc.textContent = "Enter a keyword above to find matching transcript segments.";
      currentTimeDisplay.textContent = "00:00";
      rangeDisplay.textContent = "00:00 - 00:00";
      rangeStartLabel.textContent = "Start: 00:00";
      rangeEndLabel.textContent = "End: 00:00";
      rangeProgressBar.style.width = "0%";
      rangePercentLabel.textContent = "0% of clip";
      btnPrev.disabled = true;
      btnNext.disabled = true;
    }

    function updateActiveMetadataUI() {
      const item = params[currentIndex];
      if (!item) { resetMetadataUI(); return; }
      const { startSec, endSec } = getClipRange(item);
      activeIndexBadge.textContent = `Track ${currentIndex + 1} of ${params.length}`;
      activeWindowBadge.textContent = endSec !== null
        ? `Range: ${formatSeconds(startSec)} – ${formatSeconds(endSec)}`
        : `Starts at ${formatSeconds(startSec)}`;
      replayTimestampBadge.textContent = formatSeconds(startSec);
      activeVideoTitle.textContent = item.title || `Video ${currentIndex + 1}`;
      activeVideoDesc.textContent = item.description || "No description provided.";
      currentTimeDisplay.textContent = formatSeconds(startSec);
      rangeStartLabel.textContent = `Start: ${formatSeconds(startSec)}`;
      rangeEndLabel.textContent = endSec !== null ? `End: ${formatSeconds(endSec)}` : "End: Full";
      rangeDisplay.textContent = endSec !== null
        ? `${formatSeconds(startSec)} - ${formatSeconds(endSec)}`
        : `${formatSeconds(startSec)} - Full`;
      rangeProgressBar.style.width = "0%";
      rangePercentLabel.textContent = "0% of clip";
      btnPrev.disabled = currentIndex === 0;
      btnNext.disabled = currentIndex === params.length - 1;
    }

    function renderPlaylist() {
      playlistCount.textContent = `${params.length} ${params.length === 1 ? "video" : "videos"}`;
      playlistContainer.innerHTML = "";

      if (params.length === 0) {
        playlistContainer.innerHTML = '<div class="px-4 py-10 text-center text-sm text-slate-500">No clips found. Search by keyword above.</div>';
        return;
      }

      params.forEach((item, index) => {
        const isActive = index === currentIndex;
        const { startSec, endSec, hasValidEnd } = getClipRange(item);
        const durationSec = hasValidEnd ? endSec - startSec : null;
        const timeRangeLabel = hasValidEnd
          ? `${formatSeconds(startSec)} – ${formatSeconds(endSec)} (${Math.round(durationSec)}s)`
          : startSec > 0 ? `Start ${formatSeconds(startSec)} – Full` : "Full video";

        const row = document.createElement("button");
        row.type = "button";
        row.className = `w-full text-left px-4 py-3.5 flex items-start gap-3.5 transition-colors focus:outline-none ${
          isActive ? "bg-rose-500/10 border-l-4 border-rose-500" : "hover:bg-slate-800/60 border-l-4 border-transparent"
        }`;

        row.innerHTML = `
          <div class="relative w-24 sm:w-28 aspect-video rounded-lg overflow-hidden bg-slate-800 flex-shrink-0 border border-slate-700/60 flex items-center justify-center">
            <svg class="w-6 h-6 text-slate-500 fill-current" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
            <span class="absolute bottom-1 right-1 text-[10px] font-mono font-semibold px-1.5 py-0.5 rounded bg-black/85 text-white">
              ${formatSeconds(startSec)}${hasValidEnd ? `-${formatSeconds(endSec)}` : ""}
            </span>
          </div>
          <div class="flex-1 min-w-0">
            <div class="flex items-center gap-2 mb-0.5">
              <span class="text-xs font-mono ${isActive ? "text-rose-400 font-bold" : "text-slate-500"}">#${index + 1}</span>
              ${isActive ? '<span class="text-[10px] font-semibold uppercase tracking-wider px-1.5 py-0.5 rounded bg-rose-500 text-white">Now Playing</span>' : ""}
            </div>
            <h4 class="text-sm font-semibold leading-snug line-clamp-2 ${isActive ? "text-white" : "text-slate-200"}">${item.title || `Video ${index + 1}`}</h4>
            <p class="text-xs text-slate-400 mt-1 font-mono">${timeRangeLabel}</p>
          </div>
        `;

        row.addEventListener("click", () => {
          if (index === currentIndex) replayFromStartTime();
          else loadVideoAtIndex(index, true);
        });

        playlistContainer.appendChild(row);
      });
    }

    function handleRangeBoundaryReached() {
      if (isTransitioning) return;
      if (autoAdvanceToggle.checked && currentIndex < params.length - 1) {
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
      isTransitioning = true;

      if (transitionReleaseTimer) clearTimeout(transitionReleaseTimer);
      transitionReleaseTimer = setTimeout(() => { isTransitioning = false; }, 4000);

      const item = params[currentIndex];
      const { startSec } = getClipRange(item);
      updateActiveMetadataUI();
      renderPlaylist();

      if (!isPlayerReady || !player) { isTransitioning = false; return; }

      const playWhenSeeked = () => {
        isTransitioning = false;
        if (transitionReleaseTimer) clearTimeout(transitionReleaseTimer);
        if (autoPlay) {
          const promise = player.play();
          if (promise && typeof promise.catch === "function") promise.catch(() => {});
        }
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
        try { player.currentTime(startSec); } catch (e) {}
        if (Math.abs(player.currentTime() - startSec) < 0.1) {
          clearTimeout(seekFallback);
          player.off("seeked", onSeeked);
          finished = true;
          playWhenSeeked();
        }
      };

      player.on("loadedmetadata", handleLoadedMetadata);
      console.log("Loading clip", { index, url: item.url, start: startSec, end: getClipRange(item).endSec });
      player.src({ src: item.url, type: getMimeType(item) });
    }

    function replayFromStartTime() {
      if (!isPlayerReady || !player) return;
      const { startSec } = getClipRange(params[currentIndex]);
      hasTriggeredEnd = false;
      player.currentTime(startSec);
      const promise = player.play();
      if (promise && typeof promise.catch === "function") promise.catch(() => {});
    }

    function togglePlayPause() {
      if (!isPlayerReady || !player || params.length === 0) return;
      const { endSec, hasValidEnd } = getClipRange(params[currentIndex]);
      if (!player.paused()) {
        player.pause();
      } else if (hasValidEnd && player.currentTime() >= endSec - 0.15) {
        replayFromStartTime();
      } else {
        const promise = player.play();
        if (promise && typeof promise.catch === "function") promise.catch(() => {});
      }
    }

    function startProgressMonitor() {
      if (progressTimer) clearInterval(progressTimer);
      progressTimer = setInterval(() => {
        if (!isPlayerReady || !player || isTransitioning || params.length === 0) return;
        const activeItem = params[currentIndex];
        if (!activeItem) return;
        const { startSec, endSec: configuredEndSec, hasValidEnd } = getClipRange(activeItem);
        const duration = player.duration();
        const totalDuration = isFinite(duration) ? duration : 0;
        const endSec = hasValidEnd ? configuredEndSec : totalDuration;
        const rawTime = player.currentTime();
        const displayTime = hasValidEnd && rawTime > endSec ? endSec : rawTime;

        currentTimeDisplay.textContent = formatSeconds(displayTime);
        if (endSec > 0) {
          rangeDisplay.textContent = `${formatSeconds(startSec)} - ${formatSeconds(endSec)}`;
          rangeEndLabel.textContent = `End: ${formatSeconds(endSec)}`;
        }
        const span = endSec - startSec;
        if (span > 0) {
          const pct = Math.min(100, Math.max(0, ((displayTime - startSec) / span) * 100));
          rangeProgressBar.style.width = `${pct.toFixed(1)}%`;
          rangePercentLabel.textContent = `${Math.round(pct)}% of clip`;
        }
        if (hasValidEnd && !player.paused() && rawTime >= endSec - 0.08 && !hasTriggeredEnd) {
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

    btnPlayPause.addEventListener("click", togglePlayPause);
    btnReplayStart.addEventListener("click", replayFromStartTime);
    btnPrev.addEventListener("click", () => { if (currentIndex > 0) loadVideoAtIndex(currentIndex - 1, true); });
    btnNext.addEventListener("click", () => { if (currentIndex < params.length - 1) loadVideoAtIndex(currentIndex + 1, true); });

    document.addEventListener("keydown", (e) => {
      const tag = document.activeElement ? document.activeElement.tagName : "";
      if (["INPUT", "TEXTAREA"].includes(tag)) return;
      if (e.code === "Space") {
        e.preventDefault();
        togglePlayPause();
      } else if (e.key.toLowerCase() === "r") {
        replayFromStartTime();
      }
    });

    renderPlaylist();
    updateActiveMetadataUI();
    initializePlayer();
  </script>
</body>
</html>
