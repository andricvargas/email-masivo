<?php
// Función para generar un tablero de Sudoku válido
function generarSudoku() {
    // Crear un tablero vacío
    $tablero = array_fill(0, 9, array_fill(0, 9, 0));
    
    // Llenar la diagonal principal (3 cuadrantes) con números válidos
    for ($cuadrante = 0; $cuadrante < 3; $cuadrante++) {
        $numeros = range(1, 9);
        shuffle($numeros);
        $indice = 0;
        for ($i = 0; $i < 3; $i++) {
            for ($j = 0; $j < 3; $j++) {
                $fila = $cuadrante * 3 + $i;
                $col = $cuadrante * 3 + $j;
                $tablero[$fila][$col] = $numeros[$indice++];
            }
        }
    }
    
    // Resolver el resto del tablero usando backtracking
    resolverSudoku($tablero);
    
    // Crear una copia para ocultar algunas celdas (generar el puzzle)
    $puzzle = array();
    for ($i = 0; $i < 9; $i++) {
        $puzzle[$i] = array();
        for ($j = 0; $j < 9; $j++) {
            // Ocultar aproximadamente 40-50 celdas (dificultad media)
            $puzzle[$i][$j] = (rand(1, 100) > 45) ? $tablero[$i][$j] : 0;
        }
    }
    
    return array('puzzle' => $puzzle, 'solucion' => $tablero);
}

// Función para resolver Sudoku usando backtracking
function resolverSudoku(&$tablero) {
    for ($fila = 0; $fila < 9; $fila++) {
        for ($col = 0; $col < 9; $col++) {
            if ($tablero[$fila][$col] == 0) {
                $numeros = range(1, 9);
                shuffle($numeros);
                foreach ($numeros as $num) {
                    if (esValido($tablero, $fila, $col, $num)) {
                        $tablero[$fila][$col] = $num;
                        if (resolverSudoku($tablero)) {
                            return true;
                        }
                        $tablero[$fila][$col] = 0;
                    }
                }
                return false;
            }
        }
    }
    return true;
}

// Función para verificar si un número es válido en una posición
function esValido($tablero, $fila, $col, $num) {
    // Verificar fila
    for ($j = 0; $j < 9; $j++) {
        if ($tablero[$fila][$j] == $num) {
            return false;
        }
    }
    
    // Verificar columna
    for ($i = 0; $i < 9; $i++) {
        if ($tablero[$i][$col] == $num) {
            return false;
        }
    }
    
    // Verificar cuadrante 3x3
    $inicioFila = floor($fila / 3) * 3;
    $inicioCol = floor($col / 3) * 3;
    for ($i = $inicioFila; $i < $inicioFila + 3; $i++) {
        for ($j = $inicioCol; $j < $inicioCol + 3; $j++) {
            if ($tablero[$i][$j] == $num) {
                return false;
            }
        }
    }
    
    return true;
}

