<?php
// Détails de connexion à la base de données
$servername = "localhost";
$username = "root"; // Remplacez par votre nom d'utilisateur
$password = ""; // Remplacez par votre mot de passe
$dbname = "restaurant"; // Remplacez par le nom de votre base de données

// Créer la connexion
$conn = new mysqli($servername, $username, $password, $dbname);

// Vérifier la connexion
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Créer la table si elle n'existe pas
$sql = "CREATE TABLE IF NOT EXISTS tables (
    id INT(6) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    numero INT(10) NOT NULL UNIQUE,
    statut ENUM('disponible', 'occupé') NOT NULL DEFAULT 'disponible'
)";
$conn->query($sql);
?>


<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Your Table - Restaurant</title>
    <link rel="stylesheet" href="css/table.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    </head>
<body>

    <header class="entete entete-compact">
            <div class="barre-superieure">
                <div class="logo">
                    <img src="https://via.placeholder.com/150x50?text=Super+Holding+Food" alt="Logo Super Holding Food">
                </div>
                <nav class="navigation-principale">
                    <ul class="liens-nav">
                    <li><a href="index.php">Home</a></li>
                    <li><a href="#" class="active">Menu</a></li>
                    <li><a href="#">Contact Us</a></li>
                    <li><a href="#">About Us</a></li>
                    <li><a href="blog.php">Blog</a></li>
                    </ul>
                </nav>
                <div class="icones-entete">
                    <i class="fas fa-search"></i>
                    <i class="fas fa-shopping-bag"></i>
                </div>
            </div>
            <div class="section-hero section-hero-compact">
                <h1>Détails Table</h1>
                <div class="ligne-decorative">
                    <span>&#9660;</span><span>&#9660;</span><span>&#9660;</span><span>&#9660;</span><span>&#9660;</span><span>&#9660;</span><span>&#9660;</span><span>&#9660;</span>

                </div>
            </div>
        </header>

    <section class="booking-contact-section">
        <div class="booking-form-container">
            <h2 class="section-title">Réservez votre table</h2>
            <form class="booking-form">
                <div class="form-group">
                    <label for="name">Your Name*</label>
                    <input type="text" id="name" placeholder="Your Name" required>
                </div>
                <div class="form-group">
                    <label for="email">Email*</label>
                    <input type="email" id="email" placeholder="Email" required>
                </div>
                <div class="form-group">
                    <label for="member">Who's Member*</label>
                    <select id="member" required>
                        <option value="">Select</option>
                        <option value="yes">Yes</option>
                        <option value="no">No</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="guests">Number of Guests*</label>
                    <input type="number" id="guests" min="1" placeholder="Number of Guests" required>
                </div>
                <div class="form-group">
                    <label for="date">Date of Reservation*</label>
                    <input type="date" id="date" required>
                </div>
                <div class="form-group">
                    <label for="time">Time of Reservation*</label>
                    <input type="time" id="time" required>
                </div>
                <div class="form-group full-width">
                    <label for="request">Special Request</label>
                    <textarea id="request" rows="3" placeholder="Any special requests?"></textarea>
                </div>
                <button type="submit" class="submit-button">Submit</button>
            </form>
        </div>
        <div class="contact-info-container">
            <img src="https://via.placeholder.com/200x200?text=Pepper" alt="Pepper Image" class="pepper-image">
            <div class="address-details info-block">
                <h3>Address</h3>
                <p>67, Dhanmondi 32 (4th Floor), Jigatola Khil, Dhaka 1230, Bangladesh</p>
            </div>
            <div class="open-time info-block">
                <h3>Open Time</h3>
                <p>Monday - Friday: 11:00 AM - 10:00 PM</p>
                <p>Saturday - Sunday: 10:00 AM - 11:00 PM</p>
            </div>
            <div class="contact-we-are info-block">
                <h3>Contact we are</h3>
                <div class="social-icons">
                    <a href="#" class="icon-link">&#9742;</a> <a href="#" class="icon-link">&#9993;</a> <a href="#" class="icon-link">&#128241;</a> <a href="#" class="icon-link">&#128187;</a> </div>
            </div>
        </div>
    </section>

    <section class="table-reservation-section">
    <div class="filters">
        <button class="filter-btn active">All Tables</button>
        <button class="filter-btn">Reserved</button>
        <div class="legend">
            <span class="legend-item disponible">Disponible</span>
            <span class="legend-item occupé">Occupé</span>
            <span class="legend-item unavailable">Indisponible</span>
        </div>
    </div>
    <div class="reservation-grid-container">
        <div class="table-layout">
            <?php
          
// Détails de connexion à la base de données
$servername = "localhost";
$username = "root"; // Remplacez par votre nom d'utilisateur
$password = ""; // Remplacez par votre mot de passe
$dbname = "restaurant"; // Remplacez par le nom de votre base de données

// Créer la connexion
$conn = new mysqli($servername, $username, $password, $dbname);

// Vérifier la connexion
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Créer la table si elle n'existe pas
$sql = "CREATE TABLE IF NOT EXISTS tables (
    id INT(6) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    numero INT(10) NOT NULL UNIQUE,
    statut ENUM('disponible', 'occupé') NOT NULL DEFAULT 'disponible'
)";


            $sql = "SELECT numero, statut FROM tables ORDER BY numero";
            $result = $conn->query($sql);

            if ($result->num_rows > 0) {
                while($row = $result->fetch_assoc()) {
                    // Par simplicité, on utilise une classe "small" pour toutes les tables.
                    // Vous pouvez ajouter une capacité si besoin dans le futur.
                    $tableClass = "small"; 
                    $statusClass = $row['statut'];
                    $gridArea = "T{$row['numero']}";
                    
                    echo "<div class='table {$tableClass} {$statusClass}' style='grid-area: {$gridArea};' data-table-id='{$row['numero']}'>";
                    echo "<span>T{$row['numero']}</span>";
                    // Afficher 4 chaises par défaut
                    for ($i = 0; $i < 4; $i++) {
                        echo "<div class='chair'></div>";
                    }
                    echo "</div>";
                }
            } else {
                echo "<p>Aucune table disponible pour le moment.</p>";
            }
            $conn->close();
            ?>
        </div>
        </div>
</section>

    <section class="cta-section">
        <div class="cta-content">
            <h2>Bringing People Together Over Great Food</h2>
            <p>A cozy and welcoming restaurant serving healthy and delicious meals. Our restaurant is located in the heart of the city.</p>
            <p>Experience the best of local cuisine with a modern twist. Enjoy your favorite food in a relaxed setting.</p>
        </div>
        <div class="cta-form-container">
            <form class="cta-form">
                <input type="text" placeholder="Your Name*" required>
                <input type="email" placeholder="Email*" required>
                <input type="tel" placeholder="Phone Number*" required>
                <textarea rows="4" placeholder="Message?"></textarea>
                <button type="submit" class="send-message-btn">Send a Message</button>
            </form>
        </div>
    </section>

    <footer class="main-footer">
        <div class="footer-logo">
            <img src="https://via.placeholder.com/30x30?text=Logo" alt="Footer Logo">
            <span>Super Tasty Food</span>
        </div>
        <p class="copyright">&copy; 2025 R. Studio. All rights reserved.</p>
        <div class="footer-social-icons">
            <a href="#" class="footer-icon">&#xf09a;</a> <a href="#" class="footer-icon">&#xf099;</a> <a href="#" class="footer-icon">&#xf16d;</a> <a href="#" class="footer-icon">&#xf0d2;</a> </div>
    </footer>

</body>
</html>