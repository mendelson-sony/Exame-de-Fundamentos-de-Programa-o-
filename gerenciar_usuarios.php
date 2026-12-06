<?php
require_once __DIR__ . '/../../php/auth.php';
$auth = new Auth();
$auth->requireNivel(3); // Apenas admin

$database = new Database();
$db = $database->getConnection();

// Criar usuário
if(isset($_POST['action']) && $_POST['action'] == 'create_user') {
    $nome = $_POST['nome'];
    $email = $_POST['email'];
    $senha = password_hash($_POST['senha'], PASSWORD_DEFAULT);
    $nivel_acesso = $_POST['nivel_acesso'];
    $turma_id = $_POST['turma_id'] ?? null;
    
    try {
        $stmt = $db->prepare("
            INSERT INTO usuarios (nome, email, senha, nivel_acesso, turma_id) 
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([$nome, $email, $senha, $nivel_acesso, $turma_id]);
        
        $success = 'Usuário criado com sucesso!';
    } catch(PDOException $e) {
        $error = 'Erro ao criar usuário: ' . $e->getMessage();
    }
}

// Buscar turmas para select
$stmt = $db->query("SELECT * FROM turmas ORDER BY nome");
$turmas = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Buscar usuários
$stmt = $db->query("
    SELECT u.*, t.nome as turma_nome 
    FROM usuarios u 
    LEFT JOIN turmas t ON u.turma_id = t.id 
    ORDER BY u.nivel_acesso DESC, u.nome
");
$usuarios = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SON EDU - Gerenciar Usuários</title>
    <link rel="stylesheet" href="../../css/dashboard.css">
</head>
<body>
    <div class="header">
        <div class="logo-container">
            <div class="logo-circle">
                <img src="../../img/logo.png" alt="SON EDU Logo">
            </div>
            <div class="logo-text">
                <span>SON EDU</span>
                <div class="logo-subtitle">Gerenciar Usuários</div>
            </div>
        </div>
        <div class="user-info">
            <p>Bem-vindo, <?php echo $_SESSION['user_nome']; ?> (Admin)</p>
            <a href="../../php/auth.php?logout=true" class="logout-btn">Sair</a>
        </div>
    </div>

    <nav class="navbar">
        <ul class="nav-menu">
            <li><a href="dashboard_admin.php">Dashboard</a></li>
            <li><a href="gerenciar_usuarios.php" class="active">Gerenciar Usuários</a></li>
            <li><a href="gerenciar_turmas.php">Gerenciar Turmas</a></li>
            <li><a href="gerenciar_estudantes.php">Gerenciar Estudantes</a></li>
            <li><a href="relatorios.php">Relatórios</a></li>
        </ul>
    </nav>

    <div class="main-content">
        <h2>Gerenciar Usuários</h2>
        
        <?php if(isset($success)): ?>
            <div class="success-message"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <?php if(isset($error)): ?>
            <div class="error-message"><?php echo $error; ?></div>
        <?php endif; ?>

        <div class="card-grid">
            <div class="card">
                <h3>Criar Novo Usuário</h3>
                <form method="POST">
                    <input type="hidden" name="action" value="create_user">
                    
                    <div class="form-group">
                        <label>Nome Completo:</label>
                        <input type="text" name="nome" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Email:</label>
                        <input type="email" name="email" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Senha:</label>
                        <input type="password" name="senha" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Nível de Acesso:</label>
                        <select name="nivel_acesso" required>
                            <option value="1">Estudante</option>
                            <option value="2">Professor</option>
                            <option value="3">Administrador</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Turma (apenas para estudantes):</label>
                        <select name="turma_id">
                            <option value="">Selecione uma turma</option>
                            <?php foreach($turmas as $turma): ?>
                                <option value="<?php echo $turma['id']; ?>">
                                    <?php echo $turma['nome']; ?> - <?php echo $turma['turno']; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">Criar Usuário</button>
                </form>
            </div>

            <div class="card">
                <h3>Lista de Usuários</h3>
                <div class="table-container">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Nome</th>
                                <th>Email</th>
                                <th>Nível</th>
                                <th>Turma</th>
                                <th>Data</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($usuarios as $usuario): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($usuario['nome']); ?></td>
                                <td><?php echo htmlspecialchars($usuario['email']); ?></td>
                                <td>
                                    <span class="nivel-badge nivel-<?php echo $usuario['nivel_acesso']; ?>">
                                        <?php 
                                        switch($usuario['nivel_acesso']) {
                                            case 1: echo 'Estudante'; break;
                                            case 2: echo 'Professor'; break;
                                            case 3: echo 'Admin'; break;
                                        }
                                        ?>
                                    </span>
                                </td>
                                <td><?php echo $usuario['turma_nome'] ?? '-'; ?></td>
                                <td><?php echo date('d/m/Y', strtotime($usuario['created_at'])); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</body>
</html>