<?php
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

// Buscar turmas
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

<div class="card">
    <h3>👥 Gerenciar Usuários</h3>
    
    <?php if(isset($success)): ?>
        <div class="badge badge-success" style="padding: 10px; margin-bottom: 20px;">
            <?php echo $success; ?>
        </div>
    <?php endif; ?>
    
    <?php if(isset($error)): ?>
        <div class="badge badge-danger" style="padding: 10px; margin-bottom: 20px;">
            <?php echo $error; ?>
        </div>
    <?php endif; ?>

    <div class="card-grid">
        <div class="card">
            <h4>➕ Criar Novo Usuário</h4>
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
            <h4>📋 Lista de Usuários</h4>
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
                                <span class="badge 
                                    <?php 
                                    switch($usuario['nivel_acesso']) {
                                        case 1: echo 'badge-primary'; break;
                                        case 2: echo 'badge-warning'; break;
                                        case 3: echo 'badge-danger'; break;
                                    }
                                    ?>
                                ">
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