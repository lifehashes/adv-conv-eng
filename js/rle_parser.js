const RLEParser = {
    /**
     * Converts RLE string to a Binary String for the Glyph Engine
     * Handles variable grid sizes automatically based on header dimensions
     */
    parseToBinary: function(rle, targetN) {
        const lines = rle.split('\n');
        let rleData = "";
        let width = 0, height = 0;

        for (let line of lines) {
            line = line.trim();
            if (line.startsWith('#') || line === "") continue;
            if (line.startsWith('x')) {
                const parts = line.split(',');
                width = parseInt(parts[0].split('=')[1]);
                height = parseInt(parts[1].split('=')[1]);
                continue;
            }
            rleData += line;
        }

        // Initialize a 2D array for the bounding box
        let grid = Array.from({ length: height }, () => Array(width).fill(0));
        
        let currentRow = 0;
        let currentCol = 0;
        let countStr = "";

        for (let i = 0; i < rleData.length; i++) {
            const char = rleData[i];
            if (char === '!') break; 

            if (!isNaN(parseInt(char))) {
                countStr += char;
            } else {
                let count = countStr === "" ? 1 : parseInt(countStr);
                countStr = "";

                if (char === 'b') { 
                    currentCol += count;
                } else if (char === 'o') { 
                    for (let j = 0; j < count; j++) {
                        if (currentRow < height && currentCol < width) {
                            grid[currentRow][currentCol] = 1;
                        }
                        currentCol++;
                    }
                } else if (char === '$') { 
                    currentRow += count;
                    currentCol = 0;
                }
            }
        }

        // Center the pattern in the targetN x targetN binary string
        let binaryResult = "";
        const offsetRow = Math.floor((targetN - height) / 2);
        const offsetCol = Math.floor((targetN - width) / 2);

        for (let y = 0; y < targetN; y++) {
            for (let x = 0; x < targetN; x++) {
                const sourceY = y - offsetRow;
                const sourceX = x - offsetCol;

                if (sourceY >= 0 && sourceY < height && sourceX >= 0 && sourceX < width) {
                    binaryResult += grid[sourceY][sourceX];
                } else {
                    binaryResult += "0";
                }
            }
        }

        return binaryResult;
    }, 

    /**
     * Converts a flat binary string into a clean RLE string with Toroidal rule annotations
     * Dynamically determines dimension N from string length
     */
    binaryToRLE: function(binaryString) {
        if (!binaryString || binaryString.length === 0) return "";
        
        // Calculate N dynamically from the length of the sequence matrix (e.g., 256 -> 16, 1024 -> 32)
        let n = Math.sqrt(binaryString.length);
        if (!Number.isInteger(n)) return "ERROR: Binary string length must be a perfect square.";
        
        // Inject your signature Toroidal snippet into the rule declaration block
        let rle = `x = ${n}, y = ${n}, rule = B3/S23:T${n},${n}\n`;
        let currentRun = 0;
        let currentType = null; 

        for (let y = 0; y < n; y++) {
            let rowRun = "";
            currentRun = 0;
            currentType = null;

            for (let x = 0; x < n; x++) {
                const idx = y * n + x;
                const cell = binaryString[idx];
                const type = (cell === '1') ? 'o' : 'b';

                if (currentType === null) {
                    currentType = type;
                    currentRun = 1;
                } else if (currentType === type) {
                    currentRun++;
                } else {
                    rowRun += (currentRun > 1 ? currentRun : "") + currentType;
                    currentType = type;
                    currentRun = 1;
                }
            }
            
            if (currentType === 'o' || (currentType === 'b' && rowRun !== "")) {
                rowRun += (currentRun > 1 ? currentRun : "") + currentType;
            }
            
            rle += rowRun + (y === n - 1 ? "!" : "$");
        }

        // Compress rows and clip dead space trailing lines cleanly
        return rle.replace(/\$+!/, "!");
    }
};