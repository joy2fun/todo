<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>{{ $videoCollection->title }} — ChapterQueue</title>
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
    #fullscreen-actions { position: absolute; right: 1rem; top: 1rem; z-index: 40; gap: 0.5rem; }
    body.collection-fullscreen { overflow: hidden; }
    body.collection-fullscreen header,
    body.collection-fullscreen aside,
    body.collection-fullscreen #status-banner,
    body.collection-fullscreen #empty-state,
    body.collection-fullscreen #control-row { display: none !important; }
    body.collection-fullscreen main { width: 100vw; max-width: none; height: 100vh; padding: 0; }
    body.collection-fullscreen #player-grid { display: block; height: 100vh; }
    body.collection-fullscreen #player-column { width: 100vw; height: 100vh; gap: 0; }
    body.collection-fullscreen #video-wrapper {
      width: 100vw;
      height: 100vh;
      aspect-ratio: auto;
      border: 0;
      border-radius: 0;
    }
    body.collection-fullscreen #player-controls {
      position: fixed;
      inset: 0;
      border: 0;
      border-radius: 0;
      padding: 0;
      background: transparent;
      pointer-events: none;
    }
    body.collection-fullscreen #fullscreen-actions { display: flex !important; }
    body.collection-fullscreen #caption-panel {
      position: fixed;
      left: 0;
      right: 0;
      bottom: 3.25rem;
      z-index: 30;
      width: 100%;
      transform: none;
      border: 0;
      border-radius: 0;
      height: auto;
      padding: 0.5rem 1rem;
      background: rgba(2, 6, 23, 0.35);
      text-align: center;
      pointer-events: none;
    }
    body.collection-fullscreen #active-caption {
      font-size: clamp(1.125rem, 2.1vw, 1.875rem);
      line-height: 1.35;
      text-align: center;
    }
  </style>

  @php
    $hasVideos = count($videos) > 0;
    $iconButtonClass = 'inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border transition-all active:scale-95 disabled:opacity-40 disabled:pointer-events-none';
  @endphp

  <header class="sticky top-0 z-10 border-b border-slate-800/80 bg-slate-900/60 backdrop-blur-md">
    <div class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
      <div class="min-w-0">
        <p class="text-[10px] font-semibold uppercase tracking-[0.2em] text-rose-400">Collection player</p>
        <h1 class="truncate text-sm font-semibold text-white sm:text-base">{{ $videoCollection->title }}</h1>
      </div>
      <a href="{{ route('video-player') }}" class="shrink-0 rounded-lg border border-slate-700 px-3 py-1.5 text-xs font-medium text-slate-300 transition-colors hover:border-rose-500/50 hover:text-white">
        Back to clip search
      </a>
    </div>
  </header>

  <main class="mx-auto w-full max-w-7xl flex-1 px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
    <div id="status-banner" class="mb-4 hidden items-center justify-between rounded-xl border border-amber-500/30 bg-amber-500/10 px-4 py-3 text-sm text-amber-300">
      <span id="status-message"></span>
      <button onclick="hideStatusBanner()" class="ml-4 font-medium text-amber-300 hover:text-white" type="button">Dismiss</button>
    </div>

    @unless($hasVideos)
      <div id="empty-state" class="rounded-2xl border border-slate-800 bg-slate-900/90 px-6 py-12 text-center shadow-lg">
        <h2 class="text-lg font-semibold text-white">No videos in this collection</h2>
        <p class="mt-1 text-sm text-slate-400">Add videos with transcripts to this collection to use the player.</p>
      </div>
    @endunless

    <div id="player-grid" class="{{ $hasVideos ? '' : 'hidden' }} grid grid-cols-1 items-start gap-6 lg:grid-cols-12 lg:gap-8">
      <div id="player-column" class="flex flex-col gap-5 lg:sticky lg:top-20 lg:col-span-7 xl:col-span-8">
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
          <div id="fullscreen-actions" class="hidden">
            <button id="btn-caption-fullscreen" type="button" aria-label="Toggle captions" aria-pressed="true" title="Captions: On"
              class="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-slate-600 bg-slate-900/80 text-rose-300 backdrop-blur hover:bg-slate-800">
              <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <rect x="3" y="5" width="18" height="14" rx="2"/><path stroke-linecap="round" d="M7 10h4M7 14h8M15 10h2"/>
              </svg>
            </button>
            <button id="btn-exit-fullscreen" type="button" aria-label="Exit fullscreen" title="Exit fullscreen"
              class="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-slate-600 bg-slate-900/80 text-slate-200 backdrop-blur hover:bg-slate-800">
              <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 4v5H4M15 4v5h5M20 15h-5v5M4 15h5v5"/>
              </svg>
            </button>
          </div>
        </div>

        <div id="player-controls" class="rounded-2xl border border-slate-800 bg-slate-900/90 p-4 shadow-lg sm:p-5">
          <div id="control-row" class="flex flex-wrap items-center justify-center gap-3 sm:justify-between">
            <div class="flex flex-wrap items-center justify-center gap-2 sm:gap-2.5">
              <button id="btn-prev" type="button" title="Previous segment (P)" aria-label="Previous segment"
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
              <button id="btn-next" type="button" title="Next segment (N)" aria-label="Next segment"
                class="{{ $iconButtonClass }} border-slate-700/70 bg-slate-800 text-slate-200 hover:bg-slate-700">
                <svg class="h-5 w-5 fill-current" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 18l8.5-6L6 6v12zM16 6v12h2V6h-2z"/></svg>
              </button>
              <button id="btn-caption-toggle" type="button" aria-label="Toggle captions" aria-pressed="true" title="Captions: On"
                class="{{ $iconButtonClass }} border-rose-500/50 bg-rose-600/20 text-rose-300">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                  <rect x="3" y="5" width="18" height="14" rx="2"/><path stroke-linecap="round" d="M7 10h4M7 14h8M15 10h2"/>
                </svg>
              </button>
              <button id="btn-fullscreen" type="button" aria-label="Fullscreen" aria-pressed="false" title="Fullscreen"
                class="{{ $iconButtonClass }} border-slate-700/70 bg-slate-800 text-slate-200 hover:bg-slate-700">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M4 9V4h5M15 4h5v5M20 15v5h-5M9 20H4v-5"/>
                </svg>
              </button>
            </div>

            <div class="flex items-center gap-2 rounded-xl border border-slate-800 bg-slate-950/70 px-3 py-2 font-mono text-xs text-slate-400">
              <span id="live-dot" class="h-2 w-2 animate-pulse rounded-full bg-rose-500"></span>
              <span id="current-time-display" class="font-semibold text-slate-200">00:00</span>
              <span class="text-slate-600">/</span>
              <span id="range-display">00:00 - 00:00</span>
            </div>
          </div>

          <div id="caption-panel" class="mt-4 rounded-xl border border-slate-800 bg-slate-950/50 p-4">
            <p id="active-caption" class="min-h-14 text-lg leading-relaxed text-slate-100"></p>
          </div>
        </div>
      </div>

      <aside class="flex flex-col overflow-hidden rounded-2xl border border-slate-800 bg-slate-900/90 shadow-xl lg:sticky lg:top-20 lg:col-span-5 xl:col-span-4">
        <div class="flex items-center justify-between gap-4 border-b border-slate-800 bg-slate-900 px-5 py-4">
          <div>
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Videos in collection</p>
            <p class="mt-0.5 text-xs text-slate-400"><span id="playlist-count" class="font-mono text-slate-200">{{ count($videos) }}</span> video(s)</p>
          </div>
          <span class="rounded-lg bg-rose-500/15 px-2 py-1 text-[10px] font-semibold uppercase tracking-wider text-rose-300">Playlist</span>
        </div>
        <div id="playlist-container" class="playlist-container max-h-[min(540px,calc(100vh-13rem))] divide-y divide-slate-800/70 overflow-y-auto"></div>
      </aside>
    </div>
  </main>

  <script src="https://vjs.zencdn.net/8.10.0/video.min.js"></script>
  <script>
    const videos = @json($videos);
    const initialVideoId = @json($initialVideoId);
    const initialSegmentId = @json($initialSegmentId);

    let player = null;
    let isPlayerReady = false;
    let currentVideoIndex = 0;
    let initialSegmentIndex = null;
    let activeSourceKey = null;
    let lastCaptionSignature = null;
    let lastActiveSegmentIndex = null;
    let seekOverlayTimer = null;
    let captionsEnabled = true;
    let captionHasActiveSegment = false;
    let isFullscreen = false;

    const videoWrapper = document.getElementById("video-wrapper");
    const seekOverlay = document.getElementById("seek-overlay");
    const seekOverlayLabel = document.getElementById("seek-overlay-label");
    const btnPrev = document.getElementById("btn-prev");
    const btnPlayPause = document.getElementById("btn-play-pause");
    const btnReplayStart = document.getElementById("btn-replay-start");
    const btnBackFive = document.getElementById("btn-back-5");
    const btnNext = document.getElementById("btn-next");
    const btnCaptionToggle = document.getElementById("btn-caption-toggle");
    const btnCaptionFullscreen = document.getElementById("btn-caption-fullscreen");
    const btnFullscreen = document.getElementById("btn-fullscreen");
    const btnExitFullscreen = document.getElementById("btn-exit-fullscreen");
    const iconPlay = document.getElementById("icon-play");
    const iconPause = document.getElementById("icon-pause");
    const currentTimeDisplay = document.getElementById("current-time-display");
    const rangeDisplay = document.getElementById("range-display");
    const liveDot = document.getElementById("live-dot");
    const captionPanel = document.getElementById("caption-panel");
    const activeCaption = document.getElementById("active-caption");
    const playlistContainer = document.getElementById("playlist-container");
    const playerPlaceholder = document.getElementById("player-placeholder");
    const statusBanner = document.getElementById("status-banner");
    const statusMessage = document.getElementById("status-message");

    function getVideo(index = currentVideoIndex) {
      return videos[index] ?? null;
    }

    function getSegments(video = getVideo()) {
      if (!video) return [];
      if (video.segments && video.segments.length > 0) return video.segments;

      return [{ id: null, start: 0, end: null, text: "No transcript available for this video." }];
    }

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

    function formatSegmentRange(item) {
      const { startSec, endSec, hasValidEnd } = getClipRange(item);
      return hasValidEnd
        ? `${formatSeconds(startSec)} - ${formatSeconds(endSec)}`
        : `${formatSeconds(startSec)} - Full`;
    }

    function escapeHtml(value) {
      return String(value ?? "").replace(/[&<>"']/g, (char) => ({
        "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;",
      })[char]);
    }

    function getMimeType(item) {
      if (!item || !item.url) return "video/mp4";
      const clean = String(item.url).split("?")[0].split("#")[0].toLowerCase();
      if (clean.endsWith(".webm")) return "video/webm";
      if (clean.endsWith(".ogv") || clean.endsWith(".ogg")) return "video/ogg";
      if (clean.endsWith(".mov")) return "video/quicktime";
      return "video/mp4";
    }

    function findActiveSegmentIndex(time, segments = getSegments()) {
      if (segments.length === 0 || !Number.isFinite(time)) return null;

      let low = 0;
      let high = segments.length - 1;
      while (low <= high) {
        const middle = Math.floor((low + high) / 2);
        const { startSec, endSec, hasValidEnd } = getClipRange(segments[middle]);
        if (time < startSec) {
          high = middle - 1;
        } else if (hasValidEnd && time > endSec) {
          low = middle + 1;
        } else {
          return middle;
        }
      }

      return null;
    }

    function findNextSegmentIndex(time, segments = getSegments()) {
      if (!Number.isFinite(time)) return null;
      for (let index = 0; index < segments.length; index += 1) {
        const { startSec } = getClipRange(segments[index]);
        if (startSec > time + 0.05) return index;
      }
      return null;
    }

    function findPreviousSegmentIndex(time, segments = getSegments()) {
      if (!Number.isFinite(time)) return null;

      const activeIndex = findActiveSegmentIndex(time, segments);
      if (activeIndex !== null) return activeIndex > 0 ? activeIndex - 1 : null;

      let previousIndex = null;
      for (let index = 0; index < segments.length; index += 1) {
        const { endSec, hasValidEnd } = getClipRange(segments[index]);
        const nextSegment = segments[index + 1];
        const segmentEnd = hasValidEnd
          ? endSec
          : (nextSegment ? getClipRange(nextSegment).startSec : Infinity);
        if (segmentEnd > time + 0.05) break;
        previousIndex = index;
      }
      return previousIndex;
    }

    function getControlSegmentIndex(time, segments = getSegments()) {
      const activeIndex = findActiveSegmentIndex(time, segments);
      if (activeIndex !== null) return activeIndex;
      if (lastActiveSegmentIndex !== null && lastActiveSegmentIndex < segments.length) return lastActiveSegmentIndex;

      const nextIndex = findNextSegmentIndex(time, segments);
      if (nextIndex !== null) return nextIndex - 1;

      const previousIndex = findPreviousSegmentIndex(time, segments);
      return previousIndex ?? -1;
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

    function updateCaptionVisibility() {
      const label = `Captions: ${captionsEnabled ? "On" : "Off"}`;
      captionPanel.classList.toggle("hidden", !captionsEnabled || !captionHasActiveSegment);

      [btnCaptionToggle, btnCaptionFullscreen].forEach((button) => {
        button.setAttribute("aria-pressed", String(captionsEnabled));
        button.title = label;
        button.classList.toggle("border-rose-500/50", captionsEnabled);
        button.classList.toggle("bg-rose-600/20", captionsEnabled);
        button.classList.toggle("text-rose-300", captionsEnabled);
        button.classList.toggle("border-slate-600", !captionsEnabled);
        button.classList.toggle("bg-slate-900/80", !captionsEnabled);
        button.classList.toggle("text-slate-200", !captionsEnabled);
      });
    }

    function toggleCaptions() {
      captionsEnabled = !captionsEnabled;
      updateCaptionVisibility();
    }

    function setFullscreen(enabled) {
      isFullscreen = enabled;
      document.body.classList.toggle("collection-fullscreen", enabled);
      btnFullscreen.setAttribute("aria-pressed", String(enabled));
      btnFullscreen.title = enabled ? "Exit fullscreen" : "Fullscreen";
      btnExitFullscreen.title = "Exit fullscreen";
    }

    function resetMetadataUI() {
      lastCaptionSignature = null;
      lastActiveSegmentIndex = null;
      btnReplayStart.title = "Replay from start (R)";
      activeCaption.textContent = "";
      currentTimeDisplay.textContent = "00:00";
      rangeDisplay.textContent = "00:00 - 00:00";
      btnPrev.disabled = true;
      btnNext.disabled = true;
      captionHasActiveSegment = false;
      updateCaptionVisibility();
    }

    function updateCaptionForTime(time) {
      if (!Number.isFinite(time)) return;

      const video = getVideo();
      if (!video) {
        resetMetadataUI();
        return;
      }

      const segments = getSegments(video);
      const activeIndex = findActiveSegmentIndex(time, segments);
      const activeSegment = activeIndex === null ? null : segments[activeIndex];
      const captionText = activeSegment ? (activeSegment.text || "") : "";
      const captionSignature = activeIndex === null ? "none" : `${activeIndex}:${captionText}`;
      const hasActiveSegment = activeSegment !== null;

      if (activeIndex !== null) lastActiveSegmentIndex = activeIndex;
      if (hasActiveSegment !== captionHasActiveSegment) {
        captionHasActiveSegment = hasActiveSegment;
        updateCaptionVisibility();
      }

      if (captionSignature !== lastCaptionSignature) {
        activeCaption.textContent = captionText;
        lastCaptionSignature = captionSignature;
      }

      const rangeLabel = activeSegment ? formatSegmentRange(activeSegment) : "--:-- - --:--";
      const controlIndex = getControlSegmentIndex(time, segments);
      const replaySegment = controlIndex >= 0 ? segments[controlIndex] : null;
      const replayStartSec = replaySegment ? getClipRange(replaySegment).startSec : 0;

      btnReplayStart.title = `Replay from ${formatSeconds(replayStartSec)} (R)`;
      currentTimeDisplay.textContent = formatSeconds(time);
      rangeDisplay.textContent = rangeLabel;
      btnPrev.disabled = controlIndex <= 0;
      btnNext.disabled = controlIndex >= segments.length - 1;
    }

    function scrollActiveRowIntoView(row) {
      if (!row) return;
      const containerRect = playlistContainer.getBoundingClientRect();
      const rowRect = row.getBoundingClientRect();
      if (rowRect.top < containerRect.top) {
        playlistContainer.scrollBy({ top: rowRect.top - containerRect.top, behavior: "smooth" });
      } else if (rowRect.bottom > containerRect.bottom) {
        playlistContainer.scrollBy({ top: rowRect.bottom - containerRect.bottom, behavior: "smooth" });
      }
    }

    function renderPlaylist() {
      playlistContainer.innerHTML = "";

      if (videos.length === 0) {
        playlistContainer.innerHTML = '<div class="px-4 py-10 text-center text-sm text-slate-500">No videos in this collection.</div>';
        return;
      }

      let activeRow = null;

      videos.forEach((video, index) => {
        const segments = getSegments(video);
        const isActive = index === currentVideoIndex;
        const firstRange = getClipRange(segments[0]);
        const lastRange = getClipRange(segments[segments.length - 1]);
        const rangeLabel = lastRange.hasValidEnd
          ? `${formatSeconds(firstRange.startSec)} – ${formatSeconds(lastRange.endSec)}`
          : `Starts ${formatSeconds(firstRange.startSec)}`;

        const row = document.createElement("button");
        row.type = "button";
        row.className = `w-full text-left px-4 py-3.5 flex items-start gap-3.5 transition-colors focus:outline-none ${
          isActive ? "bg-rose-500/10 border-l-4 border-rose-500" : "hover:bg-slate-800/60 border-l-4 border-transparent"
        }`;

        row.innerHTML = `
          <div class="relative flex w-24 flex-shrink-0 items-center justify-center overflow-hidden rounded-lg border border-slate-700/60 bg-slate-800 aspect-video sm:w-28">
            <svg class="h-6 w-6 fill-current text-slate-500" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg>
            <span class="absolute bottom-1 right-1 rounded bg-black/85 px-1.5 py-0.5 font-mono text-[10px] font-semibold text-white">
              ${segments.length} seg
            </span>
          </div>
          <div class="min-w-0 flex-1">
            <div class="mb-0.5 flex items-center gap-2">
              <span class="font-mono text-xs ${isActive ? "font-bold text-rose-400" : "text-slate-500"}">#${index + 1}</span>
              ${isActive ? '<span class="rounded bg-rose-500 px-1.5 py-0.5 text-[10px] font-semibold uppercase tracking-wider text-white">Now Playing</span>' : ""}
            </div>
            <h4 class="line-clamp-2 text-sm font-semibold leading-snug ${isActive ? "text-white" : "text-slate-200"}">${escapeHtml(video.title || `Video ${index + 1}`)}</h4>
            <p class="mt-1 font-mono text-xs text-slate-400">${rangeLabel}</p>
            <p class="mt-1.5 line-clamp-2 text-xs leading-relaxed text-slate-400">${escapeHtml(segments[0]?.text || "")}</p>
          </div>
        `;

        row.addEventListener("click", () => loadVideoAtIndex(index, null));
        playlistContainer.appendChild(row);
        if (isActive) activeRow = row;
      });

      scrollActiveRowIntoView(activeRow);
    }

    function loadVideoAtIndex(index, segmentIndex = null, autoPlay = null) {
      if (index < 0 || index >= videos.length) return;
      hideStatusBanner();

      const video = getVideo(index);
      const segments = getSegments(video);
      const boundedSegmentIndex = segmentIndex === null
        ? null
        : Math.max(0, Math.min(segmentIndex, segments.length - 1));
      const startSec = boundedSegmentIndex === null ? 0 : getClipRange(segments[boundedSegmentIndex]).startSec;
      const shouldResume = autoPlay ?? (isPlayerReady && player && !player.paused());

      currentVideoIndex = index;
      lastCaptionSignature = null;
      lastActiveSegmentIndex = boundedSegmentIndex;
      updateCaptionForTime(startSec);
      renderPlaylist();

      if (!isPlayerReady || !player) return;

      const applyStart = () => {
        if (Math.abs(player.currentTime() - startSec) > 0.1) player.currentTime(startSec);
        updateCaptionForTime(startSec);
        if (shouldResume) playPlayer();
      };

      const sourceKey = `${index}:${video.url}`;
      if (activeSourceKey === sourceKey) {
        applyStart();
        return;
      }

      activeSourceKey = sourceKey;
      player.one("loadedmetadata", applyStart);
      player.src({ src: video.url, type: getMimeType(video) });
    }

    function playPlayer() {
      if (!player) return;
      const promise = player.play();
      if (promise && typeof promise.catch === "function") promise.catch(() => {});
    }

    function replayFromStartTime() {
      if (!isPlayerReady || !player || videos.length === 0) return;
      const segments = getSegments();
      const controlIndex = getControlSegmentIndex(player.currentTime(), segments);
      const startSec = controlIndex >= 0 ? getClipRange(segments[controlIndex]).startSec : 0;
      player.currentTime(startSec);
      updateCaptionForTime(startSec);
      playPlayer();
    }

    function togglePlayPause() {
      if (!isPlayerReady || !player || videos.length === 0) return;
      if (player.paused()) playPlayer();
      else player.pause();
    }

    function seekBySeconds(delta) {
      if (!isPlayerReady || !player || videos.length === 0) return;
      showSeekOverlay(delta);
      const duration = player.duration();
      const upperBound = Number.isFinite(duration) ? duration : Infinity;
      const targetTime = Math.min(Math.max(player.currentTime() + delta, 0), upperBound);
      player.currentTime(targetTime);
      updateCaptionForTime(targetTime);
    }

    function jumpToSegment(index) {
      if (index === null) return;
      const startSec = getClipRange(getSegments()[index]).startSec;
      player.currentTime(startSec);
      updateCaptionForTime(startSec);
    }

    function goToNextSegment() {
      if (!isPlayerReady || !player) return;
      const segments = getSegments();
      const targetIndex = getControlSegmentIndex(player.currentTime(), segments) + 1;
      if (targetIndex < segments.length) jumpToSegment(targetIndex);
    }

    function goToPreviousSegment() {
      if (!isPlayerReady || !player) return;
      const segments = getSegments();
      const targetIndex = getControlSegmentIndex(player.currentTime(), segments) - 1;
      if (targetIndex >= 0) jumpToSegment(targetIndex);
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
      player.on("timeupdate", () => updateCaptionForTime(player.currentTime()));
      player.on("seeked", () => updateCaptionForTime(player.currentTime()));
      player.on("ended", () => {
        updatePlayPauseButton(false);
        updateCaptionForTime(player.currentTime());
        if (currentVideoIndex < videos.length - 1) {
          loadVideoAtIndex(currentVideoIndex + 1, null, true);
        }
      });
      player.on("error", () => {
        const video = getVideo();
        const mediaError = player.error();
        const code = mediaError ? mediaError.code : "unknown";
        const message = mediaError ? mediaError.message : "No MediaError details";
        console.error("Video playback failed", { url: video ? video.url : null, code, message, mediaError });
        showStatusBanner(`Unable to play "${video ? video.title : "this video"}" (MediaError ${code}: ${message}). URL: ${video ? video.url : "none"}`);
        updatePlayPauseButton(false);
      });

      player.ready(() => {
        isPlayerReady = true;
        playerPlaceholder.classList.add("hidden");
        if (videos.length > 0) loadVideoAtIndex(initialVideoIndex, initialSegmentIndex, false);
        else resetMetadataUI();
      });
    }

    function findInitialIndices() {
      const videoIndex = videos.findIndex((video) => video.id === initialVideoId);
      initialVideoIndex = videoIndex >= 0 ? videoIndex : 0;

      if (initialSegmentId === null) {
        initialSegmentIndex = null;
        return;
      }

      const segments = getSegments(getVideo(initialVideoIndex));
      const segmentIndex = segments.findIndex((segment) => segment.id === initialSegmentId);
      initialSegmentIndex = segmentIndex >= 0 ? segmentIndex : null;
    }

    btnPlayPause.addEventListener("click", togglePlayPause);
    btnReplayStart.addEventListener("click", replayFromStartTime);
    btnBackFive.addEventListener("click", () => seekBySeconds(-5));
    btnPrev.addEventListener("click", goToPreviousSegment);
    btnNext.addEventListener("click", goToNextSegment);
    btnCaptionToggle.addEventListener("click", toggleCaptions);
    btnCaptionFullscreen.addEventListener("click", toggleCaptions);
    btnFullscreen.addEventListener("click", () => setFullscreen(!isFullscreen));
    btnExitFullscreen.addEventListener("click", () => setFullscreen(false));

    videoWrapper.addEventListener("mouseenter", () => {
      if (isPlayerReady && player) player.userActive(true);
    });
    videoWrapper.addEventListener("mousemove", () => {
      if (isPlayerReady && player) player.userActive(true);
    });

    document.addEventListener("keydown", (event) => {
      if (event.metaKey || event.ctrlKey || event.altKey) return;

      if (event.key === "Escape" && isFullscreen) {
        event.preventDefault();
        setFullscreen(false);
        return;
      }

      const target = event.target instanceof Element ? event.target : null;
      if (target?.closest("input, textarea, select, [contenteditable]")) return;

      const key = event.key.toLowerCase();
      if (target?.closest("#video-wrapper") && [" ", "arrowleft", "arrowright"].includes(key)) return;

      const shortcuts = {
        " ": togglePlayPause,
        arrowup: goToPreviousSegment,
        arrowdown: goToNextSegment,
        n: goToNextSegment,
        p: goToPreviousSegment,
        r: replayFromStartTime,
        tab: replayFromStartTime,
        b: () => seekBySeconds(-5),
      };
      const action = shortcuts[key];
      if (!action) return;

      event.preventDefault();
      action();
    });

    findInitialIndices();
    updateCaptionVisibility();
    updateCaptionForTime(0);
    renderPlaylist();
    initializePlayer();
  </script>
</body>
</html>
