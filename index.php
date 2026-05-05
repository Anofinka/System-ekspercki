<?php
// Połączenie z bazą danych
$host = 'xao6f.h.filess.io';
$db = 'Project_everything';
$user = 'Project_everything';
$password = '27ff9f62719b4eb7cbf071aaf3f2dbce94b6676b';
$port = 3307;

$conn = new mysqli($host, $user, $password, $db, $port);
if ($conn->connect_error) {
    die("Błąd połączenia: " . $conn->connect_error);
}

// Obsługa POST - wyświetlenie podsumowania
$selected_products = [];
$remaining_budget = 0; // Ustawienie zmiennej na 0 na początku
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $budget = $_POST['budget'];
    $season = $_POST['season'];
    $products = $_POST['products'] ?? [];
    $ratings = $_POST['ratings'] ?? [];

    // Ustawienie wartości dla pozostałego budżetu
    $remaining_budget = $budget;

    // Sprawdź, czy są wybrane produkty
    if (!empty($products)) {
        // Tworzymy odpowiednią liczbę placeholderów w zapytaniu SQL
        $placeholders = implode(',', array_fill(0, count($products), '?'));

        // Zapytanie SQL, które pobiera wybrane produkty
        $sql = "SELECT id, product_name, price FROM warzywa WHERE id IN ($placeholders)";
        $stmt = $conn->prepare($sql);

        // Przekazujemy dynamiczne parametry do zapytania
        $types = str_repeat('i', count($products)); // 'i' dla typu integer
        $stmt->bind_param($types, ...$products);

        $stmt->execute();
        $result = $stmt->get_result();

        // Obliczamy łączną cenę wszystkich wybranych produktów
        $total_price = 0;
        $products_info = [];

        // Zbieramy informacje o produktach
        while ($row = $result->fetch_assoc()) {
            $products_info[] = [
                'id' => $row['id'],
                'name' => $row['product_name'],
                'price' => $row['price']
            ];
            $total_price += $row['price'];
        }

        // Jeśli całkowita cena produktów nie przekracza budżetu
        if ($total_price <= $remaining_budget) {
            // Oblicz, ile pieniędzy mamy na każdy produkt
            $money_per_product = floor($remaining_budget / count($products_info));

            // Obliczamy ilość każdego produktu na podstawie dostępnego budżetu
            foreach ($products_info as $product) {
                $max_quantity = floor($money_per_product / $product['price']);
                if ($max_quantity > 0) {
                    // Zaktualizuj dane produktu
                    $product_found = false;
                    foreach ($selected_products as $key => $existing_product) {
                        // Jeśli produkt już istnieje, zwiększamy jego ilość
                        if ($existing_product['name'] === $product['name']) {
                            $selected_products[$key]['quantity'] += $max_quantity;
                            $selected_products[$key]['cost'] += $max_quantity * $product['price'];
                            $remaining_budget -= $max_quantity * $product['price'];
                            $product_found = true;
                            break;
                        }
                    }

                    // Jeśli produkt nie istnieje, dodajemy go
                    if (!$product_found) {
                        $selected_products[] = [
                            'name' => $product['name'],
                            'quantity' => $max_quantity,
                            'price' => $product['price'],
                            'cost' => $max_quantity * $product['price']
                        ];
                        $remaining_budget -= $max_quantity * $product['price'];
                    }
                }
            }
        }

        // Jeżeli po tym procesie pozostaje jeszcze budżet, spróbujmy rozdzielić go na produkty
        if ($remaining_budget > 0) {
            // Zaczynamy dodawać produkty do tych, które już zostały wybrane
            foreach ($selected_products as $key => $product) {
                $cost_per_unit = $product['price'];
                if ($remaining_budget >= $cost_per_unit) {
                    $selected_products[$key]['quantity'] += 1;
                    $selected_products[$key]['cost'] += $cost_per_unit;
                    $remaining_budget -= $cost_per_unit;
                }
            }
        }

        // Jeżeli po rozdzieleniu zostaje nadal budżet, spróbujmy kupić jeszcze produkty
        if ($remaining_budget > 0) {
            foreach ($products_info as $product) {
                // Dodajemy nowe produkty, jeśli zmieszczą się w budżecie
                $max_quantity = floor($remaining_budget / $product['price']);
                if ($max_quantity > 0) {
                    // Sprawdzamy, czy już mamy taki produkt
                    $product_found = false;
                    foreach ($selected_products as $key => $existing_product) {
                        if ($existing_product['name'] === $product['name']) {
                            $selected_products[$key]['quantity'] += $max_quantity;
                            $selected_products[$key]['cost'] += $max_quantity * $product['price'];
                            $remaining_budget -= $max_quantity * $product['price'];
                            $product_found = true;
                            break;
                        }
                    }

                    // Jeżeli produkt nie był jeszcze dodany, dodajemy go
                    if (!$product_found) {
                        $selected_products[] = [
                            'name' => $product['name'],
                            'quantity' => $max_quantity,
                            'price' => $product['price'],
                            'cost' => $max_quantity * $product['price']
                        ];
                        $remaining_budget -= $max_quantity * $product['price'];
                    }
                }
            }
        }
    } else {
        echo "Nie wybrano żadnych produktów.";
    }
}
?>




