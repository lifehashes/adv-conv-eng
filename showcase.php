<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Glyph Showcase</title>
    <!-- Link external stylesheet from project -->
    <link rel="stylesheet" href="styles.css">
    <style>
        /* Showcase-specific layout adjustments for dual side-by-side stages */
        .showcase-container {
            display: flex;
            gap: 20px;
            width: 100%;
            justify-content: center;
            align-items: flex-start;
        }
        .display-unit {
            flex: 1;
            display: flex;
            flex-direction: column;
            gap: 15px;
            max-width: 600px;
        }
        .display-unit .stage-box {
            width: 100%;
            aspect-ratio: 1 / 1;
            max-height: none;
        }
        /* Prominent Glyph Metadata Styling */
        .glyph-metadata {
            text-align: center;
            display: flex;
            flex-direction: column;
            gap: 4px;
            padding: 4px 0;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        .glyph-title {
            font-size: 1rem;
            font-weight: bold;
            letter-spacing: 1.5px;
            text-transform: uppercase;
        }
        .glyph-owner {
            font-size: 0.65rem;
            color: var(--text-dim);
            letter-spacing: 1px;
        }
    </style>
</head>
<body>

<div class="outer-frame">
    <div class="terminal-header">[ SYSTEM INITIALIZED // GLYPH SHOWCASE V1.0 ]</div>
    
    <div class="workspace layout-left">
        <!-- Showcase Main Viewport: Side-by-Side Equal Display Areas -->
        <div class="showcase-container">
            
            <!-- Display Area Alpha -->
            <div class="display-unit">
                <div class="pane-title">DISPLAY ALPHA</div>
                <div class="stage-box">
                    <canvas id="canvas-alpha"></canvas>
                </div>
                <!-- Prominent Title and Owner Display -->
                <div class="glyph-metadata">
                    <div id="name-alpha" class="glyph-title">AWAITING GLYPH...</div>
                    <div id="owner-alpha" class="glyph-owner">OWNER: ---</div>
                </div>
                <div class="controls-panel" style="width: 100%;">
                    <div class="stat-line"><span>Origin Hash:</span> <span id="hash-alpha-orig" style="color:var(--text-dim);">---</span></div>
                    <div class="stat-line"><span>Current Status:</span> <span id="status-alpha">STANDBY</span></div>
                    <div class="stat-line"><span>Generation:</span> <span id="gen-alpha">0</span></div>
                    <div class="stat-line"><span>Population:</span> <span id="pop-alpha">0</span></div>
                    <div class="stat-line"><span>Terminal Metric:</span> <span id="term-alpha">---</span></div>
                </div>
            </div>

            <!-- Display Area Beta -->
            <div class="display-unit">
                <div class="pane-title">DISPLAY BETA</div>
                <div class="stage-box">
                    <canvas id="canvas-beta"></canvas>
                </div>
                <!-- Prominent Title and Owner Display -->
                <div class="glyph-metadata">
                    <div id="name-beta" class="glyph-title">AWAITING GLYPH...</div>
                    <div id="owner-beta" class="glyph-owner">OWNER: ---</div>
                </div>
                <div class="controls-panel" style="width: 100%;">
                    <div class="stat-line"><span>Origin Hash:</span> <span id="hash-beta-orig" style="color:var(--text-dim);">---</span></div>
                    <div class="stat-line"><span>Current Status:</span> <span id="status-beta">STANDBY</span></div>
                    <div class="stat-line"><span>Generation:</span> <span id="gen-beta">0</span></div>
                    <div class="stat-line"><span>Population:</span> <span id="pop-beta">0</span></div>
                    <div class="stat-line"><span>Terminal Metric:</span> <span id="term-beta">---</span></div>
                </div>
            </div>

        </div>
    </div>
</div>

<!-- Load External JavaScript Modules -->
<script src="js/sha256.js"></script>
<script src="js/rle_parser.js"></script>
<script src="js/gol.js"></script>

<script>
    // Controller class to handle animation loop and stats for each showcase unit
    class GlyphShowcaseRunner {
        constructor(canvasId, nameId, ownerId, hashId, statusId, genId, popId, termId, targetFPS = 10) {
            this.canvasId = canvasId;
            this.nameEl = document.getElementById(nameId);
            this.ownerEl = document.getElementById(ownerId);
            this.hashEl = document.getElementById(hashId);
            this.statusEl = document.getElementById(statusId);
            this.genEl = document.getElementById(genId);
            this.popEl = document.getElementById(popId);
            this.termEl = document.getElementById(termId);

            this.engine = null;
            this.isRunning = false;
            this.fps = targetFPS;
            this.frameInterval = 1000 / this.fps;
            this.lastFrameTime = 0;
            this.animFrameId = null;
        }

        async load() {
            try {
                this.statusEl.textContent = "FETCHING...";
                const response = await fetch('php/fetch_glyph.php');
                const data = await response.json();

                if (!data.success) {
                    console.error('Failed to load glyph:', data.error);
                    this.nameEl.textContent = "LOAD FAILED";
                    this.statusEl.textContent = "ERROR";
                    return false;
                }

                // Initialize LifeEngine with 16x16 grid size
                this.engine = new LifeEngine(this.canvasId, 16);
                this.engine.loadFromBinary(data.bin);

                // UI Metadata setup
                this.nameEl.textContent = data.name;
                this.nameEl.style.color = this.engine.intrinsicColor;
                this.ownerEl.textContent = `OWNER: ${data.owner || 'ANONYMOUS'}`;
                this.hashEl.textContent = this.engine.originHash.substring(0, 12) + '...';

                this.updateStats();
                this.engine.render();
                return true;
            } catch (error) {
                console.error('Network or parsing error:', error);
                this.nameEl.textContent = "CONNECTION ERROR";
                this.statusEl.textContent = "ERROR";
                return false;
            }
        }

        updateStats() {
            if (!this.engine) return;
            this.genEl.textContent = this.engine.iteration;
            this.popEl.textContent = this.engine.getPopulationCount();

            if (!this.engine.isActive) {
                this.statusEl.textContent = "TERMINATED";
                this.statusEl.style.color = "#ff5555";
                this.termEl.textContent = this.engine.terminal || "LOOP DETECTED";
            } else {
                this.statusEl.textContent = this.isRunning ? "RUNNING" : "PAUSED";
                this.statusEl.style.color = this.isRunning ? "var(--accent-green)" : "var(--text-dim)";
            }
        }

        start() {
            if (!this.engine || this.isRunning) return;
            this.isRunning = true;
            this.lastFrameTime = performance.now();
            this.loop(this.lastFrameTime);
        }

        stop() {
            this.isRunning = false;
            if (this.animFrameId) {
                cancelAnimationFrame(this.animFrameId);
            }
            this.updateStats();
        }

        loop(timestamp) {
            if (!this.isRunning) return;

            const delta = timestamp - this.lastFrameTime;

            if (delta >= this.frameInterval) {
                this.lastFrameTime = timestamp - (delta % this.frameInterval);

                if (this.engine.isActive) {
                    const stillActive = this.engine.computeNextGeneration();
                    this.engine.render();
                    this.updateStats();

                    if (!stillActive) {
                        this.stop();
                        return;
                    }
                } else {
                    this.stop();
                    return;
                }
            }

            this.animFrameId = requestAnimationFrame((ts) => this.loop(ts));
        }
    }

    // Initialize both runner instances on DOM load
    window.addEventListener('DOMContentLoaded', async () => {
        const runnerAlpha = new GlyphShowcaseRunner(
            'canvas-alpha', 'name-alpha', 'owner-alpha', 'hash-alpha-orig', 
            'status-alpha', 'gen-alpha', 'pop-alpha', 'term-alpha', 10 // 10 FPS
        );

        const runnerBeta = new GlyphShowcaseRunner(
            'canvas-beta', 'name-beta', 'owner-beta', 'hash-beta-orig', 
            'status-beta', 'gen-beta', 'pop-beta', 'term-beta', 10 // 10 FPS
        );

        const loadedA = await runnerAlpha.load();
        const loadedB = await runnerBeta.load();

        if (loadedA) runnerAlpha.start();
        if (loadedB) runnerBeta.start();
    });
</script>

</body>
</html>