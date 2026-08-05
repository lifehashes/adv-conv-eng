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
    
    <!-- Three.js (CDN for quick prototyping) -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js"></script>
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
            FRAME_BUFFER: 1080x1080 (1:1 SQUARE) // RECORDING_READY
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
            const engine = id === 1 ? p1Engine : p2Engine;
            if (!engine || !engine.isActive) return;

            const stillActive = engine.computeNextGeneration();
            engine.render();
            updatePatternTelemetry(id, engine);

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
            }
        }

        // --- Pattern Text Inputs Handlers ---
        function onBinaryInput(patternId) {
            pausePattern(patternId);
            const binaryVal = document.getElementById(`ptrn${patternId}-binary`).value.replace(/[^01]/g, '');
            const rleVal = RLEParser.binaryToRLE(binaryVal);
            document.getElementById(`ptrn${patternId}-rle`).value = rleVal;

            const engine = patternId === 1 ? p1Engine : p2Engine;
            if (engine && binaryVal.length > 0) {
                engine.loadFromBinary(binaryVal);
                engine.render();
                updatePatternTelemetry(patternId, engine);
            }
        }

        function onRLEInput(patternId) {
            pausePattern(patternId);
            const rleVal = document.getElementById(`ptrn${patternId}-rle`).value;
            const binaryVal = RLEParser.parseToBinary(rleVal, GRID_SIZE);
            document.getElementById(`ptrn${patternId}-binary`).value = binaryVal;

            const engine = patternId === 1 ? p1Engine : p2Engine;
            if (engine && binaryVal.length > 0) {
                engine.loadFromBinary(binaryVal);
                engine.render();
                updatePatternTelemetry(patternId, engine);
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
                const size = canvas2D.width * 0.25;

                ctx2D.save();
                ctx2D.translate(cx, cy);
                ctx2D.rotate(angle2D);

                // Wireframe Square Aesthetic
                ctx2D.strokeStyle = '#42f485';
                ctx2D.lineWidth = 2;
                ctx2D.shadowBlur = 10;
                ctx2D.shadowColor = '#42f485';
                ctx2D.strokeRect(-size / 2, -size / 2, size, size);

                ctx2D.restore();
                angle2D += speed;
            }
            requestAnimationFrame(draw2D);
        }

        // --- 3D Three.js Engine Setup with OrbitControls & Dual Grids ---
        const container3D = document.getElementById('canvas-3d-container');
        const scene = new THREE.Scene();

        // Camera Setup
        const camera = new THREE.PerspectiveCamera(45, 1, 0.1, 1000);
        camera.position.set(0, 15, 25);

        // WebGL Renderer
        const renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true });
        renderer.setSize(container3D.clientWidth || 400, container3D.clientHeight || 400);
        container3D.appendChild(renderer.domElement);

        // OrbitControls Init
        const controls = new THREE.OrbitControls(camera, renderer.domElement);
        controls.enableDamping = true;
        controls.dampingFactor = 0.05;

        // Helper to create hollow cell rings
        function createHollowGrid(gridSize, spacing, ringRadius, ringThickness) {
            const gridGroup = new THREE.Group();

            // 1. Add faint blue-grey GridHelper background
            const gridLength = gridSize * spacing;
            const gridHelper = new THREE.GridHelper(gridLength, gridSize, 0x4a6572, 0x2c3e50);
            // GridHelper sits on the XZ plane by default
            gridGroup.add(gridHelper);

            // 2. Ring Geometry (RingBufferGeometry: innerRadius, outerRadius, thetaSegments)
            const ringGeo = new THREE.RingGeometry(
                ringRadius - ringThickness, 
                ringRadius, 
                32
            );
            // Neutral grey material for empty/hollow state
            const ringMat = new THREE.MeshBasicMaterial({ 
                color: 0x888888, 
                side: THREE.DoubleSide 
            });

            const halfLength = gridLength / 2;
            const offset = spacing / 2;

            // Instantiate hollow rings for each cell position (16x16)
            for (let row = 0; row < gridSize; row++) {
                for (let col = 0; col < gridSize; col++) {
                    const mesh = new THREE.Mesh(ringGeo, ringMat);

                    // Lay ring flat facing upward along the grid plane (X-Z)
                    mesh.rotation.x = Math.PI / 2;

                    // Compute center coordinates for each cell
                    mesh.position.x = -halfLength + offset + col * spacing;
                    mesh.position.z = -halfLength + offset + row * spacing;
                    mesh.position.y = 0.01; // Slight offset above grid lines to avoid z-fighting

                    gridGroup.add(mesh);
                }
            }

            return gridGroup;
        }

        // Instantiate Dual Grids (Pattern 1 and Pattern 2)
        const GRID_CELLS = 16;
        const SPACING = 1;
        const RING_RADIUS = 0.38;
        const RING_THICKNESS = 0.06;

        // Pattern Grid 1 (Positioned slightly to the left)
        const grid1 = createHollowGrid(GRID_CELLS, SPACING, RING_RADIUS, RING_THICKNESS);
        grid1.position.x = -9;
        scene.add(grid1);

        // Pattern Grid 2 (Positioned slightly to the right)
        const grid2 = createHollowGrid(GRID_CELLS, SPACING, RING_RADIUS, RING_THICKNESS);
        grid2.position.x = 9;
        scene.add(grid2);

        // --- Animation Loop ---
        function animate3D() {
            requestAnimationFrame(animate3D);
            if (currentMode === '3d') {
                controls.update(); // Required for smooth damping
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