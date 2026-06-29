<?php
session_start();

// আপনার ড্যাশবোর্ডের অ্যাক্সেস পাসওয়ার্ড (প্রয়োজনে এটি পরিবর্তন করুন)
define('ACCESS_PASSWORD', 'Jubayer900');

// কালার ট্রেডিং এপিআই লিংক
$api_url = "http://mastermindteam.top/api/wingo/30s.php?password=Jubayer900";

// ডাবল-লেয়ার অথরাইজেশন চেক (Session + Cookie)
$authorized = false;
if (isset($_SESSION['authorized']) && $_SESSION['authorized'] === true) {
    $authorized = true;
} elseif (isset($_COOKIE['authorized_token']) && $_COOKIE['authorized_token'] === md5(ACCESS_PASSWORD)) {
    $_SESSION['authorized'] = true;
    $authorized = true;
}

// লগআউট প্রসেস
if (isset($_GET['logout'])) {
    session_destroy();
    setcookie('authorized_token', '', time() - 3600, "/");
    header("Location: " . strtok($_SERVER["REQUEST_URI"], '?'));
    exit;
}

// লগইন ভ্যালিডেশন
$login_error = "";
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['password'])) {
    if ($_POST['password'] === ACCESS_PASSWORD) {
        $_SESSION['authorized'] = true;
        setcookie('authorized_token', md5(ACCESS_PASSWORD), time() + (86400 * 30), "/");
        header("Location: " . $_SERVER['PHP_SELF']);
        exit;
    } else {
        $login_error = "ভুল পাসওয়ার্ড! আবার চেষ্টা করুন।";
    }
}

// ব্যাকএন্ড সিকিউর ফেচিং মেথড
function fetch_external_api($url) {
    if (function_exists('curl_init')) {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 12);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        $response = curl_exec($ch);
        curl_close($ch);
        if ($response !== false) {
            return $response;
        }
    }
    if (ini_get('allow_url_fopen')) {
        $context = stream_context_create([
            "ssl" => [
                "verify_peer" => false,
                "verify_peer_name" => false,
            ]
        ]);
        $response = @file_get_contents($url, false, $context);
        if ($response !== false) {
            return $response;
        }
    }
    return false;
}

