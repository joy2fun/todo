<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>{{ $playlist->title }} — ChapterQueue</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <style>
    body {
      font-family: 'Inter', sans-serif;
    }
    .playlist-scroll::-webkit-scrollbar {
      width: 6px;
    }
    .playlist-scroll::-webkit-scrollbar-track {
      background: transparent;
    }
    .playlist-scroll::-webkit-scrollbar-thumb {
      background-color: rgba(156, 163, 175, 0.4);
      border-radius: 9999px;
    }
    .playlist-scroll::-webkit-scrollbar-thumb:hover {
      background-color: rgba(156, 163, 175, 0.6);
    }
  </style>
</head>
<body class="bg-slate-950 text-slate-100 min-h-screen flex flex-col antialiased selection:bg-rose-500 selection:text-white">

  <header class="border-b border-slate-800/80 bg-slate-900/60 backdrop-blur-md sticky top-0 z-10">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
      <div class="flex items-center gap-3">
        <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-rose-500 to-red-600 flex items-center justify-center shadow-lg shadow-rose-500/20">
          <svg class="w-5 h-5 text-white fill-current" viewBox="0 0 24 24">
            <path d="M8 5v14l11-7z"/>
          </svg>
        </div>
        <div>
          <h1 class="text-lg font-bold tracking-tight text-white">{{ $playlist->title }}</h1>
          <p class="text-xs text-slate-400 hidden sm:block">{{ $playlist->notes }}</p>
        </div>
      </div>

      <label class="inline-flex items-center gap-2.5 cursor-pointer select-none bg-slate-800/70 hover:bg-slate-800 px-3.5 py-2 rounded-xl border border-slate-700/60 transition-colors">
        <span class="text-xs sm:text-sm font-medium text-slate-300">Auto-Next</span>
        <div class="relative">
          <input type="checkbox" id="auto-advance-toggle" class="sr-only peer" checked>
          <div class="w-9 h-5 bg-slate-700 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-rose-500"></div>
        </div>
      </label>
    </div>
  </header>

  <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6 lg:py-8">

    <div id="status-banner" class="hidden mb-4 px-4 py-3 rounded-xl bg-amber-500/10 border border-amber-500/30 text-amber-300 text-sm flex items-center justify-between">
      <span id="status-message"></span>
      <button onclick="hideStatusBanner()" class="text-amber-300 hover:text-white ml-4 font-medium">Dismiss</button>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-8 items-start">

      <div class="lg:col-span-7 xl:col-span-8 flex flex-col gap-5">

        <div class="relative w-full aspect-video bg-slate-900 rounded-2xl overflow-hidden shadow-2xl shadow-black/60 border border-slate-800">
          <div id="player-placeholder" class="absolute inset-0 flex flex-col items-center justify-center text-slate-400 gap-3 pointer-events-none">
            <svg class="w-10 h-10 animate-spin text-rose-500" fill="none" viewBox="0 0 24 24">
              <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
              <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
            <span class="text-sm font-medium">Loading YouTube Player...</span>
          </div>
          <div id="yt-player" class="w-full h-full"></div>
        </div>

        <div class="bg-slate-900/90 border border-slate-800 rounded-2xl p-4 sm:p-5 shadow-lg">
          <div class="flex flex-wrap items-center justify-center sm:justify-between gap-3">

            <div class="flex items-center gap-2 sm:gap-3 flex-wrap justify-center">
              <button id="btn-prev" type="button" title="Previous Video"
                class="inline-flex items-center gap-2 px-3.5 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 active:scale-95 text-slate-200 font-medium text-sm transition-all border border-slate-700/70 disabled:opacity-40 disabled:pointer-events-none">
                <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24">
                  <path d="M6 6h2v12H6zm3.5 6l8.5 6V6z"/>
                </svg>
                <span>Prev</span>
              </button>

              <button id="btn-play-pause" type="button" title="Play or Pause"
                class="inline-flex items-center justify-center gap-2 min-w-[120px] px-5 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-500 active:scale-95 text-white font-semibold text-sm shadow-lg shadow-rose-600/25 transition-all">
                <svg id="icon-play" class="w-4 h-4 fill-current" viewBox="0 0 24 24">
                  <path d="M8 5v14l11-7z"/>
                </svg>
                <svg id="icon-pause" class="w-4 h-4 fill-current hidden" viewBox="0 0 24 24">
                  <path d="M6 19h4V5H6v14zm8-14v14h4V5h-4z"/>
                </svg>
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
                <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24">
                  <path d="M6 18l8.5-6L6 6v12zM16 6v12h2V6h-2z"/>
                </svg>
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
              <span class="text-xs font-semibold uppercase tracking-wider px-2.5 py-0.5 rounded-md bg-rose-500/15 text-rose-400 border border-rose-500/20" id="active-index-badge">
                Track 1 of 4
              </span>
              <span class="text-xs font-mono px-2.5 py-0.5 rounded-md bg-slate-800 text-slate-300 border border-slate-700/60" id="active-window-badge">
                Starts at 00:00
              </span>
            </div>
            <h2 id="active-video-title" class="text-lg sm:text-xl font-bold text-white leading-snug">
              Loading video title...
            </h2>
            <p id="active-video-desc" class="text-sm text-slate-400 mt-1 leading-relaxed">
              Loading description...
            </p>
          </div>
        </div>
      </div>

      <aside class="lg:col-span-5 xl:col-span-4 bg-slate-900/90 border border-slate-800 rounded-2xl overflow-hidden shadow-xl flex flex-col">
        <div class="px-5 py-4 border-b border-slate-800 flex items-center justify-between bg-slate-900">
          <div>
            <h3 class="font-semibold text-white text-base">Playlist Queue</h3>
            <p class="text-xs text-slate-400 mt-0.5">Click any clip to jump to its start point</p>
          </div>
          <span id="playlist-count" class="text-xs font-semibold px-2.5 py-1 rounded-full bg-slate-800 text-slate-300 border border-slate-700">
            0 videos
          </span>
        </div>

        <div id="playlist-container" class="divide-y divide-slate-800/70 max-h-[540px] overflow-y-auto playlist-scroll">
        </div>
      </aside>

    </div>
  </main>

  <script>
    const params = @json($clips);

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

      const parsedStart = item.start !== undefined && item.start !== null && item.start !== ""
        ? Number(item.start)
        : 0;
      const startSec = !isNaN(parsedStart) && parsedStart >= 0 ? parsedStart : 0;

      const parsedEnd = item.end !== undefined && item.end !== null && item.end !== ""
        ? Number(item.end)
        : NaN;
      const hasValidEnd = !isNaN(parsedEnd) && parsedEnd > startSec;
      const endSec = hasValidEnd ? parsedEnd : null;

      return { startSec, endSec, hasValidEnd };
    }

    function formatSeconds(sec) {
      if (typeof sec !== "number" || isNaN(sec) || sec < 0) return "00:00";
      const totalSeconds = Math.floor(sec);
      const hours = Math.floor(totalSeconds / 3600);
      const minutes = Math.floor((totalSeconds % 3600) / 60);
      const seconds = totalSeconds % 60;

      const pad = (num) => String(num).padStart(2, "0");
      if (hours > 0) {
        return `${hours}:${pad(minutes)}:${pad(seconds)}`;
      }
      return `${pad(minutes)}:${pad(seconds)}`;
    }

    function showStatusBanner(msg) {
      statusMessage.textContent = msg;
      statusBanner.classList.remove("hidden");
    }

    function hideStatusBanner() {
      statusBanner.classList.add("hidden");
    }

    const ytScriptTag = document.createElement("script");
    ytScriptTag.src = "https://www.youtube.com/iframe_api";
    const firstScriptTag = document.getElementsByTagName("script")[0];
    firstScriptTag.parentNode.insertBefore(ytScriptTag, firstScriptTag);

    window.onYouTubeIframeAPIReady = function () {
      if (!Array.isArray(params) || params.length === 0) {
        showStatusBanner("This playlist has no clips yet.");
        return;
      }

      const firstItem = params[0];
      const { startSec, endSec, hasValidEnd } = getClipRange(firstItem);
      const playerVars = {
        autoplay: 0,
        controls: 1,
        rel: 0,
        modestbranding: 1,
        playsinline: 1,
        start: startSec
      };

      if (hasValidEnd) {
        playerVars.end = endSec;
      }

      player = new YT.Player("yt-player", {
        videoId: firstItem.videoId,
        playerVars: playerVars,
        events: {
          onReady: handlePlayerReady,
          onStateChange: handlePlayerStateChange,
          onError: handlePlayerError
        }
      });
    };

    function handlePlayerReady() {
      isPlayerReady = true;
      playerPlaceholder.classList.add("hidden");
      updateActiveMetadataUI();
      startProgressMonitor();
    }

    function handlePlayerStateChange(event) {
      const state = event.data;
      const activeItem = params[currentIndex];
      const loadedVideoId = player && typeof player.getVideoData === "function"
        ? player.getVideoData().video_id
        : null;

      if (loadedVideoId && activeItem && loadedVideoId !== activeItem.videoId) {
        return;
      }

      if (state === YT.PlayerState.PLAYING) {
        const { startSec, endSec } = getClipRange(activeItem);
        const currentTime = player.getCurrentTime ? player.getCurrentTime() : 0;

        if (isTransitioning && (endSec === null || currentTime < endSec - 0.25) && currentTime >= Math.max(0, startSec - 1)) {
          isTransitioning = false;
          if (transitionReleaseTimer) clearTimeout(transitionReleaseTimer);
        }

        if (!isTransitioning && (endSec === null || currentTime < endSec - 0.25)) {
          hasTriggeredEnd = false;
        }
        updatePlayPauseButton(true);
        liveDot.classList.add("animate-pulse", "bg-rose-500");
        liveDot.classList.remove("bg-slate-500");
      } else if (state === YT.PlayerState.PAUSED || state === YT.PlayerState.CUED) {
        if (state === YT.PlayerState.CUED) {
          isTransitioning = false;
          if (transitionReleaseTimer) clearTimeout(transitionReleaseTimer);
        }
        updatePlayPauseButton(false);
        liveDot.classList.remove("animate-pulse", "bg-rose-500");
        liveDot.classList.add("bg-slate-500");
      } else if (state === YT.PlayerState.ENDED) {
        updatePlayPauseButton(false);
        liveDot.classList.remove("animate-pulse", "bg-rose-500");
        liveDot.classList.add("bg-slate-500");

        if (!isTransitioning && !hasTriggeredEnd) {
          hasTriggeredEnd = true;
          handleRangeBoundaryReached();
        }
      }
    }

    function handlePlayerError(event) {
      isTransitioning = false;
      if (transitionReleaseTimer) clearTimeout(transitionReleaseTimer);
      const currentItem = params[currentIndex];
      showStatusBanner(
        `Unable to play "${currentItem.title}" (Error code: ${event.data}). It may have embedding disabled.`
      );
      updatePlayPauseButton(false);
    }

    function handleRangeBoundaryReached() {
      if (isTransitioning) return;

      if (autoAdvanceToggle.checked && currentIndex < params.length - 1) {
        loadVideoAtIndex(currentIndex + 1, true);
      } else {
        if (isPlayerReady && player && typeof player.pauseVideo === "function") {
          player.pauseVideo();
        }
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
      transitionReleaseTimer = setTimeout(() => {
        isTransitioning = false;
      }, 2500);

      const item = params[currentIndex];
      const { startSec, endSec, hasValidEnd } = getClipRange(item);

      updateActiveMetadataUI();
      renderPlaylist();

      if (!isPlayerReady || !player) {
        isTransitioning = false;
        return;
      }

      const loadOptions = {
        videoId: item.videoId,
        startSeconds: startSec
      };

      if (hasValidEnd) {
        loadOptions.endSeconds = endSec;
      }

      if (autoPlay) {
        player.loadVideoById(loadOptions);
      } else {
        player.cueVideoById(loadOptions);
      }
    }

    function replayFromStartTime() {
      if (!isPlayerReady || !player) return;
      const item = params[currentIndex];
      const { startSec, hasValidEnd } = getClipRange(item);

      hasTriggeredEnd = false;

      if (player.getPlayerState() === YT.PlayerState.ENDED && hasValidEnd) {
        loadVideoAtIndex(currentIndex, true);
        return;
      }

      player.seekTo(startSec, true);
      player.playVideo();
    }

    function togglePlayPause() {
      if (!isPlayerReady || !player) return;
      const state = player.getPlayerState();
      const item = params[currentIndex];
      const { endSec, hasValidEnd } = getClipRange(item);

      if (state === YT.PlayerState.PLAYING) {
        player.pauseVideo();
      } else {
        if (hasValidEnd && player.getCurrentTime() >= endSec - 0.15) {
          replayFromStartTime();
        } else {
          player.playVideo();
        }
      }
    }

    function playPreviousVideo() {
      if (currentIndex > 0) {
        loadVideoAtIndex(currentIndex - 1, true);
      }
    }

    function playNextVideo() {
      if (currentIndex < params.length - 1) {
        loadVideoAtIndex(currentIndex + 1, true);
      }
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

    function updateActiveMetadataUI() {
      const item = params[currentIndex];
      if (!item) return;

      const { startSec, endSec } = getClipRange(item);

      activeIndexBadge.textContent = `Track ${currentIndex + 1} of ${params.length}`;
      activeWindowBadge.textContent = endSec !== null
        ? `Range: ${formatSeconds(startSec)} – ${formatSeconds(endSec)}`
        : `Starts at ${formatSeconds(startSec)}`;
      replayTimestampBadge.textContent = formatSeconds(startSec);

      activeVideoTitle.textContent = item.title || `Video (${item.videoId})`;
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

      params.forEach((item, index) => {
        const isActive = index === currentIndex;
        const { startSec, endSec, hasValidEnd } = getClipRange(item);
        const durationSec = hasValidEnd ? endSec - startSec : null;
        const timeRangeLabel = hasValidEnd
          ? `${formatSeconds(startSec)} – ${formatSeconds(endSec)} (${durationSec}s)`
          : startSec > 0
            ? `Start ${formatSeconds(startSec)} – Full`
            : "Full video";
        const row = document.createElement("button");
        row.type = "button";
        row.className = `w-full text-left px-4 py-3.5 flex items-start gap-3.5 transition-colors focus:outline-none ${
          isActive
            ? "bg-rose-500/10 border-l-4 border-rose-500"
            : "hover:bg-slate-800/60 border-l-4 border-transparent"
        }`;

        const thumbUrl = `https://i.ytimg.com/vi/${encodeURIComponent(item.videoId)}/mqdefault.jpg`;

        row.innerHTML = `
          <div class="relative w-24 sm:w-28 aspect-video rounded-lg overflow-hidden bg-slate-800 flex-shrink-0 border border-slate-700/60">
            <img
              src="${thumbUrl}"
              alt="${item.title || "Video thumbnail"}"
              onerror="this.onerror=null;this.src='https://placehold.co/320x180/1e293b/94a3b8?text=YouTube';"
              class="w-full h-full object-cover ${isActive ? "opacity-90" : "opacity-80 group-hover:opacity-100"}"
            />
            <span class="absolute bottom-1 right-1 text-[10px] font-mono font-semibold px-1.5 py-0.5 rounded bg-black/85 text-white">
              ${formatSeconds(startSec)}${hasValidEnd ? `-${formatSeconds(item.end)}` : ""}
            </span>
          </div>

          <div class="flex-1 min-w-0">
            <div class="flex items-center gap-2 mb-0.5">
              <span class="text-xs font-mono ${isActive ? "text-rose-400 font-bold" : "text-slate-500"}">
                #${index + 1}
              </span>
              ${
                isActive
                  ? '<span class="text-[10px] font-semibold uppercase tracking-wider px-1.5 py-0.2 rounded bg-rose-500 text-white">Now Playing</span>'
                  : ""
              }
            </div>
            <h4 class="text-sm font-semibold leading-snug line-clamp-2 ${
              isActive ? "text-white" : "text-slate-200"
            }">
              ${item.title || item.videoId}
            </h4>
            <p class="text-xs text-slate-400 mt-1 font-mono">
              ${timeRangeLabel}
            </p>
          </div>
        `;

        row.addEventListener("click", () => {
          if (index === currentIndex) {
            replayFromStartTime();
          } else {
            loadVideoAtIndex(index, true);
          }
        });

        playlistContainer.appendChild(row);
      });
    }

    function startProgressMonitor() {
      if (progressTimer) clearInterval(progressTimer);

      progressTimer = setInterval(() => {
        if (!isPlayerReady || !player || typeof player.getCurrentTime !== "function") return;
        if (isTransitioning) return;

        const activeItem = params[currentIndex];
        if (!activeItem) return;

        const loadedVideoId = typeof player.getVideoData === "function"
          ? player.getVideoData().video_id
          : null;
        if (loadedVideoId && loadedVideoId !== activeItem.videoId) return;

        const { startSec, endSec: configuredEndSec, hasValidEnd } = getClipRange(activeItem);
        const totalDuration = player.getDuration() || 0;
        const endSec = hasValidEnd ? configuredEndSec : totalDuration;

        const rawTime = player.getCurrentTime();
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

        if (
          hasValidEnd &&
          player.getPlayerState() === YT.PlayerState.PLAYING &&
          rawTime >= endSec - 0.08 &&
          !hasTriggeredEnd
        ) {
          hasTriggeredEnd = true;
          handleRangeBoundaryReached();
        }
      }, 150);
    }

    btnPlayPause.addEventListener("click", togglePlayPause);
    btnReplayStart.addEventListener("click", replayFromStartTime);
    btnPrev.addEventListener("click", playPreviousVideo);
    btnNext.addEventListener("click", playNextVideo);

    document.addEventListener("keydown", (e) => {
      if (["INPUT", "TEXTAREA"].includes(document.activeElement.tagName)) return;
      if (e.code === "Space") {
        e.preventDefault();
        togglePlayPause();
      } else if (e.key.toLowerCase() === "r") {
        replayFromStartTime();
      }
    });

    renderPlaylist();
    updateActiveMetadataUI();
  </script>
</body>
</html>
