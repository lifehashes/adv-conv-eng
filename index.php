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
    
    <link rel="stylesheet" href="styles.css">
    <style></style>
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
            
            <!-- Dynamic Controls Panel -->
            <div class="controls-panel">
                <div class="pane-title">CONTROL_MODULE</div>
                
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

                <div class="pane-title" style="margin-top: 10px;">PARAMETERS</div>
                
                <div class="stat-line">
                    <span>ROTATION SPEED</span>
                    <input type="range" id="speed-control" min="1" max="10" value="2" style="accent-color: var(--accent-green);">
                </div>

                <div style="margin-top: 15px;">
                    <button class="term-btn" style="width: 100%; border-color: var(--accent-green); color: var(--accent-green);" onclick="triggerPulse()">
                        EXECUTE_SIGNAL
                    </button>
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
        let animFrameId = null;
        let speed = 0.02;

        document.getElementById('speed-control').addEventListener('input', (e) => {
            speed = e.target.value * 0.01;
        });

        // --- Layout Switching (Landscape vs Vertical video production) ---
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
                
                // Resize Three.js renderer if container scale shifted
                onWindowResize3D();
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

        // --- 3D Three.js Engine Setup ---
        const container3D = document.getElementById('canvas-3d-container');
        const scene = new THREE.Scene();
        
        const camera = new THREE.PerspectiveCamera(45, 1, 0.1, 1000);
        camera.position.z = 5;

        const renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true });
        renderer.setSize(container3D.clientWidth || 400, container3D.clientHeight || 400);
        container3D.appendChild(renderer.domElement);

        // Terminal-style Wireframe Cube
        const geometry = new THREE.BoxGeometry(1.8, 1.8, 1.8);
        const material = new THREE.MeshBasicMaterial({
            color: 0x42f485,
            wireframe: true
        });
        const cube = new THREE.Mesh(geometry, material);
        scene.add(cube);

        function animate3D() {
            requestAnimationFrame(animate3D);
            if (currentMode === '3d') {
                cube.rotation.x += speed;
                cube.rotation.y += speed;
                renderer.render(scene, camera);
            }
        }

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
            // Signal execution visual action placeholder
            if (currentMode === '2d') {
                angle2D += 1.5;
            } else {
                cube.rotation.z += 1.5;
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