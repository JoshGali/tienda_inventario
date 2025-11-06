<?php
session_start();

// Redirigir si no hay sesión iniciada
if (!isset($_SESSION['usuario'])) {
    header("Location: login_tienda.php");
    exit;
}

// Ruta del archivo de inventario
$dataFile = __DIR__ . '/data/inventario.json';

// Crear carpeta /data si no existe
if (!is_dir(__DIR__ . '/data')) {
    mkdir(__DIR__ . '/data', 0777, true);
}

// Crear el archivo si no existe
if (!file_exists($dataFile)) {
    file_put_contents($dataFile, json_encode([], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

// Cargar inventario
$inventario = json_decode(file_get_contents($dataFile), true);
if (!is_array($inventario)) {
    $inventario = [];
}

// --- ACCIONES PRINCIPALES ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // AGREGAR PRODUCTO
    if (isset($_POST['agregar'])) {
        $nombre = trim($_POST['nombre']);
        $cantidad = intval($_POST['cantidad']);
        $precio = floatval($_POST['precio']);

        if ($nombre !== '' && $cantidad > 0 && $precio > 0) {
            $existe = false;
            foreach ($inventario as &$producto) {
                if (strcasecmp($producto['nombre'], $nombre) === 0) {
                    $producto['cantidad'] += $cantidad;
                    $existe = true;
                    break;
                }
            }
            unset($producto); // evita referencias persistentes

            if (!$existe) {
                $inventario[] = [
                    'nombre' => $nombre,
                    'cantidad' => $cantidad,
                    'precio' => $precio
                ];
            }

            file_put_contents($dataFile, json_encode($inventario, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
            header("Location: " . $_SERVER['PHP_SELF'] . "?ok=1");
            exit;
        }
    }

    // ELIMINAR PRODUCTO
    if (isset($_POST['eliminar'])) {
        $nombreEliminar = trim($_POST['nombre_eliminar']);
        $cantidadEliminar = intval($_POST['cantidad_eliminar']);

        foreach ($inventario as $index => &$producto) {
            if (strcasecmp($producto['nombre'], $nombreEliminar) === 0) {
                if ($cantidadEliminar >= $producto['cantidad']) {
                    unset($inventario[$index]);
                } else {
                    $producto['cantidad'] -= $cantidadEliminar;
                }
                break;
            }
        }
        unset($producto);

        $inventario = array_values($inventario);
        file_put_contents($dataFile, json_encode($inventario, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        header("Location: " . $_SERVER['PHP_SELF'] . "?ok=2");
        exit;
    }

    // BUSCAR PRODUCTOS
    if (isset($_POST['buscar'])) {
        $busqueda = strtolower(trim($_POST['busqueda']));
        $inventario = array_filter($inventario, function ($producto) use ($busqueda) {
            return str_contains(strtolower($producto['nombre']), $busqueda);
        });
    }

    // Evita duplicación de datos al refrescar
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Inventario - Tienda</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f3f6fa;
            margin: 0;
            padding: 0;
        }
        header {
            background-color: #283593;
            color: white;
            padding: 15px;
            text-align: center;
            font-size: 22px;
        }
        .contenedor {
            display: flex;
            justify-content: space-around;
            align-items: flex-start;
            margin: 20px;
            gap: 20px;
        }
        .formulario, .tabla {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
            width: 45%;
        }
        .formulario h3 {
            margin-top: 0;
            color: #283593;
        }
        input[type=text], input[type=number] {
            width: 90%;
            padding: 8px;
            margin: 5px 0;
            border-radius: 6px;
            border: 1px solid #ccc;
        }
        input[type=submit], button {
            background-color: #3949ab;
            color: white;
            border: none;
            padding: 10px 15px;
            border-radius: 6px;
            cursor: pointer;
            margin-top: 10px;
        }
        input[type=submit]:hover, button:hover {
            background-color: #303f9f;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        th, td {
            padding: 8px;
            border-bottom: 1px solid #ddd;
            text-align: center;
        }
        th {
            background-color: #3f51b5;
            color: white;
        }
        .cerrar {
            text-align: center;
            margin: 20px;
        }
        .cerrar form {
            display: inline;
        }
        .mensaje-ok {
            text-align: center;
            margin: 10px;
            color: green;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <header>Gestión de Inventario</header>

    <?php if (isset($_GET['ok'])): ?>
        <div class="mensaje-ok">
            <?= $_GET['ok'] == 1 ? '✅ Producto agregado correctamente.' : '🗑️ Producto actualizado o eliminado.' ?>
        </div>
    <?php endif; ?>

    <div class="contenedor">
        <div class="formulario">
            <h3>Agregar producto</h3>
            <form method="post">
                <input type="text" name="nombre" placeholder="Nombre del producto" required><br>
                <input type="number" name="cantidad" placeholder="Cantidad" required><br>
                <input type="number" name="precio" step="0.01" placeholder="Precio" required><br>
                <input type="submit" name="agregar" value="Agregar Producto">
            </form>

            <h3>Eliminar producto</h3>
            <form method="post">
                <input type="text" name="nombre_eliminar" placeholder="Nombre del producto" required><br>
                <input type="number" name="cantidad_eliminar" placeholder="Cantidad a eliminar" required><br>
                <input type="submit" name="eliminar" value="Eliminar">
            </form>

            <h3>Buscar producto</h3>
            <form method="post">
                <input type="text" name="busqueda" placeholder="Buscar por nombre" required><br>
                <input type="submit" name="buscar" value="Buscar">
            </form>
        </div>

        <div class="tabla">
            <h3>Inventario actual</h3>
            <table>
                <tr>
                    <th>Producto</th>
                    <th>Cantidad</th>
                    <th>Precio</th>
                </tr>
                <?php if (count($inventario) > 0): ?>
                    <?php foreach ($inventario as $producto): ?>
                        <tr>
                            <td><?= htmlspecialchars($producto['nombre']) ?></td>
                            <td><?= htmlspecialchars($producto['cantidad']) ?></td>
                            <td>$<?= number_format($producto['precio'], 2) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="3">No hay productos en inventario.</td></tr>
                <?php endif; ?>
            </table>
        </div>
    </div>

    <div class="cerrar">
        <form action="logout.php" method="post">
            <button type="submit">Cerrar sesión</button>
        </form>
    </div>
</body>
</html>
