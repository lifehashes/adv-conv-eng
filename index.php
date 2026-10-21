<?php
    session_start();
    // System status or notice handling
    $system_notice = $_SESSION['system_notice'] ?? null;
    unset($_SESSION['system_notice']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TERMINAL_STAGE // PROJECT_FOUNDRY</title>
    
    <!-- Three.js CDN -->
    <script src="https://cdn.jsdelivr.net/npm/three@0.128.0/build/three.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/three@0.128.0/examples/js/controls/OrbitControls.js"></script>

    <script src="js/sha256.js"></script>
    <script src="js/gol.js"></script>
    <script src="js/rle_parser.js"></script>

    <link rel="stylesheet" href="styles.css">
</head>
<body>

    <div class="outer-frame">
        <!-- Header status -->
        <div class="terminal-header">
            SYSTEM_STAGE // OPERATIONAL_HUB
            <br>
            <span style="color: var(--text-dim);">AWAITING_INPUT... MODE: <span id="mode-indicator" style="color: #eee;">2D_CANVAS</span></span>
        </div>

        <!-- Main Workspace -->
        <div id="workspace" class="workspace layout-left">
            
            <!-- Dynamic Tabbed Controls Panel -->
            <div class="controls-panel">
                <div class="pane-title">CONTROL_MODULE</div>

                <!-- Navigation Tabs -->
                <div class="panel-tabs-nav">
                    <button class="tab-btn active-tab" onclick="switchTab('tab-params', this)">PARAMS</button>
                    <button class="tab-btn" onclick="switchTab('tab-ptrn1', this)">PTRN 1</button>
                    <button class="tab-btn" onclick="switchTab('tab-ptrn2', this)">PTRN 2</button>
                    <button class="tab-btn" onclick="switchTab('tab-render', this)">RENDER</button>
                </div>
                
                <!-- TAB 1: PARAMETERS -->
                <div id="tab-params" class="tab-content">
                    <div class="stat-line">
                        <span>ROTATION SPEED</span>
                        <input type="range" id="speed-control" min="1" max="10" value="2" style="accent-color: var(--accent-green); height: 12px;">
                    </div>

                    <div class="stat-line">
                        <span>ZOOM SCALE</span>
                        <input type="range" id="zoom-control" min="1" max="10" value="5" style="accent-color: var(--accent-green); height: 12px;">
                    </div>

                    <div style="margin-top: 5px;">
                        <button class="term-btn" style="width: 100%; border-color: var(--accent-green); color: var(--accent-green);" onclick="triggerPulse()">
                            EXECUTE_SIGNAL
                        </button>
                    </div>
                </div>

                <!-- TAB: PATTERN 1 -->
                <div id="tab-ptrn1" class="tab-content hidden">
                    <div class="pane-title" style="font-size:0.65rem; margin-bottom: 2px;">MANUAL_SEQUENCE_ENTRY</div>
                    
                    <div class="pattern-grid-inputs">
                        <div class="pattern-input-box">
                            <span class="pattern-input-label">RAW BINARY MATRIX</span>
                            <textarea id="ptrn1-binary" class="pattern-textarea" placeholder="000011000..." oninput="onBinaryInput(1)"></textarea>
                        </div>
                        <div class="pattern-input-box">
                            <span class="pattern-input-label">COMPRESSED RLE CODE</span>
                            <textarea id="ptrn1-rle" class="pattern-textarea" placeholder="x = 16, y = 16..." oninput="onRLEInput(1)"></textarea>
                        </div>
                    </div>

                    <div class="pane-title" style="font-size:0.65rem; margin-bottom: 4px;">EXPLORER_UNIT</div>
                    
                    <div class="explorer-unit-box">
                        <div class="preview-canvas-container">
                            <div class="preview-canvas-frame">
                                <canvas id="preview-canvas-1" width="90" height="90"></canvas>
                            </div>
                            
                            <!-- Playback Control Toolbar -->
                            <div class="playback-controls">
                                <button class="ctrl-btn" title="Rewind" onclick="rewindPattern(1)">|&lt;</button>
                                <button class="ctrl-btn" title="Step One" onclick="stepPattern(1)">&gt;</button>
                                <button class="ctrl-btn" title="Auto Play" onclick="playPattern(1)">&gt;&gt;</button>
                                <button class="ctrl-btn" title="Pause" onclick="pausePattern(1)">||</button>
                            </div>

                            <!-- Speed Adjustment Slider -->
                            <div class="speed-control-box">
                                <label>
                                    <span>DELAY</span>
                                    <span id="p1-speed-val">100ms</span>
                                </label>
                                <input type="range" id="p1-speed" min="0" max="2000" step="10" value="100" style="accent-color: var(--accent-green); height: 8px; width: 100%;" oninput="updateSpeedVal(1)">
                            </div>
                        </div>

                        <div class="explorer-stats">
                            <div class="stat-line"><span>GEN</span><span id="p1-gen">0</span></div>
                            <div class="stat-line"><span>PEAK</span><span id="p1-peak">0</span></div>
                            <div class="stat-line"><span>MIN</span><span id="p1-min">0</span></div>
                            <div class="stat-line"><span>MAX</span><span id="p1-max">0</span></div>
                            <div class="stat-line"><span>AVG.DENSITY</span><span id="p1-density">0.0%</span></div>
                            <div class="stat-line"><span>TERMINAL STATE</span><span id="p1-state">-</span></div>
                        </div>
                    </div>

                    <!-- Directional Controls (Pattern 1) -->
                    <div class="cardinal-controls-container">
                        <span class="pattern-input-label">GRID TRANSLATION [CARDINAL]</span>
                        <div class="cardinal-grid">
                            <div></div>
                            <button class="ctrl-btn" title="North" onclick="movePattern(1, 'N')">▲</button>
                            <div></div>
                            <button class="ctrl-btn" title="West" onclick="movePattern(1, 'W')">◄</button>
                            <button class="ctrl-btn" title="Reset Position" onclick="resetPatternPos(1)" style="font-size:0.5rem;">RST</button>
                            <button class="ctrl-btn" title="East" onclick="movePattern(1, 'E')">►</button>
                            <div></div>
                            <button class="ctrl-btn" title="South" onclick="movePattern(1, 'S')">▼</button>
                            <div></div>
                        </div>
                    </div>

                    <div class="stat-line"><span>ORIGIN HASH</span><span id="p1-origin-hash" style="color:var(--text-dim);">0x...</span></div>
                    <div class="stat-line"><span>CURRENT HASH</span><span id="p1-current-hash" style="color:var(--text-dim);">0x...</span></div>
                </div>

                <!-- TAB: PATTERN 2 -->
                <div id="tab-ptrn2" class="tab-content hidden">
                    <div class="pane-title" style="font-size:0.65rem; margin-bottom: 2px;">MANUAL_SEQUENCE_ENTRY</div>
                    
                    <div class="pattern-grid-inputs">
                        <div class="pattern-input-box">
                            <span class="pattern-input-label">RAW BINARY MATRIX</span>
                            <textarea id="ptrn2-binary" class="pattern-textarea" placeholder="000011000..." oninput="onBinaryInput(2)"></textarea>
                        </div>
                        <div class="pattern-input-box">
                            <span class="pattern-input-label">COMPRESSED RLE CODE</span>
                            <textarea id="ptrn2-rle" class="pattern-textarea" placeholder="x = 16, y = 16..." oninput="onRLEInput(2)"></textarea>
                        </div>
                    </div>

                    <div class="pane-title" style="font-size:0.65rem; margin-bottom: 4px;">EXPLORER_UNIT</div>
                    
                    <div class="explorer-unit-box">
                        <div class="preview-canvas-container">
                            <div class="preview-canvas-frame">
                                <canvas id="preview-canvas-2" width="90" height="90"></canvas>
                            </div>
                            
                            <!-- Playback Control Toolbar -->
                            <div class="playback-controls">
                                <button class="ctrl-btn" title="Rewind" onclick="rewindPattern(2)">|&lt;</button>
                                <button class="ctrl-btn" title="Step One" onclick="stepPattern(2)">&gt;</button>
                                <button class="ctrl-btn" title="Auto Play" onclick="playPattern(2)">&gt;&gt;</button>
                                <button class="ctrl-btn" title="Pause" onclick="pausePattern(2)">||</button>
                            </div>

                            <!-- Speed Adjustment Slider -->
                            <div class="speed-control-box">
                                <label>
                                    <span>DELAY</span>
                                    <span id="p2-speed-val">100ms</span>
                                </label>
                                <input type="range" id="p2-speed" min="0" max="2000" step="10" value="100" style="accent-color: var(--accent-green); height: 8px; width: 100%;" oninput="updateSpeedVal(2)">
                            </div>
                        </div>

                        <div class="explorer-stats">
                            <div class="stat-line"><span>GEN</span><span id="p2-gen">0</span></div>
                            <div class="stat-line"><span>PEAK</span><span id="p2-peak">0</span></div>
                            <div class="stat-line"><span>MIN</span><span id="p2-min">0</span></div>
                            <div class="stat-line"><span>MAX</span><span id="p2-max">0</span></div>
                            <div class="stat-line"><span>AVG.DENSITY</span><span id="p2-density">0.0%</span></div>
                            <div class="stat-line"><span>TERMINAL STATE</span><span id="p2-state">-</span></div>
                        </div>
                    </div>

                    <!-- Directional Controls (Pattern 2) -->
                    <div class="cardinal-controls-container">
                        <span class="pattern-input-label">GRID TRANSLATION [CARDINAL]</span>
                        <div class="cardinal-grid">
                            <div></div>
                            <button class="ctrl-btn" title="North" onclick="movePattern(2, 'N')">▲</button>
                            <div></div>
                            <button class="ctrl-btn" title="West" onclick="movePattern(2, 'W')">◄</button>
                            <button class="ctrl-btn" title="Reset Position" onclick="resetPatternPos(2)" style="font-size:0.5rem;">RST</button>
                            <button class="ctrl-btn" title="East" onclick="movePattern(2, 'E')">►</button>
                            <div></div>
                            <button class="ctrl-btn" title="South" onclick="movePattern(2, 'S')">▼</button>
                            <div></div>
                        </div>
                    </div>

                    <div class="stat-line"><span>ORIGIN HASH</span><span id="p2-origin-hash" style="color:var(--text-dim);">0x...</span></div>
                    <div class="stat-line"><span>CURRENT HASH</span><span id="p2-current-hash" style="color:var(--text-dim);">0x...</span></div>
                </div>

                <!-- TAB: RENDER & LAYOUT SETTINGS -->
                <div id="tab-render" class="tab-content hidden">
                    <div class="stat-line">
                        <span>RENDER ENGINE</span>
                        <div>
                            <button id="btn-2d" class="term-btn active" onclick="switchEngine('2d')">2D</button>
                            <button id="btn-3d" class="term-btn" onclick="switchEngine('3d')">3D</button>
                        </div>
                    </div>

                    <div class="stat-line">
                        <span>LAYOUT MODE</span>
                        <div>
                            <button id="btn-layout-left" class="term-btn active" onclick="setLayout('left')">LEFT</button>
                            <button id="btn-layout-bottom" class="term-btn" onclick="setLayout('bottom')">UNDER</button>
                        </div>
                    </div>
                </div>

            </div>

            <!-- Square Viewport Stage -->
            <div class="stage-box" id="stage-box">
                <!-- 2D Canvas Target -->
                <canvas id="canvas-2d"></canvas>
                
                <!-- 3D Canvas Container (Injected by Three.js) -->
                <div id="canvas-3d-container" class="hidden" style="width:100%; height:100%;"></div>
            </div>

        </div>

        <!-- Terminal Footer -->
        <div style="margin-top: 20px; border-top: 1px solid rgba(255,255,255,0.05); padding-top: 10px; font-size: 0.55rem; color: var(--frame-grey); text-align: center;">
            FRAME_BUFFER: 1440x1080 (4:3 LANDSCAPE) // RECORDING_READY
        </div>
    </div>

    <!-- Scripts for Canvas Logic & Layout Switcher -->
    <script>
        // --- State Management ---
        let currentMode = '2d';
        let speed = 0.02;
        const GRID_SIZE = 16; // Matrix dimension (16x16 = 256 bits)

        // LifeEngine instances & timer handles
        let p1Engine = null;
        let p2Engine = null;
        let p1Timer = null;
        let p2Timer = null;

        window.addEventListener('DOMContentLoaded', () => {
            initPreviewCanvases();
            p1Engine = new LifeEngine('preview-canvas-1', GRID_SIZE);
            p2Engine = new LifeEngine('preview-canvas-2', GRID_SIZE);
            console.log('[INIT] LifeEngines initialized:', { p1Engine, p2Engine });
        });

        function initPreviewCanvases() {
            ['preview-canvas-1', 'preview-canvas-2'].forEach(id => {
                const canvas = document.getElementById(id);
                if (canvas) {
                    canvas.width = 90;
                    canvas.height = 90;
                }
            });
        }

        document.getElementById('speed-control').addEventListener('input', (e) => {
            speed = e.target.value * 0.01;
        });

        // --- Tab Switching Logic ---
        function switchTab(tabId, btnElement) {
            const contents = document.querySelectorAll('.tab-content');
            contents.forEach(el => el.classList.add('hidden'));

            const buttons = document.querySelectorAll('.tab-btn');
            buttons.forEach(el => el.classList.remove('active-tab'));

            document.getElementById(tabId).classList.remove('hidden');
            btnElement.classList.add('active-tab');

            // Force draw when switching to tabs to prevent hidden canvas render issues
            if (tabId === 'tab-ptrn1' && p1Engine) {
                p1Engine.render();
            } else if (tabId === 'tab-ptrn2' && p2Engine) {
                p2Engine.render();
            }
        }

        // --- Layout Switching ---
        function setLayout(position) {
            const workspace = document.getElementById('workspace');
            const btnLeft = document.getElementById('btn-layout-left');
            const btnBottom = document.getElementById('btn-layout-bottom');

            if (position === 'left') {
                workspace.classList.remove('layout-bottom');
                workspace.classList.add('layout-left');
                btnLeft.classList.add('active');
                btnBottom.classList.remove('active');
            } else {
                workspace.classList.remove('layout-left');
                workspace.classList.add('layout-bottom');
                btnBottom.classList.add('active');
                btnLeft.classList.remove('active');
            }
        }

        // --- Engine Switching (2D Canvas <-> 3D Three.js) ---
        function switchEngine(mode) {
            console.log(`[ENGINE] Switching mode to: ${mode}`);
            if (currentMode === mode) return;
            currentMode = mode;

            const canvas2D = document.getElementById('canvas-2d');
            const container3D = document.getElementById('canvas-3d-container');
            const btn2D = document.getElementById('btn-2d');
            const btn3D = document.getElementById('btn-3d');
            const modeIndicator = document.getElementById('mode-indicator');

            if (mode === '2d') {
                container3D.classList.add('hidden');
                canvas2D.classList.remove('hidden');
                btn2D.classList.add('active');
                btn3D.classList.remove('active');
                modeIndicator.innerText = '2D_CANVAS';
            } else {
                canvas2D.classList.add('hidden');
                container3D.classList.remove('hidden');
                btn3D.classList.add('active');
                btn2D.classList.remove('active');
                modeIndicator.innerText = '3D_THREE_JS';
                
                onWindowResize3D();
                syncTopPlane3D(); // Sync 3D grid live upon mode switch
                resetBottomPlaneCharges();
                syncBottomPlane3D();
            }
        }

        // --- Telemetry & UI Updates ---
        function updatePatternTelemetry(id, engine) {
            document.getElementById(`p${id}-gen`).innerText = engine.iteration;
            document.getElementById(`p${id}-peak`).innerText = engine.getPeakMetric();
            
            const popCounts = engine.density;
            const minPop = popCounts.length ? Math.min(...popCounts) : 0;
            const maxPop = popCounts.length ? Math.max(...popCounts) : 0;
            const avgPop = popCounts.length ? (popCounts.reduce((a, b) => a + b, 0) / popCounts.length) : 0;
            const densityPct = ((avgPop / (GRID_SIZE * GRID_SIZE)) * 100).toFixed(1) + '%';

            document.getElementById(`p${id}-min`).innerText = minPop;
            document.getElementById(`p${id}-max`).innerText = maxPop;
            document.getElementById(`p${id}-density`).innerText = densityPct;
            document.getElementById(`p${id}-state`).innerText = engine.terminal || '-';

            const formattedOrigin = engine.originHash ? '0x' + engine.originHash.substring(0, 8) + '...' : '0x...';
            const formattedCurrent = engine.currentHash ? '0x' + engine.currentHash.substring(0, 8) + '...' : '0x...';

            document.getElementById(`p${id}-origin-hash`).innerText = formattedOrigin;
            document.getElementById(`p${id}-current-hash`).innerText = formattedCurrent;
        }

        // --- Speed Slider Label Handler ---
        function updateSpeedVal(id) {
            const val = document.getElementById(`p${id}-speed`).value;
            document.getElementById(`p${id}-speed-val`).innerText = val + 'ms';
            
            // If playing, adjust timer loop speed live
            if (id === 1 && p1Timer) {
                pausePattern(1);
                playPattern(1);
            } else if (id === 2 && p2Timer) {
                pausePattern(2);
                playPattern(2);
            }
        }

        // --- Playback Control Functions ---
        function stepPattern(id) {
            console.log(`[STEP] Stepping pattern ${id}`);
            const engine = id === 1 ? p1Engine : p2Engine;
            if (!engine || !engine.isActive) {
                console.warn(`[STEP] Pattern ${id} engine non-active or null`);
                return;
            }

            const stillActive = engine.computeNextGeneration();
            engine.render();
            updatePatternTelemetry(id, engine);
            syncTopPlane3D();
            syncBottomPlane3D(id);

            if (!stillActive) {
                pausePattern(id);
            }
        }

        function playPattern(id) {
            pausePattern(id); // Clear existing interval if running
            const delay = parseInt(document.getElementById(`p${id}-speed`).value, 10);
            
            const runLoop = () => {
                const engine = id === 1 ? p1Engine : p2Engine;
                if (engine && engine.isActive) {
                    stepPattern(id);
                    if (engine.isActive) {
                        if (id === 1) p1Timer = setTimeout(runLoop, delay);
                        else p2Timer = setTimeout(runLoop, delay);
                    }
                }
            };
            
            runLoop();
        }

        function pausePattern(id) {
            if (id === 1 && p1Timer) {
                clearTimeout(p1Timer);
                p1Timer = null;
            } else if (id === 2 && p2Timer) {
                clearTimeout(p2Timer);
                p2Timer = null;
            }
        }

        function rewindPattern(id) {
            pausePattern(id);
            const binaryVal = document.getElementById(`ptrn${id}-binary`).value.replace(/[^01]/g, '');
            const engine = id === 1 ? p1Engine : p2Engine;
            
            if (engine && binaryVal.length > 0) {
                engine.resetToOrigin(binaryVal);
                engine.render();
                updatePatternTelemetry(id, engine);
                syncTopPlane3D();
                resetBottomPlaneCharges();
                syncBottomPlane3D();
            }
        }

        // --- Pattern Text Inputs Handlers ---
        function onBinaryInput(patternId) {
            console.log(`[INPUT] Binary input received for Pattern ${patternId}`);
            pausePattern(patternId);
            const binaryVal = document.getElementById(`ptrn${patternId}-binary`).value.replace(/[^01]/g, '');
            const rleVal = RLEParser.binaryToRLE(binaryVal);
            document.getElementById(`ptrn${patternId}-rle`).value = rleVal;

            const engine = patternId === 1 ? p1Engine : p2Engine;
            if (engine && binaryVal.length > 0) {
                engine.loadFromBinary(binaryVal);
                engine.render();
                updatePatternTelemetry(patternId, engine);
                syncTopPlane3D();
                resetBottomPlaneCharges();
                syncBottomPlane3D();
            } else {
                console.warn(`[INPUT] Pattern ${patternId} binary string is empty or engine not ready`);
                syncTopPlane3D();
                syncBottomPlane3D();
            }
        }

        function onRLEInput(patternId) {
            console.log(`[INPUT] RLE input received for Pattern ${patternId}`);
            pausePattern(patternId);
            const rleVal = document.getElementById(`ptrn${patternId}-rle`).value;
            const binaryVal = RLEParser.parseToBinary(rleVal, GRID_SIZE);
            document.getElementById(`ptrn${patternId}-binary`).value = binaryVal;

            const engine = patternId === 1 ? p1Engine : p2Engine;
            if (engine && binaryVal.length > 0) {
                engine.loadFromBinary(binaryVal);
                engine.render();
                updatePatternTelemetry(patternId, engine);
                syncTopPlane3D();
                resetBottomPlaneCharges();
                syncBottomPlane3D();
            } else {
                console.warn(`[INPUT] Pattern ${patternId} parsed binary string empty or engine not ready`);
                syncTopPlane3D();
                syncBottomPlane3D();
            }
        }

        // --- 2D Canvas Engine Setup ---
        const canvas2D = document.getElementById('canvas-2d');
        const ctx2D = canvas2D.getContext('2d');
        let angle2D = 0;

        function resize2D() {
            const rect = canvas2D.getBoundingClientRect();
            canvas2D.width = rect.width;
            canvas2D.height = rect.height;
        }

        function draw2D() {
            if (currentMode === '2d') {
                ctx2D.clearRect(0, 0, canvas2D.width, canvas2D.height);
                
                const cx = canvas2D.width / 2;
                const cy = canvas2D.height / 2;
                
                // Adjust 2D wireframe box size to reflect the 4:3 ratio
                const sizeY = canvas2D.height * 0.35;
                const sizeX = sizeY * (4 / 3);

                ctx2D.save();
                ctx2D.translate(cx, cy);
                ctx2D.rotate(angle2D);

                // Wireframe Rect Aesthetic
                ctx2D.strokeStyle = '#42f485';
                ctx2D.lineWidth = 2;
                ctx2D.shadowBlur = 10;
                ctx2D.shadowColor = '#42f485';
                ctx2D.strokeRect(-sizeX / 2, -sizeY / 2, sizeX, sizeY);

                ctx2D.restore();
                angle2D += speed;
            }
            requestAnimationFrame(draw2D);
        }

        // --- 3D Three.js Engine Setup with OrbitControls & Stacked Dual Grids ---
        const container3D = document.getElementById('canvas-3d-container');
        const scene = new THREE.Scene();

        // Camera Setup
        const camera = new THREE.PerspectiveCamera(45, 1, 0.1, 1000);
        camera.position.set(0, 20, 30);

        // Lighting
        const ambientLight = new THREE.AmbientLight(0xffffff, 0.6);
        scene.add(ambientLight);

        const dirLight = new THREE.DirectionalLight(0xffffff, 0.8);
        dirLight.position.set(20, 40, 20);
        scene.add(dirLight);

        // WebGL Renderer
        const renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true });
        renderer.setSize(container3D.clientWidth || 400, container3D.clientHeight || 400);
        container3D.appendChild(renderer.domElement);

        // OrbitControls Init
        const controls = new THREE.OrbitControls(camera, renderer.domElement);
        controls.enableDamping = true;
        controls.dampingFactor = 0.05;

        // Helper to create hollow cell rings with stateful inner fill meshes
        function createHollowGrid(gridSize, spacing, ringRadius, ringThickness) {
            const gridGroup = new THREE.Group();
            gridGroup.userData.cellFills = [];

            const gridLength = gridSize * spacing;
            const gridHelper = new THREE.GridHelper(gridLength, gridSize, 0x4a6572, 0x2c3e50);
            gridGroup.add(gridHelper);

            const ringGeo = new THREE.RingGeometry(ringRadius - ringThickness, ringRadius, 16);
            // Replace flat circle with a small 3D Box for distinct rendering
            const fillGeo = new THREE.BoxGeometry(spacing * 0.7, 0.08, spacing * 0.7);

            const ringMat = new THREE.MeshBasicMaterial({ 
                color: 0x888888, 
                side: THREE.DoubleSide,
                transparent: true,
                opacity: 0.3 
            });

            const halfLength = gridLength / 2;
            const offset = spacing / 2;

            for (let row = 0; row < gridSize; row++) {
                gridGroup.userData.cellFills[row] = [];
                for (let col = 0; col < gridSize; col++) {
                    const cellGroup = new THREE.Group();

                    // Hollow Rim Mesh
                    const rimMesh = new THREE.Mesh(ringGeo, ringMat);
                    rimMesh.rotation.x = -Math.PI / 2;
                    cellGroup.add(rimMesh);

                    // Inner Stateful Mesh
                    const fillMat = new THREE.MeshBasicMaterial({ 
                        color: 0xffffff, 
                        visible: true,
                        transparent: true,
                        opacity: 1.0
                    });

                    const fillMesh = new THREE.Mesh(fillGeo, fillMat);
                    // Elevate box so it sits right on top of the grid plane
                    fillMesh.position.y = 0.04; 
                    cellGroup.add(fillMesh);

                    gridGroup.userData.cellFills[row][col] = fillMesh;

                    cellGroup.position.x = -halfLength + offset + col * spacing;
                    cellGroup.position.z = -halfLength + offset + row * spacing;
                    cellGroup.position.y = 0.01;

                    gridGroup.add(cellGroup);
                }
            }

            return gridGroup;
        }

        // Instantiate Stacked Grids
        const GRID_CELLS = 64;
        const SPACING = 0.25;
        const RING_RADIUS = 0.09;
        const RING_THICKNESS = 0.015;

        // Global charge matrix for persistent accumulation on the bottom plane (64x64)
        const grid1Charges = Array.from({ length: GRID_CELLS }, () => new Float32Array(GRID_CELLS));

        // Lower Layer (Grid 1)
        const grid1 = createHollowGrid(GRID_CELLS, SPACING, RING_RADIUS, RING_THICKNESS);
        grid1.position.set(0, -2, 0);
        scene.add(grid1);

        // Upper Layer (Grid 2 - Active Pattern Canvas)
        const grid2 = createHollowGrid(GRID_CELLS, SPACING, RING_RADIUS, RING_THICKNESS);
        grid2.position.set(0, 2, 0);
        scene.add(grid2);

        // Dynamic position offsets for patterns (row, col) on the 64x64 grid
        let p1Offset = { row: 0, col: Math.floor((GRID_CELLS - 16) / 2) };
        let p2Offset = { row: GRID_CELLS - 16, col: Math.floor((GRID_CELLS - 16) / 2) };

        // Helper function to create a thin 3D wireframe outline box for a 16x16 region
        function createPatternOutlineBox() {
            const width = 16 * SPACING;
            const depth = 16 * SPACING;
            const height = 0.05; // Thin box profile

            const geometry = new THREE.BoxGeometry(width, height, depth);
            const edges = new THREE.EdgesGeometry(geometry);
            const material = new THREE.LineBasicMaterial({ 
                color: 0xffffff, 
                transparent: true, 
                opacity: 0.8 
            });
            
            const outlineMesh = new THREE.LineSegments(edges, material);
            outlineMesh.position.y = 0.025; // Slightly elevated above bottom grid
            outlineMesh.visible = false; // Off by default until pattern loaded
            return outlineMesh;
        }

        // Instantiate wireframe outlines and attach them to the bottom grid plane (grid1)
        const p1Outline = createPatternOutlineBox();
        const p2Outline = createPatternOutlineBox();
        grid1.add(p1Outline);
        grid1.add(p2Outline);

        // Function to move patterns within Euclidean bounds (0 to 48)
        function movePattern(id, direction) {
            const offset = id === 1 ? p1Offset : p2Offset;
            const maxOffset = GRID_CELLS - 16; // 64 - 16 = 48

            let newRow = offset.row;
            let newCol = offset.col;

            switch (direction) {
                case 'N': newRow -= 1; break; // Move North (up on grid)
                case 'S': newRow += 1; break; // Move South (down on grid)
                case 'W': newCol -= 1; break; // Move West (left on grid)
                case 'E': newCol += 1; break; // Move East (right on grid)
            }

            // Euclidean boundary validation: pattern does not move if out of bounds
            if (newRow >= 0 && newRow <= maxOffset && newCol >= 0 && newCol <= maxOffset) {
                offset.row = newRow;
                offset.col = newCol;

                syncTopPlane3D();
                syncBottomPlane3D();
            } else {
                console.warn(`[BOUNDS] Pattern ${id} blocked at grid limit (${newRow}, ${newCol})`);
            }
        }

        // Function to reset pattern positions to default cardinal spots
        function resetPatternPos(id) {
            if (id === 1) {
                p1Offset = { row: 0, col: Math.floor((GRID_CELLS - 16) / 2) };
            } else {
                p2Offset = { row: GRID_CELLS - 16, col: Math.floor((GRID_CELLS - 16) / 2) };
            }
            syncTopPlane3D();
            syncBottomPlane3D();
        }

        // Function to update outline positions, colors, and visibility
        function updateOutlineProjections() {
            const gridLength = GRID_CELLS * SPACING;
            const halfLength = gridLength / 2;

            const hex1 = getEngineColor(p1Engine, '#ff9d00');
            const hex2 = getEngineColor(p2Engine, '#0288d1');

            // Wireframe remains off/invisible if no pattern is loaded in the engine
            const p1HasPattern = p1Engine && p1Engine.isActive;
            const p2HasPattern = p2Engine && p2Engine.isActive;

            p1Outline.visible = Boolean(p1HasPattern);
            p2Outline.visible = Boolean(p2HasPattern);

            if (p1HasPattern) {
                const p1CenterX = -halfLength + (p1Offset.col + 8) * SPACING;
                const p1CenterZ = -halfLength + (p1Offset.row + 8) * SPACING;
                p1Outline.position.x = p1CenterX;
                p1Outline.position.z = p1CenterZ;
                p1Outline.material.color.setStyle(hex1);
            }

            if (p2HasPattern) {
                const p2CenterX = -halfLength + (p2Offset.col + 8) * SPACING;
                const p2CenterZ = -halfLength + (p2Offset.row + 8) * SPACING;
                p2Outline.position.x = p2CenterX;
                p2Outline.position.z = p2CenterZ;
                p2Outline.material.color.setStyle(hex2);
            }
        }

        // Helper: Derive Intrinsic Hex Color from LifeEngine SHA256 Origin Hash
        function getEngineColor(engine, defaultHex) {
            if (engine && engine.intrinsicColor) {
                return engine.intrinsicColor;
            }
            return defaultHex;
        }

        // Function to update pattern fills on the top plane (grid2)
        function syncTopPlane3D() {
            if (!grid2 || !grid2.userData.cellFills) return;

            // Clear active state
            for (let r = 0; r < GRID_CELLS; r++) {
                for (let c = 0; c < GRID_CELLS; c++) {
                    grid2.userData.cellFills[r][c].visible = false;
                }
            }

            const hex1 = getEngineColor(p1Engine, '#ff9d00');
            const hex2 = getEngineColor(p2Engine, '#0288d1');

            // Pattern 1
            if (p1Engine && p1Engine.grid && p1Engine.isActive) {
                for (let r = 0; r < 16; r++) {
                    for (let c = 0; c < 16; c++) {
                        if (p1Engine.grid[r][c] === 1) {
                            const targetRow = p1Offset.row + r;
                            const targetCol = p1Offset.col + c;
                            if (targetRow < GRID_CELLS && targetCol < GRID_CELLS) {
                                const mesh = grid2.userData.cellFills[targetRow][targetCol];
                                mesh.material.color.setStyle(hex1);
                                mesh.visible = true;
                            }
                        }
                    }
                }
            }

            // Pattern 2
            if (p2Engine && p2Engine.grid && p2Engine.isActive) {
                for (let r = 0; r < 16; r++) {
                    for (let c = 0; c < 16; c++) {
                        if (p2Engine.grid[r][c] === 1) {
                            const targetRow = p2Offset.row + r;
                            const targetCol = p2Offset.col + c;
                            if (targetRow < GRID_CELLS && targetCol < GRID_CELLS) {
                                const mesh = grid2.userData.cellFills[targetRow][targetCol];
                                mesh.material.color.setStyle(hex2);
                                mesh.visible = true;
                            }
                        }
                    }
                }
            }
        }

        // Maximum charge cap per cell to allow rapid, dynamic cell flipping
        const MAX_CHARGE = 1.0;
        const CHARGE_STEP = 0.1;

        function syncBottomPlane3D(id) {
            if (!grid1 || !grid1.userData.cellFills) return;
            if (id == null || id === '') { id = 3; }

            const hex1 = getEngineColor(p1Engine, '#ff9d00');
            const hex2 = getEngineColor(p2Engine, '#0288d1');

            // 1. Accumulate positive charge for alive cells in Pattern 1
            if (p1Engine && p1Engine.grid && p1Engine.isActive && (id === 1 || id === 3)) {
                for (let r = 0; r < 16; r++) {
                    for (let c = 0; c < 16; c++) {
                        if (p1Engine.grid[r][c] === 1) {
                            const targetRow = p1Offset.row + r;
                            const targetCol = p1Offset.col + c;
                            if (targetRow < GRID_CELLS && targetCol < GRID_CELLS) {
                                // Clamp upper bound to +1.0
                                grid1Charges[targetRow][targetCol] = Math.min(
                                    MAX_CHARGE, 
                                    grid1Charges[targetRow][targetCol] + CHARGE_STEP
                                );
                            }
                        }
                    }
                }
            }

            // 2. Accumulate negative charge for alive cells in Pattern 2
            if (p2Engine && p2Engine.grid && p2Engine.isActive && (id === 2 || id === 3)) {
                for (let r = 0; r < 16; r++) {
                    for (let c = 0; c < 16; c++) {
                        if (p2Engine.grid[r][c] === 1) {
                            const targetRow = p2Offset.row + r;
                            const targetCol = p2Offset.col + c;
                            if (targetRow < GRID_CELLS && targetCol < GRID_CELLS) {
                                // Clamp lower bound to -1.0
                                grid1Charges[targetRow][targetCol] = Math.max(
                                    -MAX_CHARGE, 
                                    grid1Charges[targetRow][targetCol] - CHARGE_STEP
                                );
                            }
                        }
                    }
                }
            }

            // Territory control counters
            let p1TerritoryCount = 0;
            let p2TerritoryCount = 0;

            // 3. Render Net Charges to 3D Mesh Opacities & Colors on Lower Plane
            for (let r = 0; r < GRID_CELLS; r++) {
                for (let c = 0; c < GRID_CELLS; c++) {
                    const netCharge = grid1Charges[r][c];
                    const mesh = grid1.userData.cellFills[r][c];

                    // Floating point tolerance check for neutral charge
                    if (Math.abs(netCharge) < 0.01) {
                        mesh.visible = false;
                    } else {
                        mesh.visible = true;

                        // Net Charge > 0: Pattern 1 wins cell | Net Charge < 0: Pattern 2 wins cell
                        if (netCharge > 0) {
                            mesh.material.color.setStyle(hex1);
                            p1TerritoryCount++;
                        } else {
                            mesh.material.color.setStyle(hex2);
                            p2TerritoryCount++;
                        }

                        // Opacity strictly maps to the absolute magnitude of net charge
                        mesh.material.opacity = Math.min(Math.abs(netCharge), 1.0);
                    }
                }
            }

            // Update outline box locations & colors on bottom plane
            updateOutlineProjections();
        }

        // Helper to zero out the charge matrix
        function resetBottomPlaneCharges() {
            for (let r = 0; r < GRID_CELLS; r++) {
                grid1Charges[r].fill(0);
            }
            syncBottomPlane3D();
        }

        // --- Animation Loop ---
        function animate3D() {
            requestAnimationFrame(animate3D);
            if (currentMode === '3d') {
                controls.update();
                renderer.render(scene, camera);
            }
        }

        /* GLOBAL HELPER FUNCTIONS */

        function onWindowResize3D() {
            const width = container3D.clientWidth;
            const height = container3D.clientHeight;
            if (width > 0 && height > 0) {
                camera.aspect = width / height;
                camera.updateProjectionMatrix();
                renderer.setSize(width, height);
            }
        }

        function triggerPulse() {
            if (currentMode === '2d') {
                angle2D += 1.5;
            } else {
                grid1.rotation.y += 0.2;
                grid2.rotation.y += 0.2;
            }
        }

        // --- Init & Event Listeners ---
        window.addEventListener('resize', () => {
            resize2D();
            onWindowResize3D();
        });

        // Initial setup calls
        resize2D();
        draw2D();
        animate3D();
    </script>
</body>
</html>