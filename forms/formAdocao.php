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
$dbname = "adoc_ani";

$conn = new mysqli($servername, $username, $password, $dbname);

// Verifica se a conexão foi bem-sucedida
if ($conn->connect_error) {
    die("Conexão falhou: " . $conn->connect_error);
}

// Inicialização de variáveis
$nomeAdotante = $emailAdotante = $telefoneAdotante = $enderecoAdotante = $idadeAdotante = $experienciaAdotante = $nomePet = $tipoPet = $idadePet = $justificativa = "";

// Inicialização de variáveis e erros
$errors = [];
$toastr_message = "";
$toastr_type = "";

// Processar o formulário
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Captura e validação dos dados
    $nomeAdotante = trim($_POST['nomeAdotante']);
    $emailAdotante = trim($_POST['emailAdotante']);
    $telefoneAdotante = trim($_POST['telefoneAdotante']);
    $enderecoAdotante = trim($_POST['enderecoAdotante']);
    $idadeAdotante = intval($_POST['idadeAdotante']);
    $experienciaAdotante = trim($_POST['experienciaAdotante']);
    $nomePet = trim($_POST['nomePet']);
    $tipoPet = trim($_POST['tipoPet']);
    $idadePet = intval($_POST['idadePet']);
    $justificativa = trim($_POST['justificativa']);

    // Verifique se o usuário está logado
    if (!isset($_SESSION['usuario_id'])) {
        die("Usuário não está logado.");
    }
    $usuario_id = $_SESSION['usuario_id'];

    // Validação
    if (empty($telefoneAdotante)) {
        $errors[] = "O telefone é obrigatório.";
    } elseif (!preg_match("/^\(\d{2}\) \d{5}-\d{4}$/", $telefoneAdotante)) {
        $errors[] = "O telefone deve estar no formato (00) 00000-0000.";
    } elseif (strlen(preg_replace("/\D/", "", $telefoneAdotante)) != 11) {
        $errors[] = "O telefone deve conter 11 dígitos.";
    }

    if (empty($nomeAdotante) || empty($emailAdotante) || empty($enderecoAdotante) || empty($idadeAdotante) || empty($experienciaAdotante) || empty($nomePet) || empty($tipoPet) || empty($idadePet) || empty($justificativa)) {
        $errors[] = "Todos os campos são obrigatórios.";
    } elseif (!filter_var($emailAdotante, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "O endereço de e-mail fornecido é inválido.";
    } elseif ($idadeAdotante < 18 || $idadeAdotante > 120) {
        $errors[] = "A idade do adotante deve estar entre 18 e 120 anos.";
    } elseif (!in_array($experienciaAdotante, ['Sim', 'Não'])) {
        $errors[] = "A experiência deve ser 'Sim' ou 'Não'.";
    } elseif (!in_array($tipoPet, ['Cachorro', 'Gato'])) {
        $errors[] = "O tipo de pet deve ser 'Cachorro' ou 'Gato'.";
    }

    // Se houver erros, armazene a mensagem de erro
    if (!empty($errors)) {
        $toastr_message = implode(" ", $errors);
        $toastr_type = "error"; // Tipo de notificação: erro
    } else {
        // Escapar caracteres especiais e sanitizar entradas
        $nomeAdotante = mysqli_real_escape_string($conn, $nomeAdotante);
        $emailAdotante = mysqli_real_escape_string($conn, $emailAdotante);
        $telefoneAdotante = mysqli_real_escape_string($conn, $telefoneAdotante);
        $enderecoAdotante = mysqli_real_escape_string($conn, $enderecoAdotante);
        $experienciaAdotante = mysqli_real_escape_string($conn, $experienciaAdotante);
        $nomePet = mysqli_real_escape_string($conn, $nomePet);
        $tipoPet = mysqli_real_escape_string($conn, $tipoPet);
        $justificativa = mysqli_real_escape_string($conn, $justificativa);

        // Inserir os dados do adotante
        $stmtAdotante = $conn->prepare("INSERT INTO adotantes (usuario_id, nome_adotante, email_adotante, telefone_adotante, endereco_adotante, idade_adotante, experiencia_adotante) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmtAdotante->bind_param("issssis", $usuario_id, $nomeAdotante, $emailAdotante, $telefoneAdotante, $enderecoAdotante, $idadeAdotante, $experienciaAdotante);
        
        if ($stmtAdotante->execute()) {
            // Armazenar o ID do adotante inserido
            $adotante_id = $stmtAdotante->insert_id;

            // Inserir os dados do pet
            $stmtPet = $conn->prepare("INSERT INTO pets (adotante_id, nome_pet, tipo_pet, idade_pet, justificativa) VALUES (?, ?, ?, ?, ?)");
            $stmtPet->bind_param("issis", $adotante_id, $nomePet, $tipoPet, $idadePet, $justificativa);
            
            if ($stmtPet->execute()) {
                $toastr_message = "Solicitação de adoção enviada com sucesso!";
                $toastr_type = "success"; // Tipo de notificação: sucesso
            } else {
                $toastr_message = "Ocorreu um erro ao processar os dados do pet: " . $stmtPet->error;
                $toastr_type = "error"; // Tipo de notificação: erro
            }

            // Fechar a declaração do pet
            $stmtPet->close();
        } else {
            $toastr_message = "Ocorreu um erro ao processar os dados do adotante: " . $stmtAdotante->error;
            $toastr_type = "error"; // Tipo de notificação: erro
        }

        // Fechar a declaração do adotante
        $stmtAdotante->close();
    }

    // Armazenar a mensagem de Toastr na sessão
    $_SESSION['toastr_message'] = $toastr_message;
    $_SESSION['toastr_type'] = $toastr_type;
    header("Location: " . $_SERVER['PHP_SELF']); // Redireciona para a mesma página
    exit();
}

$conn->close(); // Fechar a conexão com o banco de dados
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cadastro Pet</title>
    <link rel="stylesheet" href="formAdocao.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
    <style>
        body {
            background-color: #e4c7c7;
            font-family: 'Poppins', sans-serif;
            margin: 0;
            padding: 0;
            color: #bb6809;
        }
        /* Estilos adicionais aqui */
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
    
    <main>
        <div class="box">
            <h2>Formulário de Adoção de Pets</h2>

            <form action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" method="POST">
                <!-- Informações do Adotante -->
                <fieldset>
                    <legend>Informações do Adotante</legend>
                    <label for="nome">Nome Completo:</label>
                    <input type="text" id="nome" name="nomeAdotante" value="<?php echo htmlspecialchars($nomeAdotante); ?>" required>

                    <label for="email">E-mail:</label>
                    <input type="email" id="email" name="emailAdotante" value="<?php echo htmlspecialchars($emailAdotante); ?>" required>

                    <label for="telefone">Telefone:</label>
                    <input type="text" id="telefone" name="telefoneAdotante" value="<?php echo htmlspecialchars($telefoneAdotante); ?>" oninput="formatPhone(this)" maxlength="15" required>

                    <label for="endereco">Endereço Completo:</label>
                    <textarea id="endereco" name="enderecoAdotante" required><?php echo htmlspecialchars($enderecoAdotante); ?></textarea>
                    <button type="button" onclick="openMap()">Ver no Mapa</button>

                    <label for="idade">Idade:</label>
                    <input type="number" id="idade" name="idadeAdotante" value="<?php echo htmlspecialchars($idadeAdotante); ?>" required min="18" max="120">

                    <label for="experiencia">Você já teve pets antes?</label>
                    <select id="experiencia" name="experienciaAdotante" required>
                        <option value="" disabled <?php echo empty($experienciaAdotante) ? 'selected' : ''; ?>>Selecione</option>
                        <option value="Sim" <?php echo $experienciaAdotante == 'Sim' ? 'selected' : ''; ?>>Sim</option>
                        <option value="Não" <?php echo $experienciaAdotante == 'Não' ? 'selected' : ''; ?>>Não</option>
                    </select>
                </fieldset>

                <!-- Informações do Pet -->
                <fieldset>
                    <legend>Informações do Pet</legend>
                    <label for="nomePet">Nome do Pet:</label>
                    <input type="text" id="nomePet" name="nomePet" value="<?php echo htmlspecialchars($nomePet); ?>" required>

                    <label for="tipo">Tipo de Pet:</label>
                    <select id="tipo" name="tipoPet" required>
                        <option value="" disabled <?php echo empty($tipoPet) ? 'selected' : ''; ?>>Selecione</option>
                        <option value="Cachorro" <?php echo $tipoPet == 'Cachorro' ? 'selected' : ''; ?>>Cachorro</option>
                        <option value="Gato" <?php echo $tipoPet == 'Gato' ? 'selected' : ''; ?>>Gato</option>
                    </select>

                    <label for="idadePet">Idade do Pet:</label>
                    <input type="number" id="idadePet" name="idadePet" value="<?php echo htmlspecialchars($idadePet); ?>" required min="0" max="25">

                    <label for="justificativa">Justificativa de adoção:</label>
                    <input type="text" id="justificativa" name="justificativa" value="<?php echo htmlspecialchars($justificativa); ?>" required>
                </fieldset>

                <!-- Botão de Envio -->
                <button type="submit">Enviar Solicitação de Adoção</button>
            </form>
        </div>
    </main>

    <script src="formAdocao.js" defer></script>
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

        function formatPhone(input) {
            // Remove caracteres não numéricos
            let value = input.value.replace(/\D/g, '');

            // Formata o número no formato (00) 00000-0000
            if (value.length > 2) {
                value = `(${value.substring(0, 2)}) ${value.substring(2)}`;
            }
            if (value.length > 10) {
                value = `${value.substring(0, 10)}-${value.substring(10)}`;
            }

            // Atualiza o valor do input
            input.value = value;
        }
    </script>
</body>
</html>
