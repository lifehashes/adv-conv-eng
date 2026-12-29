<?php
declare(strict_types=1);

include_once __DIR__ . '/../../priv/db_conf_laniakea.php';

function cupNormKey(string $name): string
{
    $value = trim($name);
    if ($value === '') {
        return '';
    }
    $value = function_exists('mb_strtoupper') ? mb_strtoupper($value, 'UTF-8') : strtoupper($value);
    $value = preg_replace('/\s+/u', ' ', $value) ?? $value;
    if (class_exists('Normalizer')) {
        $decomposed = Normalizer::normalize($value, Normalizer::FORM_D);
        if ($decomposed !== false) {
            $value = preg_replace('/\p{Mn}+/u', '', $decomposed) ?? $value;
        }
    }
    $translit = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);
    if (is_string($translit) && $translit !== '') {
        $value = $translit;
    }
    return preg_replace('/\s+/', ' ', strtoupper(trim($value))) ?? strtoupper(trim($value));
}

$glyphParam = isset($_GET['glyph_name']) ? trim((string)$_GET['glyph_name']) : '';
$championRow = null;
$cupWins = [];
$careerRow = null;

if ($glyphParam !== '') {
    $stmt = $pdo->prepare("
        SELECT
            BATTLE_NAME,
            BIN,
            ITERATIONS AS GENERATIONS,
            PEAK,
            MAX,
            MIN,
            HASH,
            TERMINAL,
            OWNER
        FROM `GLYPHREG`
        WHERE UPPER(TRIM(BATTLE_NAME)) = UPPER(TRIM(?))
        LIMIT 1
    ");
    $stmt->execute([$glyphParam]);
    $championRow = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;

    if (!$championRow) {
        $likeStmt = $pdo->prepare("
            SELECT
                BATTLE_NAME,
                BIN,
                ITERATIONS AS GENERATIONS,
                PEAK,
                MAX,
                MIN,
                HASH,
                TERMINAL,
                OWNER
            FROM `GLYPHREG`
            WHERE BATTLE_NAME LIKE ?
            ORDER BY BATTLE_NAME ASC
            LIMIT 1
        ");
        $likeStmt->execute(['%' . $glyphParam . '%']);
        $championRow = $likeStmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }
}

if ($championRow) {
    $targetKey = cupNormKey((string)$championRow['BATTLE_NAME']);

    try {
        $cStmt = $pdo->query("
            SELECT glyph_name, series_count, gold_count, silver_count, bronze_count, playoff_wins
            FROM `hshwr_glyph_career`
        ");
        foreach ($cStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            if (cupNormKey((string)$row['glyph_name']) === $targetKey) {
                $careerRow = $row;
                break;
            }
        }
    } catch (PDOException $e) {
        $careerRow = null;
    }

    try {
        $wStmt = $pdo->query("
            SELECT
                l.glyph_name,
                l.schedule_id,
                l.series_id,
                hs.season_year,
                hs.season_block,
                hs.weight_class,
                s.designation
            FROM `hshwr_glyph_series_log` l
            LEFT JOIN `hshwr_schedule` hs ON hs.id = l.schedule_id
            LEFT JOIN `hshwr_series` s ON s.schedule_id = hs.id
            WHERE COALESCE(l.is_playoff_winner, 0) = 1
            ORDER BY hs.season_year DESC, l.schedule_id DESC
        ");
        foreach ($wStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            if (cupNormKey((string)$row['glyph_name']) === $targetKey) {
                $cupWins[] = [
                    'schedule_id'  => $row['schedule_id'] !== null ? (int)$row['schedule_id'] : null,
                    'series_id'    => $row['series_id'] !== null ? (int)$row['series_id'] : null,
                    'season_year'  => $row['season_year'] ?? null,
                    'season_block' => $row['season_block'] ?? null,
                    'weight_class' => $row['weight_class'] ?? null,
                    'designation'  => $row['designation'] ?? null,
                ];
            }
        }
    } catch (PDOException $e) {
        $cupWins = [];
    }
}

$payload = [
    'glyph'  => $championRow,
    'cups'   => $cupWins,
    'career' => $careerRow,
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BUREAU OF ENTROPY // CONWAY_CUP_MONOLITH</title>
    <style>
        :root {
            --terminal-green: #39ff14;
            --cup-gold: #ffd700;
            --cup-amber: #ff9f1c;
            --terminal-dark: #030704;
            --terminal-panel: rgba(7, 18, 10, 0.88);
            --terminal-border: rgba(255, 215, 0, 0.45);
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }

        body, html {
            width: 100%;
            height: 100%;
            overflow: hidden;
            background: radial-gradient(circle at 50% 35%, #121c0c 0%, var(--terminal-dark) 72%);
            font-family: 'Courier New', Courier, monospace;
            color: var(--terminal-green);
        }

        #canvas-container {
            position: absolute;
            inset: 0;
            z-index: 1;
            cursor: grab;
        }
        #canvas-container:active { cursor: grabbing; }

        .vignette {
            position: absolute;
            inset: 0;
            z-index: 9;
            pointer-events: none;
            background: radial-gradient(circle at 50% 50%, transparent 45%, rgba(0, 0, 0, 0.78) 100%);
        }

        .scanlines {
            position: absolute;
            inset: 0;
            z-index: 10;
            pointer-events: none;
            background:
                linear-gradient(rgba(18, 16, 16, 0) 50%, rgba(0, 0, 0, 0.24) 50%),
                linear-gradient(90deg, rgba(255, 215, 0, 0.03), rgba(57, 255, 20, 0.02), rgba(255, 215, 0, 0.03));
            background-size: 100% 4px, 6px 100%;
        }

        .hud-top {
            position: absolute;
            top: 18px;
            right: 22px;
            z-index: 20;
            display: flex;
            align-items: center;
            gap: 10px;
            background: var(--terminal-panel);
            border: 1px solid var(--terminal-border);
            padding: 8px 14px;
            box-shadow: 0 0 22px rgba(255, 215, 0, 0.16);
            font-size: 11px;
            letter-spacing: 1px;
        }

        .cup-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            color: var(--cup-gold);
            font-weight: bold;
            padding: 3px 8px;
            border: 1px solid rgba(255, 215, 0, 0.65);
            background: rgba(255, 215, 0, 0.14);
        }

        .ui-panel {
            position: absolute;
            top: 18px;
            left: 18px;
            z-index: 20;
            width: 348px;
            max-height: calc(100vh - 36px);
            overflow-y: auto;
            background: var(--terminal-panel);
            border: 1px solid var(--terminal-border);
            padding: 18px;
            box-shadow: 0 0 28px rgba(255, 215, 0, 0.16), inset 0 0 24px rgba(0, 0, 0, 0.65);
        }

        .ui-header {
            font-weight: bold;
            font-size: 13px;
            letter-spacing: 1.5px;
            color: var(--cup-gold);
            border-bottom: 1px dashed rgba(255, 215, 0, 0.55);
            padding-bottom: 8px;
            margin-bottom: 14px;
            text-transform: uppercase;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .input-group { margin-bottom: 12px; }

        label {
            display: block;
            font-size: 10px;
            margin-bottom: 4px;
            text-transform: uppercase;
            letter-spacing: 1.1px;
            color: #c8d6c8;
        }

        input[type="text"] {
            width: 100%;
            background: #020503;
            border: 1px solid rgba(57, 255, 20, 0.35);
            color: var(--terminal-green);
            padding: 7px 8px;
            font-family: monospace;
            font-size: 12px;
        }

        input[type="text"]:focus {
            outline: none;
            border-color: var(--cup-gold);
            box-shadow: 0 0 8px rgba(255, 215, 0, 0.35);
        }

        .btn-container { display: flex; gap: 8px; margin-top: 6px; }
        .btn-container.compact button { padding: 6px 8px; font-size: 10px; }

        button {
            flex: 1;
            background: rgba(255, 215, 0, 0.1);
            border: 1px solid rgba(255, 215, 0, 0.65);
            color: var(--cup-gold);
            padding: 9px;
            cursor: pointer;
            font-family: monospace;
            font-size: 11px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            transition: all 0.18s ease;
        }

        button:hover, button.active {
            background: var(--cup-gold);
            color: #050a05;
            box-shadow: 0 0 14px rgba(255, 215, 0, 0.55);
        }

        .cup-ledger {
            margin-top: 12px;
            padding: 9px 10px;
            border: 1px solid rgba(255, 215, 0, 0.28);
            background: rgba(0, 0, 0, 0.45);
            font-size: 10px;
            line-height: 1.5;
        }

        .cup-ledger-title {
            color: var(--cup-gold);
            font-weight: bold;
            margin-bottom: 4px;
            letter-spacing: 1px;
        }

        .status-ticker {
            font-size: 10.5px;
            margin-top: 12px;
            color: #8ea88e;
            line-height: 1.5;
        }

        .status-ticker strong { color: var(--terminal-green); }

        #msg {
            color: #ff5555;
            font-size: 10.5px;
            margin-top: 5px;
            min-height: 14px;
        }

        .footer-hint {
            position: absolute;
            bottom: 16px;
            left: 50%;
            transform: translateX(-50%);
            z-index: 20;
            font-size: 10px;
            letter-spacing: 1.4px;
            color: rgba(255, 215, 0, 0.72);
            background: rgba(0, 0, 0, 0.55);
            border: 1px solid rgba(255, 215, 0, 0.28);
            padding: 5px 14px;
            pointer-events: none;
            white-space: nowrap;
        }
    </style>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js"></script>
</head>
<body>
    <div class="vignette"></div>
    <div class="scanlines"></div>
    <div id="canvas-container"></div>

    <div class="hud-top">
        <span class="cup-pill" id="hud-cup-count">CUP: 0</span>
        <span id="hud-medals" style="color:#cfd8cf;">★0 / ★0 / ★0</span>
    </div>

    <div class="ui-panel">
        <div class="ui-header">
            <span>CONWAY CUP // LAUREATE</span>
            <span id="hud-wc" style="font-size:10px; color:#39ff14;">WC: ---</span>
        </div>

        <div class="input-group">
            <label for="glyphName">Glyph Variant Name</label>
            <input type="text" id="glyphName" value="HALLUCIGENIA" placeholder="e.g. HALLUCIGENIA">
        </div>

        <div class="input-group">
            <label for="owner">Owner</label>
            <input type="text" id="owner" maxlength="256" placeholder="Operator...">
        </div>

        <div class="input-group">
            <label for="hexColor">Intrinsic Hex Color (RGB)</label>
            <input type="text" id="hexColor" value="#39ff14" placeholder="#00ffff">
        </div>

        <div class="input-group">
            <label for="binaryString">Binary Seed (256 Bits)</label>
            <input type="text" id="binaryString" maxlength="256" placeholder="256 bits...">
            <div id="msg"></div>
        </div>

        <div class="btn-container">
            <button onclick="loadConfiguration()">Initialize</button>
            <button onclick="generateRandom()">Random Seed</button>
        </div>

        <div class="btn-container compact">
            <button id="btn-orbit" class="active" onclick="toggleAutoOrbit()">Auto-Orbit: ON</button>
            <button id="btn-redirect" onclick="toggleAutoRedirect()">60s Exit: OFF</button>
        </div>

        <div class="cup-ledger">
            <div class="cup-ledger-title">PLAYOFF VICTORY LOG</div>
            <div id="cup-wins-list">No playoff cup records found for this Glyph.</div>
        </div>

        <div class="status-ticker">
            &gt; GEN: <strong id="gen">N/A</strong> | PEAK: <strong id="peak">N/A</strong><br>
            &gt; MAX: <strong id="max">N/A</strong> | MIN: <strong id="min">N/A</strong>
        </div>
    </div>

    <div class="footer-hint">DRAG TO ORBIT · SCROLL TO ZOOM · CONWAY CUP MONOLITH</div>

    <script>
        const SERVER_PAYLOAD = <?php echo json_encode($payload, JSON_UNESCAPED_UNICODE); ?>;

        const SIZE = 16;
        let currentGrid = new Array(SIZE * SIZE).fill(0);
        let nextGrid = new Array(SIZE * SIZE).fill(0);
        let lastSimTime = 0;
        const simInterval = 180;

        let scene, camera, renderer, heroGroup, cardGroup, trophyGroup, haloRing, outerRing;
        let beamLeft, beamRight, embers;
        let cellsArray = [];
        let nameCanvas, nameTexture, badgeCanvas, badgeTexture;
        let wireframeLine, activeMat, deadMat, goldMat;

        let autoOrbit = true;
        let autoRedirect = false;
        let redirectTimer = null;
        let camYaw = 0, camPitch = 0.08, camDist = 13.8;
        let isDragging = false, dragX = 0, dragY = 0;

        const cardWidth = 7.2;
        const cardHeight = 9.2;

        function getIndex(x, y) {
            return ((y + SIZE) % SIZE) * SIZE + ((x + SIZE) % SIZE);
        }

        function gameOfLifeStep() {
            for (let y = 0; y < SIZE; y++) {
                for (let x = 0; x < SIZE; x++) {
                    const idx = y * SIZE + x;
                    let nbs = 0;
                    for (let dy = -1; dy <= 1; dy++) {
                        for (let dx = -1; dx <= 1; dx++) {
                            if (dx === 0 && dy === 0) continue;
                            if (currentGrid[getIndex(x + dx, y + dy)] === 1) nbs++;
                        }
                    }
                    const alive = currentGrid[idx] === 1;
                    nextGrid[idx] = alive ? ((nbs === 2 || nbs === 3) ? 1 : 0) : (nbs === 3 ? 1 : 0);
                }
            }
            const tmp = currentGrid;
            currentGrid = nextGrid;
            nextGrid = tmp;
        }

        function init3D() {
            const container = document.getElementById('canvas-container');
            scene = new THREE.Scene();
            scene.fog = new THREE.FogExp2(0x040905, 0.028);

            camera = new THREE.PerspectiveCamera(54, window.innerWidth / window.innerHeight, 0.1, 200);
            renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true });
            renderer.setSize(window.innerWidth, window.innerHeight);
            renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
            renderer.setClearColor(0x030604, 1);
            container.appendChild(renderer.domElement);

            scene.add(new THREE.AmbientLight(0x162614, 1.1));

            const goldSpot = new THREE.PointLight(0xffd700, 2.4, 42);
            goldSpot.position.set(0, 6.5, 7);
            scene.add(goldSpot);

            const rimLight = new THREE.PointLight(0x39ff14, 1.8, 35);
            rimLight.position.set(-8, -2, 6);
            scene.add(rimLight);

            const backLight = new THREE.DirectionalLight(0xffb703, 1.1);
            backLight.position.set(4, 9, -10);
            scene.add(backLight);

            heroGroup = new THREE.Group();
            scene.add(heroGroup);

            cardGroup = new THREE.Group();
            cardGroup.position.y = 1.15;
            heroGroup.add(cardGroup);

            buildStatsCard();
            buildConwayCupPlinth();
            buildLightBeamsAndEmbers();

            bindCameraControls(container);
            window.addEventListener('resize', onWindowResize);
        }

        function buildStatsCard() {
            const cardGeo = new THREE.BoxGeometry(cardWidth, cardHeight, 0.28);
            const cardMat = new THREE.MeshPhongMaterial({
                color: 0x071409,
                specular: 0xffd700,
                shininess: 48
            });
            heroGroup.add.call(cardGroup, new THREE.Mesh(cardGeo, cardMat));

            const edgeGeo = new THREE.EdgesGeometry(cardGeo);
            wireframeLine = new THREE.LineSegments(
                edgeGeo,
                new THREE.LineBasicMaterial({ color: 0xffd700 })
            );
            cardGroup.add(wireframeLine);

            // Top championship ribbon
            badgeCanvas = document.createElement('canvas');
            badgeCanvas.width = 512;
            badgeCanvas.height = 96;
            badgeTexture = new THREE.CanvasTexture(badgeCanvas);
            const badgeMesh = new THREE.Mesh(
                new THREE.PlaneGeometry(cardWidth - 1.0, 1.15),
                new THREE.MeshBasicMaterial({ map: badgeTexture, transparent: true })
            );
            badgeMesh.position.set(0, cardHeight / 2 - 0.85, 0.17);
            cardGroup.add(badgeMesh);

            // Bottom glyph nameplate
            nameCanvas = document.createElement('canvas');
            nameCanvas.width = 512;
            nameCanvas.height = 128;
            nameTexture = new THREE.CanvasTexture(nameCanvas);
            const textMesh = new THREE.Mesh(
                new THREE.PlaneGeometry(cardWidth - 0.8, 1.45),
                new THREE.MeshBasicMaterial({ map: nameTexture, transparent: true })
            );
            textMesh.position.set(0, -cardHeight / 2 + 1.15, 0.17);
            cardGroup.add(textMesh);

            activeMat = new THREE.MeshPhongMaterial({ color: 0x39ff14, emissive: 0x1b7a0b, shininess: 60 });
            deadMat = new THREE.MeshPhongMaterial({ color: 0x0a1c0c, transparent: true, opacity: 0.18 });

            const cellSpacer = 0.34;
            const cellGeo = new THREE.BoxGeometry(0.27, 0.27, 0.22);
            const startX = -((SIZE - 1) * cellSpacer) / 2;
            const startY = ((SIZE - 1) * cellSpacer) / 2 + 0.35;

            for (let y = 0; y < SIZE; y++) {
                for (let x = 0; x < SIZE; x++) {
                    const mesh = new THREE.Mesh(cellGeo, deadMat);
                    mesh.position.set(startX + x * cellSpacer, startY - y * cellSpacer, 0.18);
                    cardGroup.add(mesh);
                    cellsArray.push({ mesh });
                }
            }
        }

        function buildConwayCupPlinth() {
            trophyGroup = new THREE.Group();
            trophyGroup.position.y = -4.95;

            goldMat = new THREE.MeshStandardMaterial({
                color: 0xffd700,
                metalness: 0.85,
                roughness: 0.24,
                emissive: 0x3a2600
            });

            // Stepped base
            const base1 = new THREE.Mesh(new THREE.CylinderGeometry(2.3, 2.6, 0.35, 32), goldMat);
            base1.position.y = -0.55;
            trophyGroup.add(base1);

            const stem = new THREE.Mesh(new THREE.CylinderGeometry(0.45, 0.72, 0.9, 24), goldMat);
            stem.position.y = -0.05;
            trophyGroup.add(stem);

            // Chalice bowl
            const bowl = new THREE.Mesh(new THREE.CylinderGeometry(1.75, 0.55, 1.15, 32, 1, true), goldMat);
            bowl.material.side = THREE.DoubleSide;
            bowl.position.y = 0.85;
            trophyGroup.add(bowl);

            // Twin handles
            const handleGeo = new THREE.TorusGeometry(0.68, 0.11, 12, 24, Math.PI * 1.15);
            const leftHandle = new THREE.Mesh(handleGeo, goldMat);
            leftHandle.position.set(-1.72, 0.88, 0);
            leftHandle.rotation.z = Math.PI * 0.42;
            trophyGroup.add(leftHandle);

            const rightHandle = new THREE.Mesh(handleGeo, goldMat);
            rightHandle.position.set(1.72, 0.88, 0);
            rightHandle.rotation.z = -Math.PI * 0.42;
            rightHandle.scale.x = -1;
            trophyGroup.add(rightHandle);

            // Orbiting championship rings
            haloRing = new THREE.Mesh(
                new THREE.TorusGeometry(5.55, 0.045, 12, 96),
                new THREE.MeshBasicMaterial({ color: 0xffd700, transparent: true, opacity: 0.48 })
            );
            haloRing.rotation.x = Math.PI * 0.44;
            haloRing.position.y = 1.15;
            heroGroup.add(haloRing);

            outerRing = new THREE.Mesh(
                new THREE.TorusGeometry(6.3, 0.025, 10, 110),
                new THREE.MeshBasicMaterial({ color: 0x39ff14, transparent: true, opacity: 0.25 })
            );
            outerRing.rotation.x = Math.PI * 0.36;
            outerRing.rotation.y = 0.25;
            outerRing.position.y = 1.15;
            heroGroup.add(outerRing);

            heroGroup.add(trophyGroup);
        }

        function buildLightBeamsAndEmbers() {
            const beamGeo = new THREE.ConeGeometry(1.9, 18, 24, 1, true);
            const beamMat = new THREE.MeshBasicMaterial({
                color: 0xffd700,
                transparent: true,
                opacity: 0.045,
                side: THREE.DoubleSide,
                depthWrite: false
            });
            beamLeft = new THREE.Mesh(beamGeo, beamMat);
            beamLeft.position.set(-2.4, 3.5, -2.5);
            beamLeft.rotation.z = -0.14;
            scene.add(beamLeft);

            beamRight = new THREE.Mesh(beamGeo, beamMat);
            beamRight.position.set(2.4, 3.5, -2.5);
            beamRight.rotation.z = 0.14;
            scene.add(beamRight);

            const count = 260;
            const positions = new Float32Array(count * 3);
            for (let i = 0; i < count; i++) {
                positions[i * 3] = (Math.random() - 0.5) * 24;
                positions[i * 3 + 1] = (Math.random() - 0.5) * 18;
                positions[i * 3 + 2] = (Math.random() - 0.5) * 18;
            }
            const emberGeo = new THREE.BufferGeometry();
            emberGeo.setAttribute('position', new THREE.BufferAttribute(positions, 3));
            embers = new THREE.Points(
                emberGeo,
                new THREE.PointsMaterial({ color: 0xffd700, size: 0.11, transparent: true, opacity: 0.65 })
            );
            scene.add(embers);
        }

        function bindCameraControls(el) {
            el.addEventListener('pointerdown', (e) => {
                isDragging = true;
                dragX = e.clientX;
                dragY = e.clientY;
                autoOrbit = false;
                document.getElementById('btn-orbit').classList.remove('active');
                document.getElementById('btn-orbit').textContent = 'Auto-Orbit: OFF';
            });
            window.addEventListener('pointermove', (e) => {
                if (!isDragging) return;
                camYaw -= (e.clientX - dragX) * 0.007;
                camPitch = Math.max(-0.65, Math.min(0.75, camPitch + (e.clientY - dragY) * 0.005));
                dragX = e.clientX;
                dragY = e.clientY;
            });
            window.addEventListener('pointerup', () => { isDragging = false; });
            el.addEventListener('wheel', (e) => {
                e.preventDefault();
                camDist = Math.max(8, Math.min(24, camDist + e.deltaY * 0.01));
            }, { passive: false });
        }

        function updateTextDisplay(name, hexColorStr) {
            const ctx = nameCanvas.getContext('2d');
            ctx.clearRect(0, 0, nameCanvas.width, nameCanvas.height);
            ctx.strokeStyle = '#ffd700';
            ctx.lineWidth = 4;
            ctx.strokeRect(10, 10, nameCanvas.width - 20, nameCanvas.height - 20);
            ctx.fillStyle = hexColorStr;
            ctx.font = 'bold 34px Courier New';
            ctx.textAlign = 'center';
            ctx.textBaseline = 'middle';
            ctx.fillText(name.toUpperCase(), nameCanvas.width / 2, nameCanvas.height / 2);
            nameTexture.needsUpdate = true;

            const bctx = badgeCanvas.getContext('2d');
            const cups = SERVER_PAYLOAD.cups || [];
            bctx.clearRect(0, 0, badgeCanvas.width, badgeCanvas.height);
            bctx.fillStyle = 'rgba(255, 215, 0, 0.14)';
            bctx.fillRect(14, 14, badgeCanvas.width - 28, badgeCanvas.height - 28);
            bctx.strokeStyle = '#ffd700';
            bctx.lineWidth = 3;
            bctx.strokeRect(14, 14, badgeCanvas.width - 28, badgeCanvas.height - 28);
            bctx.fillStyle = '#ffd700';
            bctx.font = 'bold 28px Courier New';
            bctx.textAlign = 'center';
            bctx.textBaseline = 'middle';
            bctx.fillText(`★ CONWAY CUP CHAMPION (${Math.max(1, cups.length)}x) ★`, badgeCanvas.width / 2, badgeCanvas.height / 2);
            badgeTexture.needsUpdate = true;
        }

        function updateVisualGrid() {
            for (let i = 0; i < cellsArray.length; i++) {
                const alive = currentGrid[i] === 1;
                cellsArray[i].mesh.material = alive ? activeMat : deadMat;
                cellsArray[i].mesh.scale.set(1, 1, alive ? 2.4 : 1);
            }
        }

        function loadConfiguration() {
            const nameInput = document.getElementById('glyphName').value || 'UNKNOWN CUP';
            let stringInput = document.getElementById('binaryString').value.trim();
            let colorInput = document.getElementById('hexColor').value.trim();
            const msgDiv = document.getElementById('msg');

            if (!colorInput.startsWith('#')) colorInput = '#' + colorInput;
            if (!/^#[0-9A-F]{6}$/i.test(colorInput)) {
                msgDiv.textContent = 'Error: Invalid Hex Color Format';
                return;
            }

            stringInput = stringInput.replace(/[^01]/g, '');
            if (stringInput.length !== 256) {
                msgDiv.textContent = `Error: Must be 256 bits (Current: ${stringInput.length})`;
                return;
            }
            msgDiv.textContent = '';

            const c = new THREE.Color(colorInput);
            activeMat.color.copy(c);
            activeMat.emissive.copy(c).multiplyScalar(0.65);
            document.documentElement.style.setProperty('--terminal-green', colorInput);

            for (let i = 0; i < 256; i++) currentGrid[i] = parseInt(stringInput[i], 10);
            updateTextDisplay(nameInput, colorInput);
            updateVisualGrid();
        }

        function generateRandom() {
            let bin = '';
            for (let i = 0; i < 256; i++) bin += Math.random() > 0.65 ? '1' : '0';
            document.getElementById('binaryString').value = bin;
            loadConfiguration();
        }

        function populateFromServer() {
            const g = SERVER_PAYLOAD.glyph;
            const cups = SERVER_PAYLOAD.cups || [];
            const career = SERVER_PAYLOAD.career || null;

            document.getElementById('hud-cup-count').textContent = `CUP: ${cups.length}`;
            const gold = career ? Number(career.gold_count || 0) : 0;
            const silver = career ? Number(career.silver_count || 0) : 0;
            const bronze = career ? Number(career.bronze_count || 0) : 0;
            document.getElementById('hud-medals').textContent = `★${gold} / ★${silver} / ★${bronze}`;

            const listEl = document.getElementById('cup-wins-list');
            if (cups.length > 0) {
                listEl.innerHTML = cups.map((c) => {
                    const label = c.designation || (c.season_block ? `${c.season_block} PLAYOFFS` : `SERIES #${c.series_id || '?'}`);
                    return `<div>• ${label}</div>`;
                }).join('');
                const wc = cups[0].weight_class;
                if (wc) document.getElementById('hud-wc').textContent = `WC: ${wc}`;
            }

            if (!g) {
                generateRandom();
                return;
            }

            const hash = String(g.HASH || '');
            const hex = hash.length >= 9 ? '#' + hash.slice(3, 9) : '#39ff14';
            document.getElementById('glyphName').value = g.BATTLE_NAME || '';
            document.getElementById('owner').value = g.OWNER || 'SYSTEM';
            document.getElementById('hexColor').value = hex;
            document.getElementById('binaryString').value = g.BIN || '';
            document.getElementById('gen').textContent = g.GENERATIONS ?? 'N/A';
            document.getElementById('peak').textContent = g.PEAK ?? 'N/A';
            document.getElementById('max').textContent = g.MAX ?? 'N/A';
            document.getElementById('min').textContent = g.MIN ?? 'N/A';
            loadConfiguration();
        }

        function toggleAutoOrbit() {
            autoOrbit = !autoOrbit;
            const btn = document.getElementById('btn-orbit');
            btn.classList.toggle('active', autoOrbit);
            btn.textContent = `Auto-Orbit: ${autoOrbit ? 'ON' : 'OFF'}`;
        }

        function toggleAutoRedirect() {
            autoRedirect = !autoRedirect;
            const btn = document.getElementById('btn-redirect');
            btn.classList.toggle('active', autoRedirect);
            btn.textContent = `60s Exit: ${autoRedirect ? 'ON' : 'OFF'}`;
            clearTimeout(redirectTimer);
            if (autoRedirect) {
                redirectTimer = setTimeout(() => {
                    window.location.href = 'https://lifehashes.net/fancy-glyphs/';
                }, 60000);
            }
        }

        function onWindowResize() {
            camera.aspect = window.innerWidth / window.innerHeight;
            camera.updateProjectionMatrix();
            renderer.setSize(window.innerWidth, window.innerHeight);
        }

        function animate(timestamp) {
            requestAnimationFrame(animate);

            if (timestamp - lastSimTime > simInterval) {
                gameOfLifeStep();
                updateVisualGrid();
                lastSimTime = timestamp;
            }

            if (autoOrbit) {
                camYaw = Math.sin(timestamp * 0.00035) * 0.55;
                camPitch = 0.07 + Math.cos(timestamp * 0.00022) * 0.06;
            }

            camera.position.x = Math.sin(camYaw) * Math.cos(camPitch) * camDist;
            camera.position.y = Math.sin(camPitch) * camDist;
            camera.position.z = Math.cos(camYaw) * Math.cos(camPitch) * camDist;
            camera.lookAt(0, 0.35, 0);

            if (cardGroup) cardGroup.position.y = 1.15 + Math.sin(timestamp * 0.0018) * 0.16;
            if (haloRing) haloRing.rotation.z = timestamp * 0.0005;
            if (outerRing) outerRing.rotation.z = -timestamp * 0.0003;
            if (embers) embers.rotation.y = timestamp * 0.00008;

            renderer.render(scene, camera);
        }

        window.onload = () => {
            init3D();
            populateFromServer();
            animate(0);
        };
    </script>
</body>
</html>