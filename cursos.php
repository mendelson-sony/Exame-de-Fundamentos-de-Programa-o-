<?php
// Criar curso
if(isset($_POST['action']) && $_POST['action'] == 'create_curso') {
    $nome = $_POST['nome'];
    $descricao = $_POST['descricao'];
    $duracao = $_POST['duracao'];
    
    try {
        $stmt = $db->prepare("
            INSERT INTO cursos (nome, descricao, duracao) 
            VALUES (?, ?, ?)
        ");
        $stmt->execute([$nome, $descricao, $duracao]);
        
        $success = 'Curso criado com sucesso!';
    } catch(PDOException $e) {
        $error = 'Erro ao criar curso: ' . $e->getMessage();
    }
}

// Buscar cursos
$stmt = $db->query("SELECT * FROM cursos ORDER BY nome");
$cursos = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="card">
    <h3>📚 Gerenciar Cursos</h3>
    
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
            <h4>➕ Criar Novo Curso</h4>
            <form method="POST">
                <input type="hidden" name="action" value="create_curso">
                
                <div class="form-group">
                    <label>Nome do Curso:</label>
                    <input type="text" name="nome" required>
                </div>
                
                <div class="form-group">
                    <label>Descrição:</label>
                    <textarea name="descricao" rows="3"></textarea>
                </div>
                
                <div class="form-group">
                    <label>Duração:</label>
                    <input type="text" name="duracao" placeholder="Ex: 6 meses, 1 ano, etc.">
                </div>
                
                <button type="submit" class="btn btn-primary">Criar Curso</button>
            </form>
        </div>

        <div class="card">
            <h4>📋 Lista de Cursos</h4>
            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Nome</th>
                            <th>Descrição</th>
                            <th>Duração</th>
                            <th>Data</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($cursos as $curso): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($curso['nome']); ?></strong></td>
                            <td><?php echo htmlspecialchars($curso['descricao'] ?? '-'); ?></td>
                            <td><?php echo $curso['duracao'] ?? '-'; ?></td>
                            <td><?php echo date('d/m/Y', strtotime($curso['created_at'])); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>