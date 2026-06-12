<?php
session_start(); // Iniciar a sessão

// Verificar se o usuário está logado
if (!isset($_SESSION['usuario_id'])) {
    header("Location: ../forms/forms.php");
    exit;
}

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

// Inicializar variáveis para manter os dados
$nome = $tipo = $raca = $cor = $idade = $sexo = $vacinado = "";

// Variáveis para mensagem Toastr
$erros = [];

// Definir o tamanho máximo do arquivo em bytes (2 MB)
$limite_tamanho = 2 * 1024 * 1024; // 2 MB
$tipos_permitidos = ['image/jpeg', 'image/png', 'image/gif']; // Tipos de imagem permitidos

// Verificar se o formulário foi enviado
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Recuperar o ID do usuário logado
    $usuario_id = $_SESSION['usuario_id'];

    // Recuperar e sanitizar dados do formulário
    $nome = trim($_POST['nome']);
    $tipo = trim($_POST['type']);
    $raca = trim($_POST['raca']);
    $cor = trim($_POST['cor']);
    $idade = trim($_POST['idade']);
    $sexo = trim($_POST['sexo']);
    $vacinado = trim($_POST['vacinado']);

    // Validar dados do formulário
    if (empty($nome)) {
        $erros[] = "Nome é obrigatório.";
    }

    if (empty($tipo)) {
        $erros[] = "Tipo é obrigatório.";
    }

    if (empty($raca)) {
        $erros[] = "Raça é obrigatória.";
    }

    if (empty($cor)) {
        $erros[] = "Cor é obrigatória.";
    }

    if (empty($idade) || !is_numeric($idade)) {
        $erros[] = "Idade deve ser um número.";
    }

    if (empty($sexo)) {
        $erros[] = "Sexo é obrigatório.";
    }

    if (empty($vacinado)) {
        $erros[] = "Status de vacinação é obrigatório.";
    }

    // Verificar se uma imagem foi enviada
    if (isset($_FILES['imagem']) && $_FILES['imagem']['error'] == UPLOAD_ERR_OK) {
        $imagem = $_FILES['imagem'];

        // Verificar o tamanho do arquivo
        if ($imagem['size'] > $limite_tamanho) {
            $erros[] = "O tamanho da imagem não pode ser superior a 2 MB.";
        }

        // Verificar o tipo de arquivo
        if (!in_array($imagem['type'], $tipos_permitidos)) {
            $erros[] = "O arquivo deve ser uma imagem no formato JPEG, PNG ou GIF.";
        }

        // Definir o caminho para onde a imagem será salva
        $diretorio = '../img/pets/';
        $caminho_imagem = $diretorio . basename($imagem['name']);

        // Verificar se a imagem foi movida com sucesso
        if (empty($erros) && !move_uploaded_file($imagem['tmp_name'], $caminho_imagem)) {
            $erros[] = "Erro ao mover a imagem para o diretório.";
        }
    } else {
        $erros[] = "Imagem é obrigatória.";
    }

    // Se não houver erros, inserir os dados na tabela cadPets
    if (empty($erros)) {
        // Sanitizar dados
        $nome = $conn->real_escape_string($nome);
        $tipo = $conn->real_escape_string($tipo);
        $raca = $conn->real_escape_string($raca);
        $cor = $conn->real_escape_string($cor);
        $idade = $conn->real_escape_string($idade);
        $sexo = $conn->real_escape_string($sexo);
        $vacinado = $conn->real_escape_string($vacinado);
        $caminho_imagem = $conn->real_escape_string($caminho_imagem); // Sanitizar caminho da imagem

        // Preparar a consulta para inserir os dados na tabela cadPets
        $sql = "INSERT INTO cadPets (usuario_id, nome, caminho_imagem, tipo, raca, cor, idade, sexo, vacinado) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);

        if ($stmt) {
            $stmt->bind_param("issssisss", $usuario_id, $nome, $caminho_imagem, $tipo, $raca, $cor, $idade, $sexo, $vacinado);

            if ($stmt->execute()) {
                // Definir mensagem de sucesso na sessão
                $_SESSION['toastr_message'] = "Pet cadastrado com sucesso!";
                $_SESSION['toastr_type'] = "success"; // Tipo de notificação: sucesso
                header("Location: " . $_SERVER['PHP_SELF']); // Redireciona para evitar o reenvio do formulário
                exit; // Para garantir que o script pare aqui
            } else {
                $_SESSION['toastr_message'] = "Erro ao cadastrar pet: " . htmlspecialchars($stmt->error);
                $_SESSION['toastr_type'] = "error"; // Tipo de notificação: erro
            }

            // Fechar o statement
            $stmt->close();
        } else {
            $_SESSION['toastr_message'] = "Erro ao preparar a consulta: " . htmlspecialchars($conn->error);
            $_SESSION['toastr_type'] = "error"; // Tipo de notificação: erro
        }
    } else {
        // Exibir erros de validação
        $_SESSION['toastr_message'] = implode("<br>", $erros);
        $_SESSION['toastr_type'] = "error"; // Tipo de notificação: erro
    }

    // Fechar a conexão
    $conn->close();
}
?>