<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Ekspercki - Optymalny Dobór Roślin</title>
    <style>
      /* Zmieniona kolorystyka */
/* Zmieniona kolorystyka */
body {
    font-family: 'Arial', sans-serif;
    margin: 0;
    padding: 0;
    background-color: #ecf0f1;
    color: #34495e;
    display: flex;
    flex-direction: column;
    justify-content: center;
    min-height: 100vh;
}

h1, h2 {
    color: #34495e;
}

.form-container, .products-container, .summary-table {
    margin: 20px;
    padding: 20px;
    background: #fff;
    border-radius: 8px;
    box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
}

.form-container {
    max-width: 900px;
    margin: 20px auto;
    background-color: #f5f6fa;
}

.input-group {
    margin-bottom: 15px;
}

.input-group label {
    display: block;
    font-size: 1.2em;
    margin-bottom: 5px;
    color: #2c3e50;
}

.input-group input,
.input-group select,
.form-container button {
    width: 100%;
    padding: 10px;
    font-size: 1em;
    margin-top: 5px;
    border-radius: 5px;
    border: 1px solid #ccc;
    background-color: #fff;
    color: #34495e;
}

.form-container button {
    background-color: #3498db;
    color: white;
    cursor: pointer;
}

.form-container button:hover {
    background-color: #2980b9;
}

/* Poprawiony kontener z produktami */
.products-container {
    display: grid;
    justify-content: center; 
    margin-top: 40px;
    display: flex;
    flex-wrap: wrap;
    gap: 20px; 
    
}

.product-card {
    width: calc(200px); 
    padding: 15px;
    background-color: #fff;
    border-radius: 8px;
    box-shadow: 0 0 5px rgba(0, 0, 0, 0.1);
    text-align: center;
    border: 1px solid #ccc;
    box-sizing: border-box; 
    
}


.product-card h3 {
    font-size: 1.1em;
    margin: 10px 0;
    color: #2c3e50;
}

.product-card .star {
    font-size: 18px;
    cursor: pointer;
}

.product-card input[type="checkbox"] {
    margin-right: 10px;
}

.product-card .star.selected {
    color: gold;
}

table {
    width: 100%;
    border-collapse: collapse;
}

table, th, td {
    border: 1px solid #ccc;
}

th, td {
    padding: 10px;
    text-align: center;
}

.back-btn {
    display: inline-block;
    margin-top: 20px;
    padding: 10px 20px;
    background-color: #3498db;
    color: white;
    text-decoration: none;
    border-radius: 5px;
}

.back-btn:hover {
    background-color: #2980b9;
}

footer {
    background-color: #34495e;
    padding: 10px;
    text-align: center;
    color: #ecf0f1;
    position: fixed;
    bottom: 0;
    width: 100%;
}

footer a {
    color: #ecf0f1;
    text-decoration: none;
}