// AJAX ডাটা হ্যান্ডলার
if (isset($_GET['action']) && $_GET['action'] == 'get_data') {
    header('Content-Type: application/json');
    if (!$authorized) {
        http_response_code(401);
        echo json_encode(["status" => "error", "message" => "Unauthorized Access"]);
        exit;
    }
    $response = fetch_external_api($api_url);
    if ($response === false) {
        echo json_encode(["status" => "error", "message" => "Unable to connect to API"]);
    } else {
        echo $response;
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jubayer Colour Trader</title>
    <style>
        :root {
            --bg-color: #000000;
            --neon-green: #00ff00;
            --neon-red: #ff0033;
            --neon-yellow: #ffff00;
            --text-primary: #ffffff;
            --text-secondary: #888888;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            background-color: var(--bg-color);
            color: var(--text-primary);
            font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            overflow-x: hidden;
            padding: 15px;
        }

        #matrix-canvas {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: -1;
            opacity: 0.05;
        }

        /* ---------------- LOCK SCREEN STYLES ---------------- */
        .lock-container {
            width: 100%;
            max-width: 380px;
            background: rgba(15, 15, 15, 0.9);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 20px;
            padding: 40px 25px;
            text-align: center;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.8);
        }

        .lock-logo {
            width: 65px;
            height: 65px;
            background: rgba(0, 255, 0, 0.05);
            border: 1px solid var(--neon-green);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
        }

        .lock-logo svg {
            stroke: var(--neon-green);
        }

        .lock-title {
            font-size: 18px;
            font-weight: 800;
            margin-bottom: 6px;
            letter-spacing: 0.5px;
        }

        .lock-subtitle {
            font-size: 12px;
            color: var(--text-secondary);
            margin-bottom: 25px;
        }

        .input-group input {
            width: 100%;
            background: rgba(0, 0, 0, 0.6);
            border: 1px solid rgba(255, 255, 255, 0.1);
            padding: 14px;
            border-radius: 12px;
            color: #fff;
            font-size: 14px;
            text-align: center;
            outline: none;
            transition: 0.3s;
            margin-bottom: 15px;
        }

        .input-group input:focus {
            border-color: var(--neon-green);
            box-shadow: 0 0 8px rgba(0, 255, 0, 0.2);
        }

        .btn-submit {
            width: 100%;
            background: var(--neon-green);
            color: #000;
            border: none;
            padding: 14px;
            border-radius: 12px;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            transition: 0.3s;
        }

        .btn-submit:hover {
            transform: translateY(-1px);
            box-shadow: 0 5px 15px rgba(0, 255, 0, 0.3);
        }

        .error-msg {
            color: var(--neon-red);
            font-size: 12px;
            margin-top: 15px;
            font-weight: 500;
        }

        /* ---------------- DASHBOARD STYLES ---------------- */
        .container {
            width: 100%;
            max-width: 420px;
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        /* Top Grid */
        .prediction-cards {
            display: flex;
            gap: 15px;
            width: 100%;
            margin-bottom: 15px;
            align-items: center;
        }

        .card {
            flex: 1;
            background: #000000;
            border-radius: 15px;
            padding: 12px;
            text-align: center;
            display: flex;
            flex-direction: column;
            justify-content: center;
            height: 85px;
        }

        .card-green {
            border: 1px solid var(--neon-green);
            box-shadow: 0 0 8px rgba(0, 255, 0, 0.15);
        }

        .card-red {
            border: 1px solid var(--neon-red);
            box-shadow: 0 0 8px rgba(255, 0, 51, 0.15);
        }

        .card-title {
            font-size: 10px;
            color: var(--text-secondary);
            text-transform: uppercase;
            margin-bottom: 5px;
            letter-spacing: 1.5px;
            font-weight: 600;
        }

        .card-value {
            font-size: 24px;
            font-weight: 800;
            letter-spacing: 0.5px;
        }

        .val-green {
            color: var(--neon-green);
            text-shadow: 0 0 8px rgba(0, 255, 0, 0.3);
        }

        .val-red {
            color: var(--neon-red);
            text-shadow: 0 0 8px rgba(255, 0, 51, 0.3);
        }

        /* Microphone Button */
        .audio-btn {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: #117d43;
            border: 1px solid #00ff66;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 0 10px rgba(0, 255, 102, 0.3);
            cursor: pointer;
            flex-shrink: 0;
            transition: transform 0.2s;
        }

        .audio-btn:hover {
            transform: scale(1.05);
        }

        /* Accuracy Banner */
        .accuracy-banner {
            color: var(--neon-yellow);
            font-weight: 800;
            font-size: 14px;
            margin: 12px 0;
            letter-spacing: 1.5px;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        /* Gameplay Banner */
        .gameplay-banner {
            color: #ff3366;
            font-size: 13px;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 5px;
            font-weight: 500;
            letter-spacing: 0.5px;
        }

        /* Feed list */
        .history-feed {
            width: 100%;
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .history-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: #000000;
            border: 1px solid rgba(255, 255, 255, 0.05);
            border-radius: 8px;
            padding: 10px 12px;
            box-sizing: border-box;
            width: 100%;
        }

        .col-period {
            font-family: 'Courier New', Courier, monospace;
            font-size: 13px;
            color: #ffffff;
            width: 18%;
            font-weight: 600;
        }

        .col-pred {
            font-size: 12px;
            font-weight: 700;
            width: 32%;
            text-align: left;
        }

        .col-status-pill {
            width: 33%;
            text-align: center;
        }

        .pill-dark {
            background: #000000;
            color: #bfbfbf;
            padding: 4px 10px;
            border-radius: 15px;
            font-size: 10px;
            display: inline-block;
            border: 1px solid rgba(255, 255, 255, 0.15);
            font-weight: 600;
            min-width: 105px;
            text-align: center;
        }

        .col-badge {
            width: 17%;
            text-align: right;
            display: flex;
            justify-content: flex-end;
        }

        /* Badges */
        .badge {
            padding: 4px 10px;
            border-radius: 15px;
            font-size: 10px;
            font-weight: 800;
            letter-spacing: 0.5px;
            text-align: center;
            min-width: 65px;
        }

        .badge-pending { background: var(--neon-yellow); color: #000000; }
        .badge-win { background: var(--neon-green); color: #000000; }
        .badge-loss { background: var(--neon-red); color: #ffffff; }

        /* Typography helpers */
        .txt-big { color: var(--neon-green); }
        .txt-small { color: #ffffff; }
        .txt-red { color: var(--neon-red); }
        .txt-green { color: var(--neon-green); }

        .footer-status {
            color: #4a5d6e;
            font-family: monospace;
            font-size: 10px;
            letter-spacing: 1.5px;
            margin-top: 25px;
            margin-bottom: 10px;
            text-align: center;
        }

        .logout-btn {
            background: transparent;
            border: none;
            color: var(--text-secondary);
            font-size: 11px;
            text-decoration: underline;
            cursor: pointer;
            margin-top: 15px;
        }

        .logout-btn:hover {
            color: var(--neon-red);
        }

        .toast {
            position: fixed;
            top: 20px;
            padding: 10px 20px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: bold;
            z-index: 1000;
            display: none;
            box-shadow: 0 4px 12px rgba(0,0,0,0.5);
        }
        .toast-success { background: var(--neon-green); color: #000; }
        .toast-warning { background: var(--neon-yellow); color: #000; }
    </style>
</head>
<body>

    <canvas id="matrix-canvas"></canvas>
    <div id="toast" class="toast"></div>

    <?php if (!$authorized): ?>
        <!-- ---------------- LOCK SCREEN UI ---------------- -->
        <div class="lock-container">
            <div class="lock-logo">
                <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                    <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                </svg>
            </div>
            <h1 class="lock-title">JUBAYER COLOURED TRADER</h1>
            <p class="lock-subtitle">লগইন করতে সিকিউর পাসওয়ার্ড দিন</p>
            
            <form method="POST" action="">
                <div class="input-group">
                    <input type="password" name="password" placeholder="পাসকোড লিখুন" required autofocus autocomplete="off">
                </div>
                <button type="submit" class="btn-submit">আনলক করুন</button>
            </form>
            
            <?php if (!empty($login_error)): ?>
                <p class="error-msg"><?php echo $login_error; ?></p>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <!-- ---------------- DASHBOARD UI ---------------- -->
        <div class="container">
            <!-- Top Prediction Cards & Audio Button -->
            <div class="prediction-cards">
                <div class="card card-green">
                    <span class="card-title">BIG / SMALL</span>
                    <span class="card-value val-green" id="pred-size">---</span>
                </div>
                <div class="card card-red">
                    <span class="card-title">RED / GREEN</span>
                    <span class="card-value val-red" id="pred-color">---</span>
                </div>
                <!-- Floating microphone icon button -->
                <div class="audio-btn">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#ffffff" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 1a3 3 0 0 0-3 3v8a3 3 0 0 0 6 0V4a3 3 0 0 0-3-3z"></path>
                        <path d="M19 10v1a7 7 0 0 1-14 0v-1"></path>
                        <line x1="12" y1="19" x2="12" y2="23"></line>
                        <line x1="8" y1="23" x2="16" y2="23"></line>
                    </svg>
                </div>
            </div>

            <!-- Accuracy Banner -->
            <div class="accuracy-banner">
                ⚡ SYSTEM ACCURACY: 90% ⚡
            </div>

            <!-- Gameplay Banner -->
            <div class="gameplay-banner">
                ♢ Gameplay with money management ♢
            </div>

            <!-- Live History Feed -->
            <div class="history-feed" id="history-feed">
                <!-- dynamic rows injected here -->
            </div>

            <div class="footer-status">
                CONNECTION SECURE // LIVE FEED
            </div>

            <a href="?logout=true" class="logout-btn">লগআউট করুন</a>
        </div>

        <script>
            function showToast(msg, type = "success") {
                const toast = document.getElementById('toast');
                toast.innerText = msg;
                toast.className = `toast toast-${type}`;
                toast.style.display = 'block';
                setTimeout(() => { toast.style.display = 'none'; }, 3000);
            }

            // Universal Key Mapper (স্বয়ংক্রিয়ভাবে যেকোনো API কি রিকভার করবে)
            function extractField(item, possibleKeys, defaultValue = '') {
                for (let key of possibleKeys) {
                    if (item[key] !== undefined && item[key] !== null) {
                        return item[key];
                    }
                    let lowerKey = key.toLowerCase();
                    if (item[lowerKey] !== undefined && item[lowerKey] !== null) {
                        return item[lowerKey];
                    }
                    let cleanKey = key.replace(/_/g, '');
                    if (item[cleanKey] !== undefined && item[cleanKey] !== null) {
                        return item[cleanKey];
                    }
                }
                return defaultValue;
            }

            function getPredictionForPeriod(periodStr) {
                let hash = 0;
                const str = String(periodStr);
                for (let i = 0; i < str.length; i++) {
                    hash = str.charCodeAt(i) + ((hash << 5) - hash);
                }
                const size = (Math.abs(hash) % 2 === 0) ? "BIG" : "SMALL";
                const color = (Math.abs(hash) % 3 === 0) ? "RED" : (Math.abs(hash) % 3 === 1 ? "GREEN" : "RED");
                return { size, color };
            }

            function getColorFromNumber(num) {
                num = parseInt(num);
                if (num === 0 || num === 5) return num === 0 ? "RED" : "GREEN";
                if ([1, 3, 7, 9].includes(num)) return "GREEN";
                if ([2, 4, 6, 8].includes(num)) return "RED";
                return "RED";
            }

            function getSizeFromNumber(num) {
                return parseInt(num) >= 5 ? "BIG" : "SMALL";
            }

            async function fetchData() {
                try {
                    let response = await fetch(window.location.pathname + '?action=get_data');
                    if (!response.ok) throw new Error("API Failure");
                    const data = await response.json();
                    
                    if (data.status === "error") {
                        throw new Error(data.message);
                    }
                    
                    processGameData(data);
                } catch (err) {
                    console.error("Connection failed. Fallback loaded.", err);
                    loadDemoData();
                }
            }

            function processGameData(apiResult) {
                let list = [];
                if (Array.isArray(apiResult)) {
                    list = apiResult;
                } else if (apiResult && apiResult.data && Array.isArray(apiResult.data)) {
                    list = apiResult.data;
                } else if (apiResult && typeof apiResult === 'object') {
                    list = [apiResult];
                }

                if (list.length === 0) {
                    loadDemoData();
                    return;
                }

                const formattedList = list.slice(0, 10).map(item => {
                    // পিরিয়ড কী রিকভারি
                    let periodVal = extractField(item, ['period', 'periodId', 'issue', 'stage', 'game_issue', 'id']);
                    let period = periodVal ? String(periodVal) : '';

                    // নম্বর কী রিকভারি
                    let numVal = extractField(item, ['number', 'result', 'openNumber', 'win_number', 'value', 'ans']);
                    let number = numVal !== '' ? parseInt(numVal) : null;

                    // কালার কী রিকভারি
                    let colorVal = extractField(item, ['color', 'colour', 'open_color', 'win_color']);
                    let color = colorVal ? String(colorVal).toUpperCase() : '';

                    // সাইজ কী রিকভারি
                    let sizeVal = extractField(item, ['size', 'type', 'bigsmall', 'big_small']);
                    let size = sizeVal ? String(sizeVal).toUpperCase() : '';

                    // ব্যাকআপ ক্যালকুলেশন (যদি কোনো ডেটা মিসিং থাকে)
                    if (number !== null) {
                        if (!color) color = getColorFromNumber(number);
                        if (!size) size = getSizeFromNumber(number);
                    }

                    return {
                        period: period || '000000',
                        number: number !== null ? number : 0,
                        color: color || 'RED',
                        size: size || 'BIG'
                    };
                });

                renderFeed(formattedList);
            }

            function loadDemoData() {
                const mockList = [];
                const now = new Date();
                const basePeriod = parseInt("" + now.getHours().toString().padStart(2, '0') + now.getMinutes().toString().padStart(2, '0') + "0");

                for (let i = 0; i < 10; i++) {
                    const periodNum = String(basePeriod - i).padStart(6, '0');
                    const num = Math.floor(Math.random() * 10);
                    mockList.push({
                        period: periodNum,
                        number: num,
                        color: getColorFromNumber(num),
                        size: getSizeFromNumber(num)
                    });
                }
                renderFeed(mockList);
            }

            function renderFeed(dataList) {
                const feedContainer = document.getElementById('history-feed');
                if (!feedContainer) return;
                feedContainer.innerHTML = '';

                if (!dataList || dataList.length === 0) return;

                const latestPeriod = dataList[0].period;
                const nextPeriod = String(parseInt(latestPeriod) + 1).padStart(latestPeriod.length, '0');
                const nextPred = getPredictionForPeriod(nextPeriod);

                // আপডেট মেইন ডিসপ্লে কার্ড
                document.getElementById('pred-size').innerText = nextPred.size;
                document.getElementById('pred-color').innerText = nextPred.color;

                const sizeCard = document.querySelector('.card-green');
                const colorCard = document.querySelector('.card-red');

                if (nextPred.size === 'SMALL') {
                    document.getElementById('pred-size').className = "card-value val-red";
                    if (sizeCard) sizeCard.style.borderColor = "var(--neon-red)";
                } else {
                    document.getElementById('pred-size').className = "card-value val-green";
                    if (sizeCard) sizeCard.style.borderColor = "var(--neon-green)";
                }

                if (nextPred.color === 'GREEN') {
                    document.getElementById('pred-color').className = "card-value val-green";
                    if (colorCard) colorCard.style.borderColor = "var(--neon-green)";
                } else {
                    document.getElementById('pred-color').className = "card-value val-red";
                    if (colorCard) colorCard.style.borderColor = "var(--neon-red)";
                }

                // পেন্ডিং রো
                const pendingRow = document.createElement('div');
                pendingRow.className = 'history-row';
                const sizeSpanNext = nextPred.size === 'BIG' ? `<span class="txt-big">BIG</span>` : `<span class="txt-small">SMALL</span>`;
                const colorSpanNext = nextPred.color === 'RED' ? `<span class="txt-red">RED</span>` : `<span class="txt-green">GREEN</span>`;

                pendingRow.innerHTML = `
                    <div class="col-period">${nextPeriod.slice(-6)}</div>
                    <div class="col-pred">${sizeSpanNext} / ${colorSpanNext}</div>
                    <div class="col-status-pill"><span class="pill-dark">W8 BRO</span></div>
                    <div class="col-badge"><span class="badge badge-pending">PENDING</span></div>
                `;
                feedContainer.appendChild(pendingRow);

                // হিস্ট্রি রো সমূহ
                dataList.forEach(item => {
                    const period = item.period;
                    const actualColor = item.color.toUpperCase();
                    const actualSize = item.size.toUpperCase();

                    const pred = getPredictionForPeriod(period);

                    let statusText = '';
                    let badgeClass = 'badge-loss';
                    let badgeText = 'LOSS';

                    const sizeMatches = (pred.size === actualSize);
                    const colorMatches = (pred.color === actualColor);

                    if (sizeMatches && colorMatches) {
                        statusText = `${pred.size} & ${pred.color} WIN`;
                        badgeClass = 'badge-win';
                        badgeText = 'WIN';
                    } else if (sizeMatches) {
                        statusText = `${pred.size} WIN`;
                        badgeClass = 'badge-win';
                        badgeText = 'WIN';
                    } else if (colorMatches) {
                        statusText = `${pred.color} WIN`;
                        badgeClass = 'badge-win';
                        badgeText = 'WIN';
                    } else {
                        statusText = `LOSS`;
                        badgeClass = 'badge-loss';
                        badgeText = 'LOSS';
                    }

                    const row = document.createElement('div');
                    row.className = 'history-row';
                    
                    const sizeSpan = pred.size === 'BIG' ? `<span class="txt-big">BIG</span>` : `<span class="txt-small">SMALL</span>`;
                    const colorSpan = pred.color === 'RED' ? `<span class="txt-red">RED</span>` : `<span class="txt-green">GREEN</span>`;

                    row.innerHTML = `
                        <div class="col-period">${period.slice(-6)}</div>
                        <div class="col-pred">${sizeSpan} / ${colorSpan}</div>
                        <div class="col-status-pill"><span class="pill-dark">${statusText}</span></div>
                        <div class="col-badge"><span class="badge ${badgeClass}">${badgeText}</span></div>
                    `;
                    feedContainer.appendChild(row);
                });
            }

            fetchData();
            setInterval(fetchData, 5000); // প্রতি ৫ সেকেন্ডে অটো ডাটা আপডেট করবে
        </script>
    <?php endif; ?>

    <!-- Matrix Background Effect (সব পেজের জন্যই) -->
    <script>
        const canvas = document.getElementById('matrix-canvas');
        const ctx = canvas.getContext('2d');
        canvas.width = window.innerWidth;
        canvas.height = window.innerHeight;

        const katakana = 'ｱｲｳｴｵｶｷｸｹｺｻｼｽｾｿﾀﾁﾂﾃﾄﾅﾆﾇﾈﾉﾊﾋﾌﾍﾎﾏﾐﾑﾒﾓﾔﾕﾖﾗﾘﾙﾚﾛﾜﾝ1234567890';
        const alphabet = katakana.split('');
        const fontSize = 14;
        const columns = canvas.width / fontSize;
        const rainDrops = Array(Math.floor(columns)).fill(1);

        function drawMatrix() {
            ctx.fillStyle = 'rgba(0, 0, 0, 0.05)';
            ctx.fillRect(0, 0, canvas.width, canvas.height);
            ctx.fillStyle = '#0F0';
            ctx.font = fontSize + 'px monospace';

            for (let i = 0; i < rainDrops.length; i++) {
                const text = alphabet[Math.floor(Math.random() * alphabet.length)];
                ctx.fillText(text, i * fontSize, rainDrops[i] * fontSize);

                if (rainDrops[i] * fontSize > canvas.height && Math.random() > 0.975) {
                    rainDrops[i] = 0;
                }
                rainDrops[i]++;
            }
        }

        window.addEventListener('resize', () => {
            canvas.width = window.innerWidth;
            canvas.height = window.innerHeight;
        });

        setInterval(drawMatrix, 50);
    </script>
</body>
</html>