<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cadastro de Pet</title>
    <link rel="stylesheet" href="formpet.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
    <style>
        body {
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
                <li><a id="logout" href="../index.html"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </nav>
    </header>
    <main>
        <form action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" class="new-form" method="POST" enctype="multipart/form-data">
            <label for="nome">Nome:</label>
            <input type="text" id="nome" name="nome" value="<?php echo htmlspecialchars($nome); ?>" required>

            <label for="imagem">Foto do Pet:</label>
            <input type="file" id="imagem" name="imagem" accept="image/*" required>

            <label for="type">Tipo:</label>
            <select id="type" name="type" required>
                <option value="" disabled <?php echo empty($tipo) ? 'selected' : ''; ?>>Selecione</option>
                <option value="Cachorro" <?php if ($tipo == 'Cachorro') echo 'selected'; ?>>Cachorro</option>
                <option value="Gato" <?php if ($tipo == 'Gato') echo 'selected'; ?>>Gato</option>
            </select>

            <label for="raca">Raça:</label>
            <input type="text" id="raca" name="raca" value="<?php echo htmlspecialchars($raca); ?>" required>

            <label for="cor">Cor:</label>
            <input type="text" id="cor" name="cor" value="<?php echo htmlspecialchars($cor); ?>" required>

            <label for="idade">Idade:</label>
            <input type="number" id="idade" name="idade" value="<?php echo htmlspecialchars($idade); ?>" required min="0" max="25">

            <label for="sexo">Sexo:</label>
            <select id="sexo" name="sexo" required>
                <option value="" disabled <?php echo empty($sexo) ? 'selected' : ''; ?>>Selecione</option>
                <option value="Masculino" <?php if ($sexo == 'Masculino') echo 'selected'; ?>>Macho</option>
                <option value="Feminino" <?php if ($sexo == 'Feminino') echo 'selected'; ?>>Fêmea</option>
                <option value="Hermafrodita" <?php if ($sexo == 'Hermafrodita') echo 'selected'; ?>>Hermafrodita</option>
            </select>

            <label for="vacinado">É vacinado?</label>
            <select id="vacinado" name="vacinado" required>
                <option value="" disabled <?php echo empty($vacinado) ? 'selected' : ''; ?>>Selecione</option>
                <option value="Sim" <?php if ($vacinado == 'Sim') echo 'selected'; ?>>Sim</option>
                <option value="Não" <?php if ($vacinado == 'Não') echo 'selected'; ?>>Não</option>
            </select>

            <button type="submit">Cadastrar</button>
        </form>

    </main>
    <script src="formpet.js" defer></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
    <script>
        $(document).ready(function() {
            // Checar se há mensagem de toastr na sessão e exibi-la
            <?php
            if (isset($_SESSION['toastr_message'])) {
                echo "toastr." . $_SESSION['toastr_type'] . "('{$_SESSION['toastr_message']}');";
                unset($_SESSION['toastr_message']);
                unset($_SESSION['toastr_type']);
            }
            ?>
        });
    </script>
</body>
</html>