footer a:hover {
    color: #3498db;
}


    </style>
    <script>
        async function updateProductList() {
            const season = document.querySelector('select[name="season"]').value;
            const response = await fetch(`?ajax=1&season=${season}`);
            const productsGrid = document.querySelector('.products-container');
            productsGrid.innerHTML = await response.text();  // Aktualizujemy tylko produkty
        }

        let selectedStarId = null; // Zmienna przechowująca ID wybranej gwiazdy

function toggleStar(productId) {
    const star = document.getElementById('star-' + productId);

    if (selectedStarId && selectedStarId !== productId) {
        // Odznaczamy poprzednią gwiazdę
        const previousStar = document.getElementById('star-' + selectedStarId);
        previousStar.classList.remove('selected');
    }

    // Przełączamy stan klikniętej gwiazdy
    star.classList.toggle('selected');

    // Jeśli gwiazda została zaznaczona, zapisujemy jej ID, w przeciwnym razie ustawiamy na null
    if (star.classList.contains('selected')) {
        selectedStarId = productId;
    } else {
        selectedStarId = null;
    }
}

    </script>
</head>
<body>

<main>
<?php
// Obsługa AJAX do ładowania produktów na podstawie sezonu
if (isset($_GET['ajax']) && $_GET['ajax'] == 1) {
    $season = $_GET['season'] ?? '';
    $sql = "SELECT id, product_name, price FROM warzywa WHERE sezon = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $season);
    $stmt->execute();
    $result = $stmt->get_result();

    // Rozpocznij kontener produktów
    echo '<div class="products-container">';
    
    while ($row = $result->fetch_assoc()) {
        echo '<div class="product-card">';
        echo '<input type="checkbox" name="products[]" value="' . $row['id'] . '">';
        echo '<h3>' . htmlspecialchars($row['product_name']) . '</h3>';
        echo '<p>Cena: ' . number_format($row['price'], 2, ',', '.') . ' zł</p>';
        echo '<span class="star" id="star-' . $row['id'] . '" onclick="toggleStar(' . $row['id'] . ')">★</span>';
        echo '</div>';
    }
    
    // Zakończ kontener produktów
    echo '</div>';
    exit;
}

?>

<?php if ($_SERVER['REQUEST_METHOD'] !== 'POST'): ?>
    <!-- Form to submit budget and season -->
    <div class="form-container">
        <h2>Wprowadź budżet i wybierz sezon</h2>
        <form method="POST">
            <div class="input-group">
                <label for="budget">Budżet (PLN):</label>
                <input type="number" name="budget" id="budget" min="1" required>
            </div>

            <div class="input-group">
                <label for="season">Sezon:</label>
                <select name="season" id="season" onchange="updateProductList()" required>
                    <option value="Wiosna">Wiosna</option>
                    <option value="Lato">Lato</option>
                    <option value="Jesień">Jesień</option>
                </select>
            </div>
            <button type="submit">Oblicz</button>
           
            <div class="products-container">
                
            </div>

            
        </form>
    </div>
   
<?php endif; ?>

<?php if ($_SERVER['REQUEST_METHOD'] === 'POST'): ?>
    <!-- Summary Table -->
    <div class="summary-table">
        <h2>Podsumowanie</h2>
        <table>
            <thead>
                <tr>
                    <th>Produkt</th>
                    <th>Ilość</th>
                    <th>Cena</th>
                    <th>Całkowity koszt</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($selected_products as $product): ?>
                    <tr>
                        <td><?= htmlspecialchars($product['name']) ?></td>
                        <td><?= $product['quantity'] ?></td>
                        <td><?= number_format($product['price'], 2, ',', '.') ?> zł</td>
                        <td><?= number_format($product['cost'], 2, ',', '.') ?> zł</td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <p><strong>Pozostały budżet: <?= number_format($remaining_budget, 2, ',', '.') ?> zł</strong></p>
    </div>

    <a href="index.php" class="back-btn">Wróć do formularza</a>
<?php endif; ?>

</main>

<footer>
    <p>© 2024 Project Everything - <a href="#">Polityka prywatności</a></p>
</footer>

</body>
</html>
