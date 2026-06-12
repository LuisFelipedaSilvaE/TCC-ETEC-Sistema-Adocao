<?php
// Iniciar a sessão
session_start();

// Conexão com o banco de dados
$servername = "localhost";
$username = "root"; // Altere para seu nome de usuário do banco de dados
$password = ""; // Altere para sua senha do banco de dados
$dbname = "adoc_ani"; // Nome do banco de dados

$conn = new mysqli($servername, $username, $password, $dbname);

// Verifica a conexão
if ($conn->connect_error) {
    die("Conexão falhou: " . $conn->connect_error);
}

// Consultar todos os pets cadastrados
$sql = "SELECT nome, raca, idade, sexo, vacinado, caminho_imagem FROM cadPets";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Página I</title>
    <link rel="stylesheet" href="page1.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
    <style>
        body{
            background-color: #e4c7c7;
        }

       
    </style>
</head>
<body>
    <header>
        <nav>
            <div class="hamburger-menu">
                <span></span>
                <span></span>
                <span></span>
            </div>
            <ul class="nav-menu">
                <li><a href="../page1/page1.php"><i class="fas fa-home"></i> Home</a></li>
                <li><a href="../galeria/galeria.html"><i class="fas fa-camera"></i> Galeria</a></li>
                <li><a href="../user/perfil.php"><i class="fas fa-user"></i> Perfil</a></li>
                <li><a href="../forms/formpet.php"><i class="fas fa-paw"></i> Cadastro de Pet</a></li>
                <li><a id="logout" href="../index.html"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
          
        </nav>
    </header>
    
    <div class="container"></div>
    
    <div class="row">
        <?php
        if ($result->num_rows > 0) {
            // Loop pelos pets e gerar cards
            while($row = $result->fetch_assoc()) {
                echo '<div class="col-md-3">';
                echo '    <div class="card">';
                echo '        <img src="' . htmlspecialchars($row['caminho_imagem']) . '" alt="' . htmlspecialchars($row['nome']) . '">';
                echo '        <div class="meta">';
                echo '            <h2>' . htmlspecialchars($row['nome']) . '</h2>';
                echo '            <p>Raça: ' . htmlspecialchars($row['raca']) . '</p>';
                echo '            <p>Idade: ' . htmlspecialchars($row['idade']) . ' ano(s)</p>';
                echo '            <p>Sexo: ' . htmlspecialchars($row['sexo']) . '</p>';
                echo '            <p>Vacinado: ' . htmlspecialchars($row['vacinado']) . '</p>';
                echo '        </div>';
                echo '        <div class="botao-adotar">';
                echo '            <a href="../forms/formAdocao.php" target="_blank">';
                echo '                <button>Adotar</button>';
                echo '            </a>';
                echo '        </div>';
                echo '    </div>';
                echo '</div>';
            }
        } else {
            echo '<p>Nenhum pet cadastrado.</p>';
        }

        // Fechar a conexão
        $conn->close();
        ?> 
    </div>
</div>

    <script src="page1.js"></script>
</body>
</html>