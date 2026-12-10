<x-filament-panels::page>
    <div class="space-y-6">
        <div class="rounded-xl bg-white dark:bg-gray-900 shadow-sm ring-1 ring-gray-200 dark:ring-white/10 p-4 sm:p-5">
            {{ $this->form }}
        </div>

        <div wire:ignore>
            <link rel="stylesheet" href="{{ asset('css/video-clip-player.css') }}" />
            <link rel="stylesheet" href="https://vjs.zencdn.net/8.10.0/video-js.css" />

            <style>
                .clip-player .video-js,
                .clip-player .vjs-tech {
                    width: 100% !important;
                    height: 100% !important;
                }
                .clip-player .vjs-tech { object-fit: contain; }
                .clip-player .video-js {
                    background-color: #0f172a;
                    font-family: ui-sans-serif, system-ui, sans-serif;
                    --vjs-theme-rose: #e11d48;
                }
                .clip-player .video-js .vjs-big-play-button {
                    background-color: rgba(225, 29, 72, 0.9);
                    border-color: #e11d48;
                }
                .clip-player .video-js .vjs-big-play-button:hover,
                .clip-player .video-js .vjs-big-play-button:focus {
                    background-color: #e11d48;
                    border-color: #fb7185;
                }
                .clip-player .video-js .vjs-control-bar { background-color: rgba(15, 23, 42, 0.92); }
                .clip-player .video-js .vjs-play-progress,
                .clip-player .video-js .vjs-volume-level { background-color: #e11d48; }
                .clip-player .video-js .vjs-play-progress::before { color: #e11d48; }
                .clip-player .video-js .vjs-slider { background-color: rgba(148, 163, 184, 0.3); }
                .clip-player .video-js .vjs-menu-button-popup .vjs-menu .vjs-menu-content {
                    background-color: rgba(15, 23, 42, 0.95);
                }
                .playlist-scroll::-webkit-scrollbar { width: 6px; }
                .playlist-scroll::-webkit-scrollbar-track { background: transparent; }
                .playlist-scroll::-webkit-scrollbar-thumb {
                    background-color: rgba(156, 163, 175, 0.4);
                    border-radius: 9999px;
                }
                .playlist-scroll::-webkit-scrollbar-thumb:hover { background-color: rgba(156, 163, 175, 0.6); }
            </style>

            <div class="clip-player bg-slate-950 text-slate-100 rounded-2xl overflow-hidden">
                <div class="border-b border-slate-800/80 bg-slate-900/80 px-4 sm:px-5 py-3 flex items-center justify-between gap-4">
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 rounded-lg bg-linear-to-br from-rose-500 to-red-600 flex items-center justify-center shadow-lg shadow-rose-500/20">
                            <svg class="w-4 h-4 text-white fill-current" viewBox="0 0 24 24">
                                <path d="M8 5v14l11-7z" />
                            </svg>
                        </div>
                        <div>
                            <h2 class="text-sm font-bold tracking-tight text-white">Clip Player</h2>
                            <p class="text-[11px] text-slate-400">Search results playlist</p>
                        </div>
                    </div>
                    <label class="inline-flex items-center gap-2.5 cursor-pointer select-none bg-slate-800/70 hover:bg-slate-800 px-3 py-1.5 rounded-lg border border-slate-700/60 transition-colors">
                        <span class="text-xs font-medium text-slate-300">Auto-Next</span>
                        <div class="relative">
                            <input type="checkbox" id="auto-advance-toggle" class="sr-only peer" checked>
                            <div class="w-9 h-5 bg-slate-700 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:bg-white after:border-slate-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-rose-500"></div>
                        </div>
                    </label>
                </div>

                <div id="status-banner" class="hidden mx-4 mt-4 px-4 py-3 rounded-xl bg-amber-500/10 border border-amber-500/30 text-amber-300 text-sm items-center justify-between">
                    <span id="status-message"></span>
                    <button type="button" onclick="hideStatusBanner()" class="text-amber-300 hover:text-white ml-4 font-medium">Dismiss</button>
                </div>

                <div class="p-4 sm:p-5 grid grid-cols-1 lg:grid-cols-12 gap-5 lg:gap-6 items-start">
                    <div class="lg:col-span-7 xl:col-span-8 flex flex-col gap-4">
                        <div id="video-wrapper" class="relative w-full aspect-video bg-slate-900 rounded-xl overflow-hidden shadow-2xl shadow-black/60 border border-slate-800">
                            <div id="player-placeholder" class="absolute inset-0 flex flex-col items-center justify-center text-slate-400 gap-3 pointer-events-none">
                                <svg class="w-9 h-9 animate-spin text-rose-500" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                                <span class="text-xs font-medium">Loading video player...</span>
                            </div>
                            <video id="clip-video-player" class="video-js vjs-big-play-centered" controls playsinline crossorigin></video>
                        </div>

                        <div class="bg-slate-900/90 border border-slate-800 rounded-xl p-4 shadow-lg">
                            <div class="flex flex-wrap items-center justify-center sm:justify-between gap-3">
                                <div class="flex items-center gap-2 sm:gap-3 flex-wrap justify-center">
                                    <button id="btn-prev" type="button" title="Previous Clip"
                                        class="inline-flex items-center gap-2 px-3 py-2 rounded-lg bg-slate-800 hover:bg-slate-700 active:scale-95 text-slate-200 font-medium text-xs transition-all border border-slate-700/70 disabled:opacity-40 disabled:pointer-events-none">
                                        <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24"><path d="M6 6h2v12H6zm3.5 6l8.5 6V6z" /></svg>
                                        <span>Prev</span>
                                    </button>
                                    <button id="btn-play-pause" type="button" title="Play or Pause"
                                        class="inline-flex items-center justify-center gap-2 min-w-26 px-4 py-2 rounded-lg bg-rose-600 hover:bg-rose-500 active:scale-95 text-white font-semibold text-xs shadow-lg shadow-rose-600/25 transition-all">
                                        <svg id="icon-play" class="w-4 h-4 fill-current" viewBox="0 0 24 24"><path d="M8 5v14l11-7z" /></svg>
                                        <svg id="icon-pause" class="w-4 h-4 fill-current hidden" viewBox="0 0 24 24"><path d="M6 19h4V5H6v14zm8-14v14h4V5h-4z" /></svg>
                                        <span id="label-play-pause">Play</span>
                                    </button>
                                    <button id="btn-replay-start" type="button" title="Replay from start timestamp"
                                        class="inline-flex items-center gap-2 px-3 py-2 rounded-lg bg-slate-800 hover:bg-slate-700 active:scale-95 text-rose-300 hover:text-rose-200 font-medium text-xs transition-all border border-rose-500/30">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                        </svg>
                                        <span>Replay from <span id="replay-timestamp-badge" class="font-mono font-semibold">00:00</span></span>
                                    </button>
                                    <button id="btn-next" type="button" title="Next Clip"
                                        class="inline-flex items-center gap-2 px-3 py-2 rounded-lg bg-slate-800 hover:bg-slate-700 active:scale-95 text-slate-200 font-medium text-xs transition-all border border-slate-700/70 disabled:opacity-40 disabled:pointer-events-none">
                                        <span>Next</span>
                                        <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24"><path d="M6 18l8.5-6L6 6v12zM16 6v12h2V6h-2z" /></svg>
                                    </button>
                                </div>

                                <div class="flex items-center gap-2 text-[11px] font-mono text-slate-400 bg-slate-950/70 px-3 py-2 rounded-lg border border-slate-800">
                                    <span class="w-2 h-2 rounded-full bg-rose-500 animate-pulse" id="live-dot"></span>
                                    <span id="current-time-display" class="text-slate-200 font-semibold">00:00</span>
                                    <span class="text-slate-600">/</span>
                                    <span id="range-display">00:00 - 00:00</span>
                                </div>
                            </div>

                            <div class="mt-4">
                                <div class="flex items-center justify-between text-[10px] font-mono text-slate-400 mb-1.5">
                                    <span id="range-start-label">Start: 00:00</span>
                                    <span id="range-percent-label">0% of clip</span>
                                    <span id="range-end-label">End: 00:00</span>
                                </div>
                                <div class="w-full h-2 bg-slate-950 rounded-full overflow-hidden border border-slate-800">
                                    <div id="range-progress-bar" class="h-full bg-linear-to-r from-rose-500 to-red-500 transition-all duration-150 ease-out" style="width: 0%;"></div>
                                </div>
                            </div>

                            <div class="mt-4 pt-3 border-t border-slate-800/80">
                                <div class="flex flex-wrap items-center gap-2 mb-1.5">
                                    <span class="text-[10px] font-semibold uppercase tracking-wider px-2 py-0.5 rounded-md bg-rose-500/15 text-rose-400 border border-rose-500/20" id="active-index-badge">No clips</span>
                                    <span class="text-[10px] font-mono px-2 py-0.5 rounded-md bg-slate-800 text-slate-300 border border-slate-700/60" id="active-window-badge">Starts at 00:00</span>
                                </div>
                                <h3 id="active-video-title" class="text-base font-bold text-white leading-snug">Search clips to begin</h3>
                                <p id="active-video-desc" class="text-xs text-slate-400 mt-1 leading-relaxed">Enter a keyword above to find matching transcript segments.</p>
                            </div>
                        </div>
                    </div>

                    <aside class="lg:col-span-5 xl:col-span-4 bg-slate-900/90 border border-slate-800 rounded-xl overflow-hidden shadow-xl flex flex-col">
                        <div class="px-4 py-3 border-b border-slate-800 flex items-center justify-between bg-slate-900">
                            <div>
                                <h3 class="font-semibold text-white text-sm">Playlist Queue</h3>
                                <p class="text-[11px] text-slate-400 mt-0.5">Click a clip to jump to its start</p>
                            </div>
                            <span id="playlist-count" class="text-[11px] font-semibold px-2.5 py-1 rounded-full bg-slate-800 text-slate-300 border border-slate-700">0 clips</span>
                        </div>
                        <div id="playlist-container" class="divide-y divide-slate-800/70 max-h-125 overflow-y-auto playlist-scroll"></div>
                    </aside>
                </div>
            </div>

            <script src="https://vjs.zencdn.net/8.10.0/video.min.js"></script>
            <script>
                (function () {
                    let params = @json($params);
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
                        const parsedStart = item.start != null && item.start !== "" ? Number(item.start) : 0;
                        const startSec = !isNaN(parsedStart) && parsedStart >= 0 ? parsedStart : 0;
                        const parsedEnd = item.end != null && item.end !== "" ? Number(item.end) : NaN;
                        const hasValidEnd = !isNaN(parsedEnd) && parsedEnd > startSec;
                        return { startSec, endSec: hasValidEnd ? parsedEnd : null, hasValidEnd };
                    }

                    function formatSeconds(sec) {
                        if (typeof sec !== "number" || isNaN(sec) || sec < 0) return "00:00";
                        const total = Math.floor(sec);
                        const hours = Math.floor(total / 3600);
                        const minutes = Math.floor((total % 3600) / 60);
                        const seconds = total % 60;
                        const pad = (n) => String(n).padStart(2, "0");
                        return hours > 0 ? `${hours}:${pad(minutes)}:${pad(seconds)}` : `${pad(minutes)}:${pad(seconds)}`;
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
                        if (!item) {
                            resetMetadataUI();
                            return;
                        }
                        const { startSec, endSec } = getClipRange(item);
                        activeIndexBadge.textContent = `Track ${currentIndex + 1} of ${params.length}`;
                        activeWindowBadge.textContent = endSec !== null
                            ? `Range: ${formatSeconds(startSec)} - ${formatSeconds(endSec)}`
                            : `Starts at ${formatSeconds(startSec)}`;
                        replayTimestampBadge.textContent = formatSeconds(startSec);
                        activeVideoTitle.textContent = item.title || `Clip ${currentIndex + 1}`;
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
                        playlistCount.textContent = `${params.length} ${params.length === 1 ? "clip" : "clips"}`;
                        playlistContainer.innerHTML = "";

                        if (params.length === 0) {
                            playlistContainer.innerHTML = '<div class="px-4 py-10 text-center text-xs text-slate-500">No clips found. Search by keyword above.</div>';
                            return;
                        }

                        params.forEach((item, index) => {
                            const isActive = index === currentIndex;
                            const { startSec, endSec, hasValidEnd } = getClipRange(item);
                            const timeRangeLabel = hasValidEnd
                                ? `${formatSeconds(startSec)} - ${formatSeconds(endSec)}`
                                : startSec > 0 ? `Start ${formatSeconds(startSec)} - Full` : "Full video";

                            const row = document.createElement("button");
                            row.type = "button";
                            row.className = `w-full text-left px-4 py-3 flex items-start gap-3 transition-colors focus:outline-none ${
                                isActive ? "bg-rose-500/10 border-l-4 border-rose-500" : "hover:bg-slate-800/60 border-l-4 border-transparent"
                            }`;

                            row.innerHTML = `
                                <div class="relative w-20 aspect-video rounded-lg overflow-hidden bg-slate-800 flex-shrink-0 border border-slate-700/60 flex items-center justify-center">
                                    <svg class="w-6 h-6 text-slate-500 fill-current" viewBox="0 0 24 24"><path d="M8 5v14l11-7z" /></svg>
                                    <span class="absolute bottom-1 right-1 text-[9px] font-mono font-semibold px-1 py-0.5 rounded bg-black/85 text-white">
                                        ${formatSeconds(startSec)}${hasValidEnd ? `-${formatSeconds(endSec)}` : ""}
                                    </span>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center gap-2 mb-0.5">
                                        <span class="text-[10px] font-mono ${isActive ? "text-rose-400 font-bold" : "text-slate-500"}">#${index + 1}</span>
                                        ${isActive ? '<span class="text-[9px] font-semibold uppercase tracking-wider px-1.5 py-0.5 rounded bg-rose-500 text-white">Now Playing</span>' : ""}
                                    </div>
                                    <h4 class="text-xs font-semibold leading-snug line-clamp-2 ${isActive ? "text-white" : "text-slate-200"}">${item.title || `Clip ${index + 1}`}</h4>
                                    <p class="text-[10px] text-slate-400 mt-1 font-mono">${timeRangeLabel}</p>
                                    ${item.description ? `<p class="text-[10px] text-slate-500 mt-1 line-clamp-2">${item.description}</p>` : ""}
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

                        if (!isPlayerReady || !player) {
                            isTransitioning = false;
                            return;
                        }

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
                        player = videojs("clip-video-player", {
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
                            showStatusBanner(`Unable to play "${item ? item.title : "this clip"}" (MediaError ${code}: ${message}). URL: ${item ? item.url : "none"}`);
                            updatePlayPauseButton(false);
                        });

                        player.ready(() => {
                            isPlayerReady = true;
                            playerPlaceholder.classList.add("hidden");
                            startProgressMonitor();
                            if (params.length > 0) {
                                loadVideoAtIndex(0, false);
                            } else {
                                resetMetadataUI();
                            }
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

                    window.addEventListener("clip-params-updated", (event) => {
                        params = (event.detail && event.detail.params) || [];
                        currentIndex = 0;
                        hasTriggeredEnd = false;
                        isTransitioning = false;
                        if (transitionReleaseTimer) clearTimeout(transitionReleaseTimer);

                        renderPlaylist();

                        if (params.length === 0) {
                            resetMetadataUI();
                            if (isPlayerReady && player) player.pause();
                            showStatusBanner("No clips matched your search. Try a different keyword.");
                            return;
                        }

                        hideStatusBanner();
                        updateActiveMetadataUI();
                        if (isPlayerReady && player) {
                            loadVideoAtIndex(0, false);
                        }
                    });

                    renderPlaylist();
                    resetMetadataUI();
                    initializePlayer();
                })();
            </script>
        </div>
    </div>
</x-filament-panels::page>
