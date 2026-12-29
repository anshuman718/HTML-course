<?php
/*
declare(strict_types=1);

$DATA_FILE = __DIR__ . DIRECTORY_SEPARATOR . "batcomputer_server_logs.json";

$DEFAULT_BOOKMARKS = [
    ["id" => 1, "title" => "Wikipedia", "url" => "https://en.wikipedia.org"],
    ["id" => 2, "title" => "GitHub", "url" => "https://github.com"],
    ["id" => 3, "title" => "YouTube", "url" => "https://www.youtube.com"],
];

function load_store(string $path, array $defaultBookmarks): array {
    if (!file_exists($path)) {
        return [
            "logs" => [],
            "bookmarks" => $defaultBookmarks,
        ];
    }
    $raw = file_get_contents($path);
    $decoded = json_decode($raw ?: "", true);
    if (!is_array($decoded)) {
        return [
            "logs" => [],
            "bookmarks" => $defaultBookmarks,
        ];
    }
    return [
        "logs" => is_array($decoded["logs"] ?? null) ? $decoded["logs"] : [],
        "bookmarks" => is_array($decoded["bookmarks"] ?? null) ? $decoded["bookmarks"] : $defaultBookmarks,
    ];
}

function save_store(string $path, array $data): bool {
    $encoded = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    if ($encoded === false) {
        return false;
    }
    return file_put_contents($path, $encoded . PHP_EOL, LOCK_EX) !== false;
}

function is_safe_url(string $url): bool {
    $parts = parse_url($url);
    if (!is_array($parts) || empty($parts["scheme"]) || empty($parts["host"])) {
        return false;
    }
    $scheme = strtolower($parts["scheme"]);
    return in_array($scheme, ["http", "https"], true);
}

// Handle AJAX / JSON API requests sent by JavaScript
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    header("Content-Type: application/json; charset=utf-8");

    $contentType = $_SERVER["CONTENT_TYPE"] ?? "";
    if (stripos($contentType, "application/json") !== false) {
        $input = json_decode(file_get_contents("php://input") ?: "", true);
    } else {
        $input = $_POST;
    }

    if (!is_array($input)) {
        http_response_code(400);
        echo json_encode(["ok" => false, "error" => "Invalid JSON payload"]);
        exit;
    }

    $action = (string)($input["action"] ?? "");
    $store = load_store($DATA_FILE, $DEFAULT_BOOKMARKS);

    if ($action === "sync") {
        echo json_encode([
            "ok" => true,
            "source" => "php",
            "logs" => $store["logs"],
            "bookmarks" => $store["bookmarks"],
        ]);
        exit;
    }

    if ($action === "log") {
        $query = trim((string)($input["query"] ?? ""));
        $engine = trim((string)($input["engine"] ?? "GOOGLE ALL"));
        $url = trim((string)($input["url"] ?? ""));

        if ($query === "" || !is_safe_url($url)) {
            http_response_code(422);
            echo json_encode(["ok" => false, "error" => "Invalid query or URL"]);
            exit;
        }

        $entry = [
            "id" => (int)(microtime(true) * 1000) . random_int(10, 99),
            "query" => mb_substr($query, 0, 240),
            "engine" => mb_substr($engine, 0, 60),
            "url" => mb_substr($url, 0, 1000),
            "time" => date("H:i:s"),
            "serverReceivedAt" => date(DATE_ATOM),
        ];

        array_unshift($store["logs"], $entry);
        $store["logs"] = array_slice($store["logs"], 0, 150);

        if (!save_store($DATA_FILE, $store)) {
            http_response_code(500);
            echo json_encode(["ok" => false, "error" => "Failed to write log file"]);
            exit;
        }

        echo json_encode([
            "ok" => true,
            "source" => "php",
            "entry" => $entry,
            "logs" => $store["logs"],
        ]);
        exit;
    }

    if ($action === "delete_log") {
        $id = (string)($input["id"] ?? "");
        $store["logs"] = array_values(array_filter(
            $store["logs"],
            fn($item) => (string)($item["id"] ?? "") !== $id
        ));
        save_store($DATA_FILE, $store);
        echo json_encode(["ok" => true, "logs" => $store["logs"]]);
        exit;
    }

    if ($action === "clear_logs") {
        $store["logs"] = [];
        save_store($DATA_FILE, $store);
        echo json_encode(["ok" => true, "logs" => []]);
        exit;
    }

    if ($action === "add_bookmark") {
        $title = trim((string)($input["title"] ?? ""));
        $url = trim((string)($input["url"] ?? ""));

        if ($title === "" || !is_safe_url($url)) {
            http_response_code(422);
            echo json_encode(["ok" => false, "error" => "Valid title and http/https URL required"]);
            exit;
        }

        $store["bookmarks"][] = [
            "id" => (int)(microtime(true) * 1000),
            "title" => mb_substr($title, 0, 80),
            "url" => mb_substr($url, 0, 500),
        ];
        save_store($DATA_FILE, $store);

        echo json_encode(["ok" => true, "bookmarks" => $store["bookmarks"]]);
        exit;
    }

    if ($action === "delete_bookmark") {
        $id = (string)($input["id"] ?? "");
        $store["bookmarks"] = array_values(array_filter(
            $store["bookmarks"],
            fn($bm) => (string)($bm["id"] ?? "") !== $id
        ));
        save_store($DATA_FILE, $store);
        echo json_encode(["ok" => true, "bookmarks" => $store["bookmarks"]]);
        exit;
    }

    http_response_code(400);
    echo json_encode(["ok" => false, "error" => "Unknown action"]);
    exit;
}

// Initial GET load: seed frontend state from server file if available
$initialStore = load_store($DATA_FILE, $DEFAULT_BOOKMARKS);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>BATCOMPUTER v2.5 // PHP Uplink Terminal</title>
  <style>
    :root {
      --bg-0: #050609;
      --panel: rgba(13, 17, 25, 0.9);
      --panel-solid: #0f141e;
      --border: #232c3d;
      --border-hi: #384661;
      --accent: #f5c518;
      --accent-dim: rgba(245, 197, 24, 0.14);
      --accent-glow: rgba(245, 197, 24, 0.42);
      --cyan: #38bdf8;
      --danger: #ef4444;
      --text: #e8eef7;
      --muted: #8a97ab;
      --mono: "Cascadia Code", "JetBrains Mono", "Fira Code", Consolas, monospace;
      --sans: "Segoe UI", system-ui, -apple-system, Roboto, sans-serif;
    }

    * { box-sizing: border-box; margin: 0; padding: 0; }

    html, body {
      min-height: 100%;
      background: var(--bg-0);
      color: var(--text);
      font-family: var(--sans);
      overflow-x: hidden;
    }

    #bgCanvas {
      position: fixed;
      inset: 0;
      width: 100%;
      height: 100%;
      z-index: 0;
      pointer-events: none;
    }

    .scanlines {
      position: fixed;
      inset: 0;
      z-index: 1;
      pointer-events: none;
      background: repeating-linear-gradient(
        to bottom,
        rgba(255, 255, 255, 0.015) 0px,
        rgba(255, 255, 255, 0.015) 1px,
        transparent 1px,
        transparent 3px
      );
    }

    .shell {
      position: relative;
      z-index: 2;
      max-width: 1120px;
      margin: 0 auto;
      padding: 20px 18px 40px;
      display: grid;
      gap: 16px;
    }

    .telemetry {
      display: flex;
      flex-wrap: wrap;
      justify-content: space-between;
      align-items: center;
      gap: 12px;
      padding: 10px 16px;
      background: var(--panel);
      border: 1px solid var(--border);
      border-radius: 10px;
      font-family: var(--mono);
      font-size: 0.78rem;
      letter-spacing: 0.08em;
      text-transform: uppercase;
      color: var(--muted);
    }

    .telemetry-group {
      display: flex;
      align-items: center;
      gap: 14px;
      flex-wrap: wrap;
    }

    .pulse-dot {
      display: inline-block;
      width: 8px;
      height: 8px;
      border-radius: 50%;
      background: var(--accent);
      box-shadow: 0 0 10px var(--accent);
      margin-right: 6px;
      animation: pulse 1.8s ease-in-out infinite;
    }

    @keyframes pulse {
      0%, 100% { opacity: 1; transform: scale(1); }
      50% { opacity: 0.45; transform: scale(0.85); }
    }

    .uplink-pill {
      padding: 3px 9px;
      border-radius: 999px;
      font-size: 0.7rem;
      border: 1px solid var(--border-hi);
      color: var(--cyan);
      background: rgba(56, 189, 248, 0.1);
    }

    .uplink-pill.offline {
      color: var(--accent);
      border-color: rgba(245, 197, 24, 0.45);
      background: var(--accent-dim);
    }

    .sound-btn {
      background: #0a0d13;
      color: var(--muted);
      border: 1px solid var(--border);
      border-radius: 6px;
      padding: 4px 10px;
      font-family: var(--mono);
      font-size: 0.72rem;
      cursor: pointer;
    }

    .sound-btn.on {
      color: var(--accent);
      border-color: var(--accent);
      background: var(--accent-dim);
    }

    .hud-panel {
      position: relative;
      background: var(--panel);
      border: 1px solid var(--border);
      border-radius: 14px;
      padding: 24px;
      box-shadow: 0 18px 48px rgba(0, 0, 0, 0.55);
    }

    .hero {
      text-align: center;
      margin-bottom: 20px;
    }

    .bat-emblem {
      width: 154px;
      height: auto;
      fill: var(--accent);
      filter: drop-shadow(0 0 16px var(--accent-glow));
      margin-bottom: 8px;
    }

    .hero h1 {
      font-family: var(--mono);
      font-size: 1.55rem;
      letter-spacing: 0.28em;
      text-transform: uppercase;
    }

    .hero .tagline {
      margin-top: 6px;
      font-family: var(--mono);
      font-size: 0.78rem;
      letter-spacing: 0.14em;
      color: var(--muted);
    }

    .modes {
      display: flex;
      justify-content: center;
      flex-wrap: wrap;
      gap: 8px;
      margin-bottom: 16px;
    }

    .mode-btn {
      background: #090c12;
      color: var(--muted);
      border: 1px solid var(--border);
      padding: 7px 14px;
      border-radius: 999px;
      font-family: var(--mono);
      font-size: 0.76rem;
      letter-spacing: 0.08em;
      text-transform: uppercase;
      cursor: pointer;
    }

    .mode-btn.active {
      background: var(--accent);
      color: #050609;
      border-color: var(--accent);
      font-weight: 800;
      box-shadow: 0 0 16px var(--accent-glow);
    }

    .search-form {
      display: flex;
      gap: 10px;
    }

    .input-wrap {
      position: relative;
      flex: 1;
      display: flex;
      align-items: center;
    }

    .prompt-prefix {
      position: absolute;
      left: 14px;
      font-family: var(--mono);
      font-weight: 700;
      color: var(--accent);
      pointer-events: none;
    }

    .search-input {
      width: 100%;
      padding: 15px 110px 15px 38px;
      border-radius: 10px;
      border: 1px solid var(--border-hi);
      background: #070a10;
      color: var(--text);
      font-size: 1rem;
      font-family: var(--mono);
      outline: none;
    }

    .search-input:focus {
      border-color: var(--accent);
      box-shadow: 0 0 0 3px rgba(245, 197, 24, 0.18);
    }

    .bang-badge {
      position: absolute;
      right: 12px;
      font-family: var(--mono);
      font-size: 0.7rem;
      padding: 3px 8px;
      border-radius: 999px;
      background: var(--accent-dim);
      color: var(--accent);
      border: 1px solid rgba(245, 197, 24, 0.35);
      display: none;
    }

    .bang-badge.visible { display: inline-block; }

    .search-btn {
      padding: 0 24px;
      border-radius: 10px;
      border: none;
      background: var(--accent);
      color: #050609;
      font-family: var(--mono);
      font-weight: 800;
      font-size: 0.88rem;
      letter-spacing: 0.1em;
      text-transform: uppercase;
      cursor: pointer;
    }

    .operators {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      gap: 7px;
      margin-top: 12px;
    }

    .op-label {
      font-family: var(--mono);
      font-size: 0.72rem;
      color: var(--muted);
      text-transform: uppercase;
    }

    .op-chip {
      background: #0a0e16;
      border: 1px solid var(--border);
      color: #b7c4d8;
      padding: 4px 10px;
      border-radius: 6px;
      font-family: var(--mono);
      font-size: 0.72rem;
      cursor: pointer;
    }

    .op-chip:hover {
      border-color: var(--cyan);
      color: var(--cyan);
    }

    .options-bar {
      display: flex;
      flex-wrap: wrap;
      justify-content: space-between;
      align-items: center;
      gap: 12px;
      margin-top: 14px;
      padding-top: 12px;
      border-top: 1px solid var(--border);
      font-family: var(--mono);
      font-size: 0.76rem;
      color: var(--muted);
    }

    .options-bar label {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      cursor: pointer;
    }

    .grid-2 {
      display: grid;
      grid-template-columns: 1.35fr 0.65fr;
      gap: 16px;
    }

    @media (max-width: 860px) {
      .grid-2 { grid-template-columns: 1fr; }
      .search-form { flex-direction: column; }
      .search-btn { padding: 13px 20px; }
    }

    .section-head {
      display: flex;
      flex-wrap: wrap;
      justify-content: space-between;
      align-items: center;
      gap: 10px;
      margin-bottom: 12px;
    }

    .section-title {
      font-family: var(--mono);
      font-size: 0.84rem;
      letter-spacing: 0.14em;
      text-transform: uppercase;
      color: var(--accent);
    }

    .head-actions {
      display: flex;
      gap: 6px;
      flex-wrap: wrap;
      align-items: center;
    }

    .mini-input {
      background: #070a10;
      border: 1px solid var(--border);
      color: var(--text);
      padding: 5px 10px;
      border-radius: 6px;
      font-family: var(--mono);
      font-size: 0.75rem;
      outline: none;
    }

    .mini-btn {
      background: #090c12;
      border: 1px solid var(--border);
      color: var(--muted);
      padding: 5px 10px;
      border-radius: 6px;
      font-family: var(--mono);
      font-size: 0.72rem;
      cursor: pointer;
    }

    .mini-btn:hover {
      border-color: var(--accent);
      color: var(--text);
    }

    .mini-btn.danger:hover {
      border-color: var(--danger);
      color: var(--danger);
    }

    .log-list, .bookmark-list {
      list-style: none;
      display: grid;
      gap: 8px;
      max-height: 280px;
      overflow-y: auto;
    }

    .log-item {
      display: grid;
      grid-template-columns: 1fr auto;
      gap: 10px;
      align-items: center;
      padding: 10px 12px;
      border-radius: 8px;
      background: #0b1019;
      border: 1px solid #1b2333;
    }

    .log-link {
      display: block;
      color: var(--text);
      text-decoration: none;
      font-size: 0.9rem;
      overflow: hidden;
      text-overflow: ellipsis;
      white-space: nowrap;
    }

    .log-link:hover { color: var(--accent); }

    .log-meta {
      font-family: var(--mono);
      font-size: 0.7rem;
      color: var(--muted);
      margin-top: 2px;
    }

    .log-btns { display: flex; gap: 5px; }

    .bookmark-item {
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 8px;
      padding: 8px 10px;
      background: #0b1019;
      border: 1px solid #1b2333;
      border-radius: 8px;
      font-size: 0.85rem;
    }

    .bookmark-item a {
      color: var(--text);
      text-decoration: none;
      overflow: hidden;
      text-overflow: ellipsis;
      white-space: nowrap;
    }

    .add-bm-form {
      display: grid;
      gap: 7px;
      margin-top: 12px;
      padding-top: 10px;
      border-top: 1px solid var(--border);
    }

    .stats-grid {
      display: grid;
      grid-template-columns: repeat(2, 1fr);
      gap: 8px;
      margin-bottom: 14px;
    }

    .stat-box {
      background: #090d14;
      border: 1px solid #1b2333;
      border-radius: 8px;
      padding: 10px;
      text-align: center;
    }

    .stat-val {
      font-family: var(--mono);
      font-size: 1.25rem;
      font-weight: 800;
      color: var(--accent);
    }

    .stat-lbl {
      font-family: var(--mono);
      font-size: 0.66rem;
      text-transform: uppercase;
      color: var(--muted);
      margin-top: 2px;
    }

    .empty-msg {
      color: var(--muted);
      font-family: var(--mono);
      font-size: 0.8rem;
      padding: 8px 0;
    }

    .toast {
      position: fixed;
      bottom: 20px;
      right: 20px;
      z-index: 10;
      background: var(--panel-solid);
      border: 1px solid var(--accent);
      color: var(--text);
      padding: 10px 16px;
      border-radius: 8px;
      font-family: var(--mono);
      font-size: 0.78rem;
      opacity: 0;
      transform: translateY(10px);
      pointer-events: none;
      transition: all 0.2s ease;
    }

    .toast.show { opacity: 1; transform: translateY(0); }
  </style>
</head>
<body>
  <canvas id="bgCanvas"></canvas>
  <div class="scanlines"></div>

  <div class="shell">
    <header class="telemetry">
      <div class="telemetry-group">
        <span><span class="pulse-dot"></span>BATCOMPUTER v2.5 // PHP LINK</span>
        <span id="uplinkStatus" class="uplink-pill">PHP SYNC: READY</span>
        <span id="sessionTimer">UPTIME 00:00:00</span>
      </div>
      <div class="telemetry-group">
        <span id="clock">--:--:--</span>
        <button type="button" id="soundToggle" class="sound-btn on">SFX: ON</button>
      </div>
    </header>

    <main class="hud-panel">
      <div class="hero">
        <svg class="bat-emblem" viewBox="0 0 200 76" aria-hidden="true">
          <path d="M100 10 L108 24 L118 14 C122 30 144 36 196 14 C182 32 174 44 176 58 C154 46 138 48 124 62 C116 52 108 54 100 70 C92 54 84 52 76 62 C62 48 46 46 24 58 C26 44 18 32 4 14 C56 36 78 30 82 14 L92 24 Z"/>
        </svg>
        <h1>Batcomputer</h1>
        <p class="tagline">Direct Google Search + PHP Server Log Relay</p>
      </div>

      <div class="modes" id="modeBar">
        <button type="button" class="mode-btn active" data-mode="all">All</button>
        <button type="button" class="mode-btn" data-mode="images">Images</button>
        <button type="button" class="mode-btn" data-mode="videos">Videos</button>
        <button type="button" class="mode-btn" data-mode="news">News</button>
        <button type="button" class="mode-btn" data-mode="web">Classic Web</button>
        <button type="button" class="mode-btn" data-mode="maps">Maps</button>
      </div>

      <form class="search-form" id="searchForm">
        <div class="input-wrap">
          <span class="prompt-prefix">&gt;_</span>
          <input
            type="text"
            id="searchInput"
            class="search-input"
            placeholder="Search Google or use !yt, !w, !gh, !r, !maps..."
            autocomplete="off"
            autofocus
          />
          <span id="bangBadge" class="bang-badge">TARGET</span>
        </div>
        <button type="submit" class="search-btn">Transmit</button>
      </form>

      <div class="operators" id="operatorBar">
        <span class="op-label">Operators:</span>
        <button type="button" class="op-chip" data-insert='""'>Exact ""</button>
        <button type="button" class="op-chip" data-insert="site:">site:</button>
        <button type="button" class="op-chip" data-insert="filetype:pdf ">PDF</button>
        <button type="button" class="op-chip" data-insert="intitle:">intitle:</button>
        <button type="button" class="op-chip" data-insert="-">Exclude -</button>
      </div>

      <div class="options-bar">
        <div style="display:flex; gap:16px; flex-wrap:wrap;">
          <label><input type="checkbox" id="newTabToggle" checked /> Open in new tab</label>
          <label><input type="checkbox" id="sendPhpToggle" checked /> Send data to PHP server</label>
        </div>
        <div>Shortcuts: <kbd>/</kbd> Focus &nbsp;|&nbsp; <kbd>Esc</kbd> Clear</div>
      </div>
    </main>

    <div class="grid-2">
      <section class="hud-panel">
        <div class="section-head">
          <h2 class="section-title">Server &amp; Session Logs</h2>
          <div class="head-actions">
            <input type="text" id="logFilter" class="mini-input" placeholder="Filter logs..." />
            <button type="button" id="refreshBtn" class="mini-btn">Sync PHP</button>
            <button type="button" id="exportBtn" class="mini-btn">Export JSON</button>
            <button type="button" id="clearLogsBtn" class="mini-btn danger">Purge</button>
          </div>
        </div>
        <ul class="log-list" id="logList">
          <li class="empty-msg">No queries logged yet.</li>
        </ul>
      </section>

      <section class="hud-panel">
        <div class="section-head">
          <h2 class="section-title">Telemetry Stats</h2>
        </div>
        <div class="stats-grid">
          <div class="stat-box">
            <div class="stat-val" id="totalSearches">0</div>
            <div class="stat-lbl">Stored Queries</div>
          </div>
          <div class="stat-box">
            <div class="stat-val" id="sessionSearches">0</div>
            <div class="stat-lbl">Session Sent</div>
          </div>
        </div>

        <div class="section-head">
          <h2 class="section-title">Pinned Intel</h2>
        </div>
        <ul class="bookmark-list" id="bookmarkList"></ul>

        <form class="add-bm-form" id="addBookmarkForm">
          <input type="text" id="bmTitle" class="mini-input" placeholder="Bookmark label..." required />
          <input type="url" id="bmUrl" class="mini-input" placeholder="https://example.com" required />
          <button type="submit" class="mini-btn" style="color:var(--accent); border-color:var(--accent);">+ Pin via PHP</button>
        </form>
      </section>
    </div>
  </div>

  <div id="toast" class="toast"></div>

  <script>
    const INITIAL_SERVER_DATA = <?= json_encode([
        "logs" => $initialStore["logs"],
        "bookmarks" => $initialStore["bookmarks"],
    ], JSON_UNESCAPED_SLASHES) ?>;

    const LOCAL_FALLBACK_KEY = "batcomputer_php_fallback_v1";

    const BANGS = {
      "!w": { label: "WIKIPEDIA", build: (q) => `https://en.wikipedia.org/wiki/Special:Search?search=${encodeURIComponent(q)}` },
      "!yt": { label: "YOUTUBE", build: (q) => `https://www.youtube.com/results?search_query=${encodeURIComponent(q)}` },
      "!gh": { label: "GITHUB", build: (q) => `https://github.com/search?q=${encodeURIComponent(q)}` },
      "!r": { label: "REDDIT", build: (q) => `https://www.reddit.com/search/?q=${encodeURIComponent(q)}` },
      "!maps": { label: "GOOGLE MAPS", build: (q) => `https://www.google.com/maps/search/${encodeURIComponent(q)}` },
      "!img": { label: "GOOGLE IMAGES", build: (q) => `https://www.google.com/search?tbm=isch&q=${encodeURIComponent(q)}` },
      "!vid": { label: "GOOGLE VIDEOS", build: (q) => `https://www.google.com/search?tbm=vid&q=${encodeURIComponent(q)}` },
      "!news": { label: "GOOGLE NEWS", build: (q) => `https://www.google.com/search?tbm=nws&q=${encodeURIComponent(q)}` }
    };

    let currentMode = "all";
    let sessionCount = 0;
    let startTime = Date.now();
    let soundEnabled = true;
    let phpReachable = true;

    let logs = Array.isArray(INITIAL_SERVER_DATA.logs) ? INITIAL_SERVER_DATA.logs : [];
    let bookmarks = Array.isArray(INITIAL_SERVER_DATA.bookmarks) ? INITIAL_SERVER_DATA.bookmarks : [];

    // Elements
    const clockEl = document.getElementById("clock");
    const sessionTimerEl = document.getElementById("sessionTimer");
    const uplinkStatusEl = document.getElementById("uplinkStatus");
    const soundToggleBtn = document.getElementById("soundToggle");
    const modeBar = document.getElementById("modeBar");
    const searchForm = document.getElementById("searchForm");
    const searchInput = document.getElementById("searchInput");
    const bangBadge = document.getElementById("bangBadge");
    const operatorBar = document.getElementById("operatorBar");
    const newTabToggle = document.getElementById("newTabToggle");
    const sendPhpToggle = document.getElementById("sendPhpToggle");
    const logFilter = document.getElementById("logFilter");
    const refreshBtn = document.getElementById("refreshBtn");
    const exportBtn = document.getElementById("exportBtn");
    const clearLogsBtn = document.getElementById("clearLogsBtn");
    const logList = document.getElementById("logList");
    const totalSearchesEl = document.getElementById("totalSearches");
    const sessionSearchesEl = document.getElementById("sessionSearches");
    const bookmarkList = document.getElementById("bookmarkList");
    const addBookmarkForm = document.getElementById("addBookmarkForm");
    const bmTitle = document.getElementById("bmTitle");
    const bmUrl = document.getElementById("bmUrl");
    const toastEl = document.getElementById("toast");

    let toastTimer = null;
    function showToast(msg) {
      toastEl.textContent = msg;
      toastEl.classList.add("show");
      clearTimeout(toastTimer);
      toastTimer = setTimeout(() => toastEl.classList.remove("show"), 2200);
    }

    function escapeHtml(str) {
      return String(str)
        .replaceAll("&", "&amp;")
        .replaceAll("<", "&lt;")
        .replaceAll(">", "&gt;")
        .replaceAll('"', "&quot;");
    }

    let audioCtx = null;
    function beep(freq = 640, duration = 0.04) {
      if (!soundEnabled) return;
      try {
        if (!audioCtx) audioCtx = new (window.AudioContext || window.webkitAudioContext)();
        const osc = audioCtx.createOscillator();
        const gain = audioCtx.createGain();
        osc.frequency.value = freq;
        gain.gain.value = 0.025;
        osc.connect(gain);
        gain.connect(audioCtx.destination);
        osc.start();
        osc.stop(audioCtx.currentTime + duration);
      } catch {}
    }

    function setUplinkBadge(online, text) {
      phpReachable = online;
      uplinkStatusEl.textContent = text;
      uplinkStatusEl.classList.toggle("offline", !online);
    }

    function saveFallback() {
      try {
        localStorage.setItem(LOCAL_FALLBACK_KEY, JSON.stringify({ logs, bookmarks }));
      } catch {}
    }

    // Send JSON payload directly to PHP endpoint
    async function postToPhp(payload) {
      try {
        const res = await fetch(window.location.href, {
          method: "POST",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify(payload)
        });
        const data = await res.json();
        if (!res.ok || !data.ok) {
          throw new Error(data.error || "PHP request failed");
        }
        setUplinkBadge(true, "PHP SYNC: ONLINE");
        return data;
      } catch {
        setUplinkBadge(false, "PHP OFFLINE (LOCAL)");
        saveFallback();
        return null;
      }
    }

    function updateClocks() {
      clockEl.textContent = new Date().toLocaleTimeString();
      const elapsed = Math.floor((Date.now() - startTime) / 1000);
      const hh = String(Math.floor(elapsed / 3600)).padStart(2, "0");
      const mm = String(Math.floor((elapsed % 3600) / 60)).padStart(2, "0");
      const ss = String(elapsed % 60).padStart(2, "0");
      sessionTimerEl.textContent = `UPTIME ${hh}:${mm}:${ss}`;
    }

    function resolveTarget(rawQuery) {
      const trimmed = rawQuery.trim();
      const firstSpace = trimmed.indexOf(" ");
      const maybeBang = (firstSpace === -1 ? trimmed : trimmed.slice(0, firstSpace)).toLowerCase();

      if (BANGS[maybeBang]) {
        const rest = firstSpace === -1 ? "" : trimmed.slice(firstSpace + 1).trim();
        return {
          engine: BANGS[maybeBang].label,
          displayQuery: rest || maybeBang,
          url: BANGS[maybeBang].build(rest || "")
        };
      }

      if (currentMode === "maps") {
        return {
          engine: "GOOGLE MAPS",
          displayQuery: trimmed,
          url: `https://www.google.com/maps/search/${encodeURIComponent(trimmed)}`
        };
      }

      const url = new URL("https://www.google.com/search");
      url.searchParams.set("q", trimmed);
      if (currentMode === "images") url.searchParams.set("tbm", "isch");
      if (currentMode === "videos") url.searchParams.set("tbm", "vid");
      if (currentMode === "news") url.searchParams.set("tbm", "nws");
      if (currentMode === "web") url.searchParams.set("udm", "14");

      return {
        engine: `GOOGLE ${currentMode.toUpperCase()}`,
        displayQuery: trimmed,
        url: url.toString()
      };
    }

    function updateBangBadge() {
      const token = searchInput.value.trimStart().split(/\s+/)[0].toLowerCase();
      if (BANGS[token]) {
        bangBadge.textContent = BANGS[token].label;
        bangBadge.classList.add("visible");
      } else {
        bangBadge.classList.remove("visible");
      }
    }

    function renderLogs() {
      totalSearchesEl.textContent = String(logs.length);
      sessionSearchesEl.textContent = String(sessionCount);

      const filterText = logFilter.value.trim().toLowerCase();
      const filtered = logs.filter(
        (item) =>
          String(item.query || "").toLowerCase().includes(filterText) ||
          String(item.engine || "").toLowerCase().includes(filterText)
      );

      if (filtered.length === 0) {
        logList.innerHTML = `<li class="empty-msg">${logs.length === 0 ? "No queries logged yet." : "No logs match filter."}</li>`;
        return;
      }

      logList.innerHTML = filtered
        .slice(0, 30)
        .map(
          (item) => `
          <li class="log-item">
            <div>
              <a class="log-link" href="${escapeHtml(item.url)}" target="_blank" rel="noopener noreferrer">${escapeHtml(item.query)}</a>
              <div class="log-meta">${escapeHtml(item.engine)} • ${escapeHtml(item.time || "")}</div>
            </div>
            <div class="log-btns">
              <button type="button" class="mini-btn" data-copy="${escapeHtml(item.url)}">Copy</button>
              <button type="button" class="mini-btn danger" data-del="${escapeHtml(item.id)}">×</button>
            </div>
          </li>`
        )
        .join("");
    }

    function renderBookmarks() {
      if (bookmarks.length === 0) {
        bookmarkList.innerHTML = '<li class="empty-msg">No pinned links.</li>';
        return;
      }
      bookmarkList.innerHTML = bookmarks
        .map(
          (bm) => `
          <li class="bookmark-item">
            <a href="${escapeHtml(bm.url)}" target="_blank" rel="noopener noreferrer">${escapeHtml(bm.title)}</a>
            <button type="button" class="mini-btn danger" data-del-bm="${escapeHtml(bm.id)}">×</button>
          </li>`
        )
        .join("");
    }

    soundToggleBtn.addEventListener("click", () => {
      soundEnabled = !soundEnabled;
      soundToggleBtn.textContent = soundEnabled ? "SFX: ON" : "SFX: OFF";
      soundToggleBtn.classList.toggle("on", soundEnabled);
    });

    modeBar.addEventListener("click", (e) => {
      const btn = e.target.closest(".mode-btn");
      if (!btn) return;
      document.querySelectorAll(".mode-btn").forEach((b) => b.classList.remove("active"));
      btn.classList.add("active");
      currentMode = btn.dataset.mode;
      beep(520);
      searchInput.focus();
    });

    operatorBar.addEventListener("click", (e) => {
      const chip = e.target.closest(".op-chip");
      if (!chip) return;
      const snippet = chip.dataset.insert;
      const start = searchInput.selectionStart ?? searchInput.value.length;
      const before = searchInput.value.slice(0, start);
      const after = searchInput.value.slice(start);
      const spacer = before && !before.endsWith(" ") ? " " : "";
      searchInput.value = before + spacer + snippet + after;
      searchInput.focus();
      beep(620);
    });

    searchInput.addEventListener("input", updateBangBadge);

    searchForm.addEventListener("submit", async (e) => {
      e.preventDefault();
      const raw = searchInput.value.trim();
      if (!raw) return;

      const target = resolveTarget(raw);
      sessionCount++;
      beep(880);

      const localEntry = {
        id: String(Date.now()),
        query: target.displayQuery,
        engine: target.engine,
        url: target.url,
        time: new Date().toLocaleTimeString()
      };

      if (sendPhpToggle.checked) {
        const res = await postToPhp({
          action: "log",
          query: target.displayQuery,
          engine: target.engine,
          url: target.url
        });
        if (res && Array.isArray(res.logs)) {
          logs = res.logs;
          showToast("Logged to PHP server");
        } else {
          logs.unshift(localEntry);
          saveFallback();
          showToast("Saved locally (PHP unreachable)");
        }
      } else {
        logs.unshift(localEntry);
        saveFallback();
        showToast("Launched (PHP relay off)");
      }

      renderLogs();

      if (newTabToggle.checked) {
        window.open(target.url, "_blank", "noopener,noreferrer");
      } else {
        window.location.href = target.url;
      }

      searchInput.value = "";
      updateBangBadge();
    });

    logFilter.addEventListener("input", renderLogs);

    refreshBtn.addEventListener("click", async () => {
      const res = await postToPhp({ action: "sync" });
      if (res) {
        logs = res.logs || [];
        bookmarks = res.bookmarks || [];
        renderLogs();
        renderBookmarks();
        showToast("Synced with PHP server");
      }
    });

    logList.addEventListener("click", async (e) => {
      const copyBtn = e.target.closest("[data-copy]");
      if (copyBtn) {
        navigator.clipboard?.writeText(copyBtn.dataset.copy);
        showToast("Copied URL");
        return;
      }
      const delBtn = e.target.closest("[data-del]");
      if (delBtn) {
        const id = delBtn.dataset.del;
        logs = logs.filter((item) => String(item.id) !== id);
        renderLogs();
        if (sendPhpToggle.checked) {
          const res = await postToPhp({ action: "delete_log", id });
          if (res?.logs) {
            logs = res.logs;
            renderLogs();
          }
        } else {
          saveFallback();
        }
      }
    });

    exportBtn.addEventListener("click", () => {
      const blob = new Blob([JSON.stringify(logs, null, 2)], { type: "application/json" });
      const url = URL.createObjectURL(blob);
      const a = document.createElement("a");
      a.href = url;
      a.download = "batcomputer-server-logs.json";
      a.click();
      URL.revokeObjectURL(url);
      showToast("Exported logs JSON");
    });

    clearLogsBtn.addEventListener("click", async () => {
      logs = [];
      renderLogs();
      if (sendPhpToggle.checked) {
        await postToPhp({ action: "clear_logs" });
      }
      saveFallback();
      showToast("Logs cleared");
    });

    addBookmarkForm.addEventListener("submit", async (e) => {
      e.preventDefault();
      const title = bmTitle.value.trim();
      const url = bmUrl.value.trim();
      if (!title || !url) return;

      const bm = { id: String(Date.now()), title, url };
      bookmarks.push(bm);
      renderBookmarks();
      bmTitle.value = "";
      bmUrl.value = "";

      if (sendPhpToggle.checked) {
        const res = await postToPhp({ action: "add_bookmark", title, url });
        if (res?.bookmarks) {
          bookmarks = res.bookmarks;
          renderBookmarks();
        }
      } else {
        saveFallback();
      }
      showToast("Bookmark saved");
    });

    bookmarkList.addEventListener("click", async (e) => {
      const delBtn = e.target.closest("[data-del-bm]");
      if (!delBtn) return;
      const id = delBtn.dataset.delBm;
      bookmarks = bookmarks.filter((b) => String(b.id) !== id);
      renderBookmarks();
      if (sendPhpToggle.checked) {
        const res = await postToPhp({ action: "delete_bookmark", id });
        if (res?.bookmarks) {
          bookmarks = res.bookmarks;
          renderBookmarks();
        }
      } else {
        saveFallback();
      }
    });

    document.addEventListener("keydown", (e) => {
      const tag = document.activeElement?.tagName;
      if ((e.key === "/" && tag !== "INPUT" && tag !== "TEXTAREA") || ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === "k")) {
        e.preventDefault();
        searchInput.focus();
      } else if (e.key === "Escape" && document.activeElement === searchInput) {
        searchInput.value = "";
        updateBangBadge();
      }
    });

    // Background radar grid
    const canvas = document.getElementById("bgCanvas");
    const ctx = canvas.getContext("2d");
    let angle = 0;

    function resizeCanvas() {
      canvas.width = window.innerWidth;
      canvas.height = window.innerHeight;
    }

    function drawBg() {
      const w = canvas.width;
      const h = canvas.height;
      ctx.clearRect(0, 0, w, h);

      ctx.strokeStyle = "rgba(56, 70, 97, 0.16)";
      ctx.lineWidth = 1;
      const step = 48;
      ctx.beginPath();
      for (let x = 0; x < w; x += step) { ctx.moveTo(x, 0); ctx.lineTo(x, h); }
      for (let y = 0; y < h; y += step) { ctx.moveTo(0, y); ctx.lineTo(w, y); }
      ctx.stroke();

      const cx = w / 2;
      const cy = h * 0.28;
      const radius = Math.min(w, h) * 0.55;
      const grad = ctx.createRadialGradient(cx, cy, 0, cx, cy, radius);
      grad.addColorStop(0, "rgba(245, 197, 24, 0.08)");
      grad.addColorStop(1, "rgba(245, 197, 24, 0)");
      ctx.fillStyle = grad;
      ctx.beginPath();
      ctx.moveTo(cx, cy);
      ctx.arc(cx, cy, radius, angle, angle + 0.35);
      ctx.closePath();
      ctx.fill();

      angle += 0.008;
      requestAnimationFrame(drawBg);
    }

    // Check if opened via file:// (no PHP interpreter)
    if (window.location.protocol === "file:") {
      setUplinkBadge(false, "FILE:// MODE (NO PHP)");
      try {
        const fb = JSON.parse(localStorage.getItem(LOCAL_FALLBACK_KEY) || "null");
        if (fb) {
          if (Array.isArray(fb.logs)) logs = fb.logs;
          if (Array.isArray(fb.bookmarks)) bookmarks = fb.bookmarks;
        }
      } catch {}
    }

    resizeCanvas();
    window.addEventListener("resize", resizeCanvas);
    drawBg();
    setInterval(updateClocks, 1000);
    updateClocks();
    renderLogs();
    renderBookmarks();
  </script>
</body>
</html>

*/

// This code should be execute in xampp folder and also apache and my sql should be start.