// Generar un nuevo tablero
$sudoku = generarSudoku();
$puzzle = $sudoku['puzzle'];
$solucion = $sudoku['solucion'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sudoku - Juego</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }

        .container {
            background: white;
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            max-width: 600px;
            width: 100%;
        }

        h1 {
            text-align: center;
            color: #333;
            margin-bottom: 10px;
            font-size: 2.5em;
        }

        .subtitle {
            text-align: center;
            color: #666;
            margin-bottom: 30px;
            font-size: 0.9em;
        }

        .controls {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }

        button {
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            cursor: pointer;
            transition: all 0.3s;
            font-weight: 600;
        }

        .btn-new {
            background: #667eea;
            color: white;
        }

        .btn-new:hover {
            background: #5568d3;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }

        .btn-check {
            background: #48bb78;
            color: white;
        }

        .btn-check:hover {
            background: #38a169;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(72, 187, 120, 0.4);
        }

        .btn-solve {
            background: #ed8936;
            color: white;
        }

        .btn-solve:hover {
            background: #dd6b20;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(237, 137, 54, 0.4);
        }

        .btn-clear {
            background: #f56565;
            color: white;
        }

        .btn-clear:hover {
            background: #e53e3e;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(245, 101, 101, 0.4);
        }

        .sudoku-container {
            display: flex;
            justify-content: center;
            margin: 20px 0;
        }

        .sudoku-grid {
            display: grid;
            grid-template-columns: repeat(9, 1fr);
            gap: 2px;
            background: #333;
            border: 3px solid #333;
            padding: 2px;
            max-width: 500px;
            width: 100%;
        }

        .cell {
            aspect-ratio: 1;
            background: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.2s;
            border: 1px solid #ddd;
        }

        .cell:hover:not(.fixed) {
            background: #f0f0f0;
            transform: scale(1.05);
        }

        .cell.fixed {
            background: #e8e8e8;
            color: #333;
            cursor: default;
            font-weight: 700;
        }

        .cell.user-input {
            color: #667eea;
        }

        .cell.error {
            background: #fed7d7;
            color: #c53030;
        }

        .cell.selected {
            background: #bee3f8;
            border: 2px solid #3182ce;
        }

        /* Bordes gruesos para los cuadrantes 3x3 */
        .cell:nth-child(3n) {
            border-right: 2px solid #333;
        }

        .cell:nth-child(n+19):nth-child(-n+27),
        .cell:nth-child(n+46):nth-child(-n+54) {
            border-bottom: 2px solid #333;
        }

        .number-pad {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 10px;
            margin-top: 20px;
            max-width: 500px;
            margin-left: auto;
            margin-right: auto;
        }

        .number-btn {
            padding: 15px;
            background: #f7fafc;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 20px;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.2s;
        }

        .number-btn:hover {
            background: #edf2f7;
            border-color: #cbd5e0;
            transform: scale(1.1);
        }

        .number-btn.delete {
            background: #fed7d7;
            border-color: #fc8181;
            color: #c53030;
        }

        .number-btn.delete:hover {
            background: #feb2b2;
        }

        .message {
            text-align: center;
            margin-top: 20px;
            padding: 15px;
            border-radius: 8px;
            font-weight: 600;
            display: none;
        }

        .message.success {
            background: #c6f6d5;
            color: #22543d;
            display: block;
        }

        .message.error {
            background: #fed7d7;
            color: #742a2a;
            display: block;
        }

        .stats {
            display: flex;
            justify-content: space-around;
            margin-top: 20px;
            padding: 15px;
            background: #f7fafc;
            border-radius: 8px;
        }

        .stat-item {
            text-align: center;
        }

        .stat-label {
            font-size: 0.8em;
            color: #666;
        }

        .stat-value {
            font-size: 1.5em;
            font-weight: bold;
            color: #333;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🧩 Sudoku</h1>
        <p class="subtitle">Cada vez que recargas la página, se genera un nuevo tablero</p>
        
        <div class="controls">
            <button class="btn-new" onclick="location.reload()">🔄 Nuevo Juego</button>
            <button class="btn-check" onclick="verificarTablero()">✓ Verificar</button>
            <button class="btn-solve" onclick="mostrarSolucion()">💡 Solución</button>
            <button class="btn-clear" onclick="limpiarUsuario()">🗑️ Limpiar</button>
        </div>

        <div class="sudoku-container">
            <div class="sudoku-grid" id="sudokuGrid"></div>
        </div>

        <div class="number-pad">
            <?php for ($i = 1; $i <= 9; $i++): ?>
                <button class="number-btn" onclick="seleccionarNumero(<?php echo $i; ?>)"><?php echo $i; ?></button>
            <?php endfor; ?>
            <button class="number-btn delete" onclick="seleccionarNumero(0)">🗑️</button>
        </div>

        <div id="message" class="message"></div>

        <div class="stats">
            <div class="stat-item">
                <div class="stat-label">Celdas Completadas</div>
                <div class="stat-value" id="completed">0/81</div>
            </div>
            <div class="stat-item">
                <div class="stat-label">Errores</div>
                <div class="stat-value" id="errors">0</div>
            </div>
        </div>
    </div>

    <script>
        // Datos del tablero desde PHP
        const puzzle = <?php echo json_encode($puzzle); ?>;
        const solucion = <?php echo json_encode($solucion); ?>;
        
        let tablero = JSON.parse(JSON.stringify(puzzle)); // Copia del puzzle
        let celdaSeleccionada = null;
        let errores = 0;

        // Inicializar el tablero
        function inicializarTablero() {
            const grid = document.getElementById('sudokuGrid');
            grid.innerHTML = '';
            
            for (let i = 0; i < 9; i++) {
                for (let j = 0; j < 9; j++) {
                    const cell = document.createElement('div');
                    cell.className = 'cell';
                    cell.dataset.row = i;
                    cell.dataset.col = j;
                    
                    if (puzzle[i][j] !== 0) {
                        cell.textContent = puzzle[i][j];
                        cell.classList.add('fixed');
                    } else {
                        cell.classList.add('user-input');
                    }
                    
                    cell.addEventListener('click', () => seleccionarCelda(i, j));
                    grid.appendChild(cell);
                }
            }
            
            actualizarEstadisticas();
        }

        // Seleccionar una celda
        function seleccionarCelda(fila, col) {
            // No permitir seleccionar celdas fijas
            if (puzzle[fila][col] !== 0) {
                return;
            }

            // Remover selección anterior
            if (celdaSeleccionada) {
                const prevCell = document.querySelector(`[data-row="${celdaSeleccionada.row}"][data-col="${celdaSeleccionada.col}"]`);
                if (prevCell) {
                    prevCell.classList.remove('selected');
                }
            }

            // Seleccionar nueva celda
            celdaSeleccionada = { row: fila, col: col };
            const cell = document.querySelector(`[data-row="${fila}"][data-col="${col}"]`);
            cell.classList.add('selected');
        }

        // Seleccionar un número
        function seleccionarNumero(num) {
            if (!celdaSeleccionada) {
                mostrarMensaje('Por favor, selecciona una celda primero', 'error');
                return;
            }

            const { row, col } = celdaSeleccionada;
            
            // No permitir modificar celdas fijas
            if (puzzle[row][col] !== 0) {
                mostrarMensaje('No puedes modificar esta celda', 'error');
                return;
            }

            const cell = document.querySelector(`[data-row="${row}"][data-col="${col}"]`);
            
            if (num === 0) {
                // Eliminar número
                tablero[row][col] = 0;
                cell.textContent = '';
                cell.classList.remove('error');
            } else {
                // Colocar número
                tablero[row][col] = num;
                cell.textContent = num;
                
                // Verificar si es correcto
                if (tablero[row][col] === solucion[row][col]) {
                    cell.classList.remove('error');
                } else {
                    cell.classList.add('error');
                    errores++;
                    document.getElementById('errors').textContent = errores;
                }
            }
            
            actualizarEstadisticas();
            ocultarMensaje();
        }

        // Verificar el tablero completo
        function verificarTablero() {
            let correcto = true;
            let completo = true;
            
            for (let i = 0; i < 9; i++) {
                for (let j = 0; j < 9; j++) {
                    const cell = document.querySelector(`[data-row="${i}"][data-col="${j}"]`);
                    
                    if (tablero[i][j] === 0) {
                        completo = false;
                    }
                    
                    if (tablero[i][j] !== solucion[i][j]) {
                        correcto = false;
                        cell.classList.add('error');
                    } else {
                        cell.classList.remove('error');
                    }
                }
            }
            
            if (completo && correcto) {
                mostrarMensaje('¡Felicidades! Has completado el Sudoku correctamente 🎉', 'success');
            } else if (completo) {
                mostrarMensaje('El tablero está completo pero tiene errores. Revisa los números marcados en rojo.', 'error');
            } else {
                mostrarMensaje('El tablero no está completo. Faltan ' + contarCeldasVacias() + ' celdas.', 'error');
            }
        }

        // Mostrar la solución
        function mostrarSolucion() {
            if (confirm('¿Estás seguro de que quieres ver la solución? Esto reiniciará el juego.')) {
                for (let i = 0; i < 9; i++) {
                    for (let j = 0; j < 9; j++) {
                        const cell = document.querySelector(`[data-row="${i}"][data-col="${j}"]`);
                        tablero[i][j] = solucion[i][j];
                        cell.textContent = solucion[i][j];
                        cell.classList.remove('error', 'user-input');
                        cell.classList.add('fixed');
                    }
                }
                actualizarEstadisticas();
                mostrarMensaje('Solución mostrada', 'success');
            }
        }

        // Limpiar solo las celdas del usuario
        function limpiarUsuario() {
            if (confirm('¿Estás seguro de que quieres limpiar todas tus respuestas?')) {
                for (let i = 0; i < 9; i++) {
                    for (let j = 0; j < 9; j++) {
                        if (puzzle[i][j] === 0) {
                            const cell = document.querySelector(`[data-row="${i}"][data-col="${j}"]`);
                            tablero[i][j] = 0;
                            cell.textContent = '';
                            cell.classList.remove('error');
                        }
                    }
                }
                errores = 0;
                document.getElementById('errors').textContent = errores;
                actualizarEstadisticas();
                ocultarMensaje();
            }
        }

        // Contar celdas vacías
        function contarCeldasVacias() {
            let vacias = 0;
            for (let i = 0; i < 9; i++) {
                for (let j = 0; j < 9; j++) {
                    if (tablero[i][j] === 0) vacias++;
                }
            }
            return vacias;
        }

        // Actualizar estadísticas
        function actualizarEstadisticas() {
            const completadas = 81 - contarCeldasVacias();
            document.getElementById('completed').textContent = completadas + '/81';
        }

        // Mostrar mensaje
        function mostrarMensaje(texto, tipo) {
            const message = document.getElementById('message');
            message.textContent = texto;
            message.className = 'message ' + tipo;
        }

        // Ocultar mensaje
        function ocultarMensaje() {
            const message = document.getElementById('message');
            message.className = 'message';
        }

        // Inicializar al cargar
        window.addEventListener('DOMContentLoaded', inicializarTablero);

        // Navegación con teclado
        document.addEventListener('keydown', (e) => {
            if (!celdaSeleccionada) return;
            
            const { row, col } = celdaSeleccionada;
            let nuevaFila = row;
            let nuevaCol = col;
            
            switch(e.key) {
                case 'ArrowUp':
                    nuevaFila = Math.max(0, row - 1);
                    e.preventDefault();
                    break;
                case 'ArrowDown':
                    nuevaFila = Math.min(8, row + 1);
                    e.preventDefault();
                    break;
                case 'ArrowLeft':
                    nuevaCol = Math.max(0, col - 1);
                    e.preventDefault();
                    break;
                case 'ArrowRight':
                    nuevaCol = Math.min(8, col + 1);
                    e.preventDefault();
                    break;
                case '1': case '2': case '3': case '4': case '5':
                case '6': case '7': case '8': case '9':
                    seleccionarNumero(parseInt(e.key));
                    return;
                case '0': case 'Delete': case 'Backspace':
                    seleccionarNumero(0);
                    return;
                default:
                    return;
            }
            
            seleccionarCelda(nuevaFila, nuevaCol);
        });
    </script>
</body>
</html